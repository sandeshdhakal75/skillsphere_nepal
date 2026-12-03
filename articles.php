<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/articles.php';

$pageTitle = tr('Articles');
$pageStylesheets = ['assets/css/articles.css'];
$articles = db()->query(
    "SELECT id,slug,title_en,title_ne,excerpt_en,excerpt_ne,author_name,topic_key,topic_other,ai_summary_en,ai_summary_ne,published_at,created_at
     FROM articles WHERE status='published' ORDER BY published_at DESC,id DESC"
)->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="section article-section article-archive-section">
  <header class="article-archive-heading">
    <h1><?= e(tr('Articles')) ?></h1>
    <?php if (logged_in()): ?>
      <a class="btn btn-outline" href="<?= url('submit-article.php') ?>"><?= e(tr('Write an article')) ?></a>
    <?php else: ?>
      <a class="btn btn-outline" href="<?= url('login.php') ?>"><?= e(tr('Sign in to submit an article')) ?></a>
    <?php endif; ?>
  </header>
  <?php if ($articles): ?>
    <div class="article-grid">
      <?php foreach ($articles as $article): require __DIR__ . '/includes/article-card.php'; endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state"><h2><?= e(tr('No articles have been published yet.')) ?></h2><p><?= e(tr('Check back soon for new stories and ideas.')) ?></p></div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/content-recommendations.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
