<?php
$articleTitle = localized_row_value($article, 'title_en', 'title_ne');
$articleExcerpt = localized_row_value($article, 'excerpt_en', 'excerpt_ne');
$articleDate = $article['published_at'] ?: $article['created_at'];
?>
<article class="article-card">
  <div class="article-card-content">
    <time datetime="<?= e($articleDate) ?>"><?= e(date('M j, Y', strtotime((string)$articleDate))) ?></time>
    <span class="article-topic"><?= e(article_topic_label((string)($article['topic_key'] ?? 'other'), (string)($article['topic_other'] ?? ''))) ?></span>
    <h3><a data-content-click-type="article" data-content-click-id="<?= (int)$article['id'] ?>" href="<?= url('article.php?slug=' . urlencode((string)$article['slug'])) ?>"><?= e($articleTitle) ?></a></h3>
    <?php $cardAiSummary = localized_row_value($article, 'ai_summary_en', 'ai_summary_ne'); ?>
    <?php if (trim((string)$cardAiSummary) !== ''): ?><p class="article-card-ai-summary"><strong><?= e(tr('AI-generated summary')) ?>:</strong> <?= e($cardAiSummary) ?></p><?php endif; ?>
    <p><?= e($articleExcerpt) ?></p>
    <?php if (trim((string)$article['author_name']) !== ''): ?><small class="article-author"><?= e(tr('By')) ?> <?= e($article['author_name']) ?></small><?php endif; ?>
    <a class="text-link" data-content-click-type="article" data-content-click-id="<?= (int)$article['id'] ?>" href="<?= url('article.php?slug=' . urlencode((string)$article['slug'])) ?>"><?= e(tr('Read article')) ?> →</a>
  </div>
</article>
