<?php
require_once __DIR__ . '/content-clicks.php';
$contentRecommendations = personalized_content_recommendations(db());
if ($contentRecommendations):
?>
<section class="section personalized-recommendations" aria-labelledby="personalizedRecommendationsTitle">
  <div class="section-heading">
    <div><span class="eyebrow"><?= e(tr('A NEXT STEP FOR YOU')) ?></span><h2 id="personalizedRecommendationsTitle"><?= e(tr('Recommended for you')) ?></h2></div>
  </div>
  <div class="recommendation-grid">
    <?php foreach ($contentRecommendations as $recommendation): ?>
      <article class="recommendation-card">
        <span class="tag"><?= e(tr($recommendation['type'])) ?></span>
        <h3><a href="<?= e($recommendation['url']) ?>"><?= e($recommendation['title']) ?></a></h3>
        <?php if ($recommendation['subtitle'] !== ''): ?><p><?= e($recommendation['subtitle']) ?></p><?php endif; ?>
        <small><?= e(tr($recommendation['reason'])) ?></small>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
