<?php
require_once __DIR__ . '/uploads.php';

function article_feature_pages(): array {
    return [
        'home' => 'Homepage',
        'courses' => 'Course catalogue',
        'institutions' => 'Institutions',
        'ask_ai' => 'Ask AI',
    ];
}

function article_topics(): array {
    return [
        'ai' => 'Artificial intelligence',
        'it' => 'Information technology',
        'health' => 'Health and wellbeing',
        'education' => 'Education',
        'personal_development' => 'Personal development',
        'legal_awareness' => 'Legal awareness',
        'other' => 'Other',
    ];
}

function article_topic_label(string $topicKey, string $other = ''): string {
    $topics = article_topics();
    if ($topicKey === 'other' && trim($other) !== '') return trim($other);
    return tr($topics[$topicKey] ?? $topics['other']);
}

function article_ai_authorship_labels(): array {
    return [
        'likely_human' => 'Likely human-written',
        'mixed_or_assisted' => 'Possibly AI-assisted or mixed',
        'likely_ai' => 'Likely AI-generated',
        'inconclusive' => 'Inconclusive',
    ];
}

function article_review_hash(array $content): string {
    $keys = ['title_en','title_ne','excerpt_en','excerpt_ne','body_en','body_ne','topic_key','topic_other'];
    $values = [];
    foreach ($keys as $key) $values[$key] = (string)($content[$key] ?? '');
    return hash('sha256', json_encode($values, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}

function article_slug_base(string $value): string {
    $slug = strtolower($value);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return substr($slug !== '' ? $slug : 'article', 0, 191);
}

function unique_article_slug(PDO $pdo, string $value, ?int $excludeId = null): string {
    $base = article_slug_base($value);
    $candidate = $base;
    $suffix = 1;
    while (true) {
        $sql = 'SELECT 1 FROM articles WHERE slug=?';
        $params = [$candidate];
        if ($excludeId !== null) {
            $sql .= ' AND id<>?';
            $params[] = $excludeId;
        }
        $check = $pdo->prepare($sql . ' LIMIT 1');
        $check->execute($params);
        if (!$check->fetchColumn()) return $candidate;
        $suffix++;
        $ending = '-' . $suffix;
        $candidate = rtrim(substr($base, 0, 191 - strlen($ending)), '-') . $ending;
    }
}

function store_article_images(array $files): array {
    foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $key) {
        if (!isset($files[$key]) || !is_array($files[$key])) {
            throw new RuntimeException('Invalid article image upload.');
        }
    }
    $count = count($files['name']);
    foreach (['type', 'tmp_name', 'error', 'size'] as $key) {
        if (count($files[$key]) !== $count) {
            throw new RuntimeException('Invalid article image upload.');
        }
    }

    $storedImages = [];
    try {
        for ($index = 0; $index < $count; $index++) {
            $storedImage = store_uploaded_image([
                'name' => $files['name'][$index],
                'type' => $files['type'][$index],
                'tmp_name' => $files['tmp_name'][$index],
                'error' => $files['error'][$index],
                'size' => $files['size'][$index],
            ], 'articles');
            if ($storedImage !== null) $storedImages[] = $storedImage;
        }
    } catch (Throwable $exception) {
        foreach ($storedImages as $storedImage) remove_uploaded_image($storedImage, 'articles');
        throw $exception;
    }
    return $storedImages;
}

function article_images(PDO $pdo, int $articleId): array {
    $find = $pdo->prepare('SELECT id,image_path,sort_order FROM article_images WHERE article_id=? ORDER BY sort_order,id');
    $find->execute([$articleId]);
    return $find->fetchAll();
}

function article_image_removal_ids($value): array {
    if ($value === null) return [];
    if (!is_array($value)) throw new RuntimeException('Invalid article image selection.');
    $ids = [];
    foreach ($value as $rawId) {
        if (!is_string($rawId) && !is_int($rawId)) throw new RuntimeException('Invalid article image selection.');
        $id = filter_var($rawId, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) throw new RuntimeException('Invalid article image selection.');
        $ids[] = (int)$id;
    }
    return array_values(array_unique($ids));
}
