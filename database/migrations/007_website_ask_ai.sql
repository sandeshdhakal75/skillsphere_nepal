USE skillsphere;

UPDATE navigation_items
SET label_en=IF(label_en='AI Tutor','Ask AI',label_en),
    label_ne=IF(label_ne='एआई अध्ययन सहायक','एआईलाई सोध्नुहोस्',label_ne)
WHERE item_key IN ('ai_tutor','footer_ai_tutor');

UPDATE site_content_translations
SET content_value=CASE content_key
    WHEN 'homepage.hero_secondary_label' THEN 'Ask AI about this website'
    WHEN 'homepage.stat_three_label' THEN 'Ask AI about SkillSphere'
    WHEN 'homepage.ai_eyebrow' THEN 'SKILLSPHERE WEBSITE GUIDE'
    WHEN 'homepage.ai_title' THEN 'Want to know what is on SkillSphere? Ask AI.'
    WHEN 'homepage.ai_description' THEN 'Ask about available courses, what SkillSphere offers and how to get started.'
    WHEN 'homepage.ai_button' THEN 'Ask AI'
    WHEN 'homepage.ai_prompt' THEN 'How can I find and enroll in a course?'
    WHEN 'pages.ai_page_meta_title' THEN 'Ask AI about SkillSphere Nepal'
    WHEN 'pages.ai_page_eyebrow' THEN 'SKILLSPHERE WEBSITE GUIDE'
    WHEN 'pages.ai_page_heading' THEN 'Questions about'
    WHEN 'pages.ai_page_highlight' THEN 'SkillSphere?'
    WHEN 'pages.ai_page_description' THEN 'Ask about courses, learning areas, enrollment or other information on this website.'
    WHEN 'pages.ai_page_assistant_name' THEN 'SkillSphere Website Assistant'
    WHEN 'pages.ai_page_status' THEN 'Website information'
    WHEN 'pages.ai_page_chat_label' THEN 'ASK AI'
    WHEN 'pages.ai_page_greeting' THEN 'Namaste! I can help you find information on SkillSphere Nepal.'
    WHEN 'pages.ai_page_welcome' THEN 'Ask me about the courses, learning areas, enrollment or pages on this website. I will answer using the information published here.'
    WHEN 'pages.ai_page_prompt_one' THEN 'What courses can I take on SkillSphere?'
    WHEN 'pages.ai_page_prompt_two' THEN 'How do I enroll in a course?'
    WHEN 'pages.ai_page_prompt_three' THEN 'What learning areas does this website cover?'
    WHEN 'pages.ai_page_disclaimer' THEN 'Answers are based on publicly available information on this website. If something is not listed here, the assistant may not know it.'
    ELSE content_value
END
WHERE language_code='en'
  AND (
    (content_key='homepage.hero_secondary_label' AND content_value='Ask the AI tutor')
    OR (content_key='homepage.stat_three_label' AND content_value='AI learning companion')
    OR (content_key='homepage.ai_eyebrow' AND content_value='YOUR LEARNING COMPANION')
    OR (content_key='homepage.ai_title' AND content_value='Stuck on a topic? Ask AI. Keep moving.')
    OR (content_key='homepage.ai_description' AND content_value='Get explanations, study plans and practice questions with the SkillSphere AI Tutor.')
    OR (content_key='homepage.ai_button' AND content_value='Try AI Tutor')
    OR (content_key='homepage.ai_prompt' AND content_value='Can you explain artificial intelligence in simple Nepali?')
    OR (content_key='pages.ai_page_meta_title' AND content_value='AI Learning Assistant')
    OR (content_key='pages.ai_page_eyebrow' AND content_value='SKILLSPHERE INTELLIGENCE')
    OR (content_key='pages.ai_page_heading' AND content_value='Your AI')
    OR (content_key='pages.ai_page_highlight' AND content_value='learning partner.')
    OR (content_key='pages.ai_page_description' AND content_value='Ask questions, simplify difficult topics, create practice questions and plan your learning.')
    OR (content_key='pages.ai_page_assistant_name' AND content_value='SkillSphere AI Tutor')
    OR (content_key='pages.ai_page_status' AND content_value='Learning assistant')
    OR (content_key='pages.ai_page_chat_label' AND content_value='AI ASSISTANT')
    OR (content_key='pages.ai_page_greeting' AND content_value="Namaste! I'm your SkillSphere AI Tutor.")
    OR (content_key='pages.ai_page_welcome' AND content_value='What would you like to learn today? I can explain topics in simple English or Nepali, help you prepare for exams, or generate practice questions. Select one of your enrolled courses above for course-specific help.')
    OR (content_key='pages.ai_page_prompt_one' AND content_value='Explain artificial intelligence in simple Nepali with examples.')
    OR (content_key='pages.ai_page_prompt_two' AND content_value='Create 10 beginner-level cybersecurity MCQs with answers and explanations.')
    OR (content_key='pages.ai_page_prompt_three' AND content_value='Make a 7-day beginner study plan to learn Python programming.')
    OR (content_key='pages.ai_page_disclaimer' AND content_value='AI-generated content may contain errors. Verify important legal, psychological and academic information with qualified professionals.')
  );

