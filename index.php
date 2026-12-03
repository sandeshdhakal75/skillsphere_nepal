<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/articles.php';
require_once __DIR__ . '/includes/homepage-fields.php';
$fieldGroups = homepage_field_groups();
$pageTitle = current_language() === 'ne' ? 'नेपालमा सीप सिकौँ' : 'Learn practical skills in Nepal';
$pageStylesheets = ['assets/css/homepage.css', 'assets/css/articles.css'];
$featuredArticlePage = 'home';
$audienceClause = logged_in() ? "audience IN ('all','authenticated')" : "audience IN ('all','guest')";
try {
    $categories = db()->query("SELECT * FROM categories WHERE is_active=1 AND $audienceClause ORDER BY sort_order")->fetchAll();
} catch (PDOException $e) {
    $categories = db()->query("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order")->fetchAll();
}
try {
    $courses = db()->query("SELECT c.*, cat.name AS category_name,cat.name_ne AS category_name_ne FROM courses c LEFT JOIN categories cat ON cat.id=c.category_id WHERE c.status='published' AND c.$audienceClause ORDER BY c.created_at DESC LIMIT 3")->fetchAll();
} catch (PDOException $e) {
    $courses = db()->query("SELECT c.*, cat.name AS category_name,cat.name_ne AS category_name_ne FROM courses c LEFT JOIN categories cat ON cat.id=c.category_id WHERE c.status='published' ORDER BY c.created_at DESC LIMIT 3")->fetchAll();
}
try {
    $galleryImages = db()->query("SELECT * FROM homepage_images WHERE is_active=1 AND $audienceClause ORDER BY sort_order,id")->fetchAll();
} catch (PDOException $e) {
    $galleryImages = db()->query("SELECT * FROM homepage_images WHERE is_active=1 ORDER BY sort_order,id")->fetchAll();
}
$publishedCourseCount = (int)db()->query("SELECT COUNT(*) FROM courses WHERE status='published'")->fetchColumn();
$settings = localized_site_content(db(), 'homepage', $fieldGroups);
$heroImage = null;
$imageSetting = db()->query("SELECT setting_value FROM site_settings WHERE setting_key='homepage_hero_image'")->fetchColumn();
if (is_string($imageSetting) && preg_match('~^uploads/homepage/[a-f0-9]{32}\.(?:jpg|png|webp)$~', $imageSetting)) {
    $heroImage = $imageSetting;
}
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="hero-copy">
    <span class="eyebrow"><span class="pulse"></span> <?= e($settings['hero_eyebrow']) ?></span>
    <h1><?= e($settings['hero_title']) ?><br><span class="gradient-text"><?= e($settings['hero_highlight']) ?></span></h1>
    <p><?= e($settings['hero_description']) ?></p>
    <div class="hero-actions"><a class="btn btn-primary" href="<?= url('courses.php') ?>"><?= e($settings['hero_primary_label']) ?> <span>→</span></a><a class="btn btn-outline" href="<?= url('ai-tutor.php') ?>"><?= e($settings['hero_secondary_label']) ?></a></div>
    <div class="hero-proof"><div class="avatar-stack"><?php foreach (array_slice($categories, 0, 3) as $category): ?><i><?= e(mb_strtoupper(mb_substr(localized_row_value($category, 'name', 'name_ne'), 0, 2))) ?></i><?php endforeach; ?></div><span><?= e($settings['hero_proof']) ?></span></div>
  </div>
  <div class="hero-visual <?= $heroImage ? 'hero-visual-with-image' : '' ?>">
    <?php if ($heroImage): ?>
    <div class="hero-photo"><img src="<?= e(url($heroImage)) ?>" alt="<?= e($settings['hero_title'] . ' ' . $settings['hero_highlight']) ?>"><div class="hero-photo-caption"><span><?= e($settings['hero_card_badge']) ?></span><h2><?= e($settings['hero_card_title']) ?></h2><p><?= e($settings['hero_card_description']) ?></p></div></div>
    <?php else: ?>
    <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
    <div class="learning-card main-learning-card"><div class="card-top"><span class="mini-icon purple">01</span><span class="live-dot"><?= e($settings['hero_card_badge']) ?></span></div><div class="ai-symbol">01</div><h3><?= e($settings['hero_card_title']) ?></h3><p><?= e($settings['hero_card_description']) ?></p><div class="progress-line"><span></span></div><small><?= e($settings['hero_card_note']) ?></small></div>
    <?php endif; ?>
    <div class="floating-card float-one"><span class="float-icon">?</span><div><b><?= e($settings['hero_float_one_title']) ?></b><small><?= e($settings['hero_float_one_note']) ?></small></div></div>
    <div class="floating-card float-two"><span class="float-icon green">✓</span><div><b><?= e($settings['hero_float_two_title']) ?></b><small><?= e($settings['hero_float_two_note']) ?></small></div></div>
  </div>
