<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/articles.php';
require_once __DIR__ . '/includes/public-page-fields.php';

if (logged_in()) {
    require_login();
}

$pdo = db();
$pageContent = public_page_content($pdo);
$pageTitle = $pageContent['institutions_meta_title'];
$profile = ['name' => '', 'email' => '', 'phone' => ''];
if (logged_in()) {
    $profileStmt = $pdo->prepare("SELECT name,email,phone FROM users WHERE id=? AND status='active' LIMIT 1");
    $profileStmt->execute([(int)current_user()['id']]);
    $profile = $profileStmt->fetch() ?: $profile;
}

$formValues = [
    'name' => (string)$profile['name'],
    'email' => (string)$profile['email'],
    'mobile' => (string)$profile['phone'],
    'organization' => '',
    'role' => '',
    'location' => '',
    'message' => '',
];
$errors = [];
$formOpen = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $formOpen = true;
    if (($_POST['action'] ?? '') !== 'send_inquiry') {
        http_response_code(400);
        $errors[] = tr('Unsupported inquiry action.');
    } else {
        foreach (array_keys($formValues) as $key) {
            $postedValue = $_POST[$key] ?? '';
            $formValues[$key] = is_string($postedValue) ? trim($postedValue) : '';
            if ($key !== 'message') {
                $formValues[$key] = preg_replace('/[\r\n]+/', ' ', $formValues[$key]);
            }
        }

        if ($formValues['name'] === '' || mb_strlen($formValues['name']) > 120) {
            $errors[] = tr('Please enter your name.');
        }
        if (mb_strlen($formValues['email']) > 190 || !filter_var($formValues['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = tr('Enter a valid email address of up to 190 characters.');
        }
        if (!preg_match('/^\+?[0-9][0-9 ().-]{5,27}[0-9]$/D', $formValues['mobile'])) {
            $errors[] = tr('Enter a valid mobile number.');
        }
        if ($formValues['organization'] === '' || mb_strlen($formValues['organization']) > 160) {
            $errors[] = tr('Enter your institution or organization name.');
        }
        if (mb_strlen($formValues['role']) > 120 || mb_strlen($formValues['location']) > 120) {
            $errors[] = tr('Other details must be 120 characters or fewer.');
        }
        if ($formValues['message'] === '' || mb_strlen($formValues['message']) > 3000) {
            $errors[] = tr('Please enter a message of up to 3000 characters.');
        }

        $storedSubmissions = $_SESSION['institution_inquiry_sent_at'] ?? [];
        if (!is_array($storedSubmissions)) {
            $storedSubmissions = [];
        }
        $recentSubmissions = array_values(array_filter(
            $storedSubmissions,
            static fn($sentAt) => is_numeric($sentAt) && (int)$sentAt > time() - 600
        ));
        if (count($recentSubmissions) >= 3) {
            $errors[] = tr('Please wait before sending another inquiry.');
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $saveInquiry = $pdo->prepare(
                    'INSERT INTO institution_inquiries(name,email,phone,organization,role,location,message,submitted_by)
                     VALUES(?,?,?,?,?,?,?,?)'
                );
                $saveInquiry->execute([
                    $formValues['name'],
                    $formValues['email'],
                    $formValues['mobile'],
                    $formValues['organization'],
                    $formValues['role'],
                    $formValues['location'],
                    $formValues['message'],
                    logged_in() ? (int)current_user()['id'] : null,
                ]);
                $inquiryId = (int)$pdo->lastInsertId();
                $pdo->commit();
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Institutional inquiry could not be saved: ' . $exception->getMessage());
                $errors[] = tr('Your inquiry could not be saved. Please try again later.');
            }

            if (!$errors) {
                $recentSubmissions[] = time();
                $_SESSION['institution_inquiry_sent_at'] = $recentSubmissions;
                $emailSent = false;
                if (function_exists('mail') && filter_var(MAIL_FROM, FILTER_VALIDATE_EMAIL)) {
                    $recipient = 'sandeshdhakal75@gmail.com';
                    $subject = 'Institutional Training Inquiry - SkillSphere Nepal';
                    $body = implode("\r\n", [
                        'Name: ' . $formValues['name'],
                        'Email: ' . $formValues['email'],
                        'Mobile: ' . $formValues['mobile'],
                        'Institution / organization: ' . $formValues['organization'],
                        'Role: ' . $formValues['role'],
                        'Location: ' . $formValues['location'],
                        '',
                        'Message:',
                        $formValues['message'],
                    ]);
                    $headers = implode("\r\n", [
                        'From: SkillSphere Nepal <' . MAIL_FROM . '>',
                        'Reply-To: ' . $formValues['email'],
                        'Content-Type: text/plain; charset=UTF-8',
                    ]);
                    $emailSent = mail($recipient, $subject, $body, $headers);
                }

                $emailStatus = $emailSent ? 'sent' : 'failed';
                $statusRecorded = true;
                try {
                    $updateStatus = $pdo->prepare(
                        "UPDATE institution_inquiries SET email_status=?,email_sent_at=IF(?='sent',CURRENT_TIMESTAMP,NULL) WHERE id=?"
                    );
                    $updateStatus->execute([$emailStatus, $emailStatus, $inquiryId]);
                } catch (PDOException $exception) {
                    $statusRecorded = false;
                    error_log('Institutional inquiry email status could not be updated: ' . $exception->getMessage());
                }

                if (!$emailSent) {
                    error_log('Institutional inquiry email could not be sent.');
                    flash('info', tr('Your inquiry was saved for admin review, but the email notification could not be sent.'));
                } elseif (!$statusRecorded) {
                    flash('info', tr('Your inquiry was sent, but its email status could not be recorded.'));
                } else {
                    flash('success', tr('Your inquiry has been sent.'));
                }
                header('Location: ' . url('for-institutions.php') . '#trainingMessageToggle');
                exit;
            }
        }
    }
}

