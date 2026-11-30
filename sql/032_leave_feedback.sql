-- SIPAW 032: why people delete their account (no owner id kept: the account is gone).
CREATE TABLE IF NOT EXISTS leave_feedback (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reasons VARCHAR(255) NOT NULL DEFAULT '',
  note VARCHAR(600) NULL DEFAULT NULL,
  plan VARCHAR(20) NULL DEFAULT NULL,
  days_used INT UNSIGNED NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_leave_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
