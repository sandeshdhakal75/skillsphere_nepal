<?php
require_once __DIR__ . '/config/config.php';
$slug = $_GET['slug'] ?? '';
$category = null;
if (is_string($slug) && $slug !== '' && strlen($slug) <= 120) {
    $find = db()->prepare('SELECT * FROM categories WHERE slug=? AND is_active=1 LIMIT 1');
    $find->execute([$slug]);
    $category = $find->fetch();
}
if (!$category) {
    http_response_code(404);
    $pageTitle = tr('Learning area not found');
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="section"><div class="empty-state"><h1><?= e(tr('Learning area not found')) ?></h1><p><?= e(tr('This learning area is not available.')) ?></p><a class="btn btn-primary" href="<?= url('courses.php') ?>"><?= e(tr('Browse courses')) ?></a></div></section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$courseQuery = db()->prepare(
    "SELECT c.*,cat.name AS category_name,cat.name_ne AS category_name_ne
     FROM courses c LEFT JOIN categories cat ON cat.id=c.category_id
     WHERE c.category_id=? AND c.status='published'
     ORDER BY c.created_at DESC,c.id DESC"
);
$courseQuery->execute([(int)$category['id']]);
$courses = $courseQuery->fetchAll();
$categoryName = localized_row_value($category, 'name', 'name_ne');
$categoryDescription = localized_row_value($category, 'description', 'description_ne');
$pageTitle = $categoryName;
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <span class="eyebrow"><?= e($category['short_label']) ?> · <?= e(tr('LEARNING AREA')) ?></span>
  <h1><?= e($categoryName) ?></h1>
  <?php if ($categoryDescription !== ''): ?><p><?= nl2br(e($categoryDescription)) ?></p><?php endif; ?>
  <a class="text-link" href="<?= url('courses.php') ?>">← <?= e(tr('Browse all courses')) ?></a>
</section>
<section class="section">
  <?php if ($courses): ?>
    <div class="course-grid">
      <?php foreach ($courses as $course): $courseTitle = localized_row_value($course, 'title', 'title_ne'); ?>
        <article class="course-card">
          <div class="course-art art-blue <?= $course['thumbnail_path'] ? 'has-image' : '' ?>">
            <?php if ($course['thumbnail_path']): ?><img src="<?= e(url($course['thumbnail_path'])) ?>" alt="<?= e($courseTitle) ?>" loading="lazy"><?php else: ?><span><?= e(mb_strtoupper(mb_substr($courseTitle, 0, 2))) ?></span><?php endif; ?>
          </div>
          <div class="course-body">
            <span class="tag"><?= e($categoryName) ?></span>
            <h2><?= e($courseTitle) ?></h2>
            <p><?= e(mb_strimwidth(localized_row_value($course, 'description', 'description_ne'), 0, 120, '…')) ?></p>
            <div class="course-meta"><span><?= e(tr(ucfirst($course['level']))) ?> · <?= (int)$course['duration_hours'] ?> <?= e(tr('hours')) ?></span><strong><?= $course['price'] > 0 ? 'NPR ' . number_format((float)$course['price']) : e(tr('Free')) ?></strong></div>
            <a class="btn btn-dark btn-full" data-content-click-type="course" data-content-click-id="<?= (int)$course['id'] ?>" href="<?= url('course.php?slug=' . urlencode($course['slug'])) ?>"><?= e(tr('View course')) ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state"><div class="empty-icon"><?= e($category['short_label']) ?></div><h2><?= e(tr('Courses in this area are coming soon.')) ?></h2><p><?= e(tr('Explore the full catalogue while new courses are being prepared.')) ?></p><a class="btn btn-primary" href="<?= url('courses.php') ?>"><?= e(tr('Browse all courses')) ?></a><?php if (user_has_permission('courses.manage')): ?><a class="btn btn-outline" href="<?= url('admin/courses.php#course-form') ?>"><?= e(tr('Add a course')) ?></a><?php endif; ?></div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/content-recommendations.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
