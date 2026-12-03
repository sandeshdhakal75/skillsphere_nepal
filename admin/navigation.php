<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/navigation.php';
require_permission('settings.manage');

$pdo = db();
$errors = [];
$editItem = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if (!$editId && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'save') {
    $editId = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT) ?: null;
}
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM navigation_items WHERE id=?');
    $stmt->execute([$editId]);
    $editItem = $stmt->fetch();
    if (!$editItem) {
        http_response_code(404);
        $errors[] = 'Navigation item not found.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'delete') {
            $id = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('Select a valid navigation item.');
            $delete = $pdo->prepare('DELETE FROM navigation_items WHERE id=?');
            $delete->execute([(int)$id]);
            if (!$delete->rowCount()) throw new RuntimeException('Navigation item not found.');
            audit_log('navigation_item_deleted', 'navigation_item', (string)$id);
            flash('success', 'Navigation item deleted.');
            header('Location: ' . url('admin/navigation.php'));
            exit;
        }
        if ($action === 'toggle') {
            $id = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id || $id < 1) throw new RuntimeException('Select a valid navigation item.');
            $find = $pdo->prepare('SELECT is_active FROM navigation_items WHERE id=?');
            $find->execute([(int)$id]);
            $currentState = $find->fetchColumn();
            if ($currentState === false) throw new RuntimeException('Navigation item not found.');
            $nextState = (int)$currentState === 1 ? 0 : 1;
            $update = $pdo->prepare('UPDATE navigation_items SET is_active=?,updated_by=? WHERE id=?');
            $update->execute([$nextState,(int)current_user()['id'],(int)$id]);
            audit_log('navigation_item_visibility_changed', 'navigation_item', (string)$id);
            flash('success', $nextState ? 'Navigation link is visible.' : 'Navigation link is hidden.');
            header('Location: ' . url('admin/navigation.php'));
            exit;
        }
        if ($action !== 'save') throw new RuntimeException('Unsupported navigation action.');

        $id = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT);
        if (isset($_POST['item_id']) && $_POST['item_id'] !== '' && !$id) {
            throw new RuntimeException('Invalid navigation item identifier.');
        }
        $labelEn = trim((string)($_POST['label_en'] ?? ''));
        $labelNe = trim((string)($_POST['label_ne'] ?? ''));
        $destinationChoice = trim((string)($_POST['target'] ?? ''));
        $customTarget = trim((string)($_POST['custom_target'] ?? ''));
        $target = '';
        $placement = (string)($_POST['placement'] ?? 'header');
        $targetType = (string)($_POST['target_type'] ?? 'link');
        $audience = (string)($_POST['audience'] ?? 'all');
        $order = filter_var($_POST['sort_order'] ?? '', FILTER_VALIDATE_INT);
        $active = ($_POST['is_active'] ?? '') === '1' ? 1 : 0;
        $primary = ($_POST['is_primary'] ?? '') === '1' ? 1 : 0;

        if ($labelEn === '' || mb_strlen($labelEn) > 100 || $labelNe === '' || mb_strlen($labelNe) > 100) {
            throw new RuntimeException('Enter English and Nepali labels (up to 100 characters each).');
        }
        if (!in_array($targetType, ['link', 'logout'], true)) throw new RuntimeException('Select a valid navigation action.');
        if (!in_array($placement, ['header', 'footer', 'both'], true)) throw new RuntimeException('Select a valid link placement.');
        if (!in_array($audience, ['all', 'guest', 'authenticated'], true)) throw new RuntimeException('Select a valid audience.');
        if ($order === false || $order < 0 || $order > 100000) throw new RuntimeException('Enter a valid display order.');
        if ($targetType === 'logout') {
            if ($audience !== 'authenticated') throw new RuntimeException('Logout actions must be visible only to signed-in users.');
            $target = 'logout.php';
        } elseif ($destinationChoice === '__custom__') {
            if (!valid_navigation_target($customTarget)) {
                throw new RuntimeException('Choose an available page or enter a valid site-relative path or HTTPS URL.');
            }
            $target = $customTarget;
        } elseif (array_key_exists($destinationChoice, navigation_destination_options($pdo))) {
            $target = $destinationChoice;
        } else {
            throw new RuntimeException('Choose one of the available destinations.');
        }

        if ($id) {
            $save = $pdo->prepare(
                'UPDATE navigation_items SET placement=?,label_en=?,label_ne=?,target=?,target_type=?,audience=?,sort_order=?,is_primary=?,is_active=?,updated_by=? WHERE id=?'
            );
            $save->execute([$placement,$labelEn,$labelNe,$target,$targetType,$audience,$order,$primary,$active,(int)current_user()['id'],(int)$id]);
            if (!$save->rowCount()) {
                $check = $pdo->prepare('SELECT id FROM navigation_items WHERE id=?');
                $check->execute([(int)$id]);
                if (!$check->fetchColumn()) throw new RuntimeException('Navigation item not found.');
            }
            audit_log('navigation_item_updated', 'navigation_item', (string)$id);
        } else {
            $key = 'custom_' . bin2hex(random_bytes(8));
            $save = $pdo->prepare(
                'INSERT INTO navigation_items(item_key,placement,label_en,label_ne,target,target_type,audience,sort_order,is_primary,is_active,created_by,updated_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $save->execute([$key,$placement,$labelEn,$labelNe,$target,$targetType,$audience,$order,$primary,$active,(int)current_user()['id'],(int)current_user()['id']]);
            $id = (int)$pdo->lastInsertId();
            audit_log('navigation_item_created', 'navigation_item', (string)$id);
        }
        flash('success', 'Navigation item saved.');
        header('Location: ' . url('admin/navigation.php?edit=' . (int)$id));
        exit;
    } catch (RuntimeException $exception) {
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            $errors[] = 'That navigation item could not be saved because its data conflicts with an existing item.';
        } else {
            error_log('Navigation item save failed: ' . $exception->getMessage());
            $errors[] = 'The navigation item could not be saved. Check the server log for details.';
        }
    }
}

