<?php
require_once __DIR__ . '/config/config.php';
$slug = $_GET['slug'] ?? '';
$mentor = null;
if (is_string($slug) && $slug !== '' && strlen($slug) <= 180) {
    $find = db()->prepare(
        "SELECT name_en,name_ne,title_en,title_ne,bio_en,bio_ne,specialties_en,specialties_ne,qualifications_en,qualifications_ne,profile_image_path
         FROM mentors WHERE slug=? AND status='published' LIMIT 1"
    );
    $find->execute([$slug]);
    $mentor = $find->fetch();
}
if (!$mentor) {
    http_response_code(404);
    $pageTitle = tr('Profile not found');
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
      <div class="empty-state"><h1><?= e(tr('Profile not found')) ?></h1><p><?= e(tr('This tutor or mentor profile is not available.')) ?></p><a class="btn btn-primary" href="<?= url('mentors.php') ?>"><?= e(tr('Back to tutors & mentors')) ?></a></div>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$mentorName = localized_row_value($mentor, 'name_en', 'name_ne');
$mentorTitle = localized_row_value($mentor, 'title_en', 'title_ne');
$pageTitle = $mentorName;
require __DIR__ . '/includes/header.php';
?>
<section class="section mentor-profile-section">
  <a class="text-link" href="<?= url('mentors.php') ?>">← <?= e(tr('Back to tutors & mentors')) ?></a>
  <article class="mentor-profile">
    <div class="mentor-profile-photo">
      <?php if ($mentor['profile_image_path']): ?><img src="<?= e(url($mentor['profile_image_path'])) ?>" alt="<?= e($mentorName) ?>"><?php else: ?><span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($mentorName, 0, 1))) ?></span><?php endif; ?>
    </div>
    <div class="mentor-profile-content">
      <span class="eyebrow"><?= e($mentorTitle) ?></span>
      <h1><?= e($mentorName) ?></h1>
      <section><h2><?= e(tr('About')) ?></h2><p><?= nl2br(e(localized_row_value($mentor, 'bio_en', 'bio_ne'))) ?></p></section>
      <?php $specialties = localized_row_value($mentor, 'specialties_en', 'specialties_ne'); if ($specialties !== ''): ?>
        <section><h2><?= e(tr('Areas of expertise')) ?></h2><p><?= nl2br(e($specialties)) ?></p></section>
      <?php endif; ?>
      <?php $qualifications = localized_row_value($mentor, 'qualifications_en', 'qualifications_ne'); if ($qualifications !== ''): ?>
        <section><h2><?= e(tr('Qualifications')) ?></h2><p><?= nl2br(e($qualifications)) ?></p></section>
      <?php endif; ?>
    </div>
  </article>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
