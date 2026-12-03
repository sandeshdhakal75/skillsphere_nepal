<?php
require_once __DIR__ . '/homepage-fields.php';
require_once __DIR__ . '/public-page-fields.php';
require_once __DIR__ . '/footer-fields.php';

function website_knowledge_context(PDO $pdo, string $language): string {
    if (!in_array($language, ['en', 'ne'], true)) {
        throw new InvalidArgumentException('Unsupported language.');
    }

    $sections = [];
    foreach ([
        'Homepage' => ['homepage', homepage_field_groups()],
        'Public pages' => ['pages', public_page_field_groups()],
        'Footer' => ['footer', footer_field_groups()],
    ] as $title => [$scope, $fieldGroups]) {
        $content = localized_site_content($pdo, $scope, $fieldGroups, $language);
        foreach ($fieldGroups as $group) {
            foreach ($group['fields'] as $field) {
                $value = trim((string)($content[$field['key']] ?? ''));
                if ($value !== '') {
                    $sections[] = $title . ' — ' . $field['label'] . ': ' . $value;
                }
            }
        }
    }

    $categories = $pdo->query('SELECT name,name_ne,description,description_ne FROM categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll();
    foreach ($categories as $category) {
        $name = website_localized_value($category, 'name', 'name_ne', $language);
        $description = website_localized_value($category, 'description', 'description_ne', $language);
        $sections[] = 'Learning area: ' . $name . ($description !== '' ? '. ' . $description : '');
    }

    $courses = $pdo->query(
        "SELECT c.id,c.title,c.title_ne,c.description,c.description_ne,c.learning_outcomes,c.learning_outcomes_ne,
                c.level,c.delivery_mode,c.price,c.duration_hours,cat.name AS category_name,cat.name_ne AS category_name_ne
         FROM courses c LEFT JOIN categories cat ON cat.id=c.category_id
         WHERE c.status='published' ORDER BY c.created_at DESC"
    )->fetchAll();
    $moduleRows = $pdo->query(
        "SELECT m.course_id,m.title,m.title_ne FROM course_modules m
         JOIN courses c ON c.id=m.course_id WHERE c.status='published'
         ORDER BY m.course_id,m.sort_order,m.id"
    )->fetchAll();
    $modulesByCourse = [];
    foreach ($moduleRows as $module) {
        $modulesByCourse[(int)$module['course_id']][] = website_localized_value($module, 'title', 'title_ne', $language);
    }

    if (!$courses) {
        $sections[] = 'Course catalogue: there are currently no published courses.';
    }
    foreach ($courses as $course) {
        $title = website_localized_value($course, 'title', 'title_ne', $language);
        $category = website_localized_value($course, 'category_name', 'category_name_ne', $language);
        $description = website_localized_value($course, 'description', 'description_ne', $language);
        $outcomes = website_localized_value($course, 'learning_outcomes', 'learning_outcomes_ne', $language);
        $courseInfo = 'Published course: ' . $title;
        if ($category !== '') $courseInfo .= '. Learning area: ' . $category;
        if ($description !== '') $courseInfo .= '. Description: ' . $description;
        if ($outcomes !== '') $courseInfo .= '. Learning outcomes: ' . $outcomes;
        $courseInfo .= '. Level: ' . $course['level'] . '; delivery: ' . $course['delivery_mode']
            . '; duration: ' . (int)$course['duration_hours'] . ' hours; price: '
            . ((float)$course['price'] > 0 ? 'NPR ' . number_format((float)$course['price'], 2) : 'free');
        if (!empty($modulesByCourse[(int)$course['id']])) {
            $courseInfo .= '. Curriculum modules: ' . implode(', ', $modulesByCourse[(int)$course['id']]);
        }
        $sections[] = $courseInfo;
    }

    $sections[] = 'Enrollment information: users can register or sign in, then enroll in free published courses. Paid-course checkout is not enabled.';
    $context = implode("\n", $sections);
    if (mb_strlen($context) > 16000) {
        $context = mb_substr($context, 0, 16000);
    }
    return $context;
}

function website_localized_value(array $row, string $englishKey, string $nepaliKey, string $language): string {
    $key = $language === 'ne' && isset($row[$nepaliKey]) && trim((string)$row[$nepaliKey]) !== ''
        ? $nepaliKey
        : $englishKey;
    return trim((string)($row[$key] ?? ''));
}
