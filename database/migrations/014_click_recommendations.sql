USE skillsphere;

CREATE TABLE IF NOT EXISTS content_click_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 visitor_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 user_id BIGINT UNSIGNED NULL,
 content_type ENUM('course','learning_area','article','mentor') NOT NULL,
 content_id BIGINT UNSIGNED NOT NULL,
 clicked_on DATE NOT NULL,
 click_count SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 UNIQUE KEY uq_content_click_day(visitor_key,content_type,content_id,clicked_on),
 INDEX idx_content_click_recent(content_type,clicked_on,content_id),
 INDEX idx_content_click_user(user_id,clicked_on),
 CONSTRAINT fk_content_click_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS site_improvement_suggestions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 created_by BIGINT UNSIGNED NULL,
 suggestions_json JSON NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_site_suggestions_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_site_suggestions_created(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
