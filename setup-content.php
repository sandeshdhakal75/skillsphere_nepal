<?php
require_once __DIR__ . '/config/config.php';

try {
$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
    ]
);

    echo "<h1>Direct Database Setup</h1>";

    // Create tables if they don't exist
    $createTables = [
        "CREATE TABLE IF NOT EXISTS background_images (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            image_path VARCHAR(500) NOT NULL,
            alt_en VARCHAR(180) NOT NULL DEFAULT '',
            alt_ne VARCHAR(180) NOT NULL DEFAULT '',
            caption_en VARCHAR(255) NOT NULL DEFAULT '',
            caption_ne VARCHAR(255) NOT NULL DEFAULT '',
            sort_order INT UNSIGNED NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            audience ENUM('all','authenticated','guest') NOT NULL DEFAULT 'all',
            created_by INT UNSIGNED NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_active_order (is_active, sort_order),
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS social_media_posts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            platform ENUM('facebook','youtube','tiktok') NOT NULL,
            title VARCHAR(200) NOT NULL DEFAULT '',
            video_url VARCHAR(500) NOT NULL DEFAULT '',
            thumbnail_path VARCHAR(500) NOT NULL DEFAULT '',
            sort_order INT UNSIGNED NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            audience ENUM('all','authenticated','guest') NOT NULL DEFAULT 'all',
            created_by INT UNSIGNED NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_active_order (is_active, sort_order),
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS homepage_images (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            image_path VARCHAR(255) NOT NULL,
            alt_en VARCHAR(180) NOT NULL DEFAULT '',
            alt_ne VARCHAR(180) NOT NULL DEFAULT '',
            caption_en VARCHAR(255) NOT NULL DEFAULT '',
            caption_ne VARCHAR(255) NOT NULL DEFAULT '',
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            audience ENUM('all','authenticated','guest') NOT NULL DEFAULT 'all',
            created_by BIGINT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_homepage_images_active_order(is_active,sort_order,id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($createTables as $sql) {
        try {
            $pdo->exec($sql);
            echo "<p>Table created/verified</p>";
        } catch (PDOException $e) {
            echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }

    // Add audience columns if missing
    $addCols = [
        "ALTER TABLE categories ADD COLUMN IF NOT EXISTS audience ENUM('all','authenticated','guest') NOT NULL DEFAULT 'all' AFTER is_active",
        "ALTER TABLE courses ADD COLUMN IF NOT EXISTS audience ENUM('all','authenticated','guest') NOT NULL DEFAULT 'all' AFTER status",
        "ALTER TABLE mentors ADD COLUMN IF NOT EXISTS audience ENUM('all','authenticated','guest') NOT NULL DEFAULT 'all' AFTER status",
        "ALTER TABLE articles ADD COLUMN IF NOT EXISTS audience ENUM('all','authenticated','guest') NOT NULL DEFAULT 'all' AFTER status",
    ];
    foreach ($addCols as $sql) {
        try { $pdo->exec($sql); } catch (PDOException $e) { /* column may exist */ }
    }

    // Enable background images
    try {
        $pdo->exec("INSERT INTO site_settings (setting_key, setting_value, updated_by) VALUES ('background_images_enabled', '1', 1) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        echo "<p>Background images enabled</p>";
    } catch (PDOException $e) { echo "<p>Settings error: " . htmlspecialchars($e->getMessage()) . "</p>"; }

    // Insert demo content
    $demoContent = [
        // Categories
        "INSERT IGNORE INTO categories (name, name_ne, slug, description, description_ne, short_label, sort_order, is_active, audience) VALUES ('Information Technology','सूचना प्रविधि','information-technology','Learn computer skills, coding, and digital tools.','कम्प्युटर सीप, कोडिङ र डिजिटल उपकरण सिक्नुहोस्।','IT',10,1,'all')",
        "INSERT IGNORE INTO categories (name, name_ne, slug, description, description_ne, short_label, sort_order, is_active, audience) VALUES ('Health & Wellbeing','स्वास्थ्य र सुस्वास्थ्य','health-wellbeing','Practical health skills for everyday life.','दैनिक जीवनको लागि व्यावहारिक स्वास्थ्य सीप।','Health',20,1,'all')",
        "INSERT IGNORE INTO categories (name, name_ne, slug, description, description_ne, short_label, sort_order, is_active, audience) VALUES ('Legal Awareness','कानुनी सचेतना','legal-awareness','Know your legal rights and duties in Nepal.','नेपालमा आफ्ना कानुनी अधिकार र कर्तव्य थाहा पाउनुहोस्।','Legal',30,1,'all')",

        // Courses (need category_id - will use subquery)
        "INSERT IGNORE INTO courses (category_id, title, title_ne, slug, description, description_ne, thumbnail_path, price, level, status, audience, created_by, created_at) SELECT c.id, 'Basic Computer Skills','आधारभूत कम्प्युटर सीप','basic-computer-skills','Learn typing, internet, email, and office software.','टाइपिङ, इन्टरनेट, इमेल र आफिस सफ्टवेयर सिक्नुहोस्।','uploads/courses/demo-basic-computer.jpg',0,'beginner','published','all',1,NOW() FROM categories c WHERE c.slug='information-technology'",
        "INSERT IGNORE INTO courses (category_id, title, title_ne, slug, description, description_ne, thumbnail_path, price, level, status, audience, created_by, created_at) SELECT c.id, 'First Aid Basics','प्राथमिक उपचार','first-aid-basics','Essential first aid skills for emergencies.','आपत्कालीन अवस्थामा जरुरी प्राथमिक उपचार सीप।','uploads/courses/demo-first-aid.jpg',0,'beginner','published','all',1,NOW() FROM categories c WHERE c.slug='health-wellbeing'",
        "INSERT IGNORE INTO courses (category_id, title, title_ne, slug, description, description_ne, thumbnail_path, price, level, status, audience, created_by, created_at) SELECT c.id, 'Nepali Legal Rights','नेपाली कानुनी अधिकार','nepali-legal-rights','Understand your constitutional and legal rights.','आफ्ना संवैधानिक र कानुनी अधिकार बुझ्नुहोस्।','uploads/courses/demo-legal-rights.jpg',0,'beginner','published','all',1,NOW() FROM categories c WHERE c.slug='legal-awareness'",

        // Mentors
        "INSERT IGNORE INTO mentors (slug, name_en, name_ne, title_en, title_ne, bio_en, bio_ne, specialties_en, specialties_ne, qualifications_en, qualifications_ne, profile_image_path, sort_order, status, audience, created_by, created_at) VALUES ('rajesh-sharma','Rajesh Sharma','राजेश शर्मा','IT Instructor','आईटी प्रशिक्षक','Experienced computer teacher with 10 years of teaching.','१० वर्षको शिक्षण अनुभव भएको कम्प्युटर शिक्षक।','Programming, Hardware, Networking','प्रोग्रामिङ, हार्डवेयर, नेटवर्किङ','Bachelor in Computer Science','कम्प्युटर विज्ञानमा स्नातक','uploads/mentors/demo-rajesh.jpg',10,'published','all',1,NOW())",
        "INSERT IGNORE INTO mentors (slug, name_en, name_ne, title_en, title_ne, bio_en, bio_ne, specialties_en, specialties_ne, qualifications_en, qualifications_ne, profile_image_path, sort_order, status, audience, created_by, created_at) VALUES ('sita-tamang','Sita Tamang','सीता तामाङ','Health Trainer','स्वास्थ्य प्रशिक्षक','Community health worker and first aid trainer.','समुदायिक स्वास्थ्य कर्मी र प्राथमिक उपचार प्रशिक्षक।','First Aid, Nutrition, Community Health','प्राथमिक उपचार, पोषण, समुदायिक स्वास्थ्य','Diploma in Nursing','नर्सिङमा डिप्लोमा','uploads/mentors/demo-sita.jpg',20,'published','all',1,NOW())",

        // Articles
        "INSERT IGNORE INTO articles (slug, title_en, title_ne, excerpt_en, excerpt_ne, body_en, body_ne, author_name, status, feature_page, audience, created_by, created_at) VALUES ('how-to-start-learning','How to Start Learning Online','अनलाइन सिकाइ कसरी सुरु गर्ने','A simple guide for beginners in Nepal.','नेपालका शुरुआतीहरूको लागि सरल निर्देशिका।','Start with small steps. Choose one skill and practice daily.','सानो कदमबाट सुरु गर्नुहोस्। एउटा सीप छान्नुहोस् र दैनिक अभ्यास गर्नुहोस्।','SkillSphere Team','published','home','all',1,NOW())",
        "INSERT IGNORE INTO articles (slug, title_en, title_ne, excerpt_en, excerpt_ne, body_en, body_ne, author_name, status, feature_page, audience, created_by, created_at) VALUES ('legal-rights-nepal','Your Legal Rights in Nepal','नेपालमा तपाईंका कानुनी अधिकार','Know the basics of Nepali law.','नेपाली कानुनको आधारभूत कुराहरू थाहा पाउनुहोस्।','Every citizen should know their fundamental rights.','प्रत्येक नागरिकले आफ्ना मौलिक अधिकार थाहा पाउनु आवश्यक छ।','SkillSphere Team','published','home','all',1,NOW())",

        // Social media posts
        "INSERT IGNORE INTO social_media_posts (platform, title, video_url, thumbnail_path, sort_order, is_active, audience, created_by, created_at) VALUES ('facebook','Nepali cooking skills workshop','https://www.facebook.com/skillspherenepal/videos/101','uploads/social/demo-fb-cooking.jpg',10,1,'all',1,NOW())",
        "INSERT IGNORE INTO social_media_posts (platform, title, video_url, thumbnail_path, sort_order, is_active, audience, created_by, created_at) VALUES ('youtube','Learn digital marketing in 10 minutes','https://www.youtube.com/watch?v=demo123','uploads/social/demo-yt-digital.jpg',20,1,'all',1,NOW())",
        "INSERT IGNORE INTO social_media_posts (platform, title, video_url, thumbnail_path, sort_order, is_active, audience, created_by, created_at) VALUES ('tiktok','Quick Nepali language phrases','https://www.tiktok.com/@skillsphere/video/demo456','uploads/social/demo-tiktok-nepali.jpg',30,1,'all',1,NOW())",

        // Background images
        "INSERT IGNORE INTO background_images (image_path, alt_en, alt_ne, caption_en, caption_ne, sort_order, is_active, audience, created_by, created_at) VALUES ('uploads/backgrounds/demo-bg-1.jpg','Mountain classroom in Nepal','नेपालको पर्वतीय कक्षाकोठा','Students learning in a mountain classroom','पर्वतीय कक्षामा सिक्ने विद्यार्थीहरू',10,1,'all',1,NOW())",
        "INSERT IGNORE INTO background_images (image_path, alt_en, alt_ne, caption_en, caption_ne, sort_order, is_active, audience, created_by, created_at) VALUES ('uploads/backgrounds/demo-bg-2.jpg','Library with Nepali books','नेपाली पुस्तकसहित पुस्तकालय','Quiet study library','शान्त अध्ययन पुस्तकालय',20,1,'all',1,NOW())",

        // Homepage gallery images
        "INSERT IGNORE INTO homepage_images (image_path, alt_en, alt_ne, caption_en, caption_ne, sort_order, is_active, audience, created_by) VALUES ('uploads/homepage/demo-gallery-1.jpg','Coding class in progress','कोडिङ कक्षा सञ्चालित','Students learning programming','प्रोग्रामिङ सिक्दै विद्यार्थीहरू',10,1,'all',1)",
        "INSERT IGNORE INTO homepage_images (image_path, alt_en, alt_ne, caption_en, caption_ne, sort_order, is_active, audience, created_by) VALUES ('uploads/homepage/demo-gallery-2.jpg','Career counseling session','करियर परामर्श सत्र','One-on-one career guidance','एक-एक करियर मार्गदर्शन',20,1,'all',1)",
    ];

    $inserted = 0;
    foreach ($demoContent as $sql) {
        try {
            $pdo->exec($sql);
            $inserted++;
        } catch (PDOException $e) {
            echo "<p>Insert error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
    echo "<p><strong>$inserted demo content rows inserted</strong></p>";

    // Show final counts
    echo "<h2>Final Content Counts</h2>";
    $tables = ['categories', 'courses', 'mentors', 'articles', 'social_media_posts', 'background_images', 'homepage_images'];
    foreach ($tables as $table) {
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            echo "<p><strong>$table:</strong> $count rows</p>";
        } catch (PDOException $e) {
            echo "<p><strong>$table:</strong> ERROR - " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }

    echo "<hr>";
    echo "<p><a href='" . url('index.php') . "'>Go to homepage</a></p>";
    echo "<p><a href='" . url('dashboard.php') . "'>Go to dashboard</a></p>";
    echo "<p><small>Delete this file: <code>setup-content.php</code></small></p>";
} catch (PDOException $e) {
    echo "<h1>Connection Error</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
