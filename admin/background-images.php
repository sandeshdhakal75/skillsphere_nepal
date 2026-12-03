<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/uploads.php';
require_permission('settings.manage');

$pdo = db();
$errors = [];
$newImage = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'delete') {
            $id = filter_var($_POST['image_id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('Select a valid background image.');
            $stmt = $pdo->prepare('SELECT image_path FROM background_images WHERE id=?');
            $stmt->execute([(int)$id]);
            $imagePath = $stmt->fetchColumn();
            if (!$imagePath) throw new RuntimeException('Background image not found.');
            $pdo->beginTransaction();
            $delete = $pdo->prepare('DELETE FROM background_images WHERE id=?');
            $delete->execute([(int)$id]);
            audit_log('background_image_deleted', 'background_image', (string)$id);
            $pdo->commit();
            remove_uploaded_image((string)$imagePath, 'backgrounds');
            flash('success', 'Background image deleted.');
            header('Location: ' . url('admin/background-images.php'));
            exit;
        }
        if (!in_array($action, ['add', 'update'], true)) throw new RuntimeException('Unsupported background action.');

        $id = filter_var($_POST['image_id'] ?? '', FILTER_VALIDATE_INT);
        if ($action === 'update' && !$id) throw new RuntimeException('Select a valid background image.');
        $existing = null;
        if ($id) {
            $stmt = $pdo->prepare('SELECT * FROM background_images WHERE id=?');
            $stmt->execute([(int)$id]);
            $existing = $stmt->fetch();
            if (!$existing) throw new RuntimeException('Background image not found.');
        }
        $fields = [];
        foreach (['alt_en' => 180, 'alt_ne' => 180, 'caption_en' => 255, 'caption_ne' => 255] as $key => $max) {
            $value = trim((string)($_POST[$key] ?? ''));
            if ($value === '' || mb_strlen($value) > $max) {
                throw new RuntimeException('Enter English and Nepali image descriptions and captions within the stated length limits.');
            }
            $fields[$key] = $value;
        }
        $order = filter_var($_POST['sort_order'] ?? '', FILTER_VALIDATE_INT);
        if ($order === false || $order < 0 || $order > 100000) throw new RuntimeException('Enter a valid display order.');
        $active = ($_POST['is_active'] ?? '') === '1' ? 1 : 0;
        $audience = in_array($_POST['audience'] ?? '', ['all', 'authenticated', 'guest'], true) ? $_POST['audience'] : 'all';
        if (isset($_FILES['image'])) $newImage = store_uploaded_image($_FILES['image'], 'backgrounds');
        if (!$existing && !$newImage) throw new RuntimeException('Choose a JPEG, PNG, or WebP image to upload.');
        $imagePath = $newImage ?: (string)$existing['image_path'];

        $pdo->beginTransaction();
        if ($existing) {
            $save = $pdo->prepare('UPDATE background_images SET image_path=?,alt_en=?,alt_ne=?,caption_en=?,caption_ne=?,sort_order=?,is_active=?,audience=? WHERE id=?');
            $save->execute([$imagePath,$fields['alt_en'],$fields['alt_ne'],$fields['caption_en'],$fields['caption_ne'],$order,$active,$audience,(int)$id]);
            audit_log('background_image_updated', 'background_image', (string)$id);
        } else {
            $save = $pdo->prepare('INSERT INTO background_images(image_path,alt_en,alt_ne,caption_en,caption_ne,sort_order,is_active,audience,created_by) VALUES(?,?,?,?,?,?,?,?,?)');
            $save->execute([$imagePath,$fields['alt_en'],$fields['alt_ne'],$fields['caption_en'],$fields['caption_ne'],$order,$active,$audience,(int)current_user()['id']]);
            $id = (int)$pdo->lastInsertId();
            audit_log('background_image_created', 'background_image', (string)$id);
        }
        $pdo->commit();
        if ($newImage && $existing && $existing['image_path'] !== $newImage) remove_uploaded_image($existing['image_path'], 'backgrounds');
        flash('success', 'Background image saved.');
        header('Location: ' . url('admin/background-images.php'));
        exit;
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($newImage) remove_uploaded_image($newImage, 'backgrounds');
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($newImage) remove_uploaded_image($newImage, 'backgrounds');
        error_log('Background image save failed: ' . $exception->getMessage());
        $errors[] = 'The background image could not be saved. Check the server log for details.';
    }
}

