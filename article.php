<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/articles.php';

$slug = $_GET['slug'] ?? '';
$article = null;
if (is_string($slug) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
    $find = db()->prepare(
        "SELECT id,slug,title_en,title_ne,excerpt_en,excerpt_ne,body_en,body_ne,author_name,topic_key,topic_other,ai_summary_en,ai_summary_ne,ai_authorship_estimate,published_at,created_at
         FROM articles WHERE slug=? AND status='published' LIMIT 1"
    );
    $find->execute([$slug]);
    $article = $find->fetch() ?: null;
}
$articleImages = $article ? article_images(db(), (int)$article['id']) : [];
if (!$article) http_response_code(404);
$pageTitle = $article ? localized_row_value($article, 'title_en', 'title_ne') : tr('Article not found.');
$pageStylesheets = ['assets/css/articles.css'];
require __DIR__ . '/includes/header.php';
?>
<section class="section article-detail-section">
  <?php if (!$article): ?>
    <div class="empty-state"><h1><?= e(tr('Article not found.')) ?></h1><p><?= e(tr('This article may have been removed or is not published yet.')) ?></p><a class="btn btn-primary" href="<?= url('articles.php') ?>"><?= e(tr('Back to articles')) ?></a></div>
  <?php else: ?>
    <?php $articleTitle = localized_row_value($article, 'title_en', 'title_ne'); $articleExcerpt = localized_row_value($article, 'excerpt_en', 'excerpt_ne'); $articleBody = localized_row_value($article, 'body_en', 'body_ne'); $articleDate = $article['published_at'] ?: $article['created_at']; ?>
    <a class="text-link" href="<?= url('articles.php') ?>">← <?= e(tr('Back to articles')) ?></a>
    <article class="article-detail">
      <header class="article-detail-header">
        <span class="eyebrow"><?= e(article_topic_label((string)$article['topic_key'], (string)($article['topic_other'] ?? ''))) ?></span>
        <h1><?= e($articleTitle) ?></h1>
        <p class="article-detail-excerpt"><?= e($articleExcerpt) ?></p>
        <div class="article-byline"><time datetime="<?= e($articleDate) ?>"><?= e(date('M j, Y', strtotime((string)$articleDate))) ?></time><?php if (trim((string)$article['author_name']) !== ''): ?><span><?= e(tr('By')) ?> <?= e($article['author_name']) ?></span><?php endif; ?></div>
      </header>
      <?php
        $aiSummary = localized_row_value($article, 'ai_summary_en', 'ai_summary_ne');
        $authorshipLabels = article_ai_authorship_labels();
        $authorshipEstimate = $authorshipLabels[$article['ai_authorship_estimate']] ?? 'Inconclusive';
      ?>
      <?php if (trim((string)$aiSummary) !== ''): ?>
        <aside class="article-ai-summary" aria-label="<?= e(tr('AI-generated summary')) ?>">
          <strong><?= e(tr('AI-generated summary')) ?></strong>
          <p><?= e($aiSummary) ?></p>
          <small><?= e(tr('AI summary is for convenience and may be inaccurate. Review the full article.')) ?></small>
        </aside>
      <?php endif; ?>
      <aside class="article-ai-authorship">
        <strong><?= e(tr('AI authorship estimate')) ?>:</strong>
        <span><?= e(tr($authorshipEstimate)) ?></span>
        <small><?= e(tr('This AI authorship estimate is uncertain and is not proof.')) ?></small>
      </aside>
      <div class="article-body"><?= nl2br(e($articleBody)) ?></div>
      <?php if ($articleImages): ?>
        <div class="article-image-gallery">
          <?php foreach ($articleImages as $image): ?>
            <figure><img src="<?= e(url($image['image_path'])) ?>" alt="<?= e($articleTitle) ?>" loading="lazy"></figure>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </article>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
