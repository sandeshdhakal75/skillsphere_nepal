<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/uploads.php';
require_permission('settings.manage');

$pdo = db();
$errors = [];
$newThumbnail = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        /* ─── Social media sites (footer profile links) ─── */
        if ($action === 'site_delete') {
            $id = filter_var($_POST['site_id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('Select a valid social media site.');
            $pdo->beginTransaction();
            $delete = $pdo->prepare('DELETE FROM social_media_sites WHERE id=?');
            $delete->execute([(int)$id]);
            audit_log('social_media_site_deleted', 'social_media_site', (string)$id);
            $pdo->commit();
            flash('success', 'Social media site deleted.');
            header('Location: ' . url('admin/social-media.php'));
            exit;
        }
        if ($action === 'site_add' || $action === 'site_update') {
            $id = filter_var($_POST['site_id'] ?? '', FILTER_VALIDATE_INT);
            if ($action === 'site_update' && !$id) throw new RuntimeException('Select a valid social media site.');
            $platform = trim((string)($_POST['platform'] ?? ''));
            if ($platform === '' || mb_strlen($platform) > 50) throw new RuntimeException('Platform name is required and must be no more than 50 characters.');
            $url = trim((string)($_POST['url'] ?? ''));
            if ($url === '' || mb_strlen($url) > 500) throw new RuntimeException('URL is required and must be no more than 500 characters.');
            $icon = trim((string)($_POST['icon'] ?? ''));
            if (mb_strlen($icon) > 50) throw new RuntimeException('Icon must be no more than 50 characters.');
            $order = filter_var($_POST['sort_order'] ?? '', FILTER_VALIDATE_INT);
            if ($order === false || $order < 0 || $order > 100000) throw new RuntimeException('Enter a valid display order.');
            $active = ($_POST['is_active'] ?? '') === '1' ? 1 : 0;
            $pdo->beginTransaction();
            if ($action === 'site_update') {
                $save = $pdo->prepare('UPDATE social_media_sites SET platform=?,url=?,icon=?,sort_order=?,is_active=? WHERE id=?');
                $save->execute([$platform,$url,$icon,$order,$active,(int)$id]);
                audit_log('social_media_site_updated', 'social_media_site', (string)$id);
            } else {
                $save = $pdo->prepare('INSERT INTO social_media_sites(platform,url,icon,sort_order,is_active,created_by) VALUES(?,?,?,?,?,?)');
                $save->execute([$platform,$url,$icon,$order,$active,(int)current_user()['id']]);
                $id = (int)$pdo->lastInsertId();
                audit_log('social_media_site_created', 'social_media_site', (string)$id);
            }
            $pdo->commit();
            flash('success', 'Social media site saved.');
            header('Location: ' . url('admin/social-media.php'));
            exit;
        }

        if (!in_array($action, ['add', 'update'], true)) throw new RuntimeException('Unsupported action.');
        if ($action === 'delete') {
            $id = filter_var($_POST['post_id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('Select a valid social media post.');
            $stmt = $pdo->prepare('SELECT thumbnail_path FROM social_media_posts WHERE id=?');
            $stmt->execute([(int)$id]);
            $thumbPath = $stmt->fetchColumn();
            if (!$thumbPath) throw new RuntimeException('Social media post not found.');
            $pdo->beginTransaction();
            $delete = $pdo->prepare('DELETE FROM social_media_posts WHERE id=?');
            $delete->execute([(int)$id]);
            audit_log('social_media_post_deleted', 'social_media_post', (string)$id);
            $pdo->commit();
            if ($thumbPath) remove_uploaded_image((string)$thumbPath, 'social');
            flash('success', 'Social media post deleted.');
            header('Location: ' . url('admin/social-media.php'));
            exit;
        }
        if (!in_array($action, ['add', 'update'], true)) throw new RuntimeException('Unsupported action.');

        $id = filter_var($_POST['post_id'] ?? '', FILTER_VALIDATE_INT);
        if ($action === 'update' && !$id) throw new RuntimeException('Select a valid social media post.');
        $existing = null;
        if ($id) {
            $stmt = $pdo->prepare('SELECT * FROM social_media_posts WHERE id=?');
            $stmt->execute([(int)$id]);
            $existing = $stmt->fetch();
            if (!$existing) throw new RuntimeException('Social media post not found.');
        }
        $platform = (string)($_POST['platform'] ?? '');
        if (!in_array($platform, ['facebook', 'youtube', 'tiktok'], true)) throw new RuntimeException('Select Facebook, YouTube or TikTok.');
        $title = trim((string)($_POST['title'] ?? ''));
        $videoUrl = trim((string)($_POST['video_url'] ?? ''));
        if ($title === '' || mb_strlen($title) > 200) throw new RuntimeException('Title is required and must be no more than 200 characters.');
        if ($videoUrl === '' || mb_strlen($videoUrl) > 500) throw new RuntimeException('Video URL is required and must be no more than 500 characters.');
        $embedUrl = trim((string)($_POST['embed_url'] ?? ''));
        if ($embedUrl === '' || mb_strlen($embedUrl) > 500) throw new RuntimeException('Embed URL is required and must be no more than 500 characters.');
        $order = filter_var($_POST['sort_order'] ?? '', FILTER_VALIDATE_INT);
        if ($order === false || $order < 0 || $order > 100000) throw new RuntimeException('Enter a valid display order.');
        $active = ($_POST['is_active'] ?? '') === '1' ? 1 : 0;
        $audience = in_array($_POST['audience'] ?? '', ['all', 'authenticated', 'guest'], true) ? $_POST['audience'] : 'all';
        if (isset($_FILES['thumbnail'])) $newThumbnail = store_uploaded_image($_FILES['thumbnail'], 'social');
        if (!$existing && !$newThumbnail) throw new RuntimeException('Choose a thumbnail image (JPEG, PNG, or WebP).');
        $thumbnailPath = $newThumbnail ?: (string)$existing['thumbnail_path'];

        $pdo->beginTransaction();
        if ($existing) {
            $save = $pdo->prepare('UPDATE social_media_posts SET platform=?,title=?,video_url=?,embed_url=?,thumbnail_path=?,sort_order=?,is_active=?,audience=? WHERE id=?');
            $save->execute([$platform,$title,$videoUrl,$embedUrl,$thumbnailPath,$order,$active,$audience,(int)$id]);
            audit_log('social_media_post_updated', 'social_media_post', (string)$id);
        } else {
            $save = $pdo->prepare('INSERT INTO social_media_posts(platform,title,video_url,embed_url,thumbnail_path,sort_order,is_active,audience,created_by) VALUES(?,?,?,?,?,?,?,?,?)');
            $save->execute([$platform,$title,$videoUrl,$embedUrl,$thumbnailPath,$order,$active,$audience,(int)current_user()['id']]);
            $id = (int)$pdo->lastInsertId();
            audit_log('social_media_post_created', 'social_media_post', (string)$id);
        }
        $pdo->commit();
        if ($newThumbnail && $existing && $existing['thumbnail_path'] !== $newThumbnail) remove_uploaded_image($existing['thumbnail_path'], 'social');
        flash('success', 'Social media post saved.');
        header('Location: ' . url('admin/social-media.php'));
        exit;
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($newThumbnail) remove_uploaded_image($newThumbnail, 'social');
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($newThumbnail) remove_uploaded_image($newThumbnail, 'social');
        error_log('Social media post save failed: ' . $exception->getMessage());
        $errors[] = 'The social media post could not be saved. Check the server log for details.';
    }
}

$posts = [];
try {
    $posts = $pdo->query('SELECT * FROM social_media_posts ORDER BY sort_order,id')->fetchAll();
} catch (PDOException $e) {
    $posts = [];
}
$sites = [];
try {
    $sites = $pdo->query('SELECT * FROM social_media_sites ORDER BY sort_order,id')->fetchAll();
} catch (PDOException $e) {
    $sites = [];
}
$pageTitle = 'Manage social media';
$pageStylesheets = ['assets/css/homepage.css'];
require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page homepage-admin">
  <span class="eyebrow">SOCIAL MEDIA</span>
  <h1>Social media posts</h1>
  <p>Add TikTok, YouTube or Facebook video posts. Active posts appear on the homepage so visitors can watch them without leaving the website.</p>
  <?php foreach ($errors as $error): ?><div class="form-error"><?= e($error) ?></div><?php endforeach; ?>
  <div class="admin-form-card">
    <h2>Add a social media post</h2>
    <form method="post" enctype="multipart/form-data" class="admin-course-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add"><input type="hidden" name="MAX_FILE_SIZE" value="5242880">
      <label>Platform<select name="platform" required>
        <option value="facebook">Facebook</option>
        <option value="youtube">YouTube</option>
        <option value="tiktok">TikTok</option>
      </select></label>
      <label class="full-field">Thumbnail (JPEG, PNG, WebP; up to 5 MB)<input type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp" required></label>
      <label>Post title<input name="title" maxlength="200" required></label>
      <label>Video URL (full link)<input type="url" name="video_url" placeholder="https://..." required></label>
      <label>Embed URL (for playing on website)<input type="url" name="embed_url" placeholder="https://www.youtube.com/embed/..." required></label>
      <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= count($posts) * 10 ?>" required></label>
      <label><span><input type="checkbox" name="is_active" value="1" checked> Show on homepage</span></label>
      <label>Visible to<select name="audience" required>
        <option value="all">Everyone</option>
        <option value="authenticated">Logged-in users only</option>
        <option value="guest">Non-logged-in users only</option>
      </select></label>
      <div class="full-field"><button class="btn btn-primary" type="submit">Add social media post</button></div>
    </form>
  </div>
  <?php foreach ($posts as $post): ?>
    <article class="admin-form-card gallery-admin-card">
      <div class="gallery-admin-preview"><img src="<?= e(url($post['thumbnail_path'])) ?>" alt="<?= e($post['title']) ?>"><span><?= $post['is_active'] ? 'Active' : 'Hidden' ?> · <?= e(ucfirst($post['platform'])) ?></span></div>
      <form method="post" enctype="multipart/form-data" class="admin-course-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>"><input type="hidden" name="MAX_FILE_SIZE" value="5242880">
        <label>Platform<select name="platform" required>
          <option value="facebook" <?= $post['platform'] === 'facebook' ? 'selected' : '' ?>>Facebook</option>
          <option value="youtube" <?= $post['platform'] === 'youtube' ? 'selected' : '' ?>>YouTube</option>
          <option value="tiktok" <?= $post['platform'] === 'tiktok' ? 'selected' : '' ?>>TikTok</option>
        </select></label>
        <label class="full-field">Replace thumbnail (optional)<input type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp"></label>
        <label>Post title<input name="title" maxlength="200" value="<?= e($post['title']) ?>" required></label>
        <label>Video URL<input type="url" name="video_url" placeholder="https://..." value="<?= e($post['video_url']) ?>" required></label>
        <label>Embed URL<input type="url" name="embed_url" placeholder="https://www.youtube.com/embed/..." value="<?= e($post['embed_url'] ?? '') ?>" required></label>
        <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= (int)$post['sort_order'] ?>" required></label>
        <label><span><input type="checkbox" name="is_active" value="1" <?= $post['is_active'] ? 'checked' : '' ?>> Show on homepage</span></label>
        <label>Visible to<select name="audience" required>
          <option value="all" <?= $post['audience'] === 'all' ? 'selected' : '' ?>>Everyone</option>
          <option value="authenticated" <?= $post['audience'] === 'authenticated' ? 'selected' : '' ?>>Logged-in users only</option>
          <option value="guest" <?= $post['audience'] === 'guest' ? 'selected' : '' ?>>Non-logged-in users only</option>
        </select></label>
        <div class="full-field gallery-admin-actions"><button class="btn btn-outline" type="submit">Save changes</button></div>
      </form>
      <form method="post" class="content-delete-form" onsubmit="return confirm('Delete this social media post?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>"><button class="btn btn-outline" type="submit">Delete post</button></form>
    </article>
  <?php endforeach; ?>
  <?php if (!$posts): ?><div class="empty-state"><h3>No social media posts yet</h3><p>Add posts above; only active posts appear on the homepage.</p></div><?php endif; ?>

  <div class="admin-form-card">
    <h2>Social media sites (footer links)</h2>
    <p>Add social networking sites that appear as links in the website footer.</p>
    <form method="post" class="admin-course-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="site_add"><input type="hidden" name="MAX_FILE_SIZE" value="5242880">
      <label>Platform name<input name="platform" placeholder="e.g. Instagram, LinkedIn, X" required></label>
      <label>Profile URL<input type="url" name="url" placeholder="https://..." required></label>
      <label>Icon (emoji or text)<input name="icon" placeholder="📷" value=""></label>
      <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= count($sites) * 10 ?>" required></label>
      <label><span><input type="checkbox" name="is_active" value="1" checked> Show in footer</span></label>
      <div class="full-field"><button class="btn btn-primary" type="submit">Add social media site</button></div>
    </form>
  </div>
  <?php foreach ($sites as $site): ?>
    <article class="admin-form-card gallery-admin-card">
      <div class="gallery-admin-preview"><span class="site-icon"><?= e($site['icon'] ?: ucfirst(mb_substr($site['platform'], 0, 1))) ?></span><span><?= $site['is_active'] ? 'Active' : 'Hidden' ?> · <?= e(ucfirst($site['platform'])) ?></span></div>
      <form method="post" class="admin-course-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="site_update"><input type="hidden" name="site_id" value="<?= (int)$site['id'] ?>">
        <label>Platform name<input name="platform" value="<?= e($site['platform']) ?>" required></label>
        <label>Profile URL<input type="url" name="url" value="<?= e($site['url']) ?>" required></label>
        <label>Icon (emoji or text)<input name="icon" value="<?= e($site['icon'] ?? '') ?>"></label>
        <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= (int)$site['sort_order'] ?>" required></label>
        <label><span><input type="checkbox" name="is_active" value="1" <?= $site['is_active'] ? 'checked' : '' ?>> Show in footer</span></label>
        <div class="full-field gallery-admin-actions"><button class="btn btn-outline" type="submit">Save changes</button></div>
      </form>
      <form method="post" class="content-delete-form" onsubmit="return confirm('Delete this social media site?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="site_delete"><input type="hidden" name="site_id" value="<?= (int)$site['id'] ?>"><button class="btn btn-outline" type="submit">Delete site</button></form>
    </article>
  <?php endforeach; ?>
  <?php if (!$sites): ?><div class="empty-state"><h3>No social media sites yet</h3><p>Add sites above; active sites appear in the website footer.</p></div><?php endif; ?>
  <a class="btn btn-outline" href="<?= url('admin/homepage.php') ?>">Back to homepage settings</a>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
