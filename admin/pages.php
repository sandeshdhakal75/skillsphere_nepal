<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/public-page-fields.php';
require_permission('settings.manage');

$pdo = db();
$pageTitle = 'Manage public pages';
$pageStylesheets = ['assets/css/homepage.css'];
$fieldGroups = public_page_field_groups();
$contentByLanguage = [
    'en' => localized_site_content($pdo, 'pages', $fieldGroups, 'en'),
    'ne' => localized_site_content($pdo, 'pages', $fieldGroups, 'ne'),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $submittedContent = ['en' => [], 'ne' => []];
    $postedContent = $_POST['content'] ?? [];
    if (!is_array($postedContent) || !is_array($postedContent['en'] ?? null) || !is_array($postedContent['ne'] ?? null)) {
        $errors[] = 'Invalid public-page content.';
        $postedContent = ['en' => [], 'ne' => []];
    }
    foreach (['en', 'ne'] as $language) {
        foreach ($fieldGroups as $group) {
            foreach ($group['fields'] as $field) {
                $rawValue = $postedContent[$language][$field['key']] ?? null;
                if (!is_string($rawValue)) {
                    $errors[] = 'Enter both language versions for ' . strtolower($field['label']) . '.';
                    continue;
                }
                $value = trim($rawValue);
                if ($value === '' || mb_strlen($value) > $field['max']) {
                    $errors[] = $field['label'] . ' (' . strtoupper($language) . ') is required and must be no more than ' . $field['max'] . ' characters.';
                    continue;
                }
                $submittedContent[$language][$field['key']] = $value;
            }
        }
    }
    foreach (['en', 'ne'] as $language) {
        $contentByLanguage[$language] = array_merge($contentByLanguage[$language], $submittedContent[$language]);
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $saveSetting = $pdo->prepare(
                'INSERT INTO site_content_translations(content_key,language_code,content_value,updated_by) VALUES(?,?,?,?)
                 ON DUPLICATE KEY UPDATE content_value=VALUES(content_value),updated_by=VALUES(updated_by)'
            );
            foreach ($submittedContent as $language => $values) {
                foreach ($values as $key => $value) {
                    $saveSetting->execute(['pages.' . $key, $language, $value, (int)current_user()['id']]);
                }
            }
            audit_log('public_pages_updated', 'site_setting', 'public_pages');
            $pdo->commit();
            flash('success', 'Public page content updated.');
            header('Location: ' . url('admin/pages.php'));
            exit;
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Public page update failed: ' . $exception->getMessage());
            $errors[] = 'Public page content could not be saved. Check the server log for details.';
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page homepage-admin">
  <span class="eyebrow">SITE CONTENT</span>
  <h1>Manage public pages</h1>
  <p>Edit the public pages linked from the homepage in English and Nepali. Course listings, account access and the website information assistant remain connected to live site data.</p>
  <?php foreach ($errors as $error): ?><div class="form-error"><?= e($error) ?></div><?php endforeach; ?>
  <nav class="admin-section-jump" aria-label="Public-page sections">
    <?php foreach ($fieldGroups as $groupIndex => $group): ?><a href="#public-page-section-<?= (int)$groupIndex ?>"><?= e($group['title']) ?></a><?php endforeach; ?>
  </nav>
  <div class="homepage-admin-actions"><button class="btn btn-primary" type="submit" form="public-page-content-form">Save public pages</button></div>

  <form id="public-page-content-form" method="post" class="homepage-admin-form">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php foreach ($fieldGroups as $groupIndex => $group): ?>
      <section class="admin-form-card homepage-admin-group" id="public-page-section-<?= (int)$groupIndex ?>">
        <h2><?= e($group['title']) ?></h2>
        <p><?= e($group['description']) ?></p>
        <div class="admin-course-form">
          <?php foreach ($group['fields'] as $field): ?>
            <div class="bilingual-field <?= !empty($field['type']) && $field['type'] === 'textarea' ? 'full-field' : '' ?>">
              <label><?= e($field['label']) ?> — English
                <?php if (!empty($field['type']) && $field['type'] === 'textarea'): ?>
                  <textarea name="content[en][<?= e($field['key']) ?>]" rows="3" maxlength="<?= (int)$field['max'] ?>" required><?= e($contentByLanguage['en'][$field['key']]) ?></textarea>
                <?php else: ?>
                  <input type="text" name="content[en][<?= e($field['key']) ?>]" maxlength="<?= (int)$field['max'] ?>" value="<?= e($contentByLanguage['en'][$field['key']]) ?>" required>
                <?php endif; ?>
              </label>
              <label><?= e($field['label']) ?> — नेपाली
                <?php if (!empty($field['type']) && $field['type'] === 'textarea'): ?>
                  <textarea lang="ne" name="content[ne][<?= e($field['key']) ?>]" rows="3" maxlength="<?= (int)$field['max'] ?>" required><?= e($contentByLanguage['ne'][$field['key']]) ?></textarea>
                <?php else: ?>
                  <input lang="ne" type="text" name="content[ne][<?= e($field['key']) ?>]" maxlength="<?= (int)$field['max'] ?>" value="<?= e($contentByLanguage['ne'][$field['key']]) ?>" required>
                <?php endif; ?>
              </label>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
    <div class="homepage-admin-actions">
      <button class="btn btn-primary" type="submit">Save public pages</button>
      <a class="btn btn-outline" href="<?= url('courses.php') ?>" target="_blank" rel="noopener">Preview course catalogue ↗</a>
      <a class="btn btn-outline" href="<?= url('ai-tutor.php') ?>" target="_blank" rel="noopener">Preview Ask AI ↗</a>
      <a class="btn btn-outline" href="<?= url('for-institutions.php') ?>" target="_blank" rel="noopener">Preview institutions ↗</a>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
