USE skillsphere;

-- ============================================================
# SkillSphere Nepal — Complete Demo Content Setup
# Run this entire file in phpMyAdmin → SQL tab
# Creates missing columns, adds demo content to all tables
# ============================================================

-- --- Ensure audience column exists on all content tables ---
SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='skillsphere' AND table_name='categories' AND column_name='audience');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE categories ADD COLUMN audience ENUM(''all'',''authenticated'',''guest'') NOT NULL DEFAULT ''all'' AFTER is_active', 'SELECT ''categories.audience exists'' AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='skillsphere' AND table_name='courses' AND column_name='audience');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE courses ADD COLUMN audience ENUM(''all'',''authenticated'',''guest'') NOT NULL DEFAULT ''all'' AFTER status', 'SELECT ''courses.audience exists'' AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='skillsphere' AND table_name='mentors' AND column_name='audience');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE mentors ADD COLUMN audience ENUM(''all'',''authenticated'',''guest'') NOT NULL DEFAULT ''all'' AFTER status', 'SELECT ''mentors.audience exists'' AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='skillsphere' AND table_name='articles' AND column_name='audience');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE articles ADD COLUMN audience ENUM(''all'',''authenticated'',''guest'') NOT NULL DEFAULT ''all'' AFTER status', 'SELECT ''articles.audience exists'' AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='skillsphere' AND table_name='background_images' AND column_name='audience');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE background_images ADD COLUMN audience ENUM(''all'',''authenticated'',''guest'') NOT NULL DEFAULT ''all'' AFTER is_active', 'SELECT ''background_images.audience exists'' AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='skillsphere' AND table_name='social_media_posts' AND column_name='audience');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE social_media_posts ADD COLUMN audience ENUM(''all'',''authenticated'',''guest'') NOT NULL DEFAULT ''all'' AFTER is_active', 'SELECT ''social_media_posts.audience exists'' AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='skillsphere' AND table_name='homepage_images' AND column_name='audience');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE homepage_images ADD COLUMN audience ENUM(''all'',''authenticated'',''guest'') NOT NULL DEFAULT ''all'' AFTER is_active', 'SELECT ''homepage_images.audience exists'' AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- --- Enable background images on website ---
INSERT IGNORE INTO site_settings (setting_key, setting_value, updated_by)
VALUES ('background_images_enabled', '1', 1)
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- --- Categories ---
INSERT IGNORE INTO categories (name, name_ne, slug, description, description_ne, short_label, sort_order, is_active, audience)
SELECT 'Information Technology', 'सूचना प्रविधि', 'information-technology', 'Learn computer skills, coding, and digital tools.', 'कम्प्युटर सीप, कोडिङ र डिजिटल उपकरण सिक्नुहोस्।', 'IT', 10, 1, 'all', 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug='information-technology');

INSERT IGNORE INTO categories (name, name_ne, slug, description, description_ne, short_label, sort_order, is_active, audience)
SELECT 'Health & Wellbeing', 'स्वास्थ्य र सुस्वास्थ्य', 'health-wellbeing', 'Practical health skills for everyday life.', 'दैनिक जीवनको लागि व्यावहारिक स्वास्थ्य सीप।', 'Health', 20, 1, 'all', 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug='health-wellbeing');

INSERT IGNORE INTO categories (name, name_ne, slug, description, description_ne, short_label, sort_order, is_active, audience)
SELECT 'Legal Awareness', 'कानुनी सचेतना', 'legal-awareness', 'Know your legal rights and duties in Nepal.', 'नेपालमा आफ्ना कानुनी अधिकार र कर्तव्य थाहा पाउनुहोस्।', 'Legal', 30, 1, 'all', 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug='legal-awareness');

-- --- Courses ---
INSERT IGNORE INTO courses (category_id, title, title_ne, slug, description, description_ne, thumbnail_path, price, level, status, audience, created_by, created_at)
SELECT c.id, 'Basic Computer Skills', 'आधारभूत कम्प्युटर सीप', 'basic-computer-skills', 'Learn typing, internet, email, and office software.', 'टाइपिङ, इन्टरनेट, इमेल र आफिस सफ्टवेयर सिक्नुहोस्।', 'uploads/courses/demo-basic-computer.jpg', 0, 'beginner', 'published', 'all', 1, NOW()
FROM categories c WHERE c.slug='information-technology'
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE slug='basic-computer-skills');

