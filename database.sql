CREATE DATABASE IF NOT EXISTS skillsphere CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE skillsphere;

CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 phone VARCHAR(30) NULL,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','academic_manager','finance_manager','trainer','student','institution_admin','institution_staff') NOT NULL DEFAULT 'student',
 status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 slug VARCHAR(120) NOT NULL UNIQUE,
 description TEXT NULL,
 sort_order INT NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE courses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 category_id BIGINT UNSIGNED NULL,
 title VARCHAR(200) NOT NULL,
 slug VARCHAR(220) NOT NULL UNIQUE,
 description TEXT NULL,
 learning_outcomes TEXT NULL,
 level ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
 delivery_mode ENUM('online','offline','hybrid') NOT NULL DEFAULT 'online',
 price DECIMAL(12,2) NOT NULL DEFAULT 0,
 duration_hours INT NOT NULL DEFAULT 0,
 status ENUM('draft','review','published','archived') NOT NULL DEFAULT 'draft',
 created_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_courses_category FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE SET NULL,
 CONSTRAINT fk_courses_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_course_status(status)
) ENGINE=InnoDB;

CREATE TABLE course_trainers (
 course_id BIGINT UNSIGNED NOT NULL,
 trainer_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(course_id,trainer_id),
 FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE,
 FOREIGN KEY(trainer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE course_modules (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 course_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(200) NOT NULL,
 sort_order INT NOT NULL DEFAULT 0,
 FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE lessons (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 module_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(200) NOT NULL,
 content_type ENUM('text','video','document','link') NOT NULL DEFAULT 'text',
 content LONGTEXT NULL,
 video_url VARCHAR(1000) NULL,
 duration_minutes INT NOT NULL DEFAULT 0,
 sort_order INT NOT NULL DEFAULT 0,
 is_preview TINYINT(1) NOT NULL DEFAULT 0,
 FOREIGN KEY(module_id) REFERENCES course_modules(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE enrollments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 course_id BIGINT UNSIGNED NOT NULL,
 institution_id BIGINT UNSIGNED NULL,
 status ENUM('active','completed','expired','cancelled') NOT NULL DEFAULT 'active',
 enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 completed_at TIMESTAMP NULL,
 UNIQUE KEY uq_user_course(user_id,course_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE,
 INDEX idx_enrollment_user(user_id)
) ENGINE=InnoDB;

CREATE TABLE lesson_progress (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 enrollment_id BIGINT UNSIGNED NOT NULL,
 lesson_id BIGINT UNSIGNED NOT NULL,
 completed TINYINT(1) NOT NULL DEFAULT 0,
 completed_at TIMESTAMP NULL,
 UNIQUE KEY uq_enrollment_lesson(enrollment_id,lesson_id),
 FOREIGN KEY(enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE,
 FOREIGN KEY(lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_number VARCHAR(60) NOT NULL UNIQUE,
 user_id BIGINT UNSIGNED NOT NULL,
 subtotal DECIMAL(12,2) NOT NULL,
 discount DECIMAL(12,2) NOT NULL DEFAULT 0,
 total_amount DECIMAL(12,2) NOT NULL,
 currency CHAR(3) NOT NULL DEFAULT 'NPR',
 status ENUM('pending','paid','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 course_id BIGINT UNSIGNED NOT NULL,
 course_title VARCHAR(200) NOT NULL,
 unit_price DECIMAL(12,2) NOT NULL,
 quantity INT NOT NULL DEFAULT 1,
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
 FOREIGN KEY(course_id) REFERENCES courses(id)
) ENGINE=InnoDB;

CREATE TABLE payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 gateway ENUM('khalti','esewa','bank') NOT NULL,
 transaction_id VARCHAR(150) NULL,
 provider_reference VARCHAR(150) NULL,
 amount DECIMAL(12,2) NOT NULL,
 status ENUM('initiated','pending','completed','failed','cancelled','refunded') NOT NULL DEFAULT 'initiated',
 provider_response JSON NULL,
 verified_at TIMESTAMP NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(order_id) REFERENCES orders(id),
 UNIQUE KEY uq_gateway_transaction(gateway,transaction_id)
) ENGINE=InnoDB;

CREATE TABLE institutions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(200) NOT NULL,
 institution_type VARCHAR(60) NOT NULL,
 email VARCHAR(190) NULL,
 phone VARCHAR(30) NULL,
 address VARCHAR(255) NULL,
 status ENUM('active','inactive') DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE institution_members (
 institution_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 member_role ENUM('admin','staff','learner') NOT NULL DEFAULT 'learner',
 PRIMARY KEY(institution_id,user_id),
 FOREIGN KEY(institution_id) REFERENCES institutions(id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE quizzes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 course_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(200) NOT NULL,
 pass_mark DECIMAL(5,2) DEFAULT 50,
 FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE questions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 quiz_id BIGINT UNSIGNED NOT NULL,
 question TEXT NOT NULL,
 question_type ENUM('single_choice','multiple_choice','true_false','short_answer') DEFAULT 'single_choice',
 marks DECIMAL(6,2) DEFAULT 1,
 FOREIGN KEY(quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE question_options (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 question_id BIGINT UNSIGNED NOT NULL,
 option_text TEXT NOT NULL,
 is_correct TINYINT(1) DEFAULT 0,
 FOREIGN KEY(question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE quiz_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 quiz_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 score DECIMAL(7,2) NULL,
 status ENUM('started','submitted','graded') DEFAULT 'started',
 attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(quiz_id) REFERENCES quizzes(id),
 FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE certificates (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 enrollment_id BIGINT UNSIGNED NOT NULL UNIQUE,
 certificate_number VARCHAR(80) NOT NULL UNIQUE,
 verification_code CHAR(36) NOT NULL UNIQUE,
 issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(enrollment_id) REFERENCES enrollments(id)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 action VARCHAR(100) NOT NULL,
 entity_type VARCHAR(100) NULL,
 entity_id VARCHAR(100) NULL,
 ip_address VARCHAR(45) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO categories(name,slug,description,sort_order) VALUES
('Artificial Intelligence','artificial-intelligence','AI literacy, generative AI and practical AI tools.',1),
('Information Technology','information-technology','Programming, networking and digital skills.',2),
('Psychology & Wellbeing','psychology-wellbeing','Personal development and wellbeing education.',3),
('Legal Awareness','legal-awareness','Digital rights, cyber safety and legal literacy.',4);
