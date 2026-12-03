USE skillsphere;

CREATE TABLE IF NOT EXISTS article_images (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 article_id BIGINT UNSIGNED NOT NULL,
 image_path VARCHAR(255) NOT NULL,
 sort_order INT UNSIGNED NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_article_images_article FOREIGN KEY(article_id) REFERENCES articles(id) ON DELETE CASCADE,
 INDEX idx_article_images_article(article_id,sort_order,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
