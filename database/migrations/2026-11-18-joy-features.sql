-- Joy features: laughs counter and mood check (home page).
-- Run once on the live database (phpMyAdmin > SQL) before uploading the new code.

CREATE TABLE IF NOT EXISTS laugh_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(20) NOT NULL,                 -- 'hold' (Hold to Laugh) or 'streak' (daily check-in)
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mood_checks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mood_before TINYINT UNSIGNED NOT NULL,     -- 1 (low) to 5 (great)
  mood_after TINYINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
