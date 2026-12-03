<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/footer-fields.php';
require_permission('settings.manage');

$pdo = db();
$pageTitle = 'Manage footer';
$fieldGroups = footer_field_groups();
$settingsByLanguage = [
    'en' => localized_site_content($pdo, 'footer', $fieldGroups, 'en'),
    'ne' => localized_site_content($pdo, 'footer', $fieldGroups, 'ne'),
];
$errors = [];

/* ─── Footer copyright (site_settings) ─── */
$copyrightStmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key='footer_copyright'");
$copyrightStmt->execute();
$copyrightText = $copyrightStmt->fetchColumn() ?? '© {year} SkillSphere Nepal. All rights reserved.';

/* ─── Phone numbers (site_settings) ─── */
$phoneNumbers = [];
for ($i = 1; $i <= 3; $i++) {
    $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key='footer_phone_{$i}'");
    $stmt->execute();
    $phoneNumbers[$i] = $stmt->fetchColumn() ?? '';
}

/* ─── Social media sites ─── */
$sites = [];
try {
    $sites = $pdo->query('SELECT * FROM social_media_sites ORDER BY sort_order,id')->fetchAll();
} catch (PDOException $e) {
    $sites = [];
}

/* ─── Quick links (footer_quick_links) ─── */
$quickLinks = [];
try {
    $quickLinks = $pdo->query('SELECT * FROM footer_quick_links ORDER BY sort_order,id')->fetchAll();
} catch (PDOException $e) {
    $quickLinks = [];
}

