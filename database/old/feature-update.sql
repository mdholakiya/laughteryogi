-- Run once in phpMyAdmin on the website database.
ALTER TABLE courses ADD COLUMN IF NOT EXISTS video_url VARCHAR(500) NULL AFTER description;
CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
INSERT INTO site_settings(setting_key,setting_value) VALUES
('event_date','10'),('event_month','August · Sun'),('event_title','Free Online Laughter Yoga Workshop'),('event_details','8:00 AM IST · Live on Zoom · Beginner-friendly')
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);