INSERT IGNORE INTO courses (category_id, title, title_ne, slug, description, description_ne, thumbnail_path, price, level, status, audience, created_by, created_at)
SELECT c.id, 'First Aid Basics', 'प्राथमिक उपचार', 'first-aid-basics', 'Essential first aid skills for emergencies.', 'आपत्कालीन अवस्थामा जरुरी प्राथमिक उपचार सीप।', 'uploads/courses/demo-first-aid.jpg', 0, 'beginner', 'published', 'all', 1, NOW()
FROM categories c WHERE c.slug='health-wellbeing'
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE slug='first-aid-basics');

INSERT IGNORE INTO courses (category_id, title, title_ne, slug, description, description_ne, thumbnail_path, price, level, status, audience, created_by, created_at)
SELECT c.id, 'Nepali Legal Rights', 'नेपाली कानुनी अधिकार', 'nepali-legal-rights', 'Understand your constitutional and legal rights.', 'आफ्ना संवैधानिक र कानुनी अधिकार बुझ्नुहोस्।', 'uploads/courses/demo-legal-rights.jpg', 0, 'beginner', 'published', 'all', 1, NOW()
FROM categories c WHERE c.slug='legal-awareness'
WHERE NOT EXISTS (SELECT 1 FROM courses WHERE slug='nepali-legal-rights');

-- --- Mentors ---
INSERT IGNORE INTO mentors (slug, name_en, name_ne, title_en, title_ne, bio_en, bio_ne, specialties_en, specialties_ne, qualifications_en, qualifications_ne, profile_image_path, sort_order, status, audience, created_by, created_at)
SELECT 'rajesh-sharma', 'Rajesh Sharma', 'राजेश शर्मा', 'IT Instructor', 'आईटी प्रशिक्षक', 'Experienced computer teacher with 10 years of teaching.', '१० वर्षको शिक्षण अनुभव भएको कम्प्युटर शिक्षक।', 'Programming, Hardware, Networking', 'प्रोग्रामिङ, हार्डवेयर, नेटवर्किङ', 'Bachelor in Computer Science', 'कम्प्युटर विज्ञानमा स्नातक', 'uploads/mentors/demo-rajesh.jpg', 10, 'published', 'all', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM mentors WHERE slug='rajesh-sharma');

INSERT IGNORE INTO mentors (slug, name_en, name_ne, title_en, title_ne, bio_en, bio_ne, specialties_en, specialties_ne, qualifications_en, qualifications_ne, profile_image_path, sort_order, status, audience, created_by, created_at)
SELECT 'sita-tamang', 'Sita Tamang', 'सीता तामाङ', 'Health Trainer', 'स्वास्थ्य प्रशिक्षक', 'Community health worker and first aid trainer.', 'समुदायिक स्वास्थ्य कर्मी र प्राथमिक उपचार प्रशिक्षक।', 'First Aid, Nutrition, Community Health', 'प्राथमिक उपचार, पोषण, समुदायिक स्वास्थ्य', 'Diploma in Nursing', 'नर्सिङमा डिप्लोमा', 'uploads/mentors/demo-sita.jpg', 20, 'published', 'all', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM mentors WHERE slug='sita-tamang');

-- --- Articles ---
INSERT IGNORE INTO articles (slug, title_en, title_ne, excerpt_en, excerpt_ne, body_en, body_ne, author_name, status, feature_page, audience, created_by, created_at)
SELECT 'how-to-start-learning', 'How to Start Learning Online', 'अनलाइन सिकाइ कसरी सुरु गर्ने', 'A simple guide for beginners in Nepal.', 'नेपालका शुरुआतीहरूको लागि सरल निर्देशिका।', 'Start with small steps. Choose one skill and practice daily.', 'सानो कदमबाट सुरु गर्नुहोस्। एउटा सीप छान्नुहोस् र दैनिक अभ्यास गर्नुहोस्।', 'SkillSphere Team', 'published', 'home', 'all', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM articles WHERE slug='how-to-start-learning');

