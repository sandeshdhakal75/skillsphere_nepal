<?php
require_once __DIR__ . '/uploads.php';

function mentor_slug_base(string $value): string {
    $slug = strtolower($value);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return substr($slug !== '' ? $slug : 'mentor', 0, 170);
}

function unique_mentor_slug(PDO $pdo, string $value, ?int $excludeId = null): string {
    $base = mentor_slug_base($value);
    $candidate = $base;
    $suffix = 1;
    while (true) {
        $sql = 'SELECT 1 FROM mentors WHERE slug=?';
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
        $candidate = rtrim(substr($base, 0, 180 - strlen($ending)), '-') . $ending;
    }
}
