USE skillsphere;

CREATE TABLE IF NOT EXISTS mentors (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 slug VARCHAR(180) NOT NULL UNIQUE,
 name_en VARCHAR(150) NOT NULL,
 name_ne VARCHAR(150) NOT NULL,
 title_en VARCHAR(160) NOT NULL,
 title_ne VARCHAR(160) NOT NULL,
 bio_en LONGTEXT NOT NULL,
 bio_ne LONGTEXT NOT NULL,
 specialties_en TEXT NULL,
 specialties_ne TEXT NULL,
 qualifications_en TEXT NULL,
 qualifications_ne TEXT NULL,
 profile_image_path VARCHAR(255) NULL,
 sort_order INT NOT NULL DEFAULT 0,
 status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
 created_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_mentors_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_mentors_public_order(status,sort_order,name_en,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO navigation_destinations(name_en,name_ne,target)
VALUES('Tutors & mentors','शिक्षक तथा मेन्टर','mentors.php');

INSERT IGNORE INTO navigation_items(item_key,label_en,label_ne,target,target_type,audience,sort_order,is_primary,is_active)
VALUES('mentors','Tutors & mentors','शिक्षक तथा मेन्टर','mentors.php','link','all',25,0,1);
