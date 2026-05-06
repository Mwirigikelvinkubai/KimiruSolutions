-- Kimiru Solutions schema. Idempotent: safe to re-run.
-- The installer (install.php) reads this file and executes each statement.

CREATE TABLE IF NOT EXISTS users (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email           VARCHAR(190) NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,
  full_name       VARCHAR(150) NOT NULL,
  role            ENUM('admin','team') NOT NULL DEFAULT 'team',
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clients (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name            VARCHAR(150) NOT NULL,
  contact_email   VARCHAR(190) NULL,
  contact_phone   VARCHAR(50) NULL,
  notes           TEXT NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY clients_active_idx (is_active, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name            VARCHAR(150) NOT NULL,
  description     VARCHAR(500) NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY services_active_idx (is_active, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_fields (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  service_id      INT UNSIGNED NOT NULL,
  field_key       VARCHAR(64) NOT NULL,
  label           VARCHAR(150) NOT NULL,
  field_type      ENUM('text','textarea','number','select','date') NOT NULL DEFAULT 'text',
  options         VARCHAR(500) NULL,
  is_required     TINYINT(1) NOT NULL DEFAULT 0,
  display_order   INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY service_fields_unique (service_id, field_key),
  KEY service_fields_order (service_id, display_order),
  CONSTRAINT service_fields_service_fk FOREIGN KEY (service_id)
    REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS work_logs (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id       INT UNSIGNED NOT NULL,
  service_id      INT UNSIGNED NOT NULL,
  user_id         INT UNSIGNED NOT NULL,
  logged_at       DATETIME NOT NULL,
  notes           TEXT NULL,
  field_values    TEXT NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY work_logs_client_idx (client_id, logged_at),
  KEY work_logs_user_idx   (user_id, logged_at),
  KEY work_logs_logged_idx (logged_at),
  CONSTRAINT work_logs_client_fk  FOREIGN KEY (client_id)  REFERENCES clients(id)  ON DELETE RESTRICT,
  CONSTRAINT work_logs_service_fk FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT,
  CONSTRAINT work_logs_user_fk    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
