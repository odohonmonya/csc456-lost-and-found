-- Author: Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026, American University of Nigeria
-- AUN Campus Lost & Found Portal — MySQL schema
-- Target: MySQL 8.0.16+ or MariaDB 10.5+ (CHECK constraints are enforced)
-- Run:  mysql -u root -p < database/schema.sql

DROP DATABASE IF EXISTS aun_lost_found;
CREATE DATABASE aun_lost_found CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aun_lost_found;

-- 1. People who use the portal. "Reporter" and "claimant" are record-level roles
--    (who filed the item / who filed the claim); "admin" is an account role.
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100)  NOT NULL,
  email         VARCHAR(190)  NOT NULL,
  phone         VARCHAR(20)   NULL,              -- private: never shown publicly
  password_hash VARCHAR(255)  NOT NULL,
  role          ENUM('member','admin') NOT NULL DEFAULT 'member',
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_users_email UNIQUE (email),
  CONSTRAINT ck_users_name  CHECK (CHAR_LENGTH(full_name) >= 2)
) ENGINE=InnoDB /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

-- 2. Item categories (Electronics, Keys, ...)
CREATE TABLE categories (
  id    SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name  VARCHAR(60) NOT NULL,
  slug  VARCHAR(60) NOT NULL,
  CONSTRAINT uq_categories_name UNIQUE (name),
  CONSTRAINT uq_categories_slug UNIQUE (slug)
) ENGINE=InnoDB;

-- 3. Campus zones group locations (used by SPARQL Query 2 and zone search)
CREATE TABLE campus_zones (
  id          SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(80)  NOT NULL,
  slug        VARCHAR(80)  NOT NULL,
  description VARCHAR(255) NULL,
  CONSTRAINT uq_zones_name UNIQUE (name),
  CONSTRAINT uq_zones_slug UNIQUE (slug)
) ENGINE=InnoDB;

-- 4. Specific places on campus
CREATE TABLE locations (
  id       SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  zone_id  SMALLINT UNSIGNED NOT NULL,
  name     VARCHAR(100) NOT NULL,
  slug     VARCHAR(100) NOT NULL,
  CONSTRAINT uq_locations_slug UNIQUE (slug),
  CONSTRAINT uq_locations_zone_name UNIQUE (zone_id, name),
  CONSTRAINT fk_locations_zone FOREIGN KEY (zone_id) REFERENCES campus_zones(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. Lost or found reports
CREATE TABLE items (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reporter_id        INT UNSIGNED NOT NULL,
  report_type        ENUM('lost','found') NOT NULL,
  title              VARCHAR(120) NOT NULL,
  public_description VARCHAR(600) NOT NULL,      -- safe to show to anyone
  private_details    VARCHAR(600) NULL,          -- serial numbers, contents, marks: reporter + admin only
  category_id        SMALLINT UNSIGNED NOT NULL,
  location_id        SMALLINT UNSIGNED NOT NULL,
  event_date         DATE NOT NULL,              -- date lost / date found
  status             ENUM('open','under_review','resolved','withdrawn') NOT NULL DEFAULT 'open',
  resolved_claim_id  INT UNSIGNED NULL,
  resolved_at        DATETIME NULL,
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT ck_items_title CHECK (CHAR_LENGTH(title) >= 3),
  CONSTRAINT ck_items_desc  CHECK (CHAR_LENGTH(public_description) >= 10),
  CONSTRAINT ck_items_resolved CHECK (
    (status = 'resolved' AND resolved_at IS NOT NULL) OR (status <> 'resolved' AND resolved_at IS NULL)
  ),
  CONSTRAINT fk_items_reporter FOREIGN KEY (reporter_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_items_category FOREIGN KEY (category_id) REFERENCES categories(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_items_location FOREIGN KEY (location_id) REFERENCES locations(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX ix_items_status_type (status, report_type),
  INDEX ix_items_category (category_id),
  INDEX ix_items_location (location_id)
) ENGINE=InnoDB /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

-- 6. Ownership claims on found items (moderated by admins)
CREATE TABLE claims (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id            INT UNSIGNED NOT NULL,
  claimant_id        INT UNSIGNED NOT NULL,
  ownership_evidence TEXT NOT NULL,              -- private: claimant + admin only
  status             ENUM('pending','approved','rejected','withdrawn') NOT NULL DEFAULT 'pending',
  decided_by         INT UNSIGNED NULL,
  decision_note      VARCHAR(300) NULL,
  decided_at         DATETIME NULL,
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- one pending claim per person per item (NULL keys are ignored by UNIQUE)
  pending_key        VARCHAR(40) GENERATED ALWAYS AS
                       (IF(status = 'pending', CONCAT(item_id, ':', claimant_id), NULL)) STORED,
  CONSTRAINT uq_claims_pending UNIQUE (pending_key),
  CONSTRAINT ck_claims_evidence CHECK (CHAR_LENGTH(ownership_evidence) >= 20),
  CONSTRAINT ck_claims_decision CHECK (
    (status IN ('approved','rejected') AND decided_by IS NOT NULL AND decided_at IS NOT NULL)
    OR status IN ('pending','withdrawn')
  ),
  -- RESTRICT (not CASCADE) because these columns feed the generated pending_key;
  -- the app only hard-deletes items that have no claims.
  CONSTRAINT fk_claims_item FOREIGN KEY (item_id) REFERENCES items(id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_claims_claimant FOREIGN KEY (claimant_id) REFERENCES users(id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_claims_decider FOREIGN KEY (decided_by) REFERENCES users(id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  INDEX ix_claims_status (status),
  INDEX ix_claims_claimant (claimant_id)
) ENGINE=InnoDB /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

-- items.resolved_claim_id -> claims.id (added after claims exists: circular reference)
ALTER TABLE items
  ADD CONSTRAINT fk_items_resolved_claim FOREIGN KEY (resolved_claim_id) REFERENCES claims(id)
    ON UPDATE CASCADE ON DELETE SET NULL;

-- 7. Audit trail for every item / claim status change (powers resolved-item history)
CREATE TABLE status_history (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id     INT UNSIGNED NOT NULL,
  claim_id    INT UNSIGNED NULL,
  entity      ENUM('item','claim') NOT NULL,
  from_status VARCHAR(20) NULL,
  to_status   VARCHAR(20) NOT NULL,
  changed_by  INT UNSIGNED NULL,
  note        VARCHAR(300) NULL,
  changed_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_history_item  FOREIGN KEY (item_id)  REFERENCES items(id)  ON DELETE CASCADE,
  CONSTRAINT fk_history_claim FOREIGN KEY (claim_id) REFERENCES claims(id) ON DELETE CASCADE,
  CONSTRAINT fk_history_user  FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX ix_history_item (item_id, changed_at)
) ENGINE=InnoDB;

-- 8. PHP sessions stored in the database (used on serverless hosting such as Vercel,
--    where each request can run on a different machine)
CREATE TABLE sessions (
  id            VARCHAR(128) PRIMARY KEY,
  data          MEDIUMBLOB NOT NULL,
  last_activity INT UNSIGNED NOT NULL,
  INDEX ix_sessions_activity (last_activity)
) ENGINE=InnoDB;

-- Least-privilege application account (change the password before deploying)
CREATE USER IF NOT EXISTS 'lf_app'@'localhost' IDENTIFIED BY 'change-me';
GRANT SELECT, INSERT, UPDATE, DELETE ON aun_lost_found.* TO 'lf_app'@'localhost';
FLUSH PRIVILEGES;
