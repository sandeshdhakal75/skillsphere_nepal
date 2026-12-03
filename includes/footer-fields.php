<?php
function footer_field_groups(): array {
    return [[
        'title' => 'Footer',
        'description' => 'Edit the short introduction shown beside the SkillSphere Nepal name.',
        'fields' => [[
            'key' => 'tagline',
            'label' => 'Footer tagline',
            'default_en' => 'Practical skills for learning, work and everyday life.',
            'default_ne' => 'पढाइ, काम र दैनिक जीवनमा काम लाग्ने व्यवहारिक सीप।',
            'max' => 240,
            'type' => 'textarea',
        ]],
    ]];
}
