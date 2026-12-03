USE skillsphere;

CREATE TABLE IF NOT EXISTS roles (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 slug VARCHAR(100) NOT NULL UNIQUE,
 description VARCHAR(255) NULL,
 is_system TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permissions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 slug VARCHAR(140) NOT NULL UNIQUE,
 module VARCHAR(80) NOT NULL,
 action VARCHAR(80) NOT NULL,
 description VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_permission_module_action(module,action)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS role_permissions (
 role_id BIGINT UNSIGNED NOT NULL,
 permission_id BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(role_id,permission_id),
 CONSTRAINT fk_role_permissions_role FOREIGN KEY(role_id) REFERENCES roles(id) ON DELETE CASCADE,
 CONSTRAINT fk_role_permissions_permission FOREIGN KEY(permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_roles (
 user_id BIGINT UNSIGNED NOT NULL,
 role_id BIGINT UNSIGNED NOT NULL,
 assigned_by BIGINT UNSIGNED NULL,
 assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(user_id,role_id),
 CONSTRAINT fk_user_roles_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_user_roles_role FOREIGN KEY(role_id) REFERENCES roles(id) ON DELETE CASCADE,
 CONSTRAINT fk_user_roles_assigner FOREIGN KEY(assigned_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_user_roles_role(role_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(190) NOT NULL,
 ip_address VARCHAR(45) NOT NULL,
 succeeded TINYINT(1) NOT NULL DEFAULT 0,
 attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_login_attempts_email_time(email,attempted_at),
 INDEX idx_login_attempts_ip_time(ip_address,attempted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_sessions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 session_token_hash CHAR(64) NOT NULL UNIQUE,
 ip_address VARCHAR(45) NULL,
 user_agent VARCHAR(500) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 last_seen_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 revoked_at TIMESTAMP NULL,
 CONSTRAINT fk_user_sessions_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_user_sessions_user_active(user_id,revoked_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 request_ip VARCHAR(45) NOT NULL DEFAULT '0.0.0.0',
 expires_at DATETIME NOT NULL,
 used_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_password_reset_tokens_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_password_reset_user_expiry(user_id,expires_at,used_at),
 INDEX idx_password_reset_ip_time(request_ip,created_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO roles(name,slug,description,is_system) VALUES
('Super Administrator','admin','Full platform access.',1),
('Administrator','administrator','General platform administration.',1),
('Academic Manager','academic_manager','Manages academic programs and courses.',1),
('Finance Manager','finance_manager','Manages payments and financial reporting.',1),
('Content Manager','content_manager','Manages public learning content.',1),
('Course Manager','course_manager','Manages the course catalogue.',1),
('Instructor / Trainer','trainer','Creates and delivers learning content.',1),
('Student / Learner','student','Learns through platform courses.',1),
('Institution Administrator','institution_admin','Manages an institution workspace.',1),
('Institution Staff','institution_staff','Supports institution learners.',1),
('Support Staff','support_staff','Provides user support.',1);

INSERT IGNORE INTO permissions(name,slug,module,action,description) VALUES
('View dashboard','dashboard.view','dashboard','view','View dashboard overview.'),
('View users','users.view','users','view','View user accounts.'),
('Create users','users.create','users','create','Create user accounts.'),
('Edit users','users.edit','users','edit','Edit user profiles.'),
('Deactivate users','users.deactivate','users','deactivate','Deactivate or reactivate user accounts.'),
('Reset user passwords','users.reset_password','users','reset_password','Issue an administrative password reset.'),
('View roles','roles.view','roles','view','View roles and permissions.'),
('Manage roles','roles.manage','roles','manage','Create custom roles and assign permissions.'),
('View courses','courses.view','courses','view','View course information.'),
('Manage courses','courses.manage','courses','manage','Create and manage courses.'),
('Manage public content','content.manage','content','manage','Create and manage public learning content.'),
('Manage institutions','institutions.manage','institutions','manage','Manage institutions and their memberships.'),
('View payments','payments.view','payments','view','View payment records.'),
('Manage payments','payments.manage','payments','manage','Manage payment and refund workflows.'),
('View reports','reports.view','reports','view','View platform reports.'),
('Manage settings','settings.manage','settings','manage','Manage platform settings.');

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p WHERE r.slug='admin';

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p
WHERE (r.slug='administrator' AND p.slug IN ('dashboard.view','users.view','users.create','users.edit','users.deactivate','users.reset_password','courses.view','courses.manage','content.manage','institutions.manage','payments.view','reports.view','settings.manage'))
   OR (r.slug='academic_manager' AND p.slug IN ('dashboard.view','courses.view','courses.manage'))
   OR (r.slug='course_manager' AND p.slug IN ('dashboard.view','courses.view','courses.manage'))
   OR (r.slug='finance_manager' AND p.slug IN ('dashboard.view','payments.view','payments.manage','reports.view'))
   OR (r.slug='content_manager' AND p.slug IN ('dashboard.view','content.manage','courses.view'))
   OR (r.slug='trainer' AND p.slug IN ('dashboard.view','courses.view'))
   OR (r.slug='student' AND p.slug IN ('dashboard.view','courses.view'))
   OR (r.slug='institution_admin' AND p.slug IN ('dashboard.view','institutions.manage','courses.view'))
   OR (r.slug='institution_staff' AND p.slug IN ('dashboard.view','courses.view'))
   OR (r.slug='support_staff' AND p.slug IN ('dashboard.view','users.view'));

INSERT IGNORE INTO user_roles(user_id,role_id)
SELECT u.id,r.id FROM users u JOIN roles r ON r.slug=u.role
WHERE NOT EXISTS (SELECT 1 FROM user_roles assigned WHERE assigned.user_id=u.id);
