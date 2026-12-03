<?php

function content_click_identity(): ?array {
    if (($_COOKIE['ss_personalization'] ?? '') !== 'accepted') return null;

    if (logged_in() && current_session_valid()) {
        $userId = (int)current_user()['id'];
        return [
            'visitor_key' => hash('sha256', 'user:' . $userId),
            'user_id' => $userId,
        ];
    }

    $visitorId = $_COOKIE['ss_visitor_id'] ?? '';
    if (!is_string($visitorId) || !preg_match('/^[a-f0-9]{32}$/i', $visitorId)) return null;
    return [
        'visitor_key' => hash('sha256', 'guest:' . strtolower($visitorId)),
        'user_id' => null,
    ];
}

function content_click_interest(PDO $pdo, array $identity): array {
    $stmt = $pdo->prepare(
        'SELECT content_type,content_id,SUM(click_count) AS clicks
         FROM content_click_events
         WHERE visitor_key=? AND clicked_on>=DATE_SUB(CURRENT_DATE,INTERVAL 30 DAY)
         GROUP BY content_type,content_id
         ORDER BY clicks DESC'
    );
    $stmt->execute([$identity['visitor_key']]);
    $interest = ['course' => [], 'learning_area' => [], 'article' => [], 'mentor' => []];
    foreach ($stmt->fetchAll() as $row) {
        $type = (string)$row['content_type'];
        if (isset($interest[$type])) $interest[$type][(int)$row['content_id']] = (int)$row['clicks'];
    }
    return $interest;
}

function content_click_popularity(PDO $pdo, string $type): array {
    $stmt = $pdo->prepare(
        'SELECT content_id,SUM(click_count) AS clicks
         FROM content_click_events
         WHERE content_type=? AND clicked_on>=DATE_SUB(CURRENT_DATE,INTERVAL 30 DAY)
         GROUP BY content_id
         ORDER BY clicks DESC,content_id DESC
         LIMIT 100'
    );
    $stmt->execute([$type]);
    $scores = [];
    foreach ($stmt->fetchAll() as $row) $scores[(int)$row['content_id']] = (int)$row['clicks'];
    return $scores;
}

function content_click_aggregate_summary(PDO $pdo, int $minimumVisitors = 5): array {
    $summary = [];
    $queries = [
        'learning_areas' => [
            "SELECT c.name AS title,SUM(e.click_count) AS clicks,COUNT(DISTINCT e.visitor_key) AS visitors
             FROM content_click_events e JOIN categories c ON c.id=e.content_id
             WHERE e.content_type='learning_area' AND c.is_active=1 AND e.clicked_on>=DATE_SUB(CURRENT_DATE,INTERVAL 30 DAY)
             GROUP BY c.id HAVING visitors>=? ORDER BY clicks DESC LIMIT 8",
        ],
        'courses' => [
            "SELECT c.title,cat.name AS learning_area,SUM(e.click_count) AS clicks,COUNT(DISTINCT e.visitor_key) AS visitors
             FROM content_click_events e JOIN courses c ON c.id=e.content_id
             LEFT JOIN categories cat ON cat.id=c.category_id
             WHERE e.content_type='course' AND c.status='published' AND e.clicked_on>=DATE_SUB(CURRENT_DATE,INTERVAL 30 DAY)
             GROUP BY c.id HAVING visitors>=? ORDER BY clicks DESC LIMIT 8",
        ],
        'articles' => [
            "SELECT a.title_en AS title,SUM(e.click_count) AS clicks,COUNT(DISTINCT e.visitor_key) AS visitors
             FROM content_click_events e JOIN articles a ON a.id=e.content_id
             WHERE e.content_type='article' AND a.status='published' AND e.clicked_on>=DATE_SUB(CURRENT_DATE,INTERVAL 30 DAY)
             GROUP BY a.id HAVING visitors>=? ORDER BY clicks DESC LIMIT 8",
        ],
        'mentors' => [
            "SELECT m.name_en AS title,SUM(e.click_count) AS clicks,COUNT(DISTINCT e.visitor_key) AS visitors
             FROM content_click_events e JOIN mentors m ON m.id=e.content_id
             WHERE e.content_type='mentor' AND m.status='published' AND e.clicked_on>=DATE_SUB(CURRENT_DATE,INTERVAL 30 DAY)
             GROUP BY m.id HAVING visitors>=? ORDER BY clicks DESC LIMIT 8",
        ],
    ];
    foreach ($queries as $type => [$sql]) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$minimumVisitors]);
        $summary[$type] = array_map(static function(array $row): array {
            foreach ($row as $key => $value) {
                $row[$key] = in_array($key, ['clicks', 'visitors'], true) ? (int)$value : (string)$value;
            }
            return $row;
        }, $stmt->fetchAll());
    }
    return $summary;
}

