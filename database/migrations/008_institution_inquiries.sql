USE skillsphere;

CREATE TABLE IF NOT EXISTS institution_inquiries (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL,
 phone VARCHAR(30) NOT NULL,
 organization VARCHAR(160) NOT NULL,
 role VARCHAR(120) NOT NULL DEFAULT '',
 location VARCHAR(120) NOT NULL DEFAULT '',
 message TEXT NOT NULL,
 submitted_by BIGINT UNSIGNED NULL,
 email_status ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
 email_sent_at DATETIME NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_institution_inquiries_user FOREIGN KEY(submitted_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_institution_inquiries_created(created_at,id),
 INDEX idx_institution_inquiries_unread(is_read,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
