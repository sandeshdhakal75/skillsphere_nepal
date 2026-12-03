<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/mentors.php';
require_permission('settings.manage');

$pdo = db();
$errors = [];
$newImage = null;
$oldImage = null;
$actionValue = $_POST['action'] ?? '';
$action = is_string($actionValue) ? $actionValue : '';
$rawEditId = $_GET['edit'] ?? ($action === 'save' ? ($_POST['mentor_id'] ?? '') : '');
$editId = $rawEditId !== '' ? filter_var($rawEditId, FILTER_VALIDATE_INT) : null;
$editMentor = null;

if ($editId !== null && (!$editId || $editId < 1)) {
    http_response_code(400);
    $errors[] = 'Invalid mentor identifier.';
    $editId = null;
} elseif ($editId) {
    $find = $pdo->prepare('SELECT * FROM mentors WHERE id=?');
    $find->execute([(int)$editId]);
    $editMentor = $find->fetch();
    if (!$editMentor) {
        http_response_code(404);
        $errors[] = 'Mentor not found.';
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
            $postedId = $_POST['mentor_id'] ?? '';
            $id = is_string($postedId) ? filter_var($postedId, FILTER_VALIDATE_INT) : false;
            if (!$id || $id < 1) throw new RuntimeException('Select a valid mentor.');
            $pdo->beginTransaction();
            $find = $pdo->prepare('SELECT profile_image_path FROM mentors WHERE id=? FOR UPDATE');
            $find->execute([(int)$id]);
            $mentor = $find->fetch();
            if (!$mentor) throw new RuntimeException('Mentor not found.');
            $delete = $pdo->prepare('DELETE FROM mentors WHERE id=?');
            $delete->execute([(int)$id]);
            audit_log('mentor_deleted', 'mentor', (string)$id);
            $pdo->commit();
            if ($mentor['profile_image_path']) remove_uploaded_image((string)$mentor['profile_image_path'], 'mentors');
            flash('success', 'Mentor profile deleted.');
            header('Location: ' . url('admin/mentors.php'));
            exit;
        }

        if ($action !== 'save') throw new RuntimeException('Unsupported mentor action.');
        if ($rawEditId !== '' && (!$editId || !$editMentor)) throw new RuntimeException('Mentor not found.');

        $nameEn = $postText('name_en');
        $nameNe = $postText('name_ne');
        $titleEn = $postText('title_en');
        $titleNe = $postText('title_ne');
        $bioEn = $postText('bio_en');
        $bioNe = $postText('bio_ne');
        $specialtiesEn = $postText('specialties_en');
        $specialtiesNe = $postText('specialties_ne');
        $qualificationsEn = $postText('qualifications_en');
        $qualificationsNe = $postText('qualifications_ne');
        $slugInput = $postText('slug');
        $status = $_POST['status'] ?? 'draft';
        $sortOrder = filter_var($_POST['sort_order'] ?? '0', FILTER_VALIDATE_INT);

        if ($nameEn === '' || $nameNe === '' || mb_strlen($nameEn) > 150 || mb_strlen($nameNe) > 150) {
            throw new RuntimeException('Enter the mentor name in English and Nepali (up to 150 characters each).');
        }
        if ($titleEn === '' || $titleNe === '' || mb_strlen($titleEn) > 160 || mb_strlen($titleNe) > 160) {
            throw new RuntimeException('Enter the role or professional title in both languages (up to 160 characters each).');
        }
        if ($bioEn === '' || $bioNe === '' || mb_strlen($bioEn) > 20000 || mb_strlen($bioNe) > 20000) {
            throw new RuntimeException('Enter both profile biographies (up to 20,000 characters each).');
        }
        if (mb_strlen($specialtiesEn) > 5000 || mb_strlen($specialtiesNe) > 5000
            || mb_strlen($qualificationsEn) > 5000 || mb_strlen($qualificationsNe) > 5000) {
            throw new RuntimeException('Specialties and qualifications must be 5,000 characters or fewer in each language.');
        }
        if (mb_strlen($slugInput) > 180) throw new RuntimeException('The profile URL must be 180 characters or fewer.');
        if (!is_string($status) || !in_array($status, ['draft', 'published', 'archived'], true)) {
            throw new RuntimeException('Select a valid profile status.');
        }
        if ($sortOrder === false || $sortOrder < 0 || $sortOrder > 100000) {
            throw new RuntimeException('Enter a display order between 0 and 100000.');
        }

        $slug = unique_mentor_slug($pdo, $slugInput !== '' ? $slugInput : $nameEn, $editId ?: null);
        $oldImage = $editMentor['profile_image_path'] ?? null;
        if (isset($_FILES['profile_image'])) $newImage = store_uploaded_image($_FILES['profile_image'], 'mentors');
        $imagePath = $newImage ?: $oldImage;
        if (!$newImage && isset($_POST['remove_image']) && $_POST['remove_image'] === '1') $imagePath = null;

        $pdo->beginTransaction();
        if ($editId) {
            $save = $pdo->prepare(
                'UPDATE mentors SET slug=?,name_en=?,name_ne=?,title_en=?,title_ne=?,bio_en=?,bio_ne=?,specialties_en=?,specialties_ne=?,qualifications_en=?,qualifications_ne=?,profile_image_path=?,sort_order=?,status=? WHERE id=?'
            );
            $save->execute([
                $slug,$nameEn,$nameNe,$titleEn,$titleNe,$bioEn,$bioNe,$specialtiesEn,$specialtiesNe,
                $qualificationsEn,$qualificationsNe,$imagePath,(int)$sortOrder,$status,(int)$editId,
            ]);
            $savedId = (int)$editId;
            audit_log('mentor_updated', 'mentor', (string)$savedId);
        } else {
            $save = $pdo->prepare(
                'INSERT INTO mentors(slug,name_en,name_ne,title_en,title_ne,bio_en,bio_ne,specialties_en,specialties_ne,qualifications_en,qualifications_ne,profile_image_path,sort_order,status,created_by)
                 VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $save->execute([
                $slug,$nameEn,$nameNe,$titleEn,$titleNe,$bioEn,$bioNe,$specialtiesEn,$specialtiesNe,
                $qualificationsEn,$qualificationsNe,$imagePath,(int)$sortOrder,$status,(int)current_user()['id'],
            ]);
            $savedId = (int)$pdo->lastInsertId();
            audit_log('mentor_created', 'mentor', (string)$savedId);
        }
        $pdo->commit();
        if ($oldImage && $oldImage !== $imagePath) remove_uploaded_image((string)$oldImage, 'mentors');
        flash('success', 'Mentor profile saved.');
        header('Location: ' . url('admin/mentors.php?edit=' . $savedId));
        exit;
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($newImage) remove_uploaded_image($newImage, 'mentors');
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($newImage) remove_uploaded_image($newImage, 'mentors');
        if ($exception->getCode() === '23000') {
            $errors[] = 'The profile URL is already in use.';
        } else {
            error_log('Mentor save failed: ' . $exception->getMessage());
            $errors[] = 'The mentor profile could not be saved. Check the server log for details.';
        }
    }
}

