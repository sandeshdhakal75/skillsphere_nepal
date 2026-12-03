<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/navigation.php';
require_permission('settings.manage');

$pdo = db();
$errors = [];
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if (!$editId && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'save') {
    $editId = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT) ?: null;
}
$editDestination = null;
if ($editId) {
    $find = $pdo->prepare('SELECT * FROM navigation_destinations WHERE id=?');
    $find->execute([(int)$editId]);
    $editDestination = $find->fetch();
    if (!$editDestination) {
        http_response_code(404);
        $errors[] = 'Destination not found.';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'delete') {
            $id = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id || $id < 1) throw new RuntimeException('Select a valid destination.');
            $pdo->beginTransaction();
            $find = $pdo->prepare('SELECT target FROM navigation_destinations WHERE id=? FOR UPDATE');
            $find->execute([(int)$id]);
            $destination = $find->fetch();
            if (!$destination) throw new RuntimeException('Destination not found.');
            $delete = $pdo->prepare('DELETE FROM navigation_destinations WHERE id=?');
            $delete->execute([(int)$id]);
            audit_log('navigation_destination_deleted', 'navigation_destination', (string)$id);
            $pdo->commit();
            flash('success', 'Destination removed from the selectable list. Existing navigation links remain active.');
            header('Location: ' . url('admin/navigation-destinations.php'));
            exit;
        }
        if ($action !== 'save') throw new RuntimeException('Unsupported destination action.');

        $id = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT);
        if (isset($_POST['item_id']) && $_POST['item_id'] !== '' && (!$id || $id < 1)) {
            throw new RuntimeException('Invalid destination identifier.');
        }
        $nameEn = trim((string)($_POST['name_en'] ?? ''));
        $nameNe = trim((string)($_POST['name_ne'] ?? ''));
        $target = trim((string)($_POST['target'] ?? ''));
        if ($nameEn === '' || mb_strlen($nameEn) > 100 || $nameNe === '' || mb_strlen($nameNe) > 100) {
            throw new RuntimeException('Enter English and Nepali destination names (up to 100 characters each).');
        }
        if (!valid_navigation_target($target)) {
            throw new RuntimeException('Enter a valid site-relative path or HTTPS URL (up to 255 characters).');
        }

        $pdo->beginTransaction();
        if ($id) {
            $find = $pdo->prepare('SELECT target FROM navigation_destinations WHERE id=? FOR UPDATE');
            $find->execute([(int)$id]);
            $existing = $find->fetch();
            if (!$existing) throw new RuntimeException('Destination not found.');
            $save = $pdo->prepare(
                'UPDATE navigation_destinations SET name_en=?,name_ne=?,target=?,updated_by=? WHERE id=?'
            );
            $save->execute([$nameEn,$nameNe,$target,(int)current_user()['id'],(int)$id]);
            if ($existing['target'] !== $target) {
                $updateLinks = $pdo->prepare(
                    "UPDATE navigation_items SET target=?,updated_by=? WHERE target=? AND target_type='link'"
                );
                $updateLinks->execute([$target,(int)current_user()['id'],$existing['target']]);
            }
            audit_log('navigation_destination_updated', 'navigation_destination', (string)$id);
        } else {
            $save = $pdo->prepare(
                'INSERT INTO navigation_destinations(name_en,name_ne,target,created_by,updated_by) VALUES(?,?,?,?,?)'
            );
            $save->execute([$nameEn,$nameNe,$target,(int)current_user()['id'],(int)current_user()['id']]);
            $id = (int)$pdo->lastInsertId();
            audit_log('navigation_destination_created', 'navigation_destination', (string)$id);
        }
        $pdo->commit();
        flash('success', 'Destination saved.');
        header('Location: ' . url('admin/navigation-destinations.php?edit=' . (int)$id));
        exit;
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($exception->getCode() === '23000') {
            $errors[] = 'A destination with this path or URL already exists.';
        } else {
            error_log('Navigation destination save failed: ' . $exception->getMessage());
            $errors[] = 'The destination could not be saved. Check the server log for details.';
        }
    }
}

