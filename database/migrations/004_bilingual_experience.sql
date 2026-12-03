USE skillsphere;

ALTER TABLE categories
 ADD COLUMN name_ne VARCHAR(100) NULL AFTER name,
 ADD COLUMN description_ne TEXT NULL AFTER description;

UPDATE categories SET name_ne='कृत्रिम बुद्धिमत्ता', description_ne='कृत्रिम बुद्धिमत्ताको आधारभूत ज्ञान, जेनेरेटिभ एआई र दैनिक काममा उपयोगी एआई उपकरणहरूको परिचय।' WHERE slug='artificial-intelligence';
UPDATE categories SET name_ne='सूचना प्रविधि', description_ne='प्रोग्रामिङ, नेटवर्किङ र डिजिटल सीपहरूको आधारभूत ज्ञान।' WHERE slug='information-technology';
UPDATE categories SET name_ne='मनोविज्ञान र सुस्वास्थ्य', description_ne='व्यक्तिगत विकास, आत्म-जागरूकता र सुस्वास्थ्यसम्बन्धी सिकाइ।' WHERE slug='psychology-wellbeing';
UPDATE categories SET name_ne='कानुनी सचेतना', description_ne='डिजिटल अधिकार, साइबर सुरक्षा र दैनिक जीवनका कानुनी विषयहरू।' WHERE slug='legal-awareness';

ALTER TABLE courses
 ADD COLUMN title_ne VARCHAR(200) NULL AFTER title,
 ADD COLUMN description_ne TEXT NULL AFTER description,
 ADD COLUMN learning_outcomes_ne TEXT NULL AFTER learning_outcomes;

ALTER TABLE course_modules
 ADD COLUMN title_ne VARCHAR(200) NULL AFTER title;

ALTER TABLE lessons
 ADD COLUMN title_ne VARCHAR(200) NULL AFTER title,
 ADD COLUMN content_ne LONGTEXT NULL AFTER content;

CREATE TABLE IF NOT EXISTS site_content_translations (
 content_key VARCHAR(160) NOT NULL,
 language_code ENUM('en','ne') NOT NULL,
 content_value LONGTEXT NOT NULL,
 updated_by BIGINT UNSIGNED NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(content_key,language_code),
 CONSTRAINT fk_site_content_translations_user FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO site_content_translations(content_key,language_code,content_value,updated_by)
SELECT CONCAT('homepage.',SUBSTRING(setting_key,LENGTH('homepage_')+1)),'en',setting_value,updated_by
FROM site_settings
WHERE setting_key LIKE 'homepage_%' AND setting_key<>'homepage_hero_image';

INSERT IGNORE INTO site_content_translations(content_key,language_code,content_value,updated_by)
SELECT CONCAT('pages.',SUBSTRING(setting_key,LENGTH('page_')+1)),'en',setting_value,updated_by
FROM site_settings
WHERE setting_key LIKE 'page_%';

CREATE TABLE IF NOT EXISTS homepage_images (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 image_path VARCHAR(255) NOT NULL,
 alt_en VARCHAR(180) NOT NULL,
 alt_ne VARCHAR(180) NOT NULL,
 caption_en VARCHAR(255) NOT NULL,
 caption_ne VARCHAR(255) NOT NULL,
 sort_order INT NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_homepage_images_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_homepage_images_active_order(is_active,sort_order,id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS navigation_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 item_key VARCHAR(80) NOT NULL UNIQUE,
 label_en VARCHAR(100) NOT NULL,
 label_ne VARCHAR(100) NOT NULL,
 target VARCHAR(255) NOT NULL,
 target_type ENUM('link','logout') NOT NULL DEFAULT 'link',
 audience ENUM('all','guest','authenticated') NOT NULL DEFAULT 'all',
 sort_order INT NOT NULL DEFAULT 0,
 is_primary TINYINT(1) NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NULL,
 updated_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_navigation_items_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_navigation_items_updater FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_navigation_audience_order(is_active,audience,sort_order,id)
) ENGINE=InnoDB;

INSERT IGNORE INTO navigation_items(item_key,label_en,label_ne,target,target_type,audience,sort_order,is_primary,is_active) VALUES
('courses','Explore courses','पाठ्यक्रमहरू','courses.php','link','all',10,0,1),
('institutions','For institutions','संस्थाहरूका लागि','for-institutions.php','link','all',20,0,1),
('ai_tutor','AI Tutor','एआई अध्ययन सहायक','ai-tutor.php','link','all',30,0,1),
('dashboard','Dashboard','ड्यासबोर्ड','dashboard.php','link','authenticated',40,0,1),
('logout','Logout','बाहिरिनुहोस्','logout.php','logout','authenticated',50,1,1),
('login','Login','लगइन','login.php','link','guest',60,0,1),
('register','Get started','सुरु गर्नुहोस्','register.php','link','guest',70,1,1);
