USE skillsphere;

CREATE TABLE IF NOT EXISTS articles (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 slug VARCHAR(191) NOT NULL,
 title_en VARCHAR(160) NOT NULL,
 title_ne VARCHAR(160) NOT NULL,
 excerpt_en VARCHAR(500) NOT NULL,
 excerpt_ne VARCHAR(500) NOT NULL,
 body_en MEDIUMTEXT NOT NULL,
 body_ne MEDIUMTEXT NOT NULL,
 author_name VARCHAR(120) NOT NULL DEFAULT '',
 author_id BIGINT UNSIGNED NULL,
 status ENUM('pending','draft','published','rejected') NOT NULL DEFAULT 'pending',
 feature_page ENUM('home','courses','institutions','ask_ai') NULL,
 reviewed_by BIGINT UNSIGNED NULL,
 published_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_articles_author FOREIGN KEY(author_id) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_articles_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
 UNIQUE KEY uq_articles_slug(slug),
 INDEX idx_articles_status_published(status,published_at,id),
 INDEX idx_articles_featured(feature_page,status,published_at,id),
 INDEX idx_articles_author(author_id,status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO navigation_destinations(name_en,name_ne,target) VALUES
('Articles archive',CONVERT(0xE0A4B2E0A587E0A49620E0A4B8E0A482E0A497E0A58DE0A4B0E0A4B9 USING utf8mb4),'articles.php');

INSERT IGNORE INTO navigation_items(item_key,placement,label_en,label_ne,target,target_type,audience,sort_order,is_primary,is_active)
VALUES
('articles','header','Articles',CONVERT(0xE0A4B2E0A587E0A496E0A4B9E0A4B0E0A582 USING utf8mb4),'articles.php','link','all',35,0,1);