INSERT IGNORE INTO articles (slug, title_en, title_ne, excerpt_en, excerpt_ne, body_en, body_ne, author_name, status, feature_page, audience, created_by, created_at)
SELECT 'legal-rights-nepal', 'Your Legal Rights in Nepal', 'नेपालमा तपाईंका कानुनी अधिकार', 'Know the basics of Nepali law.', 'नेपाली कानुनको आधारभूत कुराहरू थाहा पाउनुहोस्।', 'Every citizen should know their fundamental rights.', 'प्रत्येक नागरिकले आफ्ना मौलिक अधिकार थाहा पाउनु आवश्यक छ।', 'SkillSphere Team', 'published', 'home', 'all', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM articles WHERE slug='legal-rights-nepal');

-- --- Social Media Posts ---
INSERT IGNORE INTO social_media_posts (platform, title, video_url, thumbnail_path, sort_order, is_active, audience, created_by, created_at)
SELECT 'facebook', 'Nepali cooking skills workshop', 'https://www.facebook.com/skillspherenepal/videos/101', 'uploads/social/demo-fb-cooking.jpg', 10, 1, 'all', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM social_media_posts WHERE platform='facebook' AND title='Nepali cooking skills workshop');

INSERT IGNORE INTO social_media_posts (platform, title, video_url, thumbnail_path, sort_order, is_active, audience, created_by, created_at)
SELECT 'youtube', 'Learn digital marketing in 10 minutes', 'https://www.youtube.com/watch?v=demo123', 'uploads/social/demo-yt-digital.jpg', 20, 1, 'all', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM social_media_posts WHERE platform='youtube' AND title='Learn digital marketing in 10 minutes');

INSERT IGNORE INTO social_media_posts (platform, title, video_url, thumbnail_path, sort_order, is_active, audience, created_by, created_at)
SELECT 'tiktok', 'Quick Nepali language phrases', 'https://www.tiktok.com/@skillsphere/video/demo456', 'uploads/social/demo-tiktok-nepali.jpg', 30, 1, 'all', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM social_media_posts WHERE platform='tiktok' AND title='Quick Nepali language phrases');

-- --- Background Images ---
INSERT IGNORE INTO background_images (image_path, alt_en, alt_ne, caption_en, caption_ne, sort_order, is_active, audience, created_by, created_at)
SELECT 'uploads/backgrounds/demo-bg-1.jpg', 'Mountain classroom in Nepal', 'नेपालको पर्वतीय कक्षाकोठा', 'Students learning in a mountain classroom', 'पर्वतीय कक्षामा सिक्ने विद्यार्थीहरू', 10, 1, 'all', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM background_images WHERE alt_en='Mountain classroom in Nepal');

INSERT IGNORE INTO background_images (image_path, alt_en, alt_ne, caption_en, caption_ne, sort_order, is_active, audience, created_by, created_at)
SELECT 'uploads/backgrounds/demo-bg-2.jpg', 'Library with Nepali books', 'नेपाली पुस्तकसहित पुस्तकालय', 'Quiet study library', 'शान्त अध्ययन पुस्तकालय', 20, 1, 'all', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM background_images WHERE alt_en='Library with Nepali books');

-- --- Homepage Gallery Images ---
INSERT IGNORE INTO homepage_images (image_path, alt_en, alt_ne, caption_en, caption_ne, sort_order, is_active, audience, created_by)
SELECT 'uploads/homepage/demo-gallery-1.jpg', 'Coding class in progress', 'कोडिङ कक्षा सञ्चालित', 'Students learning programming', 'प्रोग्रामिङ सिक्दै विद्यार्थीहरू', 10, 1, 'all', 1
WHERE NOT EXISTS (SELECT 1 FROM homepage_images WHERE alt_en='Coding class in progress');

INSERT IGNORE INTO homepage_images (image_path, alt_en, alt_ne, caption_en, caption_ne, sort_order, is_active, audience, created_by)
SELECT 'uploads/homepage/demo-gallery-2.jpg', 'Career counseling session', 'करियर परामर्श सत्र', 'One-on-one career guidance', 'एक-एक करियर मार्गदर्शन', 20, 1, 'all', 1
WHERE NOT EXISTS (SELECT 1 FROM homepage_images WHERE alt_en='Career counseling session');

-- ============================================================
# Done! Now upload real images via admin pages:
#   admin/background-images.php
#   admin/homepage-images.php
#   admin/social-media.php
#   admin/courses.php
#   admin/mentors.php
# Then hard refresh: Ctrl + F5
# ============================================================
