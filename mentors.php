<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = tr('Tutors & mentors');
$mentors = db()->query(
    "SELECT id,slug,name_en,name_ne,title_en,title_ne,bio_en,bio_ne,profile_image_path
     FROM mentors WHERE status='published' ORDER BY sort_order,name_en,id"
)->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <span class="eyebrow"><?= e(tr('LEARN WITH PEOPLE')) ?></span>
  <h1><?= e(tr('Our tutors and mentors')) ?></h1>
  <p><?= e(tr('Meet the people supporting your learning.')) ?></p>
</section>
<section class="section">
  <?php if ($mentors): ?>
    <div class="mentor-grid">
      <?php foreach ($mentors as $mentor): $name = localized_row_value($mentor, 'name_en', 'name_ne'); ?>
        <article class="mentor-card">
          <a class="mentor-card-photo" data-content-click-type="mentor" data-content-click-id="<?= (int)$mentor['id'] ?>" href="<?= url('mentor.php?slug=' . urlencode($mentor['slug'])) ?>" aria-label="<?= e(tr('View profile')) ?>: <?= e($name) ?>">
            <?php if ($mentor['profile_image_path']): ?><img src="<?= e(url($mentor['profile_image_path'])) ?>" alt="<?= e($name) ?>" loading="lazy"><?php else: ?><span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($name, 0, 1))) ?></span><?php endif; ?>
          </a>
          <div class="mentor-card-body">
            <span class="eyebrow"><?= e(localized_row_value($mentor, 'title_en', 'title_ne')) ?></span>
            <h2><a href="<?= url('mentor.php?slug=' . urlencode($mentor['slug'])) ?>"><?= e($name) ?></a></h2>
            <p><?= e(mb_strimwidth(localized_row_value($mentor, 'bio_en', 'bio_ne'), 0, 180, '…')) ?></p>
            <a class="text-link" href="<?= url('mentor.php?slug=' . urlencode($mentor['slug'])) ?>"><?= e(tr('View profile')) ?> →</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state"><div class="empty-icon">01</div><h2><?= e(tr('No tutors or mentors have been published yet.')) ?></h2><p><?= e(tr('Check back soon to meet our learning team.')) ?></p></div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/content-recommendations.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