$destinations = $pdo->query(
    "SELECT d.*,(SELECT COUNT(*) FROM navigation_items n WHERE n.target=d.target AND n.target_type='link') AS link_count
     FROM navigation_destinations d ORDER BY d.name_en,d.id"
)->fetchAll();
$value = static function(string $key, string $fallback = '') use ($editDestination): string {
    if (array_key_exists($key, $_POST)) return is_string($_POST[$key]) ? $_POST[$key] : '';
    return (string)($editDestination[$key] ?? $fallback);
};
$pageTitle = 'Manage destination names';
require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page">
  <span class="eyebrow">SITE CONTENT</span>
  <h1>Manage destination names</h1>
  <p>Create bilingual named destinations for the navigation editor. Each name points to a site-relative path or HTTPS URL and is independent of the labels displayed on navigation links.</p>
  <?php foreach ($errors as $error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
  <details class="admin-form-card" id="destination-form" data-admin-editor <?= $editDestination || $errors ? 'open' : '' ?>>
    <summary class="admin-editor-summary"><strong><?= $editDestination ? 'Edit destination' : 'Add a destination' ?></strong><small><?= $editDestination ? 'Update its name or path' : 'Open to add a destination' ?></small></summary>
    <form method="post" class="admin-course-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="save">
      <?php if ($editDestination): ?><input type="hidden" name="item_id" value="<?= (int)$editDestination['id'] ?>"><?php endif; ?>
      <label>Destination name — English<input name="name_en" maxlength="100" value="<?= e($value('name_en')) ?>" required></label>
      <label>Destination name — Nepali<input lang="ne" name="name_ne" maxlength="100" value="<?= e($value('name_ne')) ?>" required></label>
      <label class="full-field">Destination path or HTTPS URL<input name="target" maxlength="255" value="<?= e($value('target')) ?>" placeholder="/about or https://example.com/about" required><small>Custom paths may include a query or fragment. Do not use HTTP URLs or path traversal.</small></label>
      <div class="full-field course-form-actions">
        <button class="btn btn-primary" type="submit">Save destination</button>
        <?php if ($editDestination): ?><a class="btn btn-outline" href="<?= url('admin/navigation-destinations.php') ?>">Add new</a><?php endif; ?>
        <a class="btn btn-outline" href="<?= url('admin/navigation.php') ?>">Manage navigation links</a>
      </div>
    </form>
  </details>
  <div class="admin-form-card" data-admin-list>
    <h2>Destination choices</h2>
    <p>Deleting a named destination removes it from the navigation selector. Existing links keep using their saved path until you edit or remove those links.</p>
    <div class="admin-list-toolbar">
      <label>Search destinations<input type="search" data-admin-list-search placeholder="Name or path"></label>
      <label>Usage<select data-admin-list-filter="usage"><option value="">All destinations</option><option value="used">Used in navigation</option><option value="unused">Not used</option></select></label>
      <span data-admin-list-count aria-live="polite"></span>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Destination name</th><th>Path or URL</th><th>Used by</th><th>Actions</th></tr></thead>
        <tbody data-admin-list-items>
          <?php foreach ($destinations as $destination): ?>
            <tr data-admin-list-item data-usage="<?= (int)$destination['link_count'] > 0 ? 'used' : 'unused' ?>" data-search="<?= e(mb_strtolower($destination['name_en'].' '.$destination['name_ne'].' '.$destination['target'])) ?>">
              <td><?= e($destination['name_en']) ?><br><span lang="ne"><?= e($destination['name_ne']) ?></span></td>
              <td><code><?= e($destination['target']) ?></code></td>
              <td><?= (int)$destination['link_count'] ?> navigation <?= (int)$destination['link_count'] === 1 ? 'link' : 'links' ?></td>
              <td>
                <div class="admin-row-actions">
                  <a class="text-link" href="<?= url('admin/navigation-destinations.php?edit=' . (int)$destination['id'] . '#destination-form') ?>">Edit</a>
                  <form method="post" class="content-delete-form" onsubmit="return confirm('Remove this named destination from the selector? Existing navigation links will remain active.')">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="item_id" value="<?= (int)$destination['id'] ?>">
                    <button class="text-link" type="submit">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$destinations): ?><tr><td colspan="4">No named destinations yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <p data-admin-list-empty hidden>No destinations match those filters.</p>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