function personalized_content_recommendations(PDO $pdo): array {
    $identity = content_click_identity();
    if (!$identity) return [];
    $interest = content_click_interest($pdo, $identity);
    if (!array_filter($interest)) return [];

    $clickedCourses = array_keys($interest['course']);
    $relatedCategoryIds = array_keys($interest['learning_area']);
    if ($clickedCourses) {
        $placeholders = implode(',', array_fill(0, count($clickedCourses), '?'));
        $stmt = $pdo->prepare("SELECT DISTINCT category_id FROM courses WHERE id IN ($placeholders) AND category_id IS NOT NULL");
        $stmt->execute($clickedCourses);
        $relatedCategoryIds = array_values(array_unique(array_merge($relatedCategoryIds, array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)))));
    }

    $specs = [
        'course' => [
            'label' => 'Course',
            'sql' => "SELECT c.id,c.slug,c.title AS title_en,c.title_ne,c.description AS description_en,c.description_ne,c.category_id,cat.name AS category_en,cat.name_ne AS category_ne
                      FROM courses c LEFT JOIN categories cat ON cat.id=c.category_id WHERE c.status='published' LIMIT 100",
            'url' => static fn(array $row): string => url('course.php?slug=' . urlencode((string)$row['slug'])),
        ],
        'learning_area' => [
            'label' => 'Learning area',
            'sql' => "SELECT id,slug,name AS title_en,name_ne,description AS description_en,description_ne,NULL AS category_id,'' AS category_en,'' AS category_ne FROM categories WHERE is_active=1 LIMIT 100",
            'url' => static fn(array $row): string => url('category.php?slug=' . urlencode((string)$row['slug'])),
        ],
        'article' => [
            'label' => 'Article',
            'sql' => "SELECT id,slug,title_en,title_ne,excerpt_en AS description_en,excerpt_ne AS description_ne,NULL AS category_id,'' AS category_en,'' AS category_ne FROM articles WHERE status='published' LIMIT 100",
            'url' => static fn(array $row): string => url('article.php?slug=' . urlencode((string)$row['slug'])),
        ],
        'mentor' => [
            'label' => 'Tutor or mentor',
            'sql' => "SELECT id,slug,name_en AS title_en,name_ne,title_en AS description_en,title_ne AS description_ne,NULL AS category_id,'' AS category_en,'' AS category_ne FROM mentors WHERE status='published' LIMIT 100",
            'url' => static fn(array $row): string => url('mentor.php?slug=' . urlencode((string)$row['slug'])),
        ],
    ];
    $recommendations = [];
    foreach ($specs as $type => $spec) {
        $clickedIds = array_keys($interest[$type]);
        $stmt = $pdo->query($spec['sql']);
        $candidates = $stmt->fetchAll();
        $popular = content_click_popularity($pdo, $type);
        $ranked = [];
        foreach ($candidates as $candidate) {
            $id = (int)$candidate['id'];
            if (in_array($id, $clickedIds, true)) continue;
            $categoryId = (int)($candidate['category_id'] ?? 0);
            $matchesInterest = $categoryId > 0 && in_array($categoryId, $relatedCategoryIds, true);
            $ranked[] = [
                'row' => $candidate,
                'score' => ($matchesInterest ? 10000 : 0) + ($popular[$id] ?? 0),
                'reason' => $matchesInterest ? 'Based on the learning areas you explored' : 'Popular with other visitors',
            ];
        }
        usort($ranked, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        if (!$ranked) continue;
        $item = $ranked[0];
        $row = $item['row'];
        $subtitle = $type === 'course'
            ? localized_row_value($row, 'category_en', 'category_ne')
            : localized_row_value($row, 'description_en', 'description_ne');
        $recommendations[] = [
            'type' => $spec['label'],
            'title' => localized_row_value($row, 'title_en', 'title_ne'),
            'subtitle' => mb_strimwidth($subtitle, 0, 115, '…'),
            'url' => $spec['url']($row),
            'reason' => $item['reason'],
        ];
    }
    return $recommendations;
}