</section>
<section class="stats-strip" aria-label="<?= e(tr('SkillSphere highlights')) ?>"><div><strong><?= count($categories) ?></strong><span><?= e($settings['stat_one_label']) ?></span></div><div><strong><?= $publishedCourseCount ?></strong><span><?= e($settings['stat_two_label']) ?></span></div><div><strong>AI</strong><span><?= e($settings['stat_three_label']) ?></span></div><div><strong>NP</strong><span><?= e($settings['stat_four_label']) ?></span></div></section>
<section class="section learning-steps">
  <div class="section-heading"><div><span class="eyebrow"><?= e($settings['steps_eyebrow']) ?></span><h2><?= e($settings['steps_title']) ?></h2></div></div>
  <div class="learning-step-grid">
    <?php foreach ([
      [$settings['steps_one_title'], $settings['steps_one_body']],
      [$settings['steps_two_title'], $settings['steps_two_body']],
      [$settings['steps_three_title'], $settings['steps_three_body']],
    ] as $i => $step): ?>
    <article class="learning-step"><span class="learning-step-number">0<?= $i + 1 ?></span><h3><?= e($step[0]) ?></h3><p><?= e($step[1]) ?></p></article>
    <?php endforeach; ?>
  </div>
</section>
<section class="section">
  <div class="section-heading"><div><span class="eyebrow"><?= e($settings['categories_eyebrow']) ?></span><h2><?= e($settings['categories_title']) ?></h2></div><a class="text-link" href="<?= url('courses.php') ?>"><?= e(tr('View all courses')) ?> →</a></div>
  <div class="category-grid">
  <?php $categoryColors = ['cat-purple', 'cat-blue', 'cat-green', 'cat-orange']; ?>
  <?php foreach ($categories as $i => $category): $categoryName = localized_row_value($category, 'name', 'name_ne'); $categoryBadge = trim((string)$category['short_label']) ?: mb_strtoupper(mb_substr($categoryName, 0, 2)); ?>
    <a class="category-card <?= $categoryColors[$i % count($categoryColors)] ?>" data-content-click-type="learning_area" data-content-click-id="<?= (int)$category['id'] ?>" href="<?= url('category.php?slug=' . urlencode($category['slug'])) ?>"><span class="category-symbol"><?= e($categoryBadge) ?></span><span class="category-number"><?= e(str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT)) ?></span><h3><?= e($categoryName) ?></h3><p><?= e(localized_row_value($category, 'description', 'description_ne') ?: tr('Explore courses and practical learning in this area.')) ?></p><span class="card-arrow">↗</span></a>
  <?php endforeach; ?>
  <?php if (!$categories): ?><div class="empty-state"><h3><?= e(tr('Learning areas are being prepared')) ?></h3><p><?= e(tr('Check back soon for new topics and courses.')) ?></p></div><?php endif; ?>
  </div>
</section>
<?php if ($galleryImages): ?>
<section class="section homepage-gallery">
  <div class="section-heading"><div><span class="eyebrow"><?= e(tr('A look inside SkillSphere')) ?></span><h2><?= e(tr('Learning, made for real life.')) ?></h2></div></div>
  <div class="homepage-gallery-grid">
    <?php foreach ($galleryImages as $galleryImage): ?>
      <?php $galleryAlt = localized_row_value($galleryImage, 'alt_en', 'alt_ne') ?: localized_row_value($galleryImage, 'caption_en', 'caption_ne'); ?>
      <figure class="homepage-gallery-card"><img src="<?= e(url($galleryImage['image_path'])) ?>" alt="<?= e($galleryAlt) ?>" loading="lazy"><figcaption><?= e(localized_row_value($galleryImage, 'caption_en', 'caption_ne')) ?></figcaption></figure>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php
