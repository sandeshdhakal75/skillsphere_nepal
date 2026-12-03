USE skillsphere;

ALTER TABLE navigation_items
 ADD COLUMN placement ENUM('header','footer','both') NOT NULL DEFAULT 'header' AFTER item_key,
 ADD INDEX idx_navigation_placement_active_order(placement,is_active,sort_order,id);

INSERT IGNORE INTO navigation_items(item_key,placement,label_en,label_ne,target,target_type,audience,sort_order,is_primary,is_active) VALUES
('footer_courses','footer','Courses','पाठ्यक्रमहरू','courses.php','link','all',10,0,1),
('footer_institutions','footer','Institutions','संस्थाहरू','for-institutions.php','link','all',20,0,1),
('footer_ai_tutor','footer','AI Tutor','एआई अध्ययन सहायक','ai-tutor.php','link','all',30,0,1);
