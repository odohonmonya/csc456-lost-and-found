# REST API

Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026

Base URL: `https://localhost:8443/api` over HTTPS (or `http://localhost:8000/api` with the built-in server). All bodies are JSON.

**Authentication:** session cookie from signing in on the website.
**CSRF:** every `POST`/`PATCH` needs header `X-CSRF-Token: <token>`. Pages expose it in `<meta name="csrf-token">`.
**Errors** always look like:

```json
{ "error": { "code": "validation_failed", "message": "Some fields need attention.", "fields": { "evidence": "..." } } }
```

| Status | Meaning |
|---|---|
| 200 / 201 | OK / created (201 sends a `Location` header) |
| 400 | body is not valid JSON |
| 401 | not signed in |
| 403 | signed in but not allowed, or CSRF token missing/invalid |
| 404 | not found, or not yours (claims) / withdrawn (items) |
| 405 | method not supported on the route |
| 409 | conflict with current state (duplicate claim, already decided, item closed) |
| 422 | validation failed; `fields` says which |
| 500 | server error (details only in the server log) |

## Routes

| Method | Route | Who | Does |
|---|---|---|---|
| GET | `/api/items` | anyone | Search. Query: `q`, `type` (lost/found), `category`, `zone`, `location` (slug or id), `scope` (active/resolved), `page` |
| POST | `/api/items` | member | File a report |
| GET | `/api/items/{id}` | anyone | One item. Reporter and admin also get `privateDetails`; admin gets `reporter` |
| PATCH | `/api/items/{id}` | reporter / admin | `{"action":"withdraw"}` (reporter or admin) or `{"action":"close","note":"..."}` (admin only) |
| GET | `/api/items/{id}/history` | anyone | Timeline. Claim notes hidden from non-admins |
| POST | `/api/claims` | member | `{"itemId":5,"evidence":"..."}` |
| GET | `/api/claims?mine=1` | member | My claims |
| GET | `/api/claims?status=pending` | admin | Queue: pending, approved, rejected, withdrawn or all |
| GET | `/api/claims/{id}` | claimant / admin | One claim |
| PATCH | `/api/claims/{id}` | admin / claimant | `approve` (admin, needs `verified:true` and `note`), `reject` (admin, needs `note`), `withdraw` (claimant) |
| GET | `/api/meta` | anyone | Categories, zones, locations |

## Valid and invalid examples

Sign in with curl first (or use the browser's DevTools, Network tab):

```bash
B=http://localhost:8000
TOKEN=$(curl -s -c jar -b jar $B/login.php | grep -o 'csrf-token" content="[a-f0-9]*' | cut -d'"' -f3)
curl -s -c jar -b jar -o /dev/null -d "csrf_token=$TOKEN&email=demo.tunde@aun.edu.ng&password=Demo@2026!" $B/login.php
TOKEN=$(curl -s -c jar -b jar $B/index.php | grep -o 'csrf-token" content="[a-f0-9]*' | cut -d'"' -f3)
```

**1. Search (valid, 200)**

```bash
curl -s "$B/api/items?type=found&zone=academic-core&q=charger"
```
```json
{"data":[{"id":1,"reference":"LF-0001","type":"found","title":"Black laptop charger",
  "category":{"id":1,"name":"Electronics","slug":"electronics"},
  "location":{"id":1,"name":"Main Library","slug":"main-library"},
  "zone":{"id":1,"name":"Academic core","slug":"academic-core"},
  "eventDate":"2026-09-28","status":"open","statusLabel":"Open","claimable":true, "...": "..."}],
 "meta":{"total":1,"page":1,"perPage":24}}
```

**2. Item detail (valid, 200, public view has no `privateDetails`)**

```bash
curl -s $B/api/items/2
```

**3. Create claim (valid, 201)**

```bash
curl -s -b jar -X POST $B/api/claims -H "Content-Type: application/json" -H "X-CSRF-Token: $TOKEN" \
  -d '{"itemId":1,"evidence":"My 65W HP charger, it has a sticker with my initials under the brick."}'
```
```json
{"data":{"id":6,"status":"pending","statusLabel":"Pending review","evidence":"My 65W HP charger, ...",
  "item":{"id":1,"reference":"LF-0001","title":"Black laptop charger","status":"under_review", "...":"..."}}}
```

**Invalid: not signed in (401)**

```bash
curl -s -X POST $B/api/claims -H "Content-Type: application/json" -d '{"itemId":5,"evidence":"x"}'
```
```json
{"error":{"code":"unauthenticated","message":"Sign in to do this."}}
```

**Invalid: no CSRF token (403)**

```bash
curl -s -b jar -X POST $B/api/claims -H "Content-Type: application/json" -d '{"itemId":5,"evidence":"Long enough evidence text here."}'
```
```json
{"error":{"code":"csrf_invalid","message":"Missing or invalid CSRF token. Refresh the page and try again."}}
```

**Invalid: too little evidence (422)**

```json
{"error":{"code":"validation_failed","message":"Some fields need attention.",
  "fields":{"ownership_evidence":"Describe something only the owner would know, in at least 20 characters."}}}
```

**Invalid: claiming twice (409)**

```json
{"error":{"code":"duplicate_claim","message":"You already have a claim under review for this item."}}
```

**4. My claims (valid, 200)**

```bash
curl -s -b jar "$B/api/claims?mine=1"
```

**5. Approve (admin, 200) and the wrong-role attempt (member, 403)**

```bash
curl -s -b adminjar -X PATCH $B/api/claims/6 -H "Content-Type: application/json" -H "X-CSRF-Token: $ADMIN_TOKEN" \
  -d '{"action":"approve","verified":true,"note":"Initials under the brick matched."}'
```
```json
{"data":{"id":6,"status":"approved","decisionNote":"Initials under the brick matched.",
  "item":{"id":1,"status":"resolved","statusLabel":"Returned", "...":"..."}, "...":"..."}}
```
Same request as a member:
```json
{"error":{"code":"forbidden","message":"Only the security desk can approve claims."}}
```

## Captured HTTPS request

Screenshot: `screenshots/project/25-https-network-capture.png`

The claim form on item LF-0005 was submitted over HTTPS and the request was captured:

- **Method:** `POST`, because it creates a new claim record.
- **Path:** `https://localhost:8443/api/claims`. The scheme is HTTPS, so the body and the session cookie are encrypted with TLS. The host is `localhost:8443`, and `/api/claims` is rewritten to `public/api/index.php`, which routes it to `ClaimRepository::create()`.
- **Request headers:** `Content-Type: application/json` (the body is JSON), `X-CSRF-Token` (checked with `hash_equals` before anything runs), `Origin`/`Sec-Fetch-Site: same-origin`, and the session cookie that identifies the signed-in user.
- **Status:** `201 Created`, with `Location: /api/claims/6` pointing to the new record. The JSON response shows the claim as `pending` and the item moved to `under_review`.
- **Security headers on the response:** `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Cache-Control: no-store`.
