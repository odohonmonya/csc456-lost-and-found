# Architecture

![Architecture diagram](architecture.png)

Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026

Three tiers, each in its own folder. The browser never talks to MySQL; only the PHP data layer does.

```mermaid
flowchart LR
  subgraph Presentation["Presentation tier (browser)"]
    HTML["HTML5 pages<br/>src/views/*.php"]
    CSS["CSS<br/>public/assets/css/app.css"]
    JS["JavaScript fetch()<br/>public/assets/js/*.js"]
  end
  subgraph Application["Application tier (PHP)"]
    Pages["Page controllers<br/>public/*.php"]
    API["REST front controller<br/>public/api/index.php"]
    SOAP["SOAP server<br/>public/soap/server.php"]
    Core["bootstrap, auth, CSRF, validation<br/>src/bootstrap.php, helpers.php, Validator.php"]
    Repo["Repositories (all SQL)<br/>src/ItemRepository.php<br/>src/ClaimRepository.php"]
  end
  subgraph Data["Data tier"]
    DB[("MySQL<br/>aun_lost_found")]
    TTL["RDF/Turtle graph<br/>semantic/lostfound.ttl"]
  end
  HTML -- "form POST / GET (HTTPS)" --> Pages
  JS -- "JSON over HTTPS" --> API
  JS -- "XML over HTTPS" --> SOAP
  Pages --> Core
  API --> Core
  SOAP --> Core
  Core --> Repo
  Repo -- "PDO prepared statements" --> DB
  DB -- "semantic/export_rdf.php" --> TTL
```

## Request path (example: approving a claim)

1. The admin clicks **Approve and return item**. `admin.js` sends `PATCH https://<host>/api/claims/5` with a JSON body and the `X-CSRF-Token` header. The session cookie (`HttpOnly`, `Secure`, `SameSite=Lax`) goes with it.
2. DNS resolves the host; TLS secures the connection; Apache receives the request.
3. `public/.htaccess` rewrites `/api/...` to `public/api/index.php`.
4. `src/bootstrap.php` loads config, enforces HTTPS, starts the secure session and sends security headers.
5. The front controller checks sign-in (401), the CSRF token (403), then routes to `ClaimRepository::approve()`.
6. `approve()` runs one MySQL transaction with row locks (see below) and commits or rolls back.
7. PHP returns `200` with JSON; `admin.js` updates the page without a reload.

## Protected transaction: approve a claim

`src/ClaimRepository.php`, method `approve()`:

```
BEGIN
  SELECT role FROM users WHERE id = :admin FOR UPDATE        -- admin authority, read fresh
  SELECT * FROM claims WHERE id = :claim FOR UPDATE          -- must be 'pending'
  SELECT * FROM items  WHERE id = :item  FOR UPDATE          -- must be found + open/under_review
  validate: evidence >= 20 chars, admin ticked "evidence matches", note >= 5 chars
  UPDATE claims SET status='approved' ...                    -- this claim
  UPDATE claims SET status='rejected' ... (other pending)    -- competing claims
  UPDATE items  SET status='resolved', resolved_claim_id ... -- the item
  INSERT INTO status_history ... (one row per change)
COMMIT    (any exception -> ROLLBACK, nothing changes)
```

The CHECK constraint `ck_items_resolved` also guarantees a resolved item always has a `resolved_at` date.

## Role and record-level authorisation

| Who | Can | Enforced in |
|---|---|---|
| Anyone | search, view public item fields, SOAP status | `ItemRepository::present()` |
| Member (signed in) | report items; edit/withdraw **own** open reports; claim found items **not their own**; see **own** claims and evidence | `ItemRepository::isReporterOrAdmin()`, `ClaimRepository::canView()` |
| Reporter of an item | see that item's private details | `present()` |
| Admin (security desk) | see all private details and evidence; approve/reject claims; close items | `is_admin()` checks + DB re-check inside `approve()` |

Someone else's claim returns 404 rather than 403, so claim ids cannot be probed.
