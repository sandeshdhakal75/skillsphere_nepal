<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/footer-fields.php';
require_permission('settings.manage');

$pdo = db();
$pageTitle = 'Edit footer';
$fieldGroups = footer_field_groups();
$settingsByLanguage = [
    'en' => localized_site_content($pdo, 'footer', $fieldGroups, 'en'),
    'ne' => localized_site_content($pdo, 'footer', $fieldGroups, 'ne'),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $submittedSettings = ['en' => [], 'ne' => []];
    $postedSettings = $_POST['settings'] ?? [];
    if (!is_array($postedSettings) || !is_array($postedSettings['en'] ?? null) || !is_array($postedSettings['ne'] ?? null)) {
        $errors[] = 'Invalid footer content.';
        $postedSettings = ['en' => [], 'ne' => []];
    }

    foreach (['en', 'ne'] as $language) {
        foreach ($fieldGroups as $group) {
            foreach ($group['fields'] as $field) {
                $rawValue = $postedSettings[$language][$field['key']] ?? null;
                if (!is_string($rawValue)) {
                    $errors[] = 'Enter both language versions for the footer tagline.';
                    continue;
                }
                $value = trim($rawValue);
                if ($value === '' || mb_strlen($value) > $field['max']) {
                    $errors[] = 'Footer tagline (' . strtoupper($language) . ') is required and must be no more than ' . $field['max'] . ' characters.';
                    continue;
                }
                $submittedSettings[$language][$field['key']] = $value;
            }
        }
    }
    foreach (['en', 'ne'] as $language) {
        $settingsByLanguage[$language] = array_merge($settingsByLanguage[$language], $submittedSettings[$language]);
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $save = $pdo->prepare(
                'INSERT INTO site_content_translations(content_key,language_code,content_value,updated_by) VALUES(?,?,?,?)
                 ON DUPLICATE KEY UPDATE content_value=VALUES(content_value),updated_by=VALUES(updated_by)'
            );
            foreach ($submittedSettings as $language => $values) {
                foreach ($values as $key => $value) {
                    $save->execute(['footer.' . $key, $language, $value, (int)current_user()['id']]);
                }
            }
            audit_log('footer_updated', 'site_content', 'footer');
            $pdo->commit();
            flash('success', 'Footer content updated.');
            header('Location: ' . url('admin/footer.php'));
            exit;
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Footer update failed: ' . $exception->getMessage());
            $errors[] = 'Footer content could not be saved. Check the server log for details.';
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page homepage-admin">
  <span class="eyebrow">SITE CONTENT</span>
  <h1>Edit footer</h1>
  <p>Update the footer introduction in English and Nepali, or manage its links separately.</p>
  <?php foreach ($errors as $error): ?><div class="form-error"><?= e($error) ?></div><?php endforeach; ?>
  <div class="homepage-admin-actions"><button class="btn btn-primary" type="submit" form="footer-content-form">Save footer</button><a class="btn btn-outline" href="<?= url('index.php') ?>#site-footer" target="_blank" rel="noopener">Preview website footer ↗</a><a class="btn btn-outline" href="<?= url('admin/navigation.php') ?>">Manage footer links</a></div>
  <form id="footer-content-form" method="post" class="homepage-admin-form">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php foreach ($fieldGroups as $group): ?>
      <section class="admin-form-card homepage-admin-group">
        <h2><?= e($group['title']) ?></h2>
        <p><?= e($group['description']) ?></p>
        <div class="admin-course-form">
          <?php foreach ($group['fields'] as $field): ?>
            <div class="bilingual-field full-field">
              <label><?= e($field['label']) ?> — English
                <textarea name="settings[en][<?= e($field['key']) ?>]" rows="3" maxlength="<?= (int)$field['max'] ?>" required><?= e($settingsByLanguage['en'][$field['key']]) ?></textarea>
              </label>
              <label><?= e($field['label']) ?> — नेपाली
                <textarea lang="ne" name="settings[ne][<?= e($field['key']) ?>]" rows="3" maxlength="<?= (int)$field['max'] ?>" required><?= e($settingsByLanguage['ne'][$field['key']]) ?></textarea>
              </label>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
    <div class="homepage-admin-actions">
      <button class="btn btn-primary" type="submit">Save footer</button>
      <a class="btn btn-outline" href="<?= url('admin/navigation.php') ?>">Manage footer links</a>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
