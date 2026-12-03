USE skillsphere;

CREATE TABLE IF NOT EXISTS navigation_destinations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name_en VARCHAR(100) NOT NULL,
 name_ne VARCHAR(100) NOT NULL,
 target VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
 created_by BIGINT UNSIGNED NULL,
 updated_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_navigation_destinations_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_navigation_destinations_updater FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL,
 UNIQUE KEY uq_navigation_destinations_target(target),
 INDEX idx_navigation_destinations_name(name_en,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO navigation_destinations(name_en,name_ne,target) VALUES
('Home page','गृहपृष्ठ','index.php'),
('Course catalogue','पाठ्यक्रम सूची','courses.php'),
('Institutions','संस्थाहरू','for-institutions.php'),
('Ask AI','एआईलाई सोध्नुहोस्','ai-tutor.php'),
('Learner dashboard','सिकाइ ड्यासबोर्ड','dashboard.php'),
('Sign in','लगइन','login.php'),
('Create account','खाता खोल्नुहोस्','register.php'),
('Password recovery','पासवर्ड पुनःप्राप्ति','forgot-password.php');

INSERT IGNORE INTO navigation_destinations(name_en,name_ne,target)
SELECT target,target,target FROM navigation_items
WHERE target_type='link' AND target NOT LIKE 'course.php?slug=%';
