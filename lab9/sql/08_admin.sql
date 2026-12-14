USE moja_strona_lab9;

CREATE TABLE IF NOT EXISTS admin_accounts (
  id               INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  login            VARCHAR(100)     NOT NULL,
  email            VARCHAR(254)     NOT NULL,
  password_hash    VARCHAR(255)     NOT NULL,
  reset_token_hash CHAR(64)         NULL,
  reset_expires_at DATETIME         NULL,
  session_version  INT UNSIGNED     NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY login_key (login),
  UNIQUE KEY email_key (email),
  UNIQUE KEY reset_token_key (reset_token_hash)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- do wykonania jako root:
CREATE USER IF NOT EXISTS 'autho_ms'@'localhost' IDENTIFIED BY 'ZMIEN_HASLO_AUTH';
GRANT SELECT, UPDATE ON moja_strona_lab9.admin_accounts TO 'autho_ms'@'localhost';
FLUSH PRIVILEGES;

INSERT INTO admin_accounts (login, email, password_hash)
VALUES ('admin', 'admin@cheap.test', '$2y$12$YurjpuDN8KNYR0cdV47.TujVXFIjQPHsiPUn3N8hmCDehRrlqnxWy');
