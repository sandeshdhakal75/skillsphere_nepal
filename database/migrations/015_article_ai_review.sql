USE skillsphere;

ALTER TABLE articles
 ADD COLUMN topic_key VARCHAR(40) NOT NULL DEFAULT 'other' AFTER author_name,
 ADD COLUMN topic_other VARCHAR(120) NULL AFTER topic_key,
 ADD COLUMN ai_summary_en VARCHAR(600) NULL AFTER topic_other,
 ADD COLUMN ai_summary_ne VARCHAR(600) NULL AFTER ai_summary_en,
 ADD COLUMN ai_authorship_estimate ENUM('likely_human','mixed_or_assisted','likely_ai','inconclusive') NOT NULL DEFAULT 'inconclusive' AFTER ai_summary_ne,
 ADD COLUMN ai_review_json JSON NULL AFTER ai_authorship_estimate,
 ADD COLUMN ai_review_hash CHAR(64) NULL AFTER ai_review_json,
 ADD COLUMN ai_review_status ENUM('pending','complete','unavailable') NOT NULL DEFAULT 'pending' AFTER ai_review_hash,
 ADD COLUMN ai_reviewed_at DATETIME NULL AFTER ai_review_status;
