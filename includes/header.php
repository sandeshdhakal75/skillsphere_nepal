<?php
require_once __DIR__ . '/navigation.php';
$pageTitle = $pageTitle ?? APP_NAME;
$flashMessage = get_flash();
$language = ui_language();
$selectedLanguage = current_language();
$navigationItems = navigation_items();

/* Background images for all pages */
$backgroundImages = [];
$backgroundImagesEnabled = true;
try {
    $bgEnabled = db()->query("SELECT setting_value FROM site_settings WHERE setting_key='background_images_enabled'")->fetchColumn();
    $backgroundImagesEnabled = (string)($bgEnabled ?? '1') === '1';
    if ($backgroundImagesEnabled) {
        $audienceClause = logged_in() ? "audience IN ('all','authenticated')" : "audience IN ('all','guest')";
        $bgStmt = db()->query("SELECT id, image_path, alt_en, alt_ne, caption_en, caption_ne FROM background_images WHERE is_active=1 AND $audienceClause ORDER BY sort_order,id");
        $backgroundImages = $bgStmt->fetchAll();
    }
} catch (PDOException $e) {
    $backgroundImages = [];
    $backgroundImagesEnabled = false;
}
?>
<!doctype html>
<html lang="<?= e($language) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Lora:wght@500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= url('assets/css/design-system.css') ?>?v=8">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=8">
  <?php foreach (($pageStylesheets ?? []) as $stylesheet): ?><link rel="stylesheet" href="<?= e(url($stylesheet)) ?>?v=8"><?php endforeach; ?>
  <link rel="stylesheet" href="<?= url('assets/css/institutional.css') ?>?v=8">
  <script>window.APP_BASE_URL = <?= json_encode(url()) ?>;</script>
</head>
<body>

<!-- Background image system -->
<?php if ($backgroundImagesEnabled && count($backgroundImages) > 0): ?>
<section id="pageBackgrounds" class="page-backgrounds" aria-label="Page background images" hidden>
  <?php foreach ($backgroundImages as $i => $bg): ?>
    <img src="<?= e(url($bg['image_path'])) ?>" alt="<?= e($bg['alt_en']) ?>" class="page-bg-img<?= $i === 0 ? ' page-bg-active' : '' ?>" data-bg-id="<?= (int)$bg['id'] ?>" data-bg-index="<?= $i ?>">
  <?php endforeach; ?>
</section>
<?php endif; ?>

<header class="topbar">
  <a class="brand" href="<?= url('index.php') ?>"><span class="brand-mark" aria-hidden="true">S</span><span>SkillSphere<span class="brand-nepal"> Nepal</span></span></a>
  <button class="menu-toggle" id="menuToggle" type="button" aria-label="<?= e(tr('Toggle navigation')) ?>" aria-controls="mainNav" aria-expanded="false">☰</button>
  <nav class="nav-links" id="mainNav" aria-label="<?= e(tr('Main navigation')) ?>">
    <?php foreach ($navigationItems as $item): ?>
      <?php $label = $language === 'ne' ? $item['label_ne'] : $item['label_en']; ?>
      <?php if ($item['target_type'] === 'logout'): ?>
        <form method="post" action="<?= url('logout.php') ?>" class="nav-logout-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="<?= $item['is_primary'] ? 'nav-cta' : 'nav-link-button' ?>" type="submit"><?= e($label) ?></button></form>
      <?php else: ?>
        <a class="<?= $item['is_primary'] ? 'nav-cta' : '' ?>" href="<?= e(navigation_href($item)) ?>"><?= e($label) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
    <div class="language-switch" role="group" aria-label="<?= e(tr('Choose language')) ?>">
      <a href="<?= e(language_switch_url('ne')) ?>" lang="ne" <?= $selectedLanguage === 'ne' ? 'aria-current="page"' : '' ?>>नेपाली</a>
      <span aria-hidden="true">·</span>
      <a href="<?= e(language_switch_url('en')) ?>" lang="en" <?= $selectedLanguage === 'en' ? 'aria-current="page"' : '' ?>>English</a>
    </div>
  </nav>
  <button class="theme-toggle" id="themeToggle" type="button" aria-label="<?= e(tr('Toggle dark mode')) ?>" aria-pressed="false" title="<?= e(tr('Toggle dark mode')) ?>">
    <span class="theme-toggle-icon" aria-hidden="true">🌙</span>
    <span class="theme-toggle-label visually-hidden"><?= e(tr('Toggle dark mode')) ?></span>
  </button>
</header>
<?php if ($flashMessage): ?>
<div class="flash <?= e($flashMessage['type']) ?>" role="<?= $flashMessage['type'] === 'error' ? 'alert' : 'status' ?>" aria-live="<?= $flashMessage['type'] === 'error' ? 'assertive' : 'polite' ?>"><?= e($flashMessage['message']) ?></div>
<?php endif; ?>
<main id="main-content" tabindex="-1">
