<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/articles.php';
require_once __DIR__ . '/../includes/article-ai-review.php';
require_permission('settings.manage');

$pdo = db();
$errors = [];
$newImages = [];
$removedImagePaths = [];
$postText = static function(string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
};
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if (!$editId && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'save') {
    $postedId = $_POST['article_id'] ?? '';
    $editId = is_string($postedId) ? (filter_var($postedId, FILTER_VALIDATE_INT) ?: null) : null;
}
$editArticle = null;
if ($editId) {
    $find = $pdo->prepare('SELECT * FROM articles WHERE id=?');
    $find->execute([(int)$editId]);
    $editArticle = $find->fetch();
    if (!$editArticle) {
        http_response_code(404);
        $errors[] = 'Article not found.';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $action = $postText('action');
    try {
        if ($action === 'delete') {
            $postedId = $_POST['article_id'] ?? '';
            $id = is_string($postedId) ? filter_var($postedId, FILTER_VALIDATE_INT) : false;
            if (!$id || $id < 1) throw new RuntimeException('Select a valid article.');
            $images = article_images($pdo, (int)$id);
            $delete = $pdo->prepare('DELETE FROM articles WHERE id=?');
            $delete->execute([(int)$id]);
            if (!$delete->rowCount()) throw new RuntimeException('Article not found.');
            audit_log('article_deleted', 'article', (string)$id);
            foreach ($images as $image) remove_uploaded_image((string)$image['image_path'], 'articles');
            flash('success', 'Article deleted.');
            header('Location: ' . url('admin/articles.php'));
            exit;
        }
        if ($action !== 'save') throw new RuntimeException('Unsupported article action.');

        $postedId = $_POST['article_id'] ?? '';
        $id = is_string($postedId) ? filter_var($postedId, FILTER_VALIDATE_INT) : false;
        if ($postedId !== '' && (!$id || $id < 1)) {
            throw new RuntimeException('Invalid article identifier.');
        }
        $titleEn = $postText('title_en');
        $titleNe = $postText('title_ne');
        $excerptEn = $postText('excerpt_en');
        $excerptNe = $postText('excerpt_ne');
        $bodyEn = $postText('body_en');
        $bodyNe = $postText('body_ne');
        $authorName = $postText('author_name');
        $topicKey = $postText('topic_key');
        $topicOther = $postText('topic_other');
        $slugInput = $postText('slug');
        foreach ([$titleEn,$titleNe,$excerptEn,$excerptNe,$bodyEn,$bodyNe,$authorName,$topicKey,$topicOther,$slugInput] as $articleText) {
            if (preg_match('//u', $articleText) !== 1) throw new RuntimeException('Article text must use valid UTF-8 characters.');
        }
        $statusInput = $_POST['status'] ?? 'draft';
        $featurePageInput = $_POST['feature_page'] ?? '';
        if (!is_string($statusInput) || !is_string($featurePageInput)) {
            throw new RuntimeException('Select a valid article status and page placement.');
        }
        $status = $statusInput;
        $featurePage = trim($featurePageInput);

        if ($titleEn === '' || $titleNe === '' || mb_strlen($titleEn) > 160 || mb_strlen($titleNe) > 160) {
            throw new RuntimeException('Enter English and Nepali titles (up to 160 characters each).');
        }
        if ($excerptEn === '' || $excerptNe === '' || mb_strlen($excerptEn) > 500 || mb_strlen($excerptNe) > 500) {
            throw new RuntimeException('Enter English and Nepali summaries (up to 500 characters each).');
        }
        if ($bodyEn === '' || $bodyNe === '' || mb_strlen($bodyEn) > 20000 || mb_strlen($bodyNe) > 20000) {
            throw new RuntimeException('Enter both article versions (up to 20,000 characters each).');
        }
        if (mb_strlen($authorName) > 120) throw new RuntimeException('The byline must be 120 characters or fewer.');
        if (!array_key_exists($topicKey, article_topics())) throw new RuntimeException('Select a valid article topic.');
        if ($topicKey === 'other') {
            if ($topicOther === '' || mb_strlen($topicOther) > 120) throw new RuntimeException('Enter a custom article topic of up to 120 characters.');
        } else {
            $topicOther = '';
        }
        if (!in_array($status, ['draft','pending','published','rejected'], true)) {
            throw new RuntimeException('Select a valid article status.');
        }
        if ($featurePage !== '' && !array_key_exists($featurePage, article_feature_pages())) {
            throw new RuntimeException('Select a valid page for article placement.');
        }
        $imageRemovalIds = article_image_removal_ids($_POST['remove_image_ids'] ?? null);
        if (!$id && $imageRemovalIds) throw new RuntimeException('Save the article before removing images.');
        $slug = unique_article_slug($pdo, $slugInput !== '' ? $slugInput : $titleEn, $id ?: null);
        if (isset($_FILES['images'])) $newImages = store_article_images($_FILES['images']);

        $reviewContent = [
            'title_en' => $titleEn,
            'title_ne' => $titleNe,
            'excerpt_en' => $excerptEn,
            'excerpt_ne' => $excerptNe,
            'body_en' => $bodyEn,
            'body_ne' => $bodyNe,
            'topic_key' => $topicKey,
            'topic_other' => $topicOther,
        ];
        $reviewHashForSave = article_review_hash($reviewContent);
        $forceAiReview = ($_POST['regenerate_ai_review'] ?? '') === '1';
        $aiReviewConsent = ($_POST['ai_review_consent'] ?? '') === '1';
        $reviewData = null;
        $reviewStatus = 'unavailable';
        $reviewHash = null;
        $reviewedAt = null;
        if ($editArticle && !$forceAiReview
            && ($editArticle['ai_review_status'] ?? '') === 'complete'
            && hash_equals((string)($editArticle['ai_review_hash'] ?? ''), $reviewHashForSave)) {
            $reviewData = [
                'summary_en' => (string)$editArticle['ai_summary_en'],
                'summary_ne' => (string)$editArticle['ai_summary_ne'],
                'authorship_estimate' => (string)$editArticle['ai_authorship_estimate'],
                'review_flags' => [],
                'editorial_note' => '',
            ];
            $savedReview = json_decode((string)($editArticle['ai_review_json'] ?? ''), true);
            if (is_array($savedReview)) $reviewData = array_merge($reviewData, $savedReview);
            $reviewStatus = 'complete';
            $reviewHash = $reviewHashForSave;
            $reviewedAt = $editArticle['ai_reviewed_at'] ?: null;
        } elseif (AI_API_KEY && AI_API_URL_CONFIGURED && $aiReviewConsent) {
            try {
                $reviewData = review_article_with_ai($reviewContent, article_topic_label($topicKey, $topicOther));
                $reviewStatus = 'complete';
                $reviewHash = $reviewHashForSave;
                $reviewedAt = date('Y-m-d H:i:s');
            } catch (RuntimeException $exception) {
                error_log('AI article review unavailable: ' . $exception->getMessage());
            }
        }
        $reviewJson = $reviewData
            ? json_encode($reviewData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            : null;

        $pdo->beginTransaction();
        if ($id) {
            $save = $pdo->prepare(
                'UPDATE articles SET slug=?,title_en=?,title_ne=?,excerpt_en=?,excerpt_ne=?,body_en=?,body_ne=?,author_name=?,topic_key=?,topic_other=?,ai_summary_en=?,ai_summary_ne=?,ai_authorship_estimate=?,ai_review_json=?,ai_review_hash=?,ai_review_status=?,ai_reviewed_at=?,status=?,feature_page=?,reviewed_by=?,published_at=IF(?=\'published\',COALESCE(published_at,CURRENT_TIMESTAMP),NULL) WHERE id=?'
            );
            $save->execute([
                $slug,$titleEn,$titleNe,$excerptEn,$excerptNe,$bodyEn,$bodyNe,$authorName,$topicKey,$topicOther ?: null,
                $reviewData['summary_en'] ?? null,$reviewData['summary_ne'] ?? null,
                $reviewData['authorship_estimate'] ?? 'inconclusive',$reviewJson,$reviewHash,$reviewStatus,$reviewedAt,$status,
                $featurePage !== '' ? $featurePage : null,(int)current_user()['id'],$status,(int)$id,
            ]);
            if (!$save->rowCount()) {
                $check = $pdo->prepare('SELECT id FROM articles WHERE id=?');
                $check->execute([(int)$id]);
                if (!$check->fetchColumn()) throw new RuntimeException('Article not found.');
            }
            audit_log('article_updated', 'article', (string)$id);
        } else {
            $save = $pdo->prepare(
                'INSERT INTO articles(slug,title_en,title_ne,excerpt_en,excerpt_ne,body_en,body_ne,author_name,topic_key,topic_other,ai_summary_en,ai_summary_ne,ai_authorship_estimate,ai_review_json,ai_review_hash,ai_review_status,ai_reviewed_at,status,feature_page,reviewed_by,published_at)
                 VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,IF(?=\'published\',CURRENT_TIMESTAMP,NULL))'
            );
            $save->execute([
                $slug,$titleEn,$titleNe,$excerptEn,$excerptNe,$bodyEn,$bodyNe,$authorName,$topicKey,$topicOther ?: null,
                $reviewData['summary_en'] ?? null,$reviewData['summary_ne'] ?? null,
                $reviewData['authorship_estimate'] ?? 'inconclusive',$reviewJson,$reviewHash,$reviewStatus,$reviewedAt,$status,
                $featurePage !== '' ? $featurePage : null,(int)current_user()['id'],$status,
            ]);
            $id = (int)$pdo->lastInsertId();
            audit_log('article_created', 'article', (string)$id);
        }
        if ($imageRemovalIds) {
            $placeholders = implode(',', array_fill(0, count($imageRemovalIds), '?'));
            $findImages = $pdo->prepare(
                'SELECT id,image_path FROM article_images WHERE article_id=? AND id IN (' . $placeholders . ')'
            );
            $findImages->execute(array_merge([(int)$id], $imageRemovalIds));
            $imagesToRemove = $findImages->fetchAll();
            if (count($imagesToRemove) !== count($imageRemovalIds)) {
                throw new RuntimeException('One or more selected images do not belong to this article.');
            }
            foreach ($imagesToRemove as $image) $removedImagePaths[] = (string)$image['image_path'];
            $remove = $pdo->prepare(
                'DELETE FROM article_images WHERE article_id=? AND id IN (' . $placeholders . ')'
            );
            $remove->execute(array_merge([(int)$id], $imageRemovalIds));
        }
        $nextImageOrder = (int)$pdo->query(
            'SELECT COALESCE(MAX(sort_order),-1)+1 FROM article_images WHERE article_id=' . (int)$id
        )->fetchColumn();
        $addImage = $pdo->prepare('INSERT INTO article_images(article_id,image_path,sort_order) VALUES(?,?,?)');
        foreach ($newImages as $imagePath) $addImage->execute([(int)$id,$imagePath,$nextImageOrder++]);
        $pdo->commit();
        foreach ($removedImagePaths as $imagePath) remove_uploaded_image($imagePath, 'articles');
        $successMessage = 'Article saved.';
        if ($reviewStatus !== 'complete') $successMessage .= ' AI review is unavailable or was not requested; review the article manually before publishing.';
        flash('success', $successMessage);
        header('Location: ' . url('admin/articles.php?edit=' . (int)$id));
        exit;
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        foreach ($newImages as $imagePath) remove_uploaded_image($imagePath, 'articles');
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        foreach ($newImages as $imagePath) remove_uploaded_image($imagePath, 'articles');
        if ($exception->getCode() === '23000') {
            $errors[] = 'That article slug is already in use.';
        } else {
            error_log('Article save failed: ' . $exception->getMessage());
            $errors[] = 'The article could not be saved. Check the server log for details.';
        }
    }
}

$value = static function(string $key, string $fallback = '') use ($editArticle): string {
    if (array_key_exists($key, $_POST)) return is_string($_POST[$key]) ? $_POST[$key] : '';
    return (string)($editArticle[$key] ?? $fallback);
};
$articles = $pdo->query(
    'SELECT a.id,a.slug,a.title_en,a.title_ne,a.author_name,a.topic_key,a.topic_other,a.ai_review_status,a.status,a.feature_page,a.created_at,a.published_at,u.name AS submitter_name
     FROM articles a LEFT JOIN users u ON u.id=a.author_id
     ORDER BY FIELD(a.status,\'pending\',\'draft\',\'rejected\',\'published\'),a.created_at DESC,a.id DESC'
)->fetchAll();
$featurePages = article_feature_pages();
$pageTitle = 'Manage articles';
require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page">
  <span class="eyebrow">SITE CONTENT</span>
  <h1>Manage articles</h1>
  <p>All user submissions and admin articles appear here. Pending submissions are private until approved; published articles appear in the public archive for signed-in and signed-out visitors, with optional placement on a public page.</p>
  <?php foreach ($errors as $error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
  <details class="admin-form-card" id="article-form" data-admin-editor <?= $editArticle || $errors ? 'open' : '' ?>>
    <summary class="admin-editor-summary"><strong><?= $editArticle ? 'Edit article' : 'Add an article' ?></strong><small><?= $editArticle ? 'Update and publish this article' : 'Open to create a bilingual article' ?></small></summary>
    <?php if ($editArticle && !empty($editArticle['ai_summary_en'])): ?>
      <?php $savedAiReview = json_decode((string)($editArticle['ai_review_json'] ?? ''), true); ?>
      <div class="article-ai-report">
        <strong>AI editorial review</strong>
        <p><b>English summary:</b> <?= e((string)$editArticle['ai_summary_en']) ?></p>
        <p><b>Nepali summary:</b> <span lang="ne"><?= e((string)$editArticle['ai_summary_ne']) ?></span></p>
        <p><b>Authorship estimate:</b> <?= e(article_ai_authorship_labels()[$editArticle['ai_authorship_estimate']] ?? 'Inconclusive') ?>. This is uncertain and is not proof.</p>
        <?php if (is_array($savedAiReview) && !empty($savedAiReview['review_flags']) && is_array($savedAiReview['review_flags'])): ?>
          <strong>Items for human verification</strong>
          <ul><?php foreach ($savedAiReview['review_flags'] as $reviewFlag): if (!is_string($reviewFlag)) continue; ?><li><?= e($reviewFlag) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <p><?= e(tr('AI review is advisory. An administrator still decides whether an article is published.')) ?></p>
      </div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="admin-course-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
      <?php if ($editArticle): ?><input type="hidden" name="article_id" value="<?= (int)$editArticle['id'] ?>"><?php endif; ?>
      <label>Title — English<input name="title_en" maxlength="160" value="<?= e($value('title_en')) ?>" required></label>
      <label>Title — Nepali<input lang="ne" name="title_ne" maxlength="160" value="<?= e($value('title_ne')) ?>" required></label>
      <label>Summary — English<textarea name="excerpt_en" rows="3" maxlength="500" required><?= e($value('excerpt_en')) ?></textarea></label>
      <label>Summary — Nepali<textarea lang="ne" name="excerpt_ne" rows="3" maxlength="500" required><?= e($value('excerpt_ne')) ?></textarea></label>
      <?php $selectedTopic = $value('topic_key', (string)($editArticle['topic_key'] ?? 'other')); ?>
      <label>Article topic<select name="topic_key" id="articleTopic" required><?php foreach (article_topics() as $topicKey => $topicLabel): ?><option value="<?= e($topicKey) ?>" <?= $selectedTopic === $topicKey ? 'selected' : '' ?>><?= e(tr($topicLabel)) ?></option><?php endforeach; ?></select></label>
      <label id="customArticleTopic" <?= $selectedTopic !== 'other' ? 'hidden' : '' ?>>Custom topic<input name="topic_other" maxlength="120" value="<?= e($value('topic_other', (string)($editArticle['topic_other'] ?? ''))) ?>"></label>
      <label>Article — English<textarea name="body_en" rows="12" maxlength="20000" required><?= e($value('body_en')) ?></textarea></label>
      <label>Article — Nepali<textarea lang="ne" name="body_ne" rows="12" maxlength="20000" required><?= e($value('body_ne')) ?></textarea></label>
      <label>Public byline (optional)<input name="author_name" maxlength="120" value="<?= e($value('author_name')) ?>"></label>
      <div class="full-field article-ai-disclosure">
        <strong>AI editorial review</strong>
        <p><?= e(tr('AI review is advisory. An administrator still decides whether an article is published.')) ?></p>
        <?php if (AI_API_KEY && AI_API_URL_CONFIGURED): ?>
          <p>Article text and bilingual summaries are sent to the configured AI provider for review. Avoid private or sensitive personal information.</p>
          <label class="article-ai-consent"><input type="checkbox" name="ai_review_consent" value="1" <?= array_key_exists('ai_review_consent', $_POST) ? (($_POST['ai_review_consent'] ?? '') === '1' ? 'checked' : '') : 'checked' ?>> Send this article for AI review</label>
          <?php if ($editArticle && ($editArticle['ai_review_status'] ?? '') === 'complete'): ?>
            <label class="article-ai-consent"><input type="checkbox" name="regenerate_ai_review" value="1" <?= (($_POST['regenerate_ai_review'] ?? '') === '1') ? 'checked' : '' ?>> Regenerate even if the article text has not changed</label>
          <?php endif; ?>
        <?php else: ?>
          <p>Automatic AI review requires AI_API_KEY and AI_API_URL in the server environment. It will run on save once configured; review manually before publishing until then.</p>
        <?php endif; ?>
      </div>
      <label class="full-field">Article images (optional; JPEG, PNG, or WebP, up to 5 MB each)<input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple></label>
      <?php if ($editArticle): $editImages = article_images($pdo, (int)$editArticle['id']); ?>
        <?php if ($editImages): ?><div class="full-field article-image-admin-list"><strong>Current article images</strong><?php foreach ($editImages as $image): ?><label class="article-image-admin-item"><img src="<?= e(url($image['image_path'])) ?>" alt="<?= e($editArticle['title_en']) ?>" loading="lazy"><span><input type="checkbox" name="remove_image_ids[]" value="<?= (int)$image['id'] ?>"> Remove this image</span></label><?php endforeach; ?></div><?php endif; ?>
      <?php endif; ?>
      <label>Article URL slug<input name="slug" maxlength="191" value="<?= e($value('slug')) ?>" placeholder="Generated from English title if blank"></label>
      <label>Status<select name="status"><?php foreach (['draft'=>'Draft','pending'=>'Pending review','published'=>'Published','rejected'=>'Rejected'] as $statusValue => $statusLabel): ?><option value="<?= e($statusValue) ?>" <?= $value('status', $editArticle['status'] ?? 'draft') === $statusValue ? 'selected' : '' ?>><?= e($statusLabel) ?></option><?php endforeach; ?></select></label>
      <label>Feature on public page<select name="feature_page"><option value="">Archive only</option><?php foreach ($featurePages as $featureKey => $featureLabel): ?><option value="<?= e($featureKey) ?>" <?= $value('feature_page') === $featureKey ? 'selected' : '' ?>><?= e($featureLabel) ?></option><?php endforeach; ?></select></label>
      <div class="full-field course-form-actions">
        <button class="btn btn-primary" type="submit">Save article</button>
        <?php if ($editArticle): ?><a class="btn btn-outline" href="<?= url('admin/articles.php') ?>">Add new</a><?php endif; ?>
      </div>
    </form>
  </details>
  <div class="admin-form-card" data-admin-list>
    <h2>All articles and submissions</h2>
    <div class="admin-list-toolbar">
      <label>Search articles<input type="search" data-admin-list-search placeholder="Title, author or submitter"></label>
      <label>Status<select data-admin-list-filter="status"><option value="">All statuses</option><?php foreach (['pending','draft','published','rejected'] as $status): ?><option value="<?= e($status) ?>"><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select></label>
      <span data-admin-list-count aria-live="polite"></span>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Title / topic</th><th>Status</th><th>AI review</th><th>Page placement</th><th>Author / submitter</th><th>Actions</th></tr></thead>
        <tbody data-admin-list-items>
          <?php foreach ($articles as $article): ?>
            <tr data-admin-list-item data-status="<?= e($article['status']) ?>" data-search="<?= e(mb_strtolower($article['title_en'].' '.$article['title_ne'].' '.($article['author_name'] ?: ($article['submitter_name'] ?? '')))) ?>">
              <td><?= e($article['title_en']) ?><br><span lang="ne"><?= e($article['title_ne']) ?></span><br><small><?= e(article_topic_label((string)$article['topic_key'], (string)($article['topic_other'] ?? ''))) ?></small></td>
              <td><?= e(ucfirst($article['status'])) ?></td>
              <td><?= e(ucfirst(str_replace('_', ' ', $article['ai_review_status']))) ?></td>
              <td><?= e($featurePages[$article['feature_page']] ?? 'Articles archive') ?></td>
              <td><?= e($article['author_name'] ?: ($article['submitter_name'] ?: 'SkillSphere Nepal')) ?></td>
              <td><div class="admin-row-actions">
                <a class="text-link" href="<?= url('admin/articles.php?edit=' . (int)$article['id']) ?>">Review / edit</a>
                <form method="post" class="content-delete-form" onsubmit="return confirm('Delete this article permanently?')">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="article_id" value="<?= (int)$article['id'] ?>">
                  <button class="text-link" type="submit">Delete</button>
                </form>
              </div></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$articles): ?><tr><td colspan="6">No articles or submissions yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <p data-admin-list-empty hidden>No articles match those filters.</p>
  </div>
</section>
<script>
(() => {
  const topic = document.getElementById('articleTopic');
  const custom = document.getElementById('customArticleTopic');
  const input = custom.querySelector('input');
  const update = () => {
    const visible = topic.value === 'other';
    custom.hidden = !visible;
    input.required = visible;
  };
  topic.addEventListener('change', update);
  update();
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
