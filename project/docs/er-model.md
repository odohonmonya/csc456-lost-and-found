# ER model

Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026

Seven related tables (schema: `database/schema.sql`).

![ER diagram](er-diagram.png)

```mermaid
erDiagram
  USERS ||--o{ ITEMS : "reports"
  USERS ||--o{ CLAIMS : "files"
  USERS ||--o{ CLAIMS : "decides"
  USERS ||--o{ STATUS_HISTORY : "changes"
  CATEGORIES ||--o{ ITEMS : "classifies"
  CAMPUS_ZONES ||--|{ LOCATIONS : "contains"
  LOCATIONS ||--o{ ITEMS : "lost or found at"
  ITEMS ||--o{ CLAIMS : "receives"
  ITEMS |o--o| CLAIMS : "resolved by"
  ITEMS ||--o{ STATUS_HISTORY : "has"
  CLAIMS ||--o{ STATUS_HISTORY : "has"

  USERS {
    int id PK
    varchar full_name
    varchar email UK
    varchar phone "private"
    varchar password_hash
    enum role "member | admin"
  }
  CATEGORIES {
    smallint id PK
    varchar name UK
    varchar slug UK
  }
  CAMPUS_ZONES {
    smallint id PK
    varchar name UK
    varchar slug UK
  }
  LOCATIONS {
    smallint id PK
    smallint zone_id FK
    varchar name
    varchar slug UK
  }
  ITEMS {
    int id PK
    int reporter_id FK
    enum report_type "lost | found"
    varchar title
    varchar public_description
    varchar private_details "reporter + admin only"
    smallint category_id FK
    smallint location_id FK
    date event_date
    enum status "open | under_review | resolved | withdrawn"
    int resolved_claim_id FK
    datetime resolved_at
  }
  CLAIMS {
    int id PK
    int item_id FK
    int claimant_id FK
    text ownership_evidence "claimant + admin only"
    enum status "pending | approved | rejected | withdrawn"
    int decided_by FK
    varchar decision_note
    datetime decided_at
    varchar pending_key UK "generated"
  }
  STATUS_HISTORY {
    bigint id PK
    int item_id FK
    int claim_id FK
    enum entity "item | claim"
    varchar from_status
    varchar to_status
    int changed_by FK
    varchar note
    timestamp changed_at
  }
```

## Design decisions

- **Campus zones are a table, not a column on locations.** Zone search and SPARQL Query 2 need zones as things in their own right.
- **Reporter and claimant are record-level roles.** One person can lose a phone and find a wallet in the same week, so `users.role` only separates members from admins; who reported or claimed what comes from `items.reporter_id` and `claims.claimant_id`.
- **Public and private text are separate columns** (`public_description` vs `private_details`), so privacy is decided per column, not by filtering strings.
- **One pending claim per person per item** is enforced in the database: `pending_key` is a generated column that is only non-NULL while a claim is pending, with a UNIQUE index on it.
- **CHECK constraints** keep states consistent: a resolved item must have `resolved_at`; an approved or rejected claim must record who decided and when; evidence must be at least 20 characters.
- **status_history** is append-only and powers the item timeline and resolved-item history.
- Foreign keys mostly use `RESTRICT`, so records with claims or history are never silently deleted. (MySQL also forbids `CASCADE` on columns used by a generated column or CHECK.)

## Example join (directory search)

```sql
SELECT i.id, i.title, c.name AS category, l.name AS location, z.name AS zone, i.status
  FROM items i
  JOIN categories   c ON c.id = i.category_id
  JOIN locations    l ON l.id = i.location_id
  JOIN campus_zones z ON z.id = l.zone_id
 WHERE i.status IN ('open','under_review') AND z.slug = ? AND c.slug = ?
 ORDER BY i.event_date DESC;
```