$featuredArticlePage = 'institutions';
$pageStylesheets = ['assets/css/articles.css'];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <span class="eyebrow"><?= e($pageContent['institutions_eyebrow']) ?></span>
  <h1><?= e($pageContent['institutions_heading']) ?><br><span class="gradient-text"><?= e($pageContent['institutions_highlight']) ?></span></h1>
  <p><?= e($pageContent['institutions_description']) ?></p>
  <button class="btn btn-primary" id="trainingMessageToggle" type="button" aria-expanded="<?= $formOpen ? 'true' : 'false' ?>" aria-controls="trainingMessagePanel"><?= e($pageContent['institutions_button']) ?> →</button>
  <div class="institution-message-panel" id="trainingMessagePanel" <?= $formOpen ? '' : 'hidden' ?>>
    <?php foreach ($errors as $error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" action="<?= e(url('for-institutions.php')) ?>" id="institutionInquiryForm">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="send_inquiry">
      <div class="institution-message-fields">
        <label for="institutionContactName"><?= e($pageContent['institutions_name_label']) ?><input id="institutionContactName" name="name" type="text" maxlength="120" autocomplete="name" value="<?= e($formValues['name']) ?>" placeholder="<?= e($pageContent['institutions_name_placeholder']) ?>" required></label>
        <label for="institutionContactEmail"><?= e($pageContent['institutions_email_label']) ?><input id="institutionContactEmail" name="email" type="email" maxlength="190" autocomplete="email" value="<?= e($formValues['email']) ?>" placeholder="<?= e($pageContent['institutions_email_placeholder']) ?>" required></label>
        <label for="institutionContactMobile"><?= e($pageContent['institutions_mobile_label']) ?><input id="institutionContactMobile" name="mobile" type="tel" maxlength="30" autocomplete="tel" inputmode="tel" value="<?= e($formValues['mobile']) ?>" placeholder="<?= e($pageContent['institutions_mobile_placeholder']) ?>" required></label>
        <label for="institutionOrganization"><?= e($pageContent['institutions_organization_label']) ?><input id="institutionOrganization" name="organization" type="text" maxlength="160" autocomplete="organization" value="<?= e($formValues['organization']) ?>" placeholder="<?= e($pageContent['institutions_organization_placeholder']) ?>" required></label>
        <label for="institutionRole"><?= e($pageContent['institutions_role_label']) ?><input id="institutionRole" name="role" type="text" maxlength="120" autocomplete="organization-title" value="<?= e($formValues['role']) ?>" placeholder="<?= e($pageContent['institutions_role_placeholder']) ?>"></label>
        <label for="institutionLocation"><?= e($pageContent['institutions_location_label']) ?><input id="institutionLocation" name="location" type="text" maxlength="120" value="<?= e($formValues['location']) ?>" placeholder="<?= e($pageContent['institutions_location_placeholder']) ?>"></label>
        <label class="institution-message-full" for="trainingMessage"><?= e($pageContent['institutions_message_label']) ?><textarea id="trainingMessage" name="message" rows="5" maxlength="3000" placeholder="<?= e($pageContent['institutions_message_placeholder']) ?>" required><?= e($formValues['message']) ?></textarea></label>
      </div>
      <button class="btn btn-primary institution-inquiry-submit" type="submit"><?= e($pageContent['institutions_send_label']) ?></button>
    </form>
    <p><?= e($pageContent['institutions_message_note']) ?></p>
  </div>
</section>
<section class="section">
  <div class="category-grid">
    <?php
    $institutionSymbols = ['AI', 'IT', 'PD', 'LA'];
    $institutionColors = ['cat-purple', 'cat-blue', 'cat-green', 'cat-orange'];
    foreach (['one', 'two', 'three', 'four'] as $i => $number):
    ?>
      <article class="category-card <?= e($institutionColors[$i]) ?>">
        <span class="category-symbol"><?= e($institutionSymbols[$i]) ?></span>
        <h3><?= e($pageContent['institutions_offer_' . $number . '_title']) ?></h3>
        <p><?= e($pageContent['institutions_offer_' . $number . '_body']) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/featured-articles.php'; ?>
<script>
(() => {
  const toggle = document.getElementById('trainingMessageToggle');
  const panel = document.getElementById('trainingMessagePanel');
  const firstField = document.getElementById('institutionContactName');
  toggle.addEventListener('click', () => {
    panel.hidden = !panel.hidden;
    toggle.setAttribute('aria-expanded', String(!panel.hidden));
    if (!panel.hidden) firstField.focus();
  });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