$audienceClause = logged_in() ? "audience IN ('all','authenticated')" : "audience IN ('all','guest')";
try {
    $mentors = db()->query("SELECT * FROM mentors WHERE status='published' AND $audienceClause ORDER BY sort_order,id LIMIT 3")->fetchAll();
} catch (PDOException $e) {
    $mentors = db()->query("SELECT * FROM mentors WHERE status='published' ORDER BY sort_order,id LIMIT 3")->fetchAll();
}
try {
    $articles = db()->query("SELECT * FROM articles WHERE status='published' AND $audienceClause ORDER BY created_at DESC LIMIT 3")->fetchAll();
} catch (PDOException $e) {
    $articles = db()->query("SELECT * FROM articles WHERE status='published' ORDER BY created_at DESC LIMIT 3")->fetchAll();
}
$socialPosts = [];
try {
    $socialPosts = db()->query("SELECT * FROM social_media_posts WHERE is_active=1 AND $audienceClause ORDER BY sort_order,id LIMIT 6")->fetchAll();
} catch (PDOException $e) {
    $socialPosts = [];
}
?>
<section class="section section-soft">
  <div class="section-heading"><div><span class="eyebrow"><?= e(tr('Quick access')) ?></span><h2><?= e(tr('Explore more of SkillSphere')) ?></h2><p><?= e(tr('Jump to the area that matches what you need right now.')) ?></p></div></div>
  <div class="summary-grid">
    <a class="summary-card" href="<?= url('courses.php') ?>">
      <div class="summary-icon">📚</div>
      <h3><?= e(tr('Courses')) ?></h3>
      <p><?= e(tr('Browse all published learning programs and enroll.')) ?></p>
      <span class="summary-arrow"><?= e(tr('See all courses')) ?> →</span>
    </a>
    <a class="summary-card" href="<?= url('mentors.php') ?>">
      <div class="summary-icon">👩‍🏫</div>
      <h3><?= e(tr('Mentors')) ?></h3>
      <p><?= e(tr('Meet the instructors guiding your learning journey.')) ?></p>
      <span class="summary-arrow"><?= e(tr('See all mentors')) ?> →</span>
    </a>
    <a class="summary-card" href="<?= url('articles.php') ?>">
      <div class="summary-icon">📖</div>
      <h3><?= e(tr('Articles')) ?></h3>
      <p><?= e(tr('Read practical guides and learning tips.')) ?></p>
      <span class="summary-arrow"><?= e(tr('See all articles')) ?> →</span>
    </a>
  </div>
</section>

