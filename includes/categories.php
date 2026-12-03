<?php
function category_slug_base(string $value): string {
    $slug = strtolower($value);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return substr($slug !== '' ? $slug : 'learning-area', 0, 110);
}

function unique_category_slug(PDO $pdo, string $value, ?int $excludeId = null): string {
    $base = category_slug_base($value);
    $candidate = $base;
    $suffix = 1;
    while (true) {
        $sql = 'SELECT 1 FROM categories WHERE slug=?';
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
        $candidate = rtrim(substr($base, 0, 120 - strlen($ending)), '-') . $ending;
    }
}

function category_badge_base(string $value): string {
    $value = trim($value);
    if (preg_match('/^([A-Za-z0-9]{2,4})\b/', $value, $match)) {
        return strtoupper($match[1]);
    }
    $words = preg_split('/[^A-Za-z0-9]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $badge = '';
    foreach ($words as $word) $badge .= strtoupper(substr($word, 0, 1));
    if (strlen($badge) < 2 && $words) $badge = strtoupper(substr($words[0], 0, 2));
    return substr($badge !== '' ? $badge : 'LE', 0, 12);
}
