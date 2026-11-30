-- SIPAW 033: sign in to the iPhone app with Apple, and Google sign-in handed to the app by a one-time code.
ALTER TABLE owners ADD COLUMN apple_sub VARCHAR(64) NULL DEFAULT NULL;
ALTER TABLE owners ADD UNIQUE KEY uq_owners_apple_sub (apple_sub);
CREATE TABLE IF NOT EXISTS app_login_codes (
  code_hash CHAR(64) NOT NULL,
  owner_id INT UNSIGNED NOT NULL,
  expires_at DATETIME NOT NULL,
  PRIMARY KEY (code_hash),
  KEY idx_app_login_owner (owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