<?php if ($socialPosts): ?>
<section class="section homepage-gallery">
  <div class="section-heading"><div><span class="eyebrow"><?= e(tr('Follow us')) ?></span><h2><?= e(tr('Learning content from our social channels')) ?></h2><p><?= e(tr('Watch short videos and updates from SkillSphere Nepal on TikTok, YouTube and Facebook.')) ?></p></div></div>
  <div class="social-grid">
    <?php foreach ($socialPosts as $socialPost): ?>
      <article class="social-card" data-platform="<?= e($socialPost['platform']) ?>">
        <div class="social-media-wrap">
          <?php if (!empty($socialPost['embed_url'])): ?>
            <div class="social-embed-wrap" data-embed="<?= e($socialPost['embed_url']) ?>">
              <?php if ($socialPost['thumbnail_path']): ?>
                <img src="<?= e(url($socialPost['thumbnail_path'])) ?>" alt="<?= e($socialPost['title']) ?>" loading="lazy" class="social-thumb">
              <?php else: ?>
                <div class="social-placeholder"><?= e(mb_strtoupper(mb_substr($socialPost['platform'], 0, 1))) ?></div>
              <?php endif; ?>
              <div class="social-play"><span>▶</span></div>
              <iframe class="social-embed" allowfullscreen style="display:none;"></iframe>
            </div>
          <?php elseif ($socialPost['thumbnail_path']): ?>
            <img src="<?= e(url($socialPost['thumbnail_path'])) ?>" alt="<?= e($socialPost['title']) ?>" loading="lazy" class="social-thumb">
            <div class="social-play"><span>▶</span></div>
          <?php else: ?>
            <div class="social-placeholder"><?= e(mb_strtoupper(mb_substr($socialPost['platform'], 0, 1))) ?></div>
          <?php endif; ?>
          <span class="social-badge"><?= e(ucfirst($socialPost['platform'])) ?></span>
        </div>
        <div class="social-body">
          <h3><?= e($socialPost['title']) ?></h3>
          <?php if (!empty($socialPost['embed_url'])): ?>
            <p><?= e(tr('Play video directly on this website')) ?></p>
          <?php endif; ?>
          <a class="btn btn-outline btn-full" href="<?= e($socialPost['video_url']) ?>" target="_blank" rel="noopener"><?= e(!empty($socialPost['embed_url']) ? tr('Open on ' . ucfirst($socialPost['platform'])) : tr('Watch video')) ?> →</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="section section-soft">
  <div class="section-heading"><div><span class="eyebrow"><?= e($settings['courses_eyebrow']) ?></span><h2><?= e($settings['courses_title']) ?></h2><p><?= e($settings['courses_description']) ?></p></div><a class="text-link" href="<?= url('courses.php') ?>"><?= e(tr('Browse catalogue')) ?> →</a></div>
  <div class="course-grid">
  <?php if ($courses): foreach ($courses as $course): ?>
    <article class="course-card"><div class="course-art art-purple <?= $course['thumbnail_path']?'has-image':'' ?>"><?php if($course['thumbnail_path']): ?><img src="<?= e(url($course['thumbnail_path'])) ?>" alt="<?= e(localized_row_value($course, 'title', 'title_ne')) ?>" loading="lazy"><?php else: ?><span><?= e(mb_strtoupper(mb_substr(localized_row_value($course, 'title', 'title_ne'),0,2))) ?></span><?php endif; ?></div><div class="course-body"><span class="tag"><?= e(localized_row_value($course, 'category_name', 'category_name_ne') ?: tr('Learning')) ?></span><h3><?= e(localized_row_value($course, 'title', 'title_ne')) ?></h3><p><?= e(mb_strimwidth(localized_row_value($course, 'description', 'description_ne'),0,105,'…')) ?></p><div class="course-meta"><span><?= e(tr(ucfirst($course['level']))) ?></span><strong><?= $course['price'] > 0 ? 'NPR '.number_format((float)$course['price']) : e(tr('Free')) ?></strong></div><a class="btn btn-dark btn-full" data-content-click-type="course" data-content-click-id="<?= (int)$course['id'] ?>" href="<?= url('course.php?slug='.urlencode($course['slug'])) ?>"><?= e(tr('View course')) ?></a></div></article>
  <?php endforeach; else: ?>
    <div class="empty-state"><div class="empty-icon">01</div><h3><?= e(tr('Courses are coming soon')) ?></h3><p><?= e(tr('Our first practical learning programs are being prepared. Check back shortly.')) ?></p></div>
  <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/content-recommendations.php'; ?>
<section class="ai-banner"><div><span class="eyebrow light-eyebrow"><?= e($settings['ai_eyebrow']) ?></span><h2><?= e($settings['ai_title']) ?></h2><p><?= e($settings['ai_description']) ?></p><a class="btn btn-light" href="<?= url('ai-tutor.php') ?>"><?= e($settings['ai_button']) ?> <span>→</span></a></div><div class="ai-bubble"><span>AI</span><p><?= e($settings['ai_prompt']) ?></p><small><?= e(tr('ASK AI · READY TO HELP')) ?></small></div></section>
<section class="section cta-section"><span class="eyebrow"><?= e($settings['institution_eyebrow']) ?></span><h2><?= e($settings['institution_title']) ?></h2><p><?= e($settings['institution_description']) ?></p><a class="btn btn-primary" href="<?= url('for-institutions.php') ?>"><?= e($settings['institution_button']) ?> →</a></section>
<?php require __DIR__ . '/includes/featured-articles.php'; ?>
<?php $featuredArticlePage = 'ask_ai'; require __DIR__ . '/includes/featured-articles.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
