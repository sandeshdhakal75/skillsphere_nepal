USE skillsphere;

INSERT IGNORE INTO site_settings (setting_key, setting_value, updated_by)
VALUES ('background_images_enabled', '1', 1)
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
