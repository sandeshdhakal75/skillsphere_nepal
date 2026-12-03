USE skillsphere;

ALTER TABLE courses
 ADD COLUMN thumbnail_path VARCHAR(500) NULL AFTER description;