/* ─── POST handlers ─── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    /* Social media site: add */
    if ($action === 'site_add') {
        try {
            $platform = trim((string)($_POST['platform'] ?? ''));
            if ($platform === '' || mb_strlen($platform) > 50) throw new RuntimeException('Platform name is required and must be no more than 50 characters.');
            $url = trim((string)($_POST['url'] ?? ''));
            if ($url === '' || mb_strlen($url) > 500) throw new RuntimeException('URL is required and must be no more than 500 characters.');
            $icon = trim((string)($_POST['icon'] ?? ''));
            if (mb_strlen($icon) > 50) throw new RuntimeException('Icon must be no more than 50 characters.');
            $order = filter_var($_POST['sort_order'] ?? '', FILTER_VALIDATE_INT);
            if ($order === false || $order < 0 || $order > 100000) throw new RuntimeException('Enter a valid display order.');
            $active = ($_POST['is_active'] ?? '') === '1' ? 1 : 0;
            $pdo->prepare('INSERT INTO social_media_sites(platform,url,icon,sort_order,is_active,created_by) VALUES(?,?,?,?,?,?)')
                ->execute([$platform,$url,$icon,$order,$active,(int)current_user()['id']]);
            audit_log('social_media_site_created', 'social_media_site', (string)$pdo->lastInsertId());
            flash('success', 'Social media site added.');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
        header('Location: ' . url('admin/footer.php'));
        exit;
    }

    /* Social media site: update */
    if ($action === 'site_update') {
        try {
            $id = filter_var($_POST['site_id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('Select a valid social media site.');
            $platform = trim((string)($_POST['platform'] ?? ''));
            if ($platform === '' || mb_strlen($platform) > 50) throw new RuntimeException('Platform name is required.');
            $url = trim((string)($_POST['url'] ?? ''));
            if ($url === '' || mb_strlen($url) > 500) throw new RuntimeException('URL is required.');
            $icon = trim((string)($_POST['icon'] ?? ''));
            if (mb_strlen($icon) > 50) throw new RuntimeException('Icon must be no more than 50 characters.');
            $order = filter_var($_POST['sort_order'] ?? '', FILTER_VALIDATE_INT);
            if ($order === false || $order < 0 || $order > 100000) throw new RuntimeException('Enter a valid display order.');
            $active = ($_POST['is_active'] ?? '') === '1' ? 1 : 0;
            $pdo->prepare('UPDATE social_media_sites SET platform=?,url=?,icon=?,sort_order=?,is_active=? WHERE id=?')
                ->execute([$platform,$url,$icon,$order,$active,(int)$id]);
            audit_log('social_media_site_updated', 'social_media_site', (string)$id);
            flash('success', 'Social media site updated.');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
        header('Location: ' . url('admin/footer.php'));
        exit;
    }

    /* Social media site: delete */
    if ($action === 'site_delete') {
        try {
            $id = filter_var($_POST['site_id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('Select a valid social media site.');
            $pdo->prepare('DELETE FROM social_media_sites WHERE id=?')->execute([(int)$id]);
            audit_log('social_media_site_deleted', 'social_media_site', (string)$id);
            flash('success', 'Social media site deleted.');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
        header('Location: ' . url('admin/footer.php'));
        exit;
    }

    /* Footer copyright */
    if ($action === 'update_copyright') {
        try {
            $value = trim((string)($_POST['copyright_text'] ?? ''));
            if (mb_strlen($value) > 500) throw new RuntimeException('Copyright text must be no more than 500 characters.');
            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO site_settings(setting_key,setting_value,updated_by) VALUES(?,?,?)
                 ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by)'
            )->execute(['footer_copyright',$value,(int)current_user()['id']]);
            $pdo->commit();
            $copyrightText = $value;
            audit_log('footer_copyright_updated', 'site_settings', 'footer_copyright');
            flash('success', 'Footer copyright updated.');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Copyright text could not be saved.';
        }
        header('Location: ' . url('admin/footer.php'));
        exit;
    }

    /* Phone numbers */
    if ($action === 'update_phones') {
        try {
            $pdo->beginTransaction();
            $save = $pdo->prepare(
                'INSERT INTO site_settings(setting_key,setting_value,updated_by) VALUES(?,?,?)
                 ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by)'
            );
            for ($i = 1; $i <= 3; $i++) {
                $key = 'footer_phone_' . $i;
                $value = trim((string)($_POST['phone_' . $i] ?? ''));
                if ($value !== '' && mb_strlen($value) > 100) throw new RuntimeException('Phone number ' . $i . ' must be no more than 100 characters.');
                $save->execute([$key, $value, (int)current_user()['id']]);
                $phoneNumbers[$i] = $value;
            }
            $pdo->commit();
            audit_log('footer_phones_updated', 'site_settings', 'footer_phones');
            flash('success', 'Phone numbers updated.');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Phone numbers could not be saved.';
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
        header('Location: ' . url('admin/footer.php'));
        exit;
    }

    /* Quick link: add */
    if ($action === 'quicklink_add') {
        try {
            $title = trim((string)($_POST['title'] ?? ''));
            if ($title === '' || mb_strlen($title) > 200) throw new RuntimeException('Link title is required and must be no more than 200 characters.');
            $url = trim((string)($_POST['url'] ?? ''));
            if ($url === '' || mb_strlen($url) > 500) throw new RuntimeException('URL is required and must be no more than 500 characters.');
            $order = filter_var($_POST['sort_order'] ?? '', FILTER_VALIDATE_INT);
            if ($order === false || $order < 0 || $order > 100000) throw new RuntimeException('Enter a valid display order.');
            $active = ($_POST['is_active'] ?? '') === '1' ? 1 : 0;
            $pdo->prepare('INSERT INTO footer_quick_links(title,url,sort_order,is_active,created_by) VALUES(?,?,?,?,?)')
                ->execute([$title,$url,$order,$active,(int)current_user()['id']]);
            audit_log('footer_quicklink_created', 'footer_quick_link', (string)$pdo->lastInsertId());
            flash('success', 'Quick link added.');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
        header('Location: ' . url('admin/footer.php'));
        exit;
    }

    /* Quick link: update */
    if ($action === 'quicklink_update') {
        try {
            $id = filter_var($_POST['link_id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('Select a valid quick link.');
            $title = trim((string)($_POST['title'] ?? ''));
            if ($title === '' || mb_strlen($title) > 200) throw new RuntimeException('Link title is required.');
            $url = trim((string)($_POST['url'] ?? ''));
            if ($url === '' || mb_strlen($url) > 500) throw new RuntimeException('URL is required.');
            $order = filter_var($_POST['sort_order'] ?? '', FILTER_VALIDATE_INT);
            if ($order === false || $order < 0 || $order > 100000) throw new RuntimeException('Enter a valid display order.');
            $active = ($_POST['is_active'] ?? '') === '1' ? 1 : 0;
            $pdo->prepare('UPDATE footer_quick_links SET title=?,url=?,sort_order=?,is_active=? WHERE id=?')
                ->execute([$title,$url,$order,$active,(int)$id]);
            audit_log('footer_quicklink_updated', 'footer_quick_link', (string)$id);
            flash('success', 'Quick link updated.');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
        header('Location: ' . url('admin/footer.php'));
        exit;
    }

    /* Quick link: delete */
    if ($action === 'quicklink_delete') {
        try {
            $id = filter_var($_POST['link_id'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('Select a valid quick link.');
            $pdo->prepare('DELETE FROM footer_quick_links WHERE id=?')->execute([(int)$id]);
            audit_log('footer_quicklink_deleted', 'footer_quick_link', (string)$id);
            flash('success', 'Quick link deleted.');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
        header('Location: ' . url('admin/footer.php'));
        exit;
    }

    /* Footer tagline (existing) */
    if ($action === 'update_tagline') {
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
                flash('success', 'Footer tagline updated.');
                $settingsByLanguage = [
                    'en' => localized_site_content($pdo, 'footer', $fieldGroups, 'en'),
                    'ne' => localized_site_content($pdo, 'footer', $fieldGroups, 'ne'),
                ];
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = 'Footer tagline could not be saved.';
            }
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page homepage-admin">
  <span class="eyebrow">SITE CONTENT</span>
  <h1>Manage footer</h1>
  <p>Edit all footer content: tagline, copyright, phone numbers, quick links, social media links, and navigation.</p>
  <?php foreach ($errors as $error): ?><div class="form-error"><?= e($error) ?></div><?php endforeach; ?>

  <!-- Footer tagline -->
  <div class="admin-form-card homepage-admin-group">
    <h2>Footer tagline</h2>
    <p>Short introduction shown beside the SkillSphere Nepal name.</p>
    <form id="footer-content-form" method="post" class="homepage-admin-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="update_tagline">
      <?php foreach ($fieldGroups as $group): ?>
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
      <?php endforeach; ?>
      <div class="homepage-admin-actions"><button class="btn btn-primary" type="submit">Save footer tagline</button></div>
    </form>
  </div>

  <!-- Footer copyright -->
  <div class="admin-form-card homepage-admin-group">
    <h2>Footer copyright</h2>
    <p>Copyright text shown at the bottom of the footer. Use <code>{year}</code> for the current year.</p>
    <form method="post" class="homepage-admin-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="update_copyright">
      <label>Copyright text<input name="copyright_text" value="<?= e(str_replace('{year}', '', $copyrightText)) ?>" maxlength="500"></label>
      <p class="form-hint">Example: © {year} SkillSphere Nepal. All rights reserved.</p>
      <div class="homepage-admin-actions"><button class="btn btn-primary" type="submit">Save copyright text</button></div>
    </form>
  </div>

  <!-- Phone numbers -->
  <div class="admin-form-card homepage-admin-group">
    <h2>Phone numbers</h2>
    <p>Contact phone numbers shown in the website footer.</p>
    <form method="post" class="homepage-admin-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="update_phones">
      <?php for ($i = 1; $i <= 3; $i++): ?>
        <label>Phone number <?= $i ?><input type="tel" name="phone_<?= $i ?>" placeholder="e.g. +977-1-XXXXXXX" value="<?= e($phoneNumbers[$i] ?? '') ?>" maxlength="100"></label>
      <?php endfor; ?>
      <div class="homepage-admin-actions"><button class="btn btn-primary" type="submit">Save phone numbers</button></div>
    </form>
  </div>

  <!-- AI Footer Suggestions -->
  <div class="admin-form-card homepage-admin-group">
    <h2>AI Footer Suggestions</h2>
    <p>Let AI generate complete footer content for your website. Review and apply only the suggestions you like.</p>
    <?php if (!AI_API_KEY || !AI_API_URL_CONFIGURED): ?>
      <p class="form-error" role="status">AI is not configured. Set AI_API_KEY and AI_API_URL in the server environment to enable AI footer suggestions.</p>
    <?php endif; ?>
    <div class="ai-footer-suggestions">
      <button class="btn btn-primary" type="button" id="generateFooterSuggestions" <?= (!AI_API_KEY || !AI_API_URL_CONFIGURED) ? 'disabled' : '' ?>>
        Generate AI footer suggestions
      </button>
      <p id="aiFooterStatus" role="status" aria-live="polite"></p>
      <div id="aiFooterSuggestionsList" class="ai-suggestion-list"></div>
    </div>
  </div>

  <!-- Social media sites -->
  <div class="admin-form-card homepage-admin-group">
    <h2>Social media links (footer)</h2>
    <p>Social networking sites that appear as links in the website footer.</p>
    <form method="post" class="homepage-admin-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="site_add">
      <label>Platform name<input name="platform" placeholder="e.g. Instagram, LinkedIn, X" required></label>
      <label>Profile URL<input type="url" name="url" placeholder="https://..." required></label>
      <label>Icon (emoji or text)<input name="icon" placeholder="📷" value=""></label>
      <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= count($sites) * 10 ?>" required></label>
      <label><span><input type="checkbox" name="is_active" value="1" checked> Show in footer</span></label>
      <div class="homepage-admin-actions"><button class="btn btn-primary" type="submit">Add social media site</button></div>
    </form>
    <?php foreach ($sites as $site): ?>
      <article class="admin-form-card gallery-admin-card" style="margin-top:var(--space-4);">
        <div class="gallery-admin-preview"><span class="site-icon"><?= e($site['icon'] ?: ucfirst(mb_substr($site['platform'], 0, 1))) ?></span><span><?= $site['is_active'] ? 'Active' : 'Hidden' ?> · <?= e(ucfirst($site['platform'])) ?></span></div>
        <form method="post" class="homepage-admin-form">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="site_update">
          <input type="hidden" name="site_id" value="<?= (int)$site['id'] ?>">
          <label>Platform name<input name="platform" value="<?= e($site['platform']) ?>" required></label>
          <label>Profile URL<input type="url" name="url" value="<?= e($site['url']) ?>" required></label>
          <label>Icon (emoji or text)<input name="icon" value="<?= e($site['icon'] ?? '') ?>"></label>
          <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= (int)$site['sort_order'] ?>" required></label>
          <label><span><input type="checkbox" name="is_active" value="1" <?= $site['is_active'] ? 'checked' : '' ?>> Show in footer</span></label>
          <div class="gallery-admin-actions"><button class="btn btn-outline" type="submit">Save changes</button></div>
        </form>
        <form method="post" class="content-delete-form" onsubmit="return confirm('Delete this social media site?')" style="margin-top:var(--space-2);">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="site_delete">
          <input type="hidden" name="site_id" value="<?= (int)$site['id'] ?>">
          <button class="btn btn-outline" type="submit">Delete site</button>
        </form>
      </article>
    <?php endforeach; ?>
    <?php if (!$sites): ?><div class="empty-state"><h3>No social media sites yet</h3><p>Add sites above; active sites appear in the website footer.</p></div><?php endif; ?>
  </div>

  <!-- Quick links -->
  <div class="admin-form-card homepage-admin-group">
    <h2>Quick links</h2>
    <p>Quick navigation links shown in the website footer.</p>
    <form method="post" class="homepage-admin-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="quicklink_add">
      <label>Link title<input name="title" placeholder="e.g. Courses, Contact Us" required></label>
      <label>Link URL<input type="url" name="url" placeholder="https://..." required></label>
      <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= count($quickLinks) * 10 ?>" required></label>
      <label><span><input type="checkbox" name="is_active" value="1" checked> Show in footer</span></label>
      <div class="homepage-admin-actions"><button class="btn btn-primary" type="submit">Add quick link</button></div>
    </form>
    <?php foreach ($quickLinks as $link): ?>
      <article class="admin-form-card gallery-admin-card" style="margin-top:var(--space-4);">
        <div class="gallery-admin-preview"><span><?= $link['is_active'] ? 'Active' : 'Hidden' ?> · <?= e($link['title']) ?></span></div>
        <form method="post" class="homepage-admin-form">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="quicklink_update">
          <input type="hidden" name="link_id" value="<?= (int)$link['id'] ?>">
          <label>Link title<input name="title" value="<?= e($link['title']) ?>" required></label>
          <label>Link URL<input type="url" name="url" value="<?= e($link['url']) ?>" required></label>
          <label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= (int)$link['sort_order'] ?>" required></label>
          <label><span><input type="checkbox" name="is_active" value="1" <?= $link['is_active'] ? 'checked' : '' ?>> Show in footer</span></label>
          <div class="gallery-admin-actions"><button class="btn btn-outline" type="submit">Save changes</button></div>
        </form>
        <form method="post" class="content-delete-form" onsubmit="return confirm('Delete this quick link?')" style="margin-top:var(--space-2);">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="quicklink_delete">
          <input type="hidden" name="link_id" value="<?= (int)$link['id'] ?>">
          <button class="btn btn-outline" type="submit">Delete link</button>
        </form>
      </article>
    <?php endforeach; ?>
    <?php if (!$quickLinks): ?><div class="empty-state"><h3>No quick links yet</h3><p>Add links above; active links appear in the website footer.</p></div><?php endif; ?>
  </div>

  <div class="homepage-admin-actions" style="margin-top:var(--space-6);">
    <a class="btn btn-outline" href="<?= url('admin/navigation.php') ?>">Manage footer navigation links ↗</a>
    <a class="btn btn-outline" href="<?= url('index.php') ?>#site-footer" target="_blank" rel="noopener">Preview website footer ↗</a>
  </div>
</section>

<script>
(() => {
  const btn = document.getElementById('generateFooterSuggestions');
  const status = document.getElementById('aiFooterStatus');
  const list = document.getElementById('aiFooterSuggestionsList');
  if (!btn) return;

  btn.addEventListener('click', async () => {
    btn.disabled = true;
    status.textContent = 'AI is generating footer content suggestions…';
    list.innerHTML = '';
    try {
      const response = await fetch((window.APP_BASE_URL || '/') + 'api/ai-chat.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.getElementById('csrfToken')?.value || ''},
        body: JSON.stringify({action: 'footer_suggestions'})
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'AI suggestions could not be generated.');
      const s = data.suggestions || {};

      const card = document.createElement('div');
      card.className = 'ai-suggestion-batch';

      // Tagline
      if (s.tagline_en || s.tagline_ne) {
        const section = document.createElement('div');
        section.className = 'ai-suggestion-group';
        section.innerHTML = `
          <h4>Footer Tagline</h4>
          <p><strong>English:</strong> <span class="ai-val tagline_en">${eHtml(s.tagline_en)}</span></p>
          <p><strong>Nepali:</strong> <span class="ai-val tagline_ne">${eHtml(s.tagline_ne)}</span></p>
          <button class="btn btn-outline btn-apply-tagline" data-tagline-en="${eAttr(s.tagline_en)}" data-tagline-ne="${eAttr(s.tagline_ne)}">Apply to tagline form</button>
        `;
        card.appendChild(section);
      }

      // Copyright
      if (s.copyright_text) {
        const section = document.createElement('div');
        section.className = 'ai-suggestion-group';
        section.innerHTML = `
          <h4>Copyright Text</h4>
          <p><span class="ai-val copyright_text">${eHtml(s.copyright_text)}</span></p>
          <button class="btn btn-outline btn-apply-copyright" data-copyright="${eAttr(s.copyright_text)}">Apply to copyright form</button>
        `;
        card.appendChild(section);
      }

      // Phones
      if (s.phones && s.phones.length) {
        const section = document.createElement('div');
        section.className = 'ai-suggestion-group';
        let phonesHtml = '<h4>Phone Numbers</h4><ul>';
        s.phones.forEach((p, i) => {
          phonesHtml += `<li><span class="ai-val phone_${i+1}">${eHtml(p)}</span></li>`;
        });
        phonesHtml += `</ul><button class="btn btn-outline btn-apply-phones" data-phones='${eAttr(JSON.stringify(s.phones))}'>Apply to phone form</button>`;
        section.innerHTML = phonesHtml;
        card.appendChild(section);
      }

      // Quick links
      if (s.quick_links && s.quick_links.length) {
        const section = document.createElement('div');
        section.className = 'ai-suggestion-group';
        let linksHtml = '<h4>Quick Links</h4><ul>';
        s.quick_links.forEach(l => {
          linksHtml += `<li><strong>${eHtml(l.title)}</strong>: ${eHtml(l.url)}</li>`;
        });
        linksHtml += `</ul><button class="btn btn-outline btn-apply-quicklinks" data-links='${eAttr(JSON.stringify(s.quick_links))}'>Apply to quick links form</button>`;
        section.innerHTML = linksHtml;
        card.appendChild(section);
      }

      // Social sites
      if (s.social_sites && s.social_sites.length) {
        const section = document.createElement('div');
        section.className = 'ai-suggestion-group';
        let sitesHtml = '<h4>Social Media Sites</h4><ul>';
        s.social_sites.forEach(site => {
          sitesHtml += `<li><strong>${eHtml(site.platform)}</strong>: ${eHtml(site.url)} (icon: ${eHtml(site.icon || '')})</li>`;
        });
        sitesHtml += `</ul><button class="btn btn-outline btn-apply-social" data-sites='${eAttr(JSON.stringify(s.social_sites))}'>Apply to social sites form</button>`;
        section.innerHTML = sitesHtml;
        card.appendChild(section);
      }

      list.appendChild(card);
      status.textContent = 'AI suggestions generated. Review and click "Apply" to fill the forms above.';
    } catch (error) {
      status.textContent = error.message || 'AI suggestions could not be generated.';
    } finally {
      btn.disabled = false;
    }
  });

  // Apply handlers
  function fillForm(selector, value) {
    const el = document.querySelector(selector);
    if (el) el.value = value;
  }

  document.getElementById('aiFooterSuggestionsList').addEventListener('click', (e) => {
    const btn = e.target.closest('.btn-apply-tagline');
    if (btn) {
      fillForm('textarea[name="settings[en][tagline]"]', btn.dataset.taglineEn);
      fillForm('textarea[name="settings[ne][tagline]"]', btn.dataset.taglineNe);
      status.textContent = 'Tagline applied to form. Save to keep.';
      return;
    }
    const btn2 = e.target.closest('.btn-apply-copyright');
    if (btn2) {
      fillForm('input[name="copyright_text"]', btn2.dataset.copyright);
      status.textContent = 'Copyright applied to form. Save to keep.';
      return;
    }
    const btn3 = e.target.closest('.btn-apply-phones');
    if (btn3) {
      const phones = JSON.parse(btn3.dataset.phones);
      phones.forEach((p, i) => {
        fillForm(`input[name="phone_${i+1}"]`, p);
      });
      status.textContent = 'Phone numbers applied to form. Save to keep.';
      return;
    }
    const btn4 = e.target.closest('.btn-apply-quicklinks');
    if (btn4) {
      status.textContent = 'Quick links suggested. Please add them manually in the Quick links section above.';
      return;
    }
    const btn5 = e.target.closest('.btn-apply-social');
    if (btn5) {
      status.textContent = 'Social sites suggested. Please add them manually in the Social media links section above.';
      return;
    }
  });

  function eHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }
  function eAttr(str) {
    return String(str ?? '').replace(/"/g, '&quot;');
  }
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
