<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/categories.php';
require_permission('courses.manage');

$pdo = db();
$errors = [];
$actionValue = $_POST['action'] ?? '';
$action = is_string($actionValue) ? $actionValue : '';
$rawEditId = $action === 'save' ? ($_POST['category_id'] ?? '') : ($_GET['edit'] ?? '');
$editId = $rawEditId !== '' ? filter_var($rawEditId, FILTER_VALIDATE_INT) : null;
$editCategory = null;

if ($editId !== null && (!$editId || $editId < 1)) {
    http_response_code(400);
    $errors[] = 'Invalid learning-area identifier.';
    $editId = null;
} elseif ($editId) {
    $find = $pdo->prepare('SELECT * FROM categories WHERE id=?');
    $find->execute([(int)$editId]);
    $editCategory = $find->fetch();
    if (!$editCategory) {
        http_response_code(404);
        $errors[] = 'Learning area not found.';
        $editId = null;
    }
}

$postText = static function(string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    try {
        if ($action === 'delete') {
            $postedId = $_POST['category_id'] ?? '';
            $id = is_string($postedId) ? filter_var($postedId, FILTER_VALIDATE_INT) : false;
            if (!$id || $id < 1) throw new RuntimeException('Select a valid learning area.');
            $pdo->beginTransaction();
            $delete = $pdo->prepare('DELETE FROM categories WHERE id=?');
            $delete->execute([(int)$id]);
            if (!$delete->rowCount()) throw new RuntimeException('Learning area not found.');
            audit_log('category_deleted', 'category', (string)$id);
            $pdo->commit();
            flash('success', 'Learning area deleted. Its courses remain published without a category.');
            header('Location: ' . url('admin/categories.php'));
            exit;
        }

        if ($action !== 'save') throw new RuntimeException('Unsupported learning-area action.');
        if ($rawEditId !== '' && (!$editId || !$editCategory)) throw new RuntimeException('Learning area not found.');

        $nameEn = $postText('name');
        $nameNe = $postText('name_ne');
        $descriptionEn = $postText('description');
        $descriptionNe = $postText('description_ne');
        $slugInput = $postText('slug');
        $badgeInput = strtoupper($postText('short_label'));
        $sortOrder = filter_var($_POST['sort_order'] ?? '0', FILTER_VALIDATE_INT);
        $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0;

        if ($nameEn === '' || $nameNe === '' || mb_strlen($nameEn) > 100 || mb_strlen($nameNe) > 100) {
            throw new RuntimeException('Enter English and Nepali names (up to 100 characters each).');
        }
        if (mb_strlen($descriptionEn) > 500 || mb_strlen($descriptionNe) > 500) {
            throw new RuntimeException('Descriptions must be 500 characters or fewer in each language.');
        }
        if (mb_strlen($slugInput) > 120) throw new RuntimeException('The page URL slug must be 120 characters or fewer.');
        $badge = $badgeInput !== '' ? $badgeInput : category_badge_base($nameEn);
        if (!preg_match('/^[A-Z0-9]{1,12}$/', $badge)) {
            throw new RuntimeException('The short label must contain 1 to 12 letters or numbers.');
        }
        if ($sortOrder === false || $sortOrder < 0 || $sortOrder > 100000) {
            throw new RuntimeException('Enter a display order between 0 and 100000.');
        }

        $slug = unique_category_slug($pdo, $slugInput !== '' ? $slugInput : $nameEn, $editId ?: null);
        $pdo->beginTransaction();
        if ($editId) {
            $save = $pdo->prepare(
                'UPDATE categories SET name=?,name_ne=?,slug=?,description=?,description_ne=?,short_label=?,sort_order=?,is_active=? WHERE id=?'
            );
            $save->execute([
                $nameEn,$nameNe,$slug,$descriptionEn ?: null,$descriptionNe ?: null,$badge,(int)$sortOrder,$isActive,(int)$editId,
            ]);
            $savedId = (int)$editId;
            audit_log('category_updated', 'category', (string)$savedId);
        } else {
            $save = $pdo->prepare(
                'INSERT INTO categories(name,name_ne,slug,description,description_ne,short_label,sort_order,is_active)
                 VALUES(?,?,?,?,?,?,?,?)'
            );
            $save->execute([$nameEn,$nameNe,$slug,$descriptionEn ?: null,$descriptionNe ?: null,$badge,(int)$sortOrder,$isActive]);
            $savedId = (int)$pdo->lastInsertId();
            audit_log('category_created', 'category', (string)$savedId);
        }
        $pdo->commit();
        flash('success', 'Learning area saved.');
        header('Location: ' . url('admin/categories.php?edit=' . $savedId));
        exit;
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($exception->getCode() === '23000') {
            $errors[] = 'That page URL is already in use.';
        } else {
            error_log('Category save failed: ' . $exception->getMessage());
            $errors[] = 'The learning area could not be saved. Check the server log for details.';
        }
    }
}

