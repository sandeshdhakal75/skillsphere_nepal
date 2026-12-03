<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/uploads.php';
require_once __DIR__ . '/../includes/homepage-fields.php';
require_permission('settings.manage');

$pdo = db();
$pageTitle = 'Edit homepage';
$pageStylesheets = ['assets/css/homepage.css'];
$fieldGroups = homepage_field_groups();

$settingsByLanguage = [
    'en' => localized_site_content($pdo, 'homepage', $fieldGroups, 'en'),
    'ne' => localized_site_content($pdo, 'homepage', $fieldGroups, 'ne'),
];
$imageSetting = $pdo->query("SELECT setting_value FROM site_settings WHERE setting_key='homepage_hero_image'")->fetchColumn();
$heroImage = is_string($imageSetting) && preg_match('~^uploads/homepage/[a-f0-9]{32}\.(?:jpg|png|webp)$~', $imageSetting) ? $imageSetting : null;
$backgroundImagesEnabled = (string)($pdo->query("SELECT setting_value FROM site_settings WHERE setting_key='background_images_enabled'")->fetchColumn() ?? '1') === '1';
$categories = $pdo->query('SELECT id, name, name_ne, slug, description, description_ne FROM categories WHERE is_active=1 ORDER BY sort_order, name')->fetchAll();
$categoryValues = [];
foreach ($categories as $category) {
    $categoryValues[(int)$category['id']] = [
        'name_en' => $category['name'],
        'name_ne' => (string)($category['name_ne'] ?? ''),
        'description_en' => (string)($category['description'] ?? ''),
        'description_ne' => (string)($category['description_ne'] ?? ''),
    ];
}
$errors = [];
$newImage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $submittedSettings = ['en' => [], 'ne' => []];
    $postedSettings = $_POST['settings'] ?? [];
    if (!is_array($postedSettings) || !is_array($postedSettings['en'] ?? null) || !is_array($postedSettings['ne'] ?? null)) {
        $errors[] = 'Invalid homepage content.';
        $postedSettings = ['en' => [], 'ne' => []];
    }
    foreach (['en', 'ne'] as $language) {
        foreach ($fieldGroups as $group) {
            foreach ($group['fields'] as $field) {
                $rawValue = $postedSettings[$language][$field['key']] ?? null;
                if (!is_string($rawValue)) {
                    $errors[] = 'Enter both language versions for ' . strtolower($field['label']) . '.';
                    continue;
                }
                $value = trim($rawValue);
                if ($value === '' || mb_strlen($value) > $field['max']) {
                    $errors[] = $field['label'] . ' (' . strtoupper($language) . ') is required and must be no more than ' . $field['max'] . ' characters.';
                    continue;
                }
                $submittedSettings[$language][$field['key']] = $value;
            }
        }
    }
    foreach (['en', 'ne'] as $language) {
        $settingsByLanguage[$language] = array_merge($settingsByLanguage[$language], $submittedSettings[$language]);
    }

    $postedNames = $_POST['category_name'] ?? [];
    $postedDescriptions = $_POST['category_description'] ?? [];
    if (!is_array($postedNames) || !is_array($postedDescriptions)
        || !is_array($postedNames['en'] ?? null) || !is_array($postedNames['ne'] ?? null)
        || !is_array($postedDescriptions['en'] ?? null) || !is_array($postedDescriptions['ne'] ?? null)) {
        $errors[] = 'Invalid learning-area information.';
        $postedNames = ['en' => [], 'ne' => []];
        $postedDescriptions = ['en' => [], 'ne' => []];
    }
    foreach ($categories as $category) {
        $categoryId = (int)$category['id'];
        foreach (['en', 'ne'] as $language) {
            $name = $postedNames[$language][$categoryId] ?? null;
            $description = $postedDescriptions[$language][$categoryId] ?? null;
            if (!is_string($name) || !is_string($description)) {
                $errors[] = 'Enter English and Nepali names and descriptions for each learning area.';
                continue;
            }
            $name = trim($name);
            $description = trim($description);
            if ($name === '' || mb_strlen($name) > 100 || mb_strlen($description) > 500) {
                $errors[] = 'Learning-area names are required (up to 100 characters); descriptions must be 500 characters or fewer.';
                continue;
            }
            $categoryValues[$categoryId]['name_' . $language] = $name;
            $categoryValues[$categoryId]['description_' . $language] = $description;
        }
    }

    $clearImage = ($_POST['remove_hero_image'] ?? '') === '1';
    if (!$errors && isset($_FILES['hero_image'])) {
        try {
            $newImage = store_uploaded_image($_FILES['hero_image'], 'homepage');
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }

    if (!$errors) {
        $imagePath = $newImage ?: $heroImage;
        if (!$newImage && $clearImage) $imagePath = null;
        try {
            $pdo->beginTransaction();
            $saveSetting = $pdo->prepare(
                'INSERT INTO site_content_translations(content_key,language_code,content_value,updated_by) VALUES(?,?,?,?)
                 ON DUPLICATE KEY UPDATE content_value=VALUES(content_value),updated_by=VALUES(updated_by)'
            );
            foreach ($submittedSettings as $language => $values) {
                foreach ($values as $key => $value) {
                    $saveSetting->execute(['homepage.' . $key, $language, $value, (int)current_user()['id']]);
                }
            }
            $saveSetting->execute(['homepage_hero_image', $imagePath ?? '', (int)current_user()['id']]);

            $saveBg = $pdo->prepare(
                'INSERT INTO site_settings(setting_key,setting_value,updated_by) VALUES(?,?,?)
                 ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by)'
            );
            $saveBg->execute(['background_images_enabled', isset($_POST['background_images_enabled']) ? '1' : '0', (int)current_user()['id']]);

            $saveCategory = $pdo->prepare('UPDATE categories SET name=?,name_ne=?,description=?,description_ne=? WHERE id=? AND is_active=1');
            foreach ($categoryValues as $categoryId => $value) {
                $saveCategory->execute([$value['name_en'], $value['name_ne'], $value['description_en'] ?: null, $value['description_ne'] ?: null, $categoryId]);
            }
            audit_log('homepage_updated', 'site_setting', 'homepage');
            $pdo->commit();
            if ($heroImage && $heroImage !== $imagePath) remove_uploaded_image($heroImage, 'homepage');
            flash('success', 'Homepage content updated.');
            header('Location: ' . url('admin/homepage.php'));
            exit;
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($newImage) remove_uploaded_image($newImage, 'homepage');
            error_log('Homepage update failed: ' . $exception->getMessage());
            $errors[] = 'Homepage content could not be saved. Check the server log for details.';
        }
    } elseif ($newImage) {
        remove_uploaded_image($newImage, 'homepage');
    }
}