$images = $pdo->query('SELECT * FROM background_images ORDER BY sort_order,id')->fetchAll();
$pageTitle = 'Manage background images';
$pageStylesheets = ['assets/css/homepage.css'];
require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page homepage-admin">
  <span class="eyebrow">SITE BACKGROUND</span>
  <h1>Background images</h1>
  <p>Upload background images shown on every page. Visitors can click anywhere on a page to change the background image.</p>
  <?php foreach ($errors as $error): ?><div class="form-error"><?= e($error) ?></div><?php endforeach; ?>
  <div class="admin-form-card">
    <h2>Add a background image</h2>
    <form method="post" enctype="multipart/form-data" class="admin-course-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add"><input type="hidden" name="MAX_FILE_SIZE" value="5242880">
      <label class="full-field">Image (JPEG, PNG, WebP; up to 5 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label>
      <label>Image description — English<input name="alt_en" maxlength="180" required></label>
      <label>Image description — Nepali<input lang="ne" name="alt_ne" maxlength="180" required></label>
      <label>Caption — English<input name="caption_en" maxlength="255" required></label>
      <label>Caption — Nepali<input lang="ne" name="caption_ne" maxlength="255" required></label>
      <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= count($images) * 10 ?>" required></label>
      <label><span><input type="checkbox" name="is_active" value="1" checked> Show on website</span></label>
      <label>Visible to<select name="audience" required>
        <option value="all">Everyone</option>
        <option value="authenticated">Logged-in users only</option>
        <option value="guest">Non-logged-in users only</option>
      </select></label>
      <div class="full-field"><button class="btn btn-primary" type="submit">Add background image</button></div>
    </form>
  </div>
  <?php foreach ($images as $image): ?>
    <article class="admin-form-card gallery-admin-card">
      <div class="gallery-admin-preview"><img src="<?= e(url($image['image_path'])) ?>" alt="<?= e($image['alt_en']) ?>"><span><?= $image['is_active'] ? 'Active' : 'Hidden' ?></span></div>
      <form method="post" enctype="multipart/form-data" class="admin-course-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="image_id" value="<?= (int)$image['id'] ?>"><input type="hidden" name="MAX_FILE_SIZE" value="5242880">
        <label class="full-field">Replace image (optional)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
        <label>Image description — English<input name="alt_en" maxlength="180" value="<?= e($image['alt_en']) ?>" required></label>
        <label>Image description — Nepali<input lang="ne" name="alt_ne" maxlength="180" value="<?= e($image['alt_ne']) ?>" required></label>
        <label>Caption — English<input name="caption_en" maxlength="255" value="<?= e($image['caption_en']) ?>" required></label>
        <label>Caption — Nepali<input lang="ne" name="caption_ne" maxlength="255" value="<?= e($image['caption_ne']) ?>" required></label>
        <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= (int)$image['sort_order'] ?>" required></label>
        <label><span><input type="checkbox" name="is_active" value="1" <?= $image['is_active'] ? 'checked' : '' ?>> Show on website</span></label>
        <label>Visible to<select name="audience" required>
          <option value="all" <?= $image['audience'] === 'all' ? 'selected' : '' ?>>Everyone</option>
          <option value="authenticated" <?= $image['audience'] === 'authenticated' ? 'selected' : '' ?>>Logged-in users only</option>
          <option value="guest" <?= $image['audience'] === 'guest' ? 'selected' : '' ?>>Non-logged-in users only</option>
        </select></label>
        <div class="full-field gallery-admin-actions"><button class="btn btn-outline" type="submit">Save changes</button></div>
      </form>
      <form method="post" class="content-delete-form" onsubmit="return confirm('Delete this background image?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="image_id" value="<?= (int)$image['id'] ?>"><button class="btn btn-outline" type="submit">Delete image</button></form>
    </article>
  <?php endforeach; ?>
  <?php if (!$images): ?><div class="empty-state"><h3>No background images yet</h3><p>Add images above; only active images appear on website pages.</p></div><?php endif; ?>
  <a class="btn btn-outline" href="<?= url('admin/homepage.php') ?>">Back to homepage settings</a>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
