<?php
function valid_navigation_target(string $target): bool {
    if ($target === '' || strlen($target) > 255 || preg_match('/[\x00-\x20\x7f\\\\]/', $target) || preg_match('/%(?![A-Fa-f0-9]{2})/', $target)) {
        return false;
    }
    $parts = parse_url($target);
    if ($parts === false) return false;
    if (isset($parts['scheme'])) {
        return strtolower((string)$parts['scheme']) === 'https'
            && isset($parts['host'])
            && !isset($parts['user'])
            && !isset($parts['pass'])
            && (bool)filter_var($target, FILTER_VALIDATE_URL);
    }
    if (isset($parts['host']) || isset($parts['user']) || isset($parts['pass']) || substr($target, 0, 2) === '//') {
        return false;
    }
    $path = (string)($parts['path'] ?? '');
    if (preg_match('~(?:^|/)\.{1,2}(?:/|$)~', rawurldecode($path))) {
        return false;
    }
    if (!preg_match('~^/?[A-Za-z0-9._\~!$&\'()*+,;=:@%\[\]/-]*$~D', $path)) {
        return false;
    }
    foreach (['query', 'fragment'] as $component) {
        if (isset($parts[$component]) && !preg_match('~^[A-Za-z0-9._\~!$&\'()*+,;=:@%/?\[\]-]*$~D', (string)$parts[$component])) {
            return false;
        }
    }
    return true;
}

function navigation_items(string $placement = 'header'): array {
    if (!in_array($placement, ['header', 'footer'], true)) {
        throw new InvalidArgumentException('Unsupported navigation placement.');
    }
    $audience = logged_in() ? 'authenticated' : 'guest';
    $stmt = db()->prepare(
        "SELECT * FROM navigation_items
         WHERE is_active=1 AND placement IN (?,'both') AND (audience='all' OR audience=?)
         ORDER BY sort_order,id"
    );
    $stmt->execute([$placement,$audience]);
    $items = $stmt->fetchAll();
    if ($audience === 'guest') {
        $privateTargets = ['dashboard.php', 'learn.php', 'submit-article.php', 'logout.php'];
        $items = array_filter($items, static function (array $item) use ($privateTargets): bool {
            $target = (string)($item['target'] ?? '');
            if (strtolower((string)parse_url($target, PHP_URL_SCHEME)) === 'https') {
                return ($item['target_type'] ?? '') !== 'logout';
            }
            $path = strtolower(ltrim(rawurldecode((string)parse_url($target, PHP_URL_PATH)), '/'));
            return ($item['target_type'] ?? '') !== 'logout'
                && !in_array($path, $privateTargets, true)
                && strpos($path, 'admin/') !== 0;
        });
    }
    return array_values($items);
}

function navigation_href(array $item): string {
    $target = (string)($item['target'] ?? '');
    $scheme = strtolower((string)parse_url($target, PHP_URL_SCHEME));
    if ($scheme === 'https' && filter_var($target, FILTER_VALIDATE_URL)) return $target;
    return url($target);
}