function navigation_destination_options(PDO $pdo): array {
    $options = [];
    $destinations = $pdo->query('SELECT name_en,name_ne,target FROM navigation_destinations ORDER BY name_en,id')->fetchAll();
    foreach ($destinations as $destination) {
        $options[$destination['target']] = $destination['name_en'] . ' / ' . $destination['name_ne'];
    }
    $courses = $pdo->query("SELECT title,slug FROM courses WHERE status='published' ORDER BY title")->fetchAll();
    foreach ($courses as $course) {
        $target = 'course.php?slug=' . rawurlencode((string)$course['slug']);
        if (!array_key_exists($target, $options)) {
            $options[$target] = 'Course: ' . $course['title'];
        }
    }
    return $options;
}

$items = $pdo->query('SELECT * FROM navigation_items ORDER BY sort_order,id')->fetchAll();
$destinationOptions = navigation_destination_options($pdo);
$value = static function(string $key, string $fallback = '') use ($editItem): string {
    if (array_key_exists($key, $_POST)) return (string)$_POST[$key];
    return (string)($editItem[$key] ?? $fallback);
};
$postedForm = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
$primaryChecked = $postedForm
    ? (($_POST['is_primary'] ?? '') === '1')
    : (!$editItem || (int)$editItem['is_primary'] === 1);
$activeChecked = $postedForm
    ? (($_POST['is_active'] ?? '') === '1')
    : (!$editItem || (int)$editItem['is_active'] === 1);
$storedTarget = $value('target', 'courses.php');
$selectedDestination = $value('target_type', 'link') === 'logout'
    ? 'courses.php'
    : (array_key_exists($storedTarget, $destinationOptions) ? $storedTarget : '__custom__');
$customDestinationValue = $postedForm
    ? (string)($_POST['custom_target'] ?? '')
    : ($selectedDestination === '__custom__' ? $storedTarget : '');
