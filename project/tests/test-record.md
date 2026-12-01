# Test record

Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026

Run on 1 December 2026 against a fresh copy of the seed data (`php tests/run_api_tests.php`, full output in `tests/test-results.txt`), plus the browser screenshots in `screenshots/project/` and the SPARQL run.
Demo password for every seeded account: `Demo@2026!`

Accounts: admin `demo.admin@aun.edu.ng`, reporter `demo.amina@aun.edu.ng`, claimants `demo.tunde@aun.edu.ng` and `demo.grace@aun.edu.ng`.

## Functional tests

| ID | Area | Setup | Input | Expected | Observed | Result |
|---|---|---|---|---|---|---|
| F1a | Registration | Signed out | Register with `someone@gmail.com` | Form re-shown with "Use your @aun.edu.ng email address" | HTTP 200, error shown | PASS |
| F1b | Registration | Signed out | Register with a new `@aun.edu.ng` email, valid password | 302 redirect, signed in | HTTP 302 redirect | PASS |
| F2a | Sign-in | Signed out | Tunde, wrong password | Form re-shown, generic error, no session | HTTP 200, stays on sign-in form | PASS |
| F2b | Sign-in | Signed out | Tunde, `Demo@2026!` | 302 redirect, session cookie set | HTTP 302 | PASS |
| F3 | Directory search | Seed data | `GET /api/items?q=charger` (and typing in the search box) | 200, "Black laptop charger" listed, results update without reload | HTTP 200, 1 result(s) | PASS |
| F4 | Category + zone filter | Seed data | `type=found&zone=academic-core&category=electronics` | 200, every result in that zone and category | HTTP 200, 1 result(s), all in zone/category | PASS |
| F5a | Create validation | Amina signed in | Report with 1-letter title, future date, bad category | 422 with field errors for title, description, date, category | HTTP 422, fields: title, public_description, event_date | PASS |
| F5b | Create report | Amina signed in | Valid found-item report | 201, reference `LF-00xx`, appears in directory | HTTP 201, LF-0013 | PASS |
| F5c | Update report | Amina signed in, own open report | Edit title on report.php | Saved, flash "Report updated." | 302 redirect to item page, "Report updated." shown, new title saved | PASS |
| F6 | Primary workflow: claim | Tunde signed in | Claim item 1 with 20+ char evidence | 201, item status becomes "Claim under review" | HTTP 201, claim #6, item under_review | PASS |
| F7 | Duplicate claim | After F6 | Tunde claims item 1 again | 409 duplicate_claim | HTTP 409 duplicate_claim | PASS |
| F8 | Claim validation | Tunde signed in | Evidence "too short" | 422, field error shown under the textarea | HTTP 422, {"ownership_evidence":"Describe something only the owner would know, in at least 20 characters."} | PASS |
| F9 | My claims | After F6 | `GET /api/claims?mine=1` | Only Tunde's claims listed | HTTP 200, ids 6,1,2 | PASS |
| F10a | Approve validation | Admin, Grace also claimed item 1 | Approve without ticking "evidence matches" | 422, nothing changes | HTTP 422 | PASS |
| F10b | Protected transaction | Same | Approve with tick and note | 200, claim approved, item resolved | HTTP 200, claim approved, item resolved | PASS |
| F10c | Competing claims | After F10b | Read Grace's claim | Status rejected automatically | claim #7 rejected | PASS |
| F11 | Status transition | After F10b | Reject the approved claim | 409 invalid_transition | HTTP 409 | PASS |
| F12 | Persistence after refresh | After F10b | New session / refresh item 1 page | Still "Returned"; history shows each step | status resolved | PASS |
| F13 | Resolved-item history | After F10b | Open Returned page | Item 1 listed with returned date | 3 resolved item(s) | PASS |
| F14 | SOAP/XML parsing | Seed data | `GetPublicItemStatus(3)` on service-demo page | XML parsed into table; status resolved; no private details | HTTP 200, <status>resolved</status>, no private details | PASS |
| F15 | SOAP access rule | Seed data | `GetPublicItemStatus(12)` (withdrawn) | Fault `Client.NotFound`, shown as an error | HTTP 500, Fault Client.NotFound | PASS |
| F16 | SPARQL Query 1 | `python semantic/run_sparql.py` | Category electronics | LF-0010, LF-0001 (LF-0003 excluded as resolved) | 2 rows: LF-0010, LF-0001 (resolved LF-0003 excluded) | PASS |
| F17 | SPARQL Query 2 | Same | Zone academic-core | LF-0005, LF-0001, LF-0006 | 3 rows: LF-0005, LF-0001, LF-0006 | PASS |

## Security and privacy checks

| ID | Check | Input | Expected | Observed | Result |
|---|---|---|---|---|---|
| S1 | Unauthenticated access | `POST /api/claims` with no session | 401 unauthenticated | HTTP 401 | PASS |
| S1b | Unauthenticated page access | Open `/admin.php` signed out | 302 to sign-in | HTTP 302 | PASS |
| S2 | Wrong role | Grace (member) `PATCH /api/claims/5 {"action":"approve"}` | 403 forbidden | HTTP 403 | PASS |
| S2b | Wrong role | Tunde `GET /api/claims?status=pending` | 403 forbidden | HTTP 403 | PASS |
| S3 | Another user's record | Tunde `GET /api/claims/5` (Grace's) | 404, evidence not in body | HTTP 404 | PASS |
| S3b | Another user's record | Tunde withdraws Grace's claim | 403 | HTTP 403 | PASS |
| S3c | Another user's record | Tunde withdraws Amina's report 7 | 403 | HTTP 403 | PASS |
| S4 | SQL injection | Search `' OR 1=1 -- ` | 200 with 0 results; no SQL error | HTTP 200, total 0 | PASS |
| S4b | SQL injection | `category=1 OR 1=1` | 0 results | total 0 | PASS |
| S5 | Script input | Report titled `<script>alert(1)</script>` | Stored as text; page shows `&lt;script&gt;`; no alert | item #14 rendered as &lt;script&gt; | PASS |
| S6a | Missing CSRF | POST without `X-CSRF-Token` | 403 csrf_invalid | HTTP 403 | PASS |
| S6b | Invalid CSRF | POST with a wrong token | 403 csrf_invalid | HTTP 403 | PASS |

## Mandatory edge case: evidence stays private

| ID | Check | Expected | Observed | Result |
|---|---|---|---|---|
| E1 | Public `GET /api/items/2` | No `privateDetails`, no `reporter` | keys: id,reference,type,title,description,category,location,zone,eventDate,status,statusLabel,reportedAt,resolvedAt,claimable | PASS |
| E2 | Claimant `GET /api/items/2` | Still no `privateDetails` (cannot copy the answer) | privateDetails absent | PASS |
| E3 | Search for `0451` (only in private evidence) | 0 results | total 0 | PASS |
| E4 | Reporter tries to close own item | 403; only admins close items | HTTP 403 | PASS |
| E5 | Admin queue | Evidence shown beside private details | HTTP 200, 2 pending | PASS |

## Controls in place (for the report)

Password hashing (`password_hash`, bcrypt, rehash on login); PDO prepared statements with emulation off; `htmlspecialchars` on all output and `textContent` in JavaScript; sessions with `HttpOnly`, `Secure` (on HTTPS), `SameSite=Lax`, strict mode, ID regeneration on sign-in and a 30-minute idle timeout; CSRF tokens compared with `hash_equals`; HTTPS redirect and HSTS when `force_https` is on; Content-Security-Policy, `X-Frame-Options`, `nosniff`; server-side authorisation on every route; least-privilege MySQL account `lf_app`.