require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page homepage-admin">
  <span class="eyebrow">SITE CONTENT</span>
  <h1>Edit homepage</h1>
  <p>Update homepage copy and learning-area descriptions in English and Nepali. Changes appear on the public homepage after saving.</p>
  <?php foreach ($errors as $error): ?><div class="form-error"><?= e($error) ?></div><?php endforeach; ?>
  <nav class="admin-section-jump" aria-label="Homepage sections">
    <?php foreach ($fieldGroups as $groupIndex => $group): ?><a href="#homepage-section-<?= (int)$groupIndex ?>"><?= e($group['title']) ?></a><?php endforeach; ?>
    <a href="#homepage-section-hero">Hero image</a>
    <a href="#homepage-section-background">Background images</a>
    <a href="<?= url('admin/social-media.php') ?>">Manage social media posts ↗</a>
  </nav>
  <div class="homepage-admin-actions"><button class="btn btn-primary" type="submit" form="homepage-content-form">Save homepage</button><a class="btn btn-outline" href="<?= url('index.php') ?>" target="_blank" rel="noopener">Preview homepage ↗</a><a class="btn btn-outline" href="<?= url('admin/social-media.php') ?>">Manage social media posts ↗</a></div>

  <form id="homepage-content-form" method="post" enctype="multipart/form-data" class="homepage-admin-form">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
    <?php foreach ($fieldGroups as $groupIndex => $group): ?>
      <section class="admin-form-card homepage-admin-group" id="homepage-section-<?= (int)$groupIndex ?>">
        <h2><?= e($group['title']) ?></h2>
        <p><?= e($group['description']) ?></p>
        <?php if ($group['fields']): ?>
          <div class="admin-course-form">
            <?php foreach ($group['fields'] as $field): ?>
              <div class="bilingual-field <?= !empty($field['type']) && $field['type'] === 'textarea' ? 'full-field' : '' ?>">
                <label><?= e($field['label']) ?> — English
                  <?php if (!empty($field['type']) && $field['type'] === 'textarea'): ?>
                    <textarea name="settings[en][<?= e($field['key']) ?>]" rows="3" maxlength="<?= (int)$field['max'] ?>" required><?= e($settingsByLanguage['en'][$field['key']]) ?></textarea>
                  <?php else: ?>
                    <input type="text" name="settings[en][<?= e($field['key']) ?>]" maxlength="<?= (int)$field['max'] ?>" value="<?= e($settingsByLanguage['en'][$field['key']]) ?>" required>
                  <?php endif; ?>
                </label>
                <label><?= e($field['label']) ?> — नेपाली
                  <?php if (!empty($field['type']) && $field['type'] === 'textarea'): ?>
                    <textarea lang="ne" name="settings[ne][<?= e($field['key']) ?>]" rows="3" maxlength="<?= (int)$field['max'] ?>" required><?= e($settingsByLanguage['ne'][$field['key']]) ?></textarea>
                  <?php else: ?>
                    <input lang="ne" type="text" name="settings[ne][<?= e($field['key']) ?>]" maxlength="<?= (int)$field['max'] ?>" value="<?= e($settingsByLanguage['ne'][$field['key']]) ?>" required>
                  <?php endif; ?>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if ($group['title'] === 'Learning areas' && $categories): ?>
          <div class="homepage-category-editor">
            <?php foreach ($categories as $category): $categoryId = (int)$category['id']; ?>
              <div class="homepage-category-row">
                <label>Learning area name — English<input name="category_name[en][<?= $categoryId ?>]" maxlength="100" value="<?= e($categoryValues[$categoryId]['name_en']) ?>" required></label>
                <label>विषयको नाम — नेपाली<input lang="ne" name="category_name[ne][<?= $categoryId ?>]" maxlength="100" value="<?= e($categoryValues[$categoryId]['name_ne']) ?>" required></label>
                <label>Description — English<textarea name="category_description[en][<?= $categoryId ?>]" rows="2" maxlength="500"><?= e($categoryValues[$categoryId]['description_en']) ?></textarea></label>
                <label>विवरण — नेपाली<textarea lang="ne" name="category_description[ne][<?= $categoryId ?>]" rows="2" maxlength="500"><?= e($categoryValues[$categoryId]['description_ne']) ?></textarea></label>
              </div>
            <?php endforeach; ?>
          </div>
          <?php if (user_has_permission('courses.manage')): ?><p><a class="btn btn-outline" href="<?= url('admin/categories.php') ?>">Manage learning areas, add new ones or remove existing ones →</a></p><?php endif; ?>
        <?php elseif ($group['title'] === 'Learning areas'): ?>
          <p class="muted">There are no active learning areas to edit.</p>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>

    <section class="admin-form-card homepage-admin-group" id="homepage-section-hero">
      <h2>Hero image</h2>
      <p>Optional JPEG, PNG or WebP image, up to 5 MB. A wide image works best.</p>
      <?php if ($heroImage): ?>
        <div class="homepage-admin-image">
          <img src="<?= e(url($heroImage)) ?>" alt="Current homepage hero image">
          <label><input type="checkbox" name="remove_hero_image" value="1"> Remove current image (a newly uploaded image takes priority)</label>
        </div>
      <?php endif; ?>
      <label class="homepage-upload">Upload hero image<input type="file" name="hero_image" accept="image/jpeg,image/png,image/webp"></label>
      <a class="btn btn-outline" href="<?= url('admin/homepage-images.php') ?>">Manage homepage gallery images</a>
    </section>

    <section class="admin-form-card homepage-admin-group" id="homepage-section-background">
      <h2>Background images</h2>
      <p>Full-screen background images shown on every page. Visitors can click anywhere to change the image.</p>
      <label><span><input type="checkbox" name="background_images_enabled" value="1" <?= $backgroundImagesEnabled ? 'checked' : '' ?>> Enable background images on website</span></label>
      <p class="muted">When enabled, active images from <a href="<?= url('admin/background-images.php') ?>">Manage background images</a> appear on all pages.</p>
      <p class="muted">Add social media videos (TikTok, YouTube, Facebook) from <a href="<?= url('admin/social-media.php') ?>">Manage social media posts</a> — they appear on the homepage.</p>
    </section>

    <div class="homepage-admin-actions">
      <button class="btn btn-primary" type="submit">Save homepage</button>
      <a class="btn btn-outline" href="<?= url('index.php') ?>" target="_blank" rel="noopener">Preview homepage ↗</a>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