UPDATE site_content_translations SET content_value='यस वेबसाइटबारे एआईलाई सोध्नुहोस्'
WHERE content_key='homepage.hero_secondary_label' AND language_code='ne' AND content_value='एआई अध्ययन सहायकसँग कुरा गर्नुहोस्';
UPDATE site_content_translations SET content_value='SkillSphere बारे एआईलाई सोध्नुहोस्'
WHERE content_key='homepage.stat_three_label' AND language_code='ne' AND content_value='एआई सिकाइ सहायक';
UPDATE site_content_translations SET content_value='SKILLSPHERE वेबसाइट सहायक'
WHERE content_key='homepage.ai_eyebrow' AND language_code='ne' AND content_value='तपाईंको सिकाइ साथी';
UPDATE site_content_translations SET content_value='SkillSphere बारे जान्न चाहनुहुन्छ? एआईलाई सोध्नुहोस्।'
WHERE content_key='homepage.ai_title' AND language_code='ne' AND content_value='कुनै विषयमा अलमलिनुभयो? सोध्नुहोस्। अघि बढ्नुहोस्।';
UPDATE site_content_translations SET content_value='उपलब्ध पाठ्यक्रम, सिकाइका क्षेत्र र सुरु गर्ने तरिकाबारे यहाँ सोध्नुहोस्।'
WHERE content_key='homepage.ai_description' AND language_code='ne' AND content_value='SkillSphere एआई अध्ययन सहायकसँग सरल व्याख्या, अध्ययन योजना र अभ्यास प्रश्नहरू पाउनुहोस्।';
UPDATE site_content_translations SET content_value='एआईलाई सोध्नुहोस्'
WHERE content_key='homepage.ai_button' AND language_code='ne' AND content_value='एआई अध्ययन सहायक चलाउनुहोस्';
UPDATE site_content_translations SET content_value='पाठ्यक्रममा कसरी भर्ना हुने?'
WHERE content_key='homepage.ai_prompt' AND language_code='ne' AND content_value='कृत्रिम बुद्धिमत्ता भनेको के हो? सरल नेपालीमा बुझाइदिनुहोस्।';
UPDATE site_content_translations SET content_value='SkillSphere Nepal बारे एआईलाई सोध्नुहोस्'
WHERE content_key='pages.ai_page_meta_title' AND language_code='ne' AND content_value='एआई अध्ययन सहायक';
UPDATE site_content_translations SET content_value='SKILLSPHERE वेबसाइट जानकारी'
WHERE content_key='pages.ai_page_eyebrow' AND language_code='ne' AND content_value='SKILLSPHERE अध्ययन सहायक';
UPDATE site_content_translations SET content_value='SkillSphere बारे'
WHERE content_key='pages.ai_page_heading' AND language_code='ne' AND content_value='तपाईंको एआई';
UPDATE site_content_translations SET content_value='के जान्न चाहनुहुन्छ?'
WHERE content_key='pages.ai_page_highlight' AND language_code='ne' AND content_value='सिकाइ साथी।';
UPDATE site_content_translations SET content_value='पाठ्यक्रम, सिकाइका क्षेत्र, भर्ना प्रक्रिया वा यस वेबसाइटमा उपलब्ध जानकारीबारे सोध्नुहोस्।'
WHERE content_key='pages.ai_page_description' AND language_code='ne' AND content_value='प्रश्न सोध्नुहोस्, गाह्रो विषय सरल बनाउनुहोस्, अभ्यास प्रश्न तयार गर्नुहोस् वा आफ्नो पढाइको योजना बनाउनुहोस्।';
UPDATE site_content_translations SET content_value='SkillSphere वेबसाइट सहायक'
WHERE content_key='pages.ai_page_assistant_name' AND language_code='ne' AND content_value='SkillSphere एआई अध्ययन सहायक';
UPDATE site_content_translations SET content_value='वेबसाइट जानकारी'
WHERE content_key='pages.ai_page_status' AND language_code='ne' AND content_value='सिकाइ सहायक';
UPDATE site_content_translations SET content_value='एआईलाई सोध्नुहोस्'
WHERE content_key='pages.ai_page_chat_label' AND language_code='ne' AND content_value='एआई सहायक';
UPDATE site_content_translations SET content_value='नमस्ते! SkillSphere Nepal को जानकारी खोज्न म सहयोग गर्छु।'
WHERE content_key='pages.ai_page_greeting' AND language_code='ne' AND content_value='नमस्ते! म SkillSphere को एआई अध्ययन सहायक हुँ।';
UPDATE site_content_translations SET content_value='यस वेबसाइटका पाठ्यक्रम, सिकाइका क्षेत्र, भर्ना प्रक्रिया वा पृष्ठहरूबारे सोध्नुहोस्। यहाँ प्रकाशित जानकारीका आधारमा म जवाफ दिनेछु।'
WHERE content_key='pages.ai_page_welcome' AND language_code='ne' AND content_value='आज के सिक्न चाहनुहुन्छ? म विषयलाई सरल नेपाली वा अङ्ग्रेजीमा बुझाउन, परीक्षाको तयारी गर्न वा अभ्यास प्रश्न बनाउन सहयोग गर्न सक्छु। पाठ्यक्रमसँग सम्बन्धित सहयोगका लागि माथि आफू भर्ना भएको पाठ्यक्रम छान्नुहोस्।';
UPDATE site_content_translations SET content_value='SkillSphere मा कुन-कुन पाठ्यक्रम उपलब्ध छन्?'
WHERE content_key='pages.ai_page_prompt_one' AND language_code='ne' AND content_value='कृत्रिम बुद्धिमत्ता के हो? सरल नेपाली उदाहरणसहित बुझाउनुहोस्।';
UPDATE site_content_translations SET content_value='पाठ्यक्रममा कसरी भर्ना हुने?'
WHERE content_key='pages.ai_page_prompt_two' AND language_code='ne' AND content_value='साइबर सुरक्षाबारे उत्तर र व्याख्यासहित १० वटा शुरुआती प्रश्न बनाउनुहोस्।';
UPDATE site_content_translations SET content_value='यस वेबसाइटमा कुन-कुन सिकाइका क्षेत्र छन्?'
WHERE content_key='pages.ai_page_prompt_three' AND language_code='ne' AND content_value='पाइथन सिक्नका लागि ७ दिनको शुरुआती अध्ययन योजना बनाउनुहोस्।';
UPDATE site_content_translations SET content_value='जवाफ यस वेबसाइटमा सार्वजनिक रूपमा उपलब्ध जानकारीमा आधारित हुन्छन्। वेबसाइटमा उल्लेख नभएको कुरा सहायकलाई थाहा नहुन सक्छ।'
WHERE content_key='pages.ai_page_disclaimer' AND language_code='ne' AND content_value='एआईले बनाएको सामग्रीमा त्रुटि हुन सक्छ। महत्त्वपूर्ण कानुनी, मनोवैज्ञानिक वा शैक्षिक जानकारी सम्बन्धित योग्य व्यक्तिसँग जाँच गर्नुहोस्।';
