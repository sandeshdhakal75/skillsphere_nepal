<?php
function homepage_field_groups(): array {
    $groups = [
        [
            'title' => 'Hero section',
            'description' => 'The first message visitors see. The buttons link to the course catalogue and website information assistant.',
            'fields' => [
                ['key' => 'hero_eyebrow', 'label' => 'Eyebrow', 'default' => 'LEARN AT YOUR PACE · FROM ANYWHERE IN NEPAL', 'max' => 80],
                ['key' => 'hero_title', 'label' => 'Main heading', 'default' => 'Useful skills for', 'max' => 90],
                ['key' => 'hero_highlight', 'label' => 'Highlighted heading', 'default' => 'work, study and life.', 'max' => 90],
                ['key' => 'hero_description', 'label' => 'Introduction', 'default' => 'Explore practical courses in AI, technology, wellbeing and legal awareness. Learn at your own pace, wherever you are in Nepal.', 'max' => 500, 'type' => 'textarea'],
                ['key' => 'hero_primary_label', 'label' => 'Primary button', 'default' => 'Explore courses', 'max' => 50],
                ['key' => 'hero_secondary_label', 'label' => 'Secondary button', 'default' => 'Ask AI about this website', 'max' => 50],
                ['key' => 'hero_proof', 'label' => 'Short supporting line', 'default' => 'Short lessons. Useful skills. Support in English and Nepali.', 'max' => 150],
                ['key' => 'hero_card_badge', 'label' => 'Learning card label', 'default' => 'YOUR NEXT STEP', 'max' => 50],
                ['key' => 'hero_card_title', 'label' => 'Learning card heading', 'default' => 'A good place to start.', 'max' => 100],
                ['key' => 'hero_card_description', 'label' => 'Learning card description', 'default' => 'Choose a subject and build confidence one lesson at a time.', 'max' => 180],
                ['key' => 'hero_card_note', 'label' => 'Learning card footer', 'default' => 'Learn from anywhere in Nepal', 'max' => 100],
                ['key' => 'hero_float_one_title', 'label' => 'First floating card title', 'default' => 'Ask when stuck', 'max' => 60],
                ['key' => 'hero_float_one_note', 'label' => 'First floating card detail', 'default' => 'A study helper when you need one', 'max' => 80],
                ['key' => 'hero_float_two_title', 'label' => 'Second floating card title', 'default' => 'Learn by doing', 'max' => 60],
                ['key' => 'hero_float_two_note', 'label' => 'Second floating card detail', 'default' => 'Put each new idea into practice', 'max' => 80],
            ],
        ],
        [
            'title' => 'Highlights',
            'description' => 'The counts update from published courses and active learning areas; edit the labels shown beside them.',
            'fields' => [
                ['key' => 'stat_one_label', 'label' => 'Learning-area count label', 'default' => 'Active learning areas', 'max' => 70],
                ['key' => 'stat_two_label', 'label' => 'Published-course count label', 'default' => 'Published courses', 'max' => 70],
                ['key' => 'stat_three_label', 'label' => 'AI highlight label', 'default' => 'Ask AI about SkillSphere', 'max' => 70],
                ['key' => 'stat_four_label', 'label' => 'Nepal highlight label', 'default' => 'Built for Nepal', 'max' => 70],
            ],
        ],
        [
            'title' => 'Getting started',
            'description' => 'Explain the steps learners can take to begin.',
            'fields' => [
                ['key' => 'steps_eyebrow', 'label' => 'Eyebrow', 'default' => 'HOW IT WORKS', 'max' => 80],
                ['key' => 'steps_title', 'label' => 'Section heading', 'default' => 'Start with a question. Leave with a skill.', 'max' => 120],
                ['key' => 'steps_one_title', 'label' => 'Step 1 heading', 'default' => 'Explore learning areas', 'max' => 80],
                ['key' => 'steps_one_body', 'label' => 'Step 1 description', 'default' => 'Take a look through the subjects and choose one that feels useful to you.', 'max' => 240, 'type' => 'textarea'],
                ['key' => 'steps_two_title', 'label' => 'Step 2 heading', 'default' => 'Choose a course', 'max' => 80],
                ['key' => 'steps_two_body', 'label' => 'Step 2 description', 'default' => 'See what the course covers, who it is for and what you can expect to learn.', 'max' => 240, 'type' => 'textarea'],
                ['key' => 'steps_three_title', 'label' => 'Step 3 heading', 'default' => 'Learn one lesson at a time', 'max' => 80],
                ['key' => 'steps_three_body', 'label' => 'Step 3 description', 'default' => 'Work through each lesson in order, and return whenever you are ready to continue.', 'max' => 240, 'type' => 'textarea'],
            ],
        ],
        [
            'title' => 'Learning areas',
            'description' => 'Edit the active learning-area names and descriptions shown on the homepage. Course categories use these same names.',
            'fields' => [
                ['key' => 'categories_eyebrow', 'label' => 'Eyebrow', 'default' => 'EXPLORE WHAT YOU LOVE', 'max' => 80],
                ['key' => 'categories_title', 'label' => 'Section heading', 'default' => 'Learning for every ambition.', 'max' => 120],
            ],
        ],
        [
            'title' => 'Featured courses',
            'description' => 'Introduction shown above the latest published courses.',
            'fields' => [
                ['key' => 'courses_eyebrow', 'label' => 'Eyebrow', 'default' => 'START LEARNING', 'max' => 80],
                ['key' => 'courses_title', 'label' => 'Section heading', 'default' => 'Featured courses', 'max' => 100],
                ['key' => 'courses_description', 'label' => 'Section description', 'default' => 'Straightforward lessons that help you use what you learn in everyday life.', 'max' => 240, 'type' => 'textarea'],
            ],
        ],
        [
            'title' => 'Ask AI feature',
            'description' => 'The dark feature banner linking to the website information assistant.',
            'fields' => [
                ['key' => 'ai_eyebrow', 'label' => 'Eyebrow', 'default' => 'YOUR LEARNING COMPANION', 'max' => 80],
                ['key' => 'ai_title', 'label' => 'Heading', 'default' => 'Stuck on a topic? Ask AI. Keep moving.', 'max' => 140],
                ['key' => 'ai_description', 'label' => 'Description', 'default' => 'Ask about available courses, what SkillSphere offers and how to get started.', 'max' => 300, 'type' => 'textarea'],
                ['key' => 'ai_button', 'label' => 'Button label', 'default' => 'Ask AI', 'max' => 50],
                ['key' => 'ai_prompt', 'label' => 'Example learner question', 'default' => 'How can I find and enroll in a course?', 'max' => 180, 'type' => 'textarea'],
            ],
        ],
        [
            'title' => 'Institution call to action',
            'description' => 'The final homepage invitation for schools, colleges and organizations.',
            'fields' => [
                ['key' => 'institution_eyebrow', 'label' => 'Eyebrow', 'default' => 'LEARNING IS BETTER TOGETHER', 'max' => 80],
                ['key' => 'institution_title', 'label' => 'Heading', 'default' => 'Bring future skills to your institution.', 'max' => 140],
                ['key' => 'institution_description', 'label' => 'Description', 'default' => 'Work with us on practical workshops for your school, college or organization—planned around your learners and your goals.', 'max' => 300, 'type' => 'textarea'],
                ['key' => 'institution_button', 'label' => 'Button label', 'default' => 'Explore institutional training', 'max' => 60],
            ],
        ],
    ];
    $nepaliDefaults = [
        'hero_eyebrow' => 'सीप सिकौँ • अभ्यास गरौँ • अघि बढौँ',
        'hero_title' => 'व्यवहारिक सीप',
        'hero_highlight' => 'आजैबाट सिकौँ।',
        'hero_description' => 'नेपालका विद्यार्थी र कामकाजी व्यक्तिका लागि एआई, प्रविधि, सुस्वास्थ्य र कानुनी सचेतनाका उपयोगी पाठ्यक्रम—आफ्नै गतिमा, जहाँबाट पनि।',
        'hero_primary_label' => 'पाठ्यक्रम हेर्नुहोस्',
        'hero_secondary_label' => 'यस वेबसाइटबारे एआईलाई सोध्नुहोस्',
        'hero_proof' => 'पढाइ, काम र दैनिक जीवनमा काम लाग्ने सीप सिक्नुहोस्।',
        'hero_card_badge' => 'सिकाइ यात्रा',
        'hero_card_title' => 'तपाईंको भविष्यको सुरुवात यहीँबाट।',
        'hero_card_description' => 'आफूलाई अघि बढाउने सीपहरू छान्नुहोस्।',
        'hero_card_note' => 'तपाईंको आफ्नै सिकाइ यात्रा',
        'hero_float_one_title' => 'एआईको साथ',
        'hero_float_one_note' => 'सिकाइ सहायक',
        'hero_float_two_title' => 'अभ्यासबाट सिकौँ',
        'hero_float_two_note' => 'व्यवहारिक गतिविधि',
        'stat_one_label' => 'सिकाइका क्षेत्र',
        'stat_two_label' => 'प्रकाशित पाठ्यक्रम',
        'stat_three_label' => 'SkillSphere बारे एआईलाई सोध्नुहोस्',
        'stat_four_label' => 'नेपालका लागि तयार',
        'steps_eyebrow' => 'कसरी सुरु गर्ने',
        'steps_title' => 'आफ्नो रुचिबाट नयाँ सीपतर्फ।',
        'steps_one_title' => 'सिकाइका क्षेत्र छान्नुहोस्',
        'steps_one_body' => 'आफ्नो लक्ष्य र रुचिसँग मिल्ने विषय खोज्नुहोस्।',
        'steps_two_title' => 'पाठ्यक्रम रोज्नुहोस्',
        'steps_two_body' => 'सुरु गर्नुअघि तह, सिकाइका नतिजा र विवरण हेर्नुहोस्।',
        'steps_three_title' => 'एक पटकमा एउटा पाठ',
        'steps_three_body' => 'क्रमबद्ध मोड्युल र पाठहरू आफ्नै गतिमा पूरा गर्नुहोस्।',
        'categories_eyebrow' => 'आफ्नो रुचिको विषय खोज्नुहोस्',
        'categories_title' => 'हरेक लक्ष्यका लागि सिकाइ।',
        'courses_eyebrow' => 'सिक्न सुरु गर्नुहोस्',
        'courses_title' => 'छानिएका पाठ्यक्रम',
        'courses_description' => 'ज्ञानलाई व्यवहारमा उतार्न बनाइएका उपयोगी पाठ्यक्रम।',
        'ai_eyebrow' => 'SKILLSPHERE वेबसाइट सहायक',
        'ai_title' => 'SkillSphere बारे जान्न चाहनुहुन्छ? एआईलाई सोध्नुहोस्।',
        'ai_description' => 'उपलब्ध पाठ्यक्रम, सिकाइका क्षेत्र र सुरु गर्ने तरिकाबारे यहाँ सोध्नुहोस्।',
        'ai_button' => 'एआईलाई सोध्नुहोस्',
        'ai_prompt' => 'पाठ्यक्रममा कसरी भर्ना हुने?',
        'institution_eyebrow' => 'सँगै सिकौँ, सँगै अघि बढौँ',
        'institution_title' => 'आफ्नो संस्थामा नयाँ सीप भित्र्याउनुहोस्।',
        'institution_description' => 'नेपालभरिका विद्यालय, कलेज र संस्थाका लागि व्यवहारिक तालिम तथा सिकाइ कार्यक्रम।',
        'institution_button' => 'संस्थागत तालिमबारे जान्नुहोस्',
    ];
    foreach ($groups as &$group) {
        foreach ($group['fields'] as &$field) {
            $field['default_en'] = $field['default'];
            $field['default_ne'] = $nepaliDefaults[$field['key']] ?? $field['default'];
        }
        unset($field);
    }
    unset($group);
    return $groups;
}