$categories = $pdo->query(
    'SELECT c.*,(SELECT COUNT(*) FROM courses co WHERE co.category_id=c.id) AS course_count
     FROM categories c ORDER BY c.sort_order,c.name,c.id'
)->fetchAll();
$nextSortOrder = min(100000, (int)($pdo->query('SELECT COALESCE(MAX(sort_order),0)+10 FROM categories')->fetchColumn()));
$value = static function(string $key, string $fallback = '') use ($postText, $editCategory): string {
    if (array_key_exists($key, $_POST)) return $postText($key);
    return (string)($editCategory[$key] ?? $fallback);
};
$activeValue = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    ? (isset($_POST['is_active']) && $_POST['is_active'] === '1')
    : (bool)($editCategory['is_active'] ?? true);
$pageTitle = 'Manage learning areas';
require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page">
  <span class="eyebrow">ACADEMIC MANAGEMENT</span>
  <h1>Learning areas</h1>
  <p>Add, edit, publish, hide or delete catalogue categories. Each active learning area has its own public page linked from the homepage.</p>
  <?php foreach ($errors as $error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
  <details class="admin-form-card" id="category-form" data-admin-editor data-editing="<?= $editCategory ? '1' : '0' ?>" <?= $editCategory || $errors ? 'open' : '' ?>>
    <summary class="admin-editor-summary"><strong><?= $editCategory ? 'Edit learning area' : 'Add a learning area' ?></strong><small><?= $editCategory ? 'Update its name, badge or visibility' : 'Open to add an area' ?></small></summary>
    <form method="post" class="admin-course-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="save">
      <?php if ($editCategory): ?><input type="hidden" name="category_id" value="<?= (int)$editCategory['id'] ?>"><?php endif; ?>
      <div class="full-field category-ai-suggestion"><button class="btn btn-outline" type="button" data-category-ai-suggest <?= (!AI_API_KEY || !AI_API_URL_CONFIGURED) ? 'disabled' : '' ?>>Suggest fields with AI</button><span data-category-ai-status aria-live="polite"><?= (!AI_API_KEY || !AI_API_URL_CONFIGURED) ? 'Set AI_API_KEY and AI_API_URL in the server environment to enable suggestions.' : 'AI suggestions are editable before saving.' ?></span></div>
      <label>Name — English<input name="name" data-category-name maxlength="100" value="<?= e($value('name')) ?>" required></label>
      <label>Name — Nepali<input lang="ne" name="name_ne" maxlength="100" value="<?= e($value('name_ne')) ?>" required></label>
      <label>Short label<input name="short_label" data-category-short-label maxlength="12" value="<?= e($value('short_label', category_badge_base($value('name')))) ?>" placeholder="AI, IT, PD or LA"><small>Shown on the homepage card.</small></label>
      <label>Page URL slug<input name="slug" data-category-slug maxlength="120" value="<?= e($value('slug')) ?>" placeholder="generated-from-english-name"><small>Leave blank to generate it from the English name.</small></label>
      <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= e($value('sort_order', (string)$nextSortOrder)) ?>" required><small>Suggested next order; lower numbers appear first.</small></label>
      <label class="category-active-control"><input type="checkbox" name="is_active" value="1" <?= $activeValue ? 'checked' : '' ?>> Show on the website</label>
      <label class="full-field">Description — English<textarea name="description" rows="3" maxlength="500"><?= e($value('description')) ?></textarea></label>
      <label class="full-field">Description — Nepali<textarea lang="ne" name="description_ne" rows="3" maxlength="500"><?= e($value('description_ne')) ?></textarea></label>
      <div class="full-field course-form-actions"><button class="btn btn-primary" type="submit"><?= $editCategory ? 'Save learning area' : 'Add learning area' ?></button><?php if ($editCategory): ?><a class="btn btn-outline" href="<?= url('admin/categories.php#category-form') ?>">Add another</a><?php endif; ?></div>
    </form>
  </details>
  <div class="admin-form-card" data-admin-list>
    <h2>All learning areas</h2>
    <p>Deleting a category removes its page and homepage card; courses assigned to it are retained as uncategorized courses.</p>
    <div class="admin-list-toolbar">
      <label>Search areas<input type="search" data-admin-list-search placeholder="Name, badge or page URL"></label>
      <label>Website<select data-admin-list-filter="status"><option value="">All areas</option><option value="visible">Visible</option><option value="hidden">Hidden</option></select></label>
      <span data-admin-list-count aria-live="polite"></span>
    </div>
    <div class="table-wrap">
      <table><thead><tr><th>Learning area</th><th>Courses</th><th>Website</th><th>Actions</th></tr></thead><tbody data-admin-list-items>
      <?php foreach ($categories as $category): ?>
        <tr data-admin-list-item data-status="<?= $category['is_active'] ? 'visible' : 'hidden' ?>" data-search="<?= e(mb_strtolower($category['short_label'].' '.$category['name'].' '.$category['name_ne'].' '.$category['slug'])) ?>">
          <td><strong><?= e($category['short_label']) ?> · <?= e($category['name']) ?></strong><small class="table-subtext"><?= e($category['name_ne']) ?> · <?= e($category['slug']) ?></small></td>
          <td><?= (int)$category['course_count'] ?></td>
          <td><?= $category['is_active'] ? 'Visible' : 'Hidden' ?></td>
          <td><div class="admin-row-actions"><a class="text-link" href="<?= url('admin/categories.php?edit=' . (int)$category['id'] . '#category-form') ?>">Edit</a><?php if ($category['is_active']): ?><a class="text-link" href="<?= url('category.php?slug=' . urlencode($category['slug'])) ?>" target="_blank" rel="noopener">View page</a><?php endif; ?><form method="post" class="content-delete-form" onsubmit="return confirm('Delete this learning area? Its courses will remain but become uncategorized.')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>"><button class="text-link" type="submit">Delete</button></form></div></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$categories): ?><tr><td colspan="4">No learning areas have been added.</td></tr><?php endif; ?>
      </tbody></table>
    </div>
    <p data-admin-list-empty hidden>No learning areas match those filters.</p>
    <p><a class="text-link" href="<?= url('index.php') ?>" target="_blank" rel="noopener">Preview homepage →</a></p>
  </div>
