<?php
$validFeaturePages = array_keys(article_feature_pages());
$featuredPage = $featuredArticlePage ?? '';
if (!in_array($featuredPage, $validFeaturePages, true)) {
    throw new InvalidArgumentException('Unsupported article feature page.');
}
$featuredStmt = db()->prepare(
    "SELECT id,slug,title_en,title_ne,excerpt_en,excerpt_ne,author_name,topic_key,topic_other,ai_summary_en,ai_summary_ne,published_at,created_at
     FROM articles WHERE status='published' AND feature_page=?
     ORDER BY published_at DESC,id DESC LIMIT 3"
);
$featuredStmt->execute([$featuredPage]);
$featuredArticles = $featuredStmt->fetchAll();
if ($featuredArticles):
?>
<section class="section article-section">
  <div class="section-heading">
    <div><span class="eyebrow"><?= e(tr('Featured articles')) ?></span><h2><?= e(tr('Ideas and stories from our community')) ?></h2></div>
    <a class="text-link" href="<?= url('articles.php') ?>"><?= e(tr('Browse all articles')) ?> →</a>
  </div>
  <div class="article-grid">
    <?php foreach ($featuredArticles as $article): require __DIR__ . '/article-card.php'; endforeach; ?>
  </div>
</section>
<?php endif; ?>
