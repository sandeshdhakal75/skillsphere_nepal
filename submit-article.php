<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/articles.php';
require_once __DIR__ . '/includes/article-ai-review.php';
require_login();

$pdo = db();
$userId = (int)current_user()['id'];
$errors = [];
$newImages = [];
$removedImagePaths = [];
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editArticle = null;
if ($editId) {
    $find = $pdo->prepare("SELECT * FROM articles WHERE id=? AND author_id=? AND status IN ('pending','rejected')");
    $find->execute([(int)$editId,$userId]);
    $editArticle = $find->fetch();
    if (!$editArticle) {
        http_response_code(404);
        $errors[] = tr('This submission cannot be edited.');
        $editId = null;
    }
}
$editArticleImages = $editArticle ? article_images($pdo, (int)$editArticle['id']) : [];

$fields = ['title_en','title_ne','excerpt_en','excerpt_ne','body_en','body_ne','author_name','topic_key','topic_other'];
$formValues = array_fill_keys($fields, '');
$formValues['topic_key'] = 'other';
if ($editArticle) {
    foreach ($fields as $field) $formValues[$field] = (string)$editArticle[$field];
}
$reviewHashForForm = article_review_hash($formValues);
$needsAiReview = !$editArticle
    || ($editArticle['ai_review_status'] ?? '') !== 'complete'
    || !hash_equals((string)($editArticle['ai_review_hash'] ?? ''), $reviewHashForForm);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') !== 'submit') {
        http_response_code(400);
        $errors[] = tr('Unsupported article action.');
    } else {
        $postedId = $_POST['article_id'] ?? '';
        $postedEditId = is_string($postedId) ? filter_var($postedId, FILTER_VALIDATE_INT) : false;
        if ($postedId !== '' && (!$postedEditId || $postedEditId < 1)) {
            $errors[] = tr('This submission cannot be edited.');
        } elseif (($editId && (int)$postedEditId !== (int)$editId) || (!$editId && $postedEditId)) {
            $errors[] = tr('This submission cannot be edited.');
        }

        foreach ($fields as $field) {
            $postedValue = $_POST[$field] ?? '';
            $formValues[$field] = is_string($postedValue) ? trim($postedValue) : '';
            if (preg_match('//u', $formValues[$field]) !== 1) {
                $errors[] = tr('Article text must use valid UTF-8 characters.');
            }
        }
        if (!array_key_exists($formValues['topic_key'], article_topics())) {
            $errors[] = tr('Select an article topic.');
        }
        if ($formValues['topic_key'] !== 'other') $formValues['topic_other'] = '';
        elseif ($formValues['topic_other'] === '' || mb_strlen($formValues['topic_other']) > 120) {
            $errors[] = tr('Enter a custom article topic of up to 120 characters.');
        }
        if ($formValues['title_en'] === '' || $formValues['title_ne'] === '' || mb_strlen($formValues['title_en']) > 160 || mb_strlen($formValues['title_ne']) > 160) {
            $errors[] = tr('Enter English and Nepali article titles (up to 160 characters each).');
        }
        if ($formValues['excerpt_en'] === '' || $formValues['excerpt_ne'] === '' || mb_strlen($formValues['excerpt_en']) > 500 || mb_strlen($formValues['excerpt_ne']) > 500) {
            $errors[] = tr('Enter English and Nepali summaries (up to 500 characters each).');
        }
        if ($formValues['body_en'] === '' || $formValues['body_ne'] === '' || mb_strlen($formValues['body_en']) > 20000 || mb_strlen($formValues['body_ne']) > 20000) {
            $errors[] = tr('Enter both article versions (up to 20,000 characters each).');
        }
        if (mb_strlen($formValues['author_name']) > 120) {
            $errors[] = tr('The public byline must be 120 characters or fewer.');
        }
        $reviewHashForForm = article_review_hash($formValues);
        $needsAiReview = !$editArticle
            || ($editArticle['ai_review_status'] ?? '') !== 'complete'
            || !hash_equals((string)($editArticle['ai_review_hash'] ?? ''), $reviewHashForForm);
        $aiReviewConsent = ($_POST['ai_review_consent'] ?? '') === '1';
        if (AI_API_KEY && AI_API_URL_CONFIGURED && $needsAiReview && !$aiReviewConsent) {
            $errors[] = tr('Confirm that the article may be processed by AI.');
        }
        $imageRemovalIds = [];
        try {
            $imageRemovalIds = article_image_removal_ids($_POST['remove_image_ids'] ?? null);
            if (!$editId && $imageRemovalIds) $errors[] = tr('Save the article before removing images.');
        } catch (RuntimeException $exception) {
            $errors[] = tr($exception->getMessage());
        }

        $submittedAt = $_SESSION['article_submission_at'] ?? [];
        if (!is_array($submittedAt)) $submittedAt = [];
        $recentSubmissions = array_values(array_filter(
            $submittedAt,
            static fn($time) => is_numeric($time) && (int)$time > time() - 600
        ));
        if (count($recentSubmissions) >= 3) {
            $errors[] = tr('Please wait before submitting another article.');
        }

        if (!$errors) {
            try {
                if (isset($_FILES['images'])) $newImages = store_article_images($_FILES['images']);
                $reviewData = null;
                $reviewStatus = 'unavailable';
                $reviewHash = null;
                $reviewedAt = null;
                if (!$needsAiReview && $editArticle) {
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
                    $reviewHash = $reviewHashForForm;
                    $reviewedAt = $editArticle['ai_reviewed_at'] ?: null;
                } elseif (AI_API_KEY && AI_API_URL_CONFIGURED && $aiReviewConsent) {
                    try {
                        $reviewData = review_article_with_ai($formValues, article_topic_label($formValues['topic_key'], $formValues['topic_other']));
                        $reviewStatus = 'complete';
                        $reviewHash = $reviewHashForForm;
                        $reviewedAt = date('Y-m-d H:i:s');
                    } catch (RuntimeException $exception) {
                        error_log('AI article review unavailable: ' . $exception->getMessage());
                    }
                }
                $reviewJson = $reviewData
                    ? json_encode($reviewData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                    : null;
                $pdo->beginTransaction();
                if ($editId) {
                    $check = $pdo->prepare("SELECT id FROM articles WHERE id=? AND author_id=? AND status IN ('pending','rejected') FOR UPDATE");
                    $check->execute([(int)$editId,$userId]);
                    if (!$check->fetchColumn()) throw new RuntimeException(tr('This submission cannot be edited.'));
                    $articleId = (int)$editId;
                }
                $slug = unique_article_slug($pdo, $formValues['title_en'], $editId ? (int)$editId : null);
                if ($editId) {
                    $save = $pdo->prepare(
                    "UPDATE articles SET slug=?,title_en=?,title_ne=?,excerpt_en=?,excerpt_ne=?,body_en=?,body_ne=?,author_name=?,topic_key=?,topic_other=?,ai_summary_en=?,ai_summary_ne=?,ai_authorship_estimate=?,ai_review_json=?,ai_review_hash=?,ai_review_status=?,ai_reviewed_at=?,status='pending',feature_page=NULL,reviewed_by=NULL,published_at=NULL WHERE id=? AND author_id=?"
                    );
                    $save->execute([
                        $slug,$formValues['title_en'],$formValues['title_ne'],$formValues['excerpt_en'],$formValues['excerpt_ne'],
                    $formValues['body_en'],$formValues['body_ne'],$formValues['author_name'],$formValues['topic_key'],
                    $formValues['topic_other'] !== '' ? $formValues['topic_other'] : null,
                    $reviewData['summary_en'] ?? null,$reviewData['summary_ne'] ?? null,
                    $reviewData['authorship_estimate'] ?? 'inconclusive',$reviewJson,$reviewHash,$reviewStatus,$reviewedAt,
                    (int)$editId,$userId,
                    ]);
                    audit_log('article_resubmitted', 'article', (string)$editId);
                } else {
                    $save = $pdo->prepare(
                        "INSERT INTO articles(slug,title_en,title_ne,excerpt_en,excerpt_ne,body_en,body_ne,author_name,topic_key,topic_other,ai_summary_en,ai_summary_ne,ai_authorship_estimate,ai_review_json,ai_review_hash,ai_review_status,ai_reviewed_at,author_id,status)
                         VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'pending')"
                    );
                    $save->execute([
                        $slug,$formValues['title_en'],$formValues['title_ne'],$formValues['excerpt_en'],$formValues['excerpt_ne'],
                        $formValues['body_en'],$formValues['body_ne'],$formValues['author_name'],$formValues['topic_key'],
                        $formValues['topic_other'] !== '' ? $formValues['topic_other'] : null,
                        $reviewData['summary_en'] ?? null,$reviewData['summary_ne'] ?? null,
                        $reviewData['authorship_estimate'] ?? 'inconclusive',$reviewJson,$reviewHash,$reviewStatus,$reviewedAt,$userId,
                    ]);
                    $articleId = (int)$pdo->lastInsertId();
                    audit_log('article_submitted', 'article', (string)$articleId);
                }
                if ($imageRemovalIds) {
                    $placeholders = implode(',', array_fill(0, count($imageRemovalIds), '?'));
                    $findImages = $pdo->prepare(
                        'SELECT id,image_path FROM article_images WHERE article_id=? AND id IN (' . $placeholders . ')'
                    );
                    $findImages->execute(array_merge([$articleId], $imageRemovalIds));
                    $imagesToRemove = $findImages->fetchAll();
                    if (count($imagesToRemove) !== count($imageRemovalIds)) {
                        throw new RuntimeException(tr('One or more selected images do not belong to this article.'));
                    }
                    foreach ($imagesToRemove as $image) $removedImagePaths[] = (string)$image['image_path'];
                    $remove = $pdo->prepare(
                        'DELETE FROM article_images WHERE article_id=? AND id IN (' . $placeholders . ')'
                    );
                    $remove->execute(array_merge([$articleId], $imageRemovalIds));
                }
                $nextImageOrder = (int)$pdo->query(
                    'SELECT COALESCE(MAX(sort_order),-1)+1 FROM article_images WHERE article_id=' . $articleId
                )->fetchColumn();
                $addImage = $pdo->prepare('INSERT INTO article_images(article_id,image_path,sort_order) VALUES(?,?,?)');
                foreach ($newImages as $imagePath) $addImage->execute([$articleId,$imagePath,$nextImageOrder++]);
                $pdo->commit();
                foreach ($removedImagePaths as $imagePath) remove_uploaded_image($imagePath, 'articles');
                $recentSubmissions[] = time();
                $_SESSION['article_submission_at'] = $recentSubmissions;
                $successMessage = tr('Your article was sent to the admin for review.');
                if ($reviewStatus !== 'complete') $successMessage .= ' ' . tr('AI review is unavailable; an administrator will review your submission manually.');
                flash('success', $successMessage);
                header('Location: ' . url('submit-article.php'));
                exit;
            } catch (RuntimeException $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                foreach ($newImages as $imagePath) remove_uploaded_image($imagePath, 'articles');
                $errors[] = tr($exception->getMessage());
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                foreach ($newImages as $imagePath) remove_uploaded_image($imagePath, 'articles');
                error_log('Article submission failed: ' . $exception->getMessage());
                $errors[] = tr('Your article could not be submitted. Please try again later.');
            }
        }
    }
}

