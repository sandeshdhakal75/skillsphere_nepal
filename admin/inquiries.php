<?php
require_once __DIR__ . '/../config/config.php';
require_permission('settings.manage');

$pdo = db();
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') !== 'mark_read') {
        http_response_code(400);
        $errors[] = 'Unsupported inquiry action.';
    } else {
        $inquiryId = filter_var($_POST['inquiry_id'] ?? '', FILTER_VALIDATE_INT);
        if (!$inquiryId || $inquiryId < 1) {
            $errors[] = 'Select a valid inquiry.';
        } else {
            try {
                $pdo->beginTransaction();
                $markRead = $pdo->prepare('UPDATE institution_inquiries SET is_read=1 WHERE id=?');
                $markRead->execute([(int)$inquiryId]);
                if (!$markRead->rowCount()) {
                    $exists = $pdo->prepare('SELECT id FROM institution_inquiries WHERE id=?');
                    $exists->execute([(int)$inquiryId]);
                    if (!$exists->fetchColumn()) {
                        $errors[] = 'Inquiry not found.';
                    }
                }
                if ($errors) {
                    $pdo->rollBack();
                } else {
                    audit_log('institution_inquiry_read', 'institution_inquiry', (string)$inquiryId);
                    $pdo->commit();
                    flash('success', 'Inquiry marked as read.');
                    header('Location: ' . url('admin/inquiries.php'));
                    exit;
                }
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Institution inquiry status update failed: ' . $exception->getMessage());
                $errors[] = 'Inquiry status could not be updated. Check the server log for details.';
            }
        }
    }
}

$inquiries = $pdo->query(
    'SELECT id,name,email,phone,organization,role,location,message,email_status,email_sent_at,is_read,created_at
     FROM institution_inquiries ORDER BY created_at DESC,id DESC'
)->fetchAll();
$unreadCount = count(array_filter($inquiries, static fn($inquiry) => (int)$inquiry['is_read'] === 0));
$pageTitle = 'Institution inquiries';
require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page">
  <span class="eyebrow">INSTITUTION CONTACT</span>
  <h1>Institution inquiries</h1>
  <p><?= (int)$unreadCount ?> unread <?= $unreadCount === 1 ? 'inquiry' : 'inquiries' ?>. Submitted messages are available here even if email notification fails.</p>
  <?php foreach ($errors as $error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
  <div class="admin-form-card" data-admin-list>
    <?php if (!$inquiries): ?>
      <div class="empty-state"><h2>No inquiries yet</h2><p>Institution training requests will appear here after they are submitted.</p></div>
    <?php else: ?>
      <div class="admin-list-toolbar">
        <label>Search inquiries<input type="search" data-admin-list-search placeholder="Name, organization, email or message"></label>
        <label>Read status<select data-admin-list-filter="read"><option value="">All inquiries</option><option value="unread">Unread</option><option value="read">Read</option></select></label>
        <span data-admin-list-count aria-live="polite"></span>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Status</th><th>Submitted</th><th>Contact</th><th>Institution</th><th>Email notification</th><th>Details</th></tr></thead>
          <tbody data-admin-list-items>
            <?php foreach ($inquiries as $inquiry): ?>
              <tr data-admin-list-item data-read="<?= (int)$inquiry['is_read'] === 1 ? 'read' : 'unread' ?>" data-search="<?= e(mb_strtolower($inquiry['name'].' '.$inquiry['email'].' '.$inquiry['phone'].' '.$inquiry['organization'].' '.$inquiry['role'].' '.$inquiry['location'].' '.$inquiry['message'])) ?>">
                <td><?= (int)$inquiry['is_read'] === 1 ? 'Read' : 'Unread' ?></td>
                <td><?= e(date('Y-m-d H:i', strtotime((string)$inquiry['created_at']))) ?></td>
                <td><?= e($inquiry['name']) ?><br><a class="text-link" href="mailto:<?= e($inquiry['email']) ?>"><?= e($inquiry['email']) ?></a><br><?= e($inquiry['phone']) ?></td>
                <td><?= e($inquiry['organization']) ?><br><?= e($inquiry['role']) ?><br><?= e($inquiry['location']) ?></td>
                <td><?= e(ucfirst($inquiry['email_status'])) ?><?= $inquiry['email_sent_at'] ? '<br>' . e(date('Y-m-d H:i', strtotime((string)$inquiry['email_sent_at']))) : '' ?></td>
                <td>
                  <details>
                    <summary>View message</summary>
                    <p><?= nl2br(e($inquiry['message'])) ?></p>
                    <?php if (!(int)$inquiry['is_read']): ?>
                      <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="mark_read">
                        <input type="hidden" name="inquiry_id" value="<?= (int)$inquiry['id'] ?>">
                        <button class="btn btn-outline" type="submit">Mark as read</button>
                      </form>
                    <?php endif; ?>
                  </details>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p data-admin-list-empty hidden>No inquiries match those filters.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