</section>
<script>
(() => {
  const form = document.querySelector('#category-form form');
  if (!form) return;
  const name = form.querySelector('[data-category-name]');
  const label = form.querySelector('[data-category-short-label]');
  const slug = form.querySelector('[data-category-slug]');
  const aiButton = form.querySelector('[data-category-ai-suggest]');
  const status = form.querySelector('[data-category-ai-status]');
  const editing = form.closest('[data-editing]')?.dataset.editing === '1';
  let labelTouched = editing;
  let slugTouched = editing;
  label.addEventListener('input', () => { labelTouched = true; });
  slug.addEventListener('input', () => { slugTouched = true; });
  name.addEventListener('input', () => {
    const words = name.value.trim().split(/[^A-Za-z0-9]+/).filter(Boolean);
    if (!labelTouched) label.value = (words.length > 1 ? words.map(word => word[0]).join('') : (words[0] || '').slice(0, 2)).toUpperCase().slice(0, 12);
    if (!slugTouched) slug.value = name.value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 120);
  });
  aiButton.addEventListener('click', async () => {
    const csrf = document.getElementById('csrfToken');
    if (!name.value.trim()) {
      status.textContent = 'Enter an English name first.';
      name.focus();
      return;
    }
    aiButton.disabled = true;
    status.textContent = 'Asking AI for editable suggestions…';
    try {
      const response = await fetch((window.APP_BASE_URL || '/') + 'api/ai-chat.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf?.value || ''},
        body: JSON.stringify({action: 'suggest_category_metadata', name_en: name.value.trim(), name_ne: form.querySelector('[name="name_ne"]').value.trim()})
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'AI suggestions are unavailable.');
      label.value = data.suggestion.short_label;
      slug.value = data.suggestion.slug;
      form.querySelector('[name="sort_order"]').value = data.suggestion.sort_order;
      labelTouched = true;
      slugTouched = true;
      status.textContent = 'Suggestions added. Review or edit them before saving.';
    } catch (error) {
      status.textContent = error.message || 'AI suggestions could not be loaded.';
    } finally {
      aiButton.disabled = false;
    }
  });
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
