USE skillsphere;

ALTER TABLE categories
 ADD COLUMN short_label VARCHAR(12) NOT NULL DEFAULT '' AFTER name_ne;

UPDATE categories SET short_label=CASE slug
 WHEN 'artificial-intelligence' THEN 'AI'
 WHEN 'information-technology' THEN 'IT'
 WHEN 'psychology-wellbeing' THEN 'PD'
 WHEN 'legal-awareness' THEN 'LA'
 ELSE UPPER(LEFT(name,2))
END
WHERE short_label='';
