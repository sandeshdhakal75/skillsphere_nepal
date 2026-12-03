USE skillsphere;

-- Add audience visibility to background_images
ALTER TABLE background_images
  ADD COLUMN audience ENUM('all', 'authenticated', 'guest') NOT NULL DEFAULT 'all' AFTER is_active;

-- Add audience visibility to social_media_posts
ALTER TABLE social_media_posts
  ADD COLUMN audience ENUM('all', 'authenticated', 'guest') NOT NULL DEFAULT 'all' AFTER is_active;

-- Add audience visibility to homepage_images
ALTER TABLE homepage_images
  ADD COLUMN audience ENUM('all', 'authenticated', 'guest') NOT NULL DEFAULT 'all' AFTER is_active;

-- Add audience visibility to categories (if table exists)
SET @category_exists = (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'skillsphere' AND table_name = 'categories');
SET @sql = IF(@category_exists > 0,
  'ALTER TABLE categories ADD COLUMN audience ENUM(''all'', ''authenticated'', ''guest'') NOT NULL DEFAULT ''all'' AFTER is_active',
  'SELECT ''categories table not found, skipping'' AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add audience visibility to courses (if table exists)
SET @course_exists = (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'skillsphere' AND table_name = 'courses');
SET @sql = IF(@course_exists > 0,
  'ALTER TABLE courses ADD COLUMN audience ENUM(''all'', ''authenticated'', ''guest'') NOT NULL DEFAULT ''all'' AFTER status',
  'SELECT ''courses table not found, skipping'' AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add audience visibility to mentors (if table exists)
SET @mentor_exists = (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'skillsphere' AND table_name = 'mentors');
SET @sql = IF(@mentor_exists > 0,
  'ALTER TABLE mentors ADD COLUMN audience ENUM(''all'', ''authenticated'', ''guest'') NOT NULL DEFAULT ''all'' AFTER status',
  'SELECT ''mentors table not found, skipping'' AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add audience visibility to articles (if table exists)
SET @article_exists = (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'skillsphere' AND table_name = 'articles');
SET @sql = IF(@article_exists > 0,
  'ALTER TABLE articles ADD COLUMN audience ENUM(''all'', ''authenticated'', ''guest'') NOT NULL DEFAULT ''all'' AFTER status',
  'SELECT ''articles table not found, skipping'' AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