$mentors = $pdo->query('SELECT id,slug,name_en,name_ne,title_en,title_ne,status,sort_order,profile_image_path FROM mentors ORDER BY sort_order,name_en,id')->fetchAll();
$value = static function(string $key, string $fallback = '') use ($postText, $editMentor): string {
    if (array_key_exists($key, $_POST)) return $postText($key);
    return (string)($editMentor[$key] ?? $fallback);
};
$pageTitle = 'Manage tutors and mentors';
require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page">
  <span class="eyebrow">ACADEMIC MANAGEMENT</span>
  <h1>Tutors &amp; mentors</h1>
  <p>Create bilingual public profiles. Only profiles marked Published appear in the website directory and can be opened as individual pages.</p>
  <?php foreach ($errors as $error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
  <details class="admin-form-card" id="mentor-form" data-admin-editor <?= $editMentor || $errors ? 'open' : '' ?>>
    <summary class="admin-editor-summary"><strong><?= $editMentor ? 'Edit profile' : 'Add a tutor or mentor' ?></strong><small><?= $editMentor ? 'Update profile details' : 'Open to add a profile' ?></small></summary>
    <form method="post" enctype="multipart/form-data" class="admin-course-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="save">
      <?php if ($editMentor): ?><input type="hidden" name="mentor_id" value="<?= (int)$editMentor['id'] ?>"><?php endif; ?>
      <label>Name — English<input name="name_en" maxlength="150" value="<?= e($value('name_en')) ?>" required></label>
      <label>Name — Nepali<input lang="ne" name="name_ne" maxlength="150" value="<?= e($value('name_ne')) ?>" required></label>
      <label>Role or title — English<input name="title_en" maxlength="160" value="<?= e($value('title_en')) ?>" placeholder="For example, Digital Skills Instructor" required></label>
      <label>Role or title — Nepali<input lang="ne" name="title_ne" maxlength="160" value="<?= e($value('title_ne')) ?>" required></label>
      <label>Profile URL slug<input name="slug" maxlength="180" value="<?= e($value('slug')) ?>" placeholder="generated-from-english-name"><small>Leave blank to generate it from the English name.</small></label>
      <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= e($value('sort_order', '0')) ?>" required><small>Lower numbers appear first.</small></label>
      <label>Status<select name="status"><?php foreach (['draft','published','archived'] as $status): ?><option value="<?= e($status) ?>" <?= $value('status', 'draft') === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select></label>
      <label>Profile photo (JPEG, PNG, or WebP; up to 5 MB)<input type="file" name="profile_image" accept="image/jpeg,image/png,image/webp"></label>
      <?php if ($editMentor && $editMentor['profile_image_path']): ?><div class="thumbnail-preview full-field"><img src="<?= e(url($editMentor['profile_image_path'])) ?>" alt="Current mentor profile"><label><input type="checkbox" name="remove_image" value="1"> Remove current photo (unless a new one is uploaded)</label></div><?php endif; ?>
      <label class="full-field">Biography — English<textarea name="bio_en" rows="5" maxlength="20000" required><?= e($value('bio_en')) ?></textarea></label>
      <label class="full-field">Biography — Nepali<textarea lang="ne" name="bio_ne" rows="5" maxlength="20000" required><?= e($value('bio_ne')) ?></textarea></label>
      <label class="full-field">Areas of expertise — English<textarea name="specialties_en" rows="3" maxlength="5000"><?= e($value('specialties_en')) ?></textarea></label>
      <label class="full-field">Areas of expertise — Nepali<textarea lang="ne" name="specialties_ne" rows="3" maxlength="5000"><?= e($value('specialties_ne')) ?></textarea></label>
      <label class="full-field">Qualifications — English<textarea name="qualifications_en" rows="3" maxlength="5000"><?= e($value('qualifications_en')) ?></textarea></label>
      <label class="full-field">Qualifications — Nepali<textarea lang="ne" name="qualifications_ne" rows="3" maxlength="5000"><?= e($value('qualifications_ne')) ?></textarea></label>
      <div class="full-field course-form-actions"><button class="btn btn-primary" type="submit"><?= $editMentor ? 'Save profile' : 'Create profile' ?></button><?php if ($editMentor): ?><a class="btn btn-outline" href="<?= url('admin/mentors.php#mentor-form') ?>">Add another</a><?php endif; ?></div>
    </form>
  </details>
  <div class="admin-form-card" data-admin-list>
    <h2>All profiles</h2>
    <div class="admin-list-toolbar">
      <label>Search profiles<input type="search" data-admin-list-search placeholder="Name, title or page URL"></label>
      <label>Status<select data-admin-list-filter="status"><option value="">All profiles</option><?php foreach (['draft','published','archived'] as $status): ?><option value="<?= e($status) ?>"><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select></label>
      <span data-admin-list-count aria-live="polite"></span>
    </div>
    <div class="table-wrap">
      <table><thead><tr><th>Profile</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead><tbody data-admin-list-items>
      <?php foreach ($mentors as $mentor): ?>
        <tr data-admin-list-item data-status="<?= e($mentor['status']) ?>" data-search="<?= e(mb_strtolower($mentor['name_en'].' '.$mentor['name_ne'].' '.$mentor['title_en'].' '.$mentor['title_ne'].' '.$mentor['slug'])) ?>">
          <td class="course-admin-title"><?php if ($mentor['profile_image_path']): ?><img src="<?= e(url($mentor['profile_image_path'])) ?>" alt=""><?php endif; ?><span><?= e($mentor['name_en']) ?><small class="table-subtext"><?= e($mentor['name_ne']) ?> · <?= e($mentor['title_en']) ?></small></span></td>
          <td><?= (int)$mentor['sort_order'] ?></td>
          <td><span class="tag"><?= e(ucfirst($mentor['status'])) ?></span></td>
          <td><div class="admin-row-actions"><a class="text-link" href="<?= url('admin/mentors.php?edit=' . (int)$mentor['id'] . '#mentor-form') ?>">Edit</a><?php if ($mentor['status'] === 'published'): ?><a class="text-link" href="<?= url('mentor.php?slug=' . urlencode($mentor['slug'])) ?>" target="_blank" rel="noopener">View profile</a><?php endif; ?><form method="post" class="content-delete-form" onsubmit="return confirm('Delete this mentor profile?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="mentor_id" value="<?= (int)$mentor['id'] ?>"><button class="text-link" type="submit">Delete</button></form></div></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$mentors): ?><tr><td colspan="4">No profiles have been added.</td></tr><?php endif; ?>
      </tbody></table>
    </div>
    <p data-admin-list-empty hidden>No profiles match those filters.</p>
    <p><a class="text-link" href="<?= url('mentors.php') ?>" target="_blank" rel="noopener">View public directory →</a></p>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
