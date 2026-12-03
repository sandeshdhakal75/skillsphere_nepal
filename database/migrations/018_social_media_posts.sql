USE skillsphere;

CREATE TABLE IF NOT EXISTS social_media_posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    platform ENUM('facebook', 'youtube', 'tiktok') NOT NULL,
    title VARCHAR(200) NOT NULL DEFAULT '',
    caption VARCHAR(500) NOT NULL DEFAULT '',
    video_url VARCHAR(500) NOT NULL DEFAULT '',
    thumbnail_path VARCHAR(500) NOT NULL DEFAULT '',
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_active_order (is_active, sort_order),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