$pageTitle = 'Manage navigation';
require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page">
  <span class="eyebrow">SITE CONTENT</span>
  <h1>Manage navigation</h1>
  <p>Add, edit, reorder, and hide links for the header and footer. Search and filter the list below; sign-out remains a secure POST action.</p>
  <p><a class="text-link" href="<?= url('admin/navigation-destinations.php') ?>">Manage destination names and paths →</a></p>
  <?php foreach ($errors as $error): ?><div class="form-error"><?= e($error) ?></div><?php endforeach; ?>
  <details class="admin-form-card" id="navigation-form" data-admin-editor <?= $editItem || $errors ? 'open' : '' ?>>
    <summary class="admin-editor-summary"><strong><?= $editItem ? 'Edit navigation item' : 'Add a navigation item' ?></strong><small><?= $editItem ? 'Update its labels, destination or visibility' : 'Open to add a link' ?></small></summary>
    <form method="post" class="admin-course-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="save">
      <?php if ($editItem): ?><input type="hidden" name="item_id" value="<?= (int)$editItem['id'] ?>"><?php endif; ?>
      <label>Label — English<input name="label_en" maxlength="100" value="<?= e($value('label_en')) ?>" required></label>
      <label>Label — Nepali<input lang="ne" name="label_ne" maxlength="100" value="<?= e($value('label_ne')) ?>" required></label>
      <label>Destination<select id="navigationDestination" name="target" <?= $value('target_type', 'link') === 'logout' ? 'disabled' : '' ?>>
        <?php foreach ($destinationOptions as $destination => $label): ?><option value="<?= e($destination) ?>" <?= $selectedDestination === $destination ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        <option value="__custom__" <?= $selectedDestination === '__custom__' ? 'selected' : '' ?>>Write a custom path or HTTPS URL</option>
      </select></label>
      <label id="customDestinationField" <?= $selectedDestination !== '__custom__' || $value('target_type', 'link') === 'logout' ? 'hidden' : '' ?>>Custom destination<input id="customDestination" name="custom_target" maxlength="255" value="<?= e($customDestinationValue) ?>" placeholder="/your-page or https://example.com/page" <?= $selectedDestination !== '__custom__' || $value('target_type', 'link') === 'logout' ? 'disabled' : '' ?> <?= $selectedDestination === '__custom__' && $value('target_type', 'link') !== 'logout' ? 'required' : '' ?>><small>Use a site-relative path, optionally with a query or fragment, or a full HTTPS URL.</small></label>
      <label>Action<select name="target_type"><option value="link" <?= $value('target_type','link') === 'link' ? 'selected' : '' ?>>Open a link</option><option value="logout" <?= $value('target_type') === 'logout' ? 'selected' : '' ?>>Sign out (secure POST)</option></select></label>
      <label>Placement<select name="placement"><?php foreach (['header' => 'Header','footer' => 'Footer','both' => 'Header and footer'] as $placement => $label): ?><option value="<?= e($placement) ?>" <?= $value('placement','header') === $placement ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
      <label>Audience<select name="audience"><?php foreach (['all' => 'Everyone','guest' => 'Signed-out visitors','authenticated' => 'Signed-in users'] as $audience => $label): ?><option value="<?= e($audience) ?>" <?= $value('audience','all') === $audience ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
      <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= e($value('sort_order','10')) ?>" required></label>
      <label><span><input type="checkbox" name="is_primary" value="1" <?= $primaryChecked ? 'checked' : '' ?>> Emphasize as a primary button</span></label>
      <label><span><input type="checkbox" name="is_active" value="1" <?= $activeChecked ? 'checked' : '' ?>> Show in navigation</span></label>
      <div class="full-field course-form-actions"><button class="btn btn-primary" type="submit">Save navigation item</button><?php if ($editItem): ?><a class="btn btn-outline" href="<?= url('admin/navigation.php') ?>">Add new</a><?php endif; ?></div>
    </form>
  </details>
  <div class="admin-form-card" data-admin-list>
    <h2>Site links</h2>
    <div class="admin-list-toolbar">
      <label>Search links<input type="search" data-admin-list-search placeholder="Label or destination"></label>
      <label>Placement<select data-admin-list-filter="placement"><option value="">All placements</option><option value="header">Header</option><option value="footer">Footer</option><option value="both">Header and footer</option></select></label>
      <label>Audience<select data-admin-list-filter="audience"><option value="">All visitors</option><option value="all">Everyone</option><option value="guest">Signed-out visitors</option><option value="authenticated">Signed-in users</option></select></label>
      <label>Status<select data-admin-list-filter="status"><option value="">All links</option><option value="visible">Visible</option><option value="hidden">Hidden</option></select></label>
      <span data-admin-list-count aria-live="polite"></span>
    </div>
    <div class="table-wrap"><table><thead><tr><th>Order</th><th>Labels</th><th>Placement</th><th>Destination / action</th><th>Audience</th><th>Status</th><th>Actions</th></tr></thead><tbody data-admin-list-items>
    <?php foreach ($items as $item): $destinationLabel = $destinationOptions[$item['target']] ?? 'Custom destination'; ?>
      <tr data-admin-list-item data-placement="<?= e($item['placement']) ?>" data-audience="<?= e($item['audience']) ?>" data-status="<?= $item['is_active'] ? 'visible' : 'hidden' ?>" data-search="<?= e(mb_strtolower($item['label_en'].' '.$item['label_ne'].' '.$destinationLabel.' '.$item['target'])) ?>">
        <td><?= (int)$item['sort_order'] ?></td>
        <td><strong><?= e($item['label_en']) ?></strong><br><span lang="ne"><?= e($item['label_ne']) ?></span></td>
        <td><?= e(ucfirst($item['placement'])) ?></td>
        <td><?php if ($item['target_type'] === 'logout'): ?>Secure sign-out form<?php else: ?><?= e($destinationLabel) ?><br><code><?= e($item['target']) ?></code><?php endif; ?></td>
        <td><?= e(ucfirst($item['audience'])) ?></td>
        <td><?= $item['is_active'] ? 'Visible' : 'Hidden' ?><?= $item['is_primary'] ? '<br><span class="tag">Primary</span>' : '' ?></td>
        <td><div class="admin-row-actions">
          <a class="text-link" href="<?= url('admin/navigation.php?edit=' . (int)$item['id'] . '#navigation-form') ?>">Edit</a>
          <form method="post" class="content-delete-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>"><button class="text-link" type="submit"><?= $item['is_active'] ? 'Hide' : 'Show' ?></button></form>
          <form method="post" class="content-delete-form" onsubmit="return confirm('Delete this navigation link?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>"><button class="text-link" type="submit">Delete</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <p data-admin-list-empty hidden>No links match those filters.</p>
  </div>
</section>
<script>
(() => {
  const action = document.querySelector('[name="target_type"]');
  const destination = document.getElementById('navigationDestination');
  const customField = document.getElementById('customDestinationField');
  const customInput = document.getElementById('customDestination');
  const updateDestination = () => {
    const isCustom = destination.value === '__custom__';
    const isLogout = action.value === 'logout';
    customField.hidden = !isCustom || isLogout;
    customInput.disabled = !isCustom || isLogout;
    customInput.required = isCustom && !isLogout;
    destination.disabled = isLogout;
  };
  action.addEventListener('change', updateDestination);
  destination.addEventListener('change', updateDestination);
  updateDestination();
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