$myArticles = $pdo->prepare(
    'SELECT id,slug,title_en,title_ne,status,created_at,updated_at FROM articles WHERE author_id=? ORDER BY created_at DESC,id DESC'
);
$myArticles->execute([$userId]);
$myArticles = $myArticles->fetchAll();
$pageTitle = tr('Write an article');
$pageStylesheets = ['assets/css/articles.css'];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero article-hero">
  <span class="eyebrow"><?= e(tr('COMMUNITY STORIES')) ?></span>
  <h1><?= e($editArticle ? tr('Edit article submission') : tr('Write an article')) ?></h1>
  <p><?= e(tr('Share practical ideas with the SkillSphere Nepal community. Both English and Nepali versions are required. Your submission is visible to you and admins while pending; after an admin publishes it, everyone can read it whether signed in or not.')) ?></p>
</section>
<section class="section article-submit-section">
  <?php foreach ($errors as $error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
  <div class="admin-form-card">
    <h2><?= e($editArticle ? tr('Edit submission') : tr('Article submission')) ?></h2>
    <form method="post" enctype="multipart/form-data" class="admin-course-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="submit">
      <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
      <?php if ($editArticle): ?><input type="hidden" name="article_id" value="<?= (int)$editArticle['id'] ?>"><?php endif; ?>
      <label><?= e(tr('Title — English')) ?><input name="title_en" maxlength="160" value="<?= e($formValues['title_en']) ?>" required></label>
      <label><?= e(tr('शीर्षक — नेपाली')) ?><input lang="ne" name="title_ne" maxlength="160" value="<?= e($formValues['title_ne']) ?>" required></label>
      <label><?= e(tr('Summary — English')) ?><textarea name="excerpt_en" rows="3" maxlength="500" required><?= e($formValues['excerpt_en']) ?></textarea></label>
      <label><?= e(tr('सारांश — नेपाली')) ?><textarea lang="ne" name="excerpt_ne" rows="3" maxlength="500" required><?= e($formValues['excerpt_ne']) ?></textarea></label>
      <label><?= e(tr('Article topic')) ?><select name="topic_key" id="articleTopic" required>
        <?php foreach (article_topics() as $topicKey => $topicLabel): ?>
          <option value="<?= e($topicKey) ?>" <?= $formValues['topic_key'] === $topicKey ? 'selected' : '' ?>><?= e(tr($topicLabel)) ?></option>
        <?php endforeach; ?>
      </select></label>
      <label id="customArticleTopic" <?= $formValues['topic_key'] !== 'other' ? 'hidden' : '' ?>><?= e(tr('Custom topic')) ?><input name="topic_other" maxlength="120" value="<?= e($formValues['topic_other']) ?>"></label>
      <label><?= e(tr('Article — English')) ?><textarea name="body_en" rows="12" maxlength="20000" required><?= e($formValues['body_en']) ?></textarea></label>
      <label><?= e(tr('लेख — नेपाली')) ?><textarea lang="ne" name="body_ne" rows="12" maxlength="20000" required><?= e($formValues['body_ne']) ?></textarea></label>
      <label><?= e(tr('Public byline (optional)')) ?><input name="author_name" maxlength="120" value="<?= e($formValues['author_name']) ?>" placeholder="<?= e(tr('A name or pen name shown only if the article is published')) ?>"></label>
      <div class="full-field article-ai-disclosure">
        <strong><?= e(tr('AI editorial review')) ?></strong>
        <p><?= e(tr('AI review is advisory. An administrator still decides whether an article is published.')) ?></p>
        <?php if (AI_API_KEY && AI_API_URL_CONFIGURED && $needsAiReview): ?>
          <p><?= e(tr('Article text will be sent to the configured AI provider for an editorial summary and review. Do not include private or sensitive personal information.')) ?></p>
          <label class="article-ai-consent"><input type="checkbox" name="ai_review_consent" value="1" <?= (($_POST['ai_review_consent'] ?? '') === '1') ? 'checked' : '' ?> required> <?= e(tr('I understand that AI will review my article.')) ?></label>
        <?php elseif (!AI_API_KEY || !AI_API_URL_CONFIGURED): ?>
          <p><?= e(tr('Automatic AI review requires an AI provider key and endpoint in the server configuration; an administrator will review your submission manually until they are set.')) ?></p>
        <?php endif; ?>
      </div>
      <label class="full-field"><?= e(tr('Article images (optional)')) ?><input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple><small><?= e(tr('Choose one or more JPEG, PNG, or WebP images, up to 5 MB each.')) ?></small></label>
      <?php if ($editArticleImages): ?>
        <div class="full-field article-image-admin-list"><strong><?= e(tr('Current article images')) ?></strong>
          <?php foreach ($editArticleImages as $image): ?><label class="article-image-admin-item"><img src="<?= e(url($image['image_path'])) ?>" alt="<?= e($formValues['title_en']) ?>" loading="lazy"><span><input type="checkbox" name="remove_image_ids[]" value="<?= (int)$image['id'] ?>"> <?= e(tr('Remove this image')) ?></span></label><?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="full-field course-form-actions"><button class="btn btn-primary" type="submit"><?= e(tr('Send to admin for review')) ?></button><a class="btn btn-outline" href="<?= url('articles.php') ?>"><?= e(tr('View articles')) ?></a></div>
    </form>
  </div>
  <div class="admin-form-card">
    <h2><?= e(tr('Your submissions')) ?></h2>
    <?php if ($myArticles): ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th><?= e(tr('Article')) ?></th><th><?= e(tr('Status')) ?></th><th><?= e(tr('Submitted')) ?></th><th><?= e(tr('Actions')) ?></th></tr></thead>
          <tbody>
            <?php foreach ($myArticles as $myArticle): ?>
              <?php $statusLabel = ['pending'=>'Pending review','published'=>'Published','rejected'=>'Needs changes','draft'=>'Draft'][$myArticle['status']] ?? ucfirst($myArticle['status']); ?>
              <tr>
                <td><?= e(localized_row_value($myArticle, 'title_en', 'title_ne')) ?></td>
                <td><?= e(tr($statusLabel)) ?></td>
                <td><?= e(date('Y-m-d', strtotime((string)$myArticle['created_at']))) ?></td>
                <td><?php if (in_array($myArticle['status'], ['pending','rejected'], true)): ?><a class="text-link" href="<?= url('submit-article.php?edit=' . (int)$myArticle['id']) ?>"><?= e(tr('Edit submission')) ?></a><?php elseif ($myArticle['status'] === 'published'): ?><a class="text-link" href="<?= url('article.php?slug=' . urlencode($myArticle['slug'])) ?>"><?= e(tr('View article')) ?></a><?php else: ?>—<?php endif; ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p><?= e(tr('You have not submitted any articles yet.')) ?></p>
    <?php endif; ?>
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
<?php require __DIR__ . '/includes/footer.php'; ?>
