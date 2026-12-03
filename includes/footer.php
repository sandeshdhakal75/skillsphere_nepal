</main>
<?php
require_once __DIR__ . '/navigation.php';
require_once __DIR__ . '/footer-fields.php';
require_once __DIR__ . '/public-page-fields.php';
require_once __DIR__ . '/content-clicks.php';
if ((int)($_SESSION['content_click_cleanup_at'] ?? 0) <= time() - 3600) {
    db()->exec('DELETE FROM content_click_events WHERE clicked_on<DATE_SUB(CURRENT_DATE,INTERVAL 30 DAY)');
    $_SESSION['content_click_cleanup_at'] = time();
}
$footerContent = localized_site_content(db(), 'footer', footer_field_groups(), ui_language());
$footerItems = navigation_items('footer');
$aiWidgetContent = public_page_content(db());

$copyrightRaw = db()->query("SELECT setting_value FROM site_settings WHERE setting_key='footer_copyright'")->fetchColumn() ?? '© {year} SkillSphere Nepal. All rights reserved.';
$copyrightText = str_replace('{year}', (string)date('Y'), $copyrightRaw);

/* Phone numbers */
$phoneNumbers = [];
for ($i = 1; $i <= 3; $i++) {
    $stmt = db()->prepare("SELECT setting_value FROM site_settings WHERE setting_key='footer_phone_{$i}'");
    $stmt->execute();
    $phoneNumbers[$i] = $stmt->fetchColumn() ?? '';
}

/* Quick links */
$quickLinks = [];
try {
    $quickLinks = db()->query("SELECT * FROM footer_quick_links WHERE is_active=1 ORDER BY sort_order,id")->fetchAll();
} catch (PDOException $e) {
    $quickLinks = [];
}

/* Social media sites */
$socialSites = [];
try {
    $socialSites = db()->query("SELECT * FROM social_media_sites WHERE is_active=1 ORDER BY sort_order,id")->fetchAll();
} catch (PDOException $e) {
    $socialSites = [];
}
?>
<footer class="footer" id="site-footer">
  <div class="footer-inner">
    <div><a class="brand footer-brand" href="<?= url('index.php') ?>"><span class="brand-mark" aria-hidden="true">S</span><span>SkillSphere Nepal</span></a><p><?= e($footerContent['tagline']) ?></p></div>

    <nav class="footer-links" aria-label="<?= e(tr('Footer navigation')) ?>">
      <?php foreach ($footerItems as $item): ?>
        <?php $label = ui_language() === 'ne' ? $item['label_ne'] : $item['label_en']; ?>
        <?php if ($item['target_type'] === 'logout'): ?>
          <form method="post" action="<?= url('logout.php') ?>" class="nav-logout-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="nav-link-button" type="submit"><?= e($label) ?></button></form>
        <?php else: ?>
          <a href="<?= e(navigation_href($item)) ?>"><?= e($label) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>

    <?php if ($quickLinks): ?>
    <nav class="footer-quick-links" aria-label="<?= e(tr('Quick links')) ?>">
      <span class="footer-section-label"><?= e(tr('Quick links')) ?></span>
      <ul class="footer-quick-list">
        <?php foreach ($quickLinks as $link): ?>
          <li><a href="<?= e($link['url']) ?>"><?= e($link['title']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <?php endif; ?>

    <?php if ($phoneNumbers[1] || $phoneNumbers[2] || $phoneNumbers[3]): ?>
    <div class="footer-contact" aria-label="<?= e(tr('Contact')) ?>">
      <span class="footer-section-label"><?= e(tr('Contact')) ?></span>
      <?php for ($i = 1; $i <= 3; $i++): ?>
        <?php if ($phoneNumbers[$i]): ?>
          <a href="tel:<?= e($phoneNumbers[$i]) ?>" class="footer-phone"><?= e($phoneNumbers[$i]) ?></a>
        <?php endif; ?>
      <?php endfor; ?>
    </div>
    <?php endif; ?>

    <?php if ($socialSites): ?>
    <nav class="footer-social" aria-label="<?= e(tr('Follow us on social media')) ?>">
      <span class="footer-social-label"><?= e(tr('Follow us')) ?></span>
      <div class="footer-social-links">
        <?php foreach ($socialSites as $site): ?>
          <a href="<?= e($site['url']) ?>" class="footer-social-link" target="_blank" rel="noopener" aria-label="<?= e(ucfirst($site['platform'])) ?>">
            <span class="footer-social-icon"><?= e($site['icon'] ?: ucfirst(mb_substr($site['platform'], 0, 1))) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </nav>
    <?php endif; ?>
  </div>
  <div class="copyright"><?= e($copyrightText) ?> <button class="personalization-settings" type="button" data-open-personalization><?= e(tr('Personalization settings')) ?></button></div>
</footer>
<div class="read-aloud-controls" role="group" aria-label="<?= e(tr('Page reading controls')) ?>">
  <button class="read-aloud-toggle" type="button" id="readAloudToggle" aria-pressed="false" title="<?= e(tr('Read page aloud')) ?>" aria-label="<?= e(tr('Read page aloud')) ?>" aria-describedby="readAloudDescription"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><path d="M15.54 8.46a5 5 0 0 1 0 7.07"></path><path d="M19.07 4.93a10 10 0 0 1 0 14.14"></path></svg></button>
  <span id="readAloudDescription" class="visually-hidden"><?= e(tr('English and Nepali pages use free voices hosted on this website. Page text is not sent to an external speech service.')) ?></span>
  <span id="readAloudStatus" class="visually-hidden" role="status" aria-live="polite"></span>
</div>
<section class="personalization-banner" id="personalizationBanner" aria-labelledby="personalizationTitle" hidden>
  <div><strong id="personalizationTitle"><?= e(tr('Personalized suggestions')) ?></strong><p><?= e(tr('We save clicks on courses, learning areas, articles and mentors on this site for up to 30 days. You can decline or delete click history at any time. Admin AI suggestions use only grouped trends from at least five visitors, never account IDs or raw click histories.')) ?></p></div>
  <div class="personalization-actions">
    <button class="btn btn-primary" type="button" data-personalization-choice="accepted"><?= e(tr('Allow personalized suggestions')) ?></button>
    <button class="btn btn-outline" type="button" data-personalization-choice="declined"><?= e(tr('Decline and delete my click history')) ?></button>
  </div>
  <p class="personalization-status" id="personalizationStatus" role="status" aria-live="polite"></p>
</section>
<div class="ai-widget">
  <section class="ai-widget-panel" id="aiWidgetPanel" aria-label="<?= e($aiWidgetContent['ai_page_assistant_name']) ?>" aria-hidden="true" hidden>
    <div class="chat-shell ai-widget-shell">
      <div class="chat-top">
        <div class="ai-avatar" aria-hidden="true">AI</div>
        <div><b><?= e($aiWidgetContent['ai_page_assistant_name']) ?></b><small><span class="online-dot"></span> <?= e($aiWidgetContent['ai_page_status']) ?></small></div>
        <span class="chat-label"><?= e($aiWidgetContent['ai_page_chat_label']) ?></span>
        <button class="ai-widget-close" id="aiWidgetClose" type="button" aria-label="<?= e(tr('Close chatbot')) ?>">×</button>
      </div>
      <div class="chat-messages" id="chatMessages" aria-live="polite">
        <div class="chat-message assistant"><span class="message-avatar" aria-hidden="true">AI</span><div class="message-bubble"><b><?= e($aiWidgetContent['ai_page_greeting']) ?></b><p><?= e($aiWidgetContent['ai_page_welcome']) ?></p></div></div>
      </div>
      <div class="prompt-suggestions"><?php foreach (['one','two','three'] as $promptNumber): $prompt=$aiWidgetContent['ai_page_prompt_'.$promptNumber]; ?><button type="button" data-prompt="<?= e($prompt) ?>"><?= e($prompt) ?></button><?php endforeach; ?></div>
      <form id="aiForm" class="chat-input-area">
        <label class="visually-hidden" for="aiPrompt"><?= e(tr('Ask about courses, enrollment or SkillSphere...')) ?></label>
        <textarea id="aiPrompt" rows="2" maxlength="3000" placeholder="<?= e(tr('Ask about courses, enrollment or SkillSphere...')) ?>" required></textarea>
        <button class="send-button" id="sendAi" type="submit" aria-label="<?= e(tr('Send message')) ?>">↑</button>
        <input type="hidden" id="csrfToken" value="<?= e(csrf_token()) ?>">
      </form>
      <div class="ai-disclaimer"><?= e($aiWidgetContent['ai_page_disclaimer']) ?></div>
    </div>
  </section>
  <button class="ai-widget-launcher" id="aiWidgetToggle" type="button" aria-controls="aiWidgetPanel" aria-expanded="false" aria-label="<?= e(tr('Open chatbot')) ?>">
    <span class="ai-widget-launcher-mark" aria-hidden="true">AI</span><span><?= e($aiWidgetContent['ai_page_chat_label']) ?></span>
  </button>
</div>
<script>
window.AI_TEXT = <?= json_encode([
    'you' => tr('You'),
    'connectionError' => tr('Could not connect to the AI service. Please try again.'),
    'thinking' => tr('Thinking…'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.READ_ALOUD_TEXT = <?= json_encode([
    'empty' => tr('No readable page content was found.'),
    'reading' => tr('Reading page aloud.'),
    'finished' => tr('Finished reading the page.'),
    'stopped' => tr('Reading stopped.'),
    'error' => tr('Speech playback failed. Please try again.'),
    'unconfigured' => tr('The free website voice is not installed yet. Ask the site administrator to finish the one-time setup.'),
    'pageTooLong' => tr('This page is too long to read aloud at once.'),
    'audioError' => tr('The speech audio could not be played. Please try again.'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.READ_ALOUD_CONFIG = <?= json_encode([
    'endpoint' => url('api/read-aloud.php'),
    'csrf' => csrf_token(),
    'nepaliConfigured' => LOCAL_NEPALI_TTS_CONFIGURED,
    'englishConfigured' => LOCAL_ENGLISH_TTS_CONFIGURED,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.AI_OPEN_ON_LOAD = <?= isset($_GET['ask_ai']) && $_GET['ask_ai'] === '1' ? 'true' : 'false' ?>;
window.CONTENT_TRACKING_CONFIG = <?= json_encode([
    'endpoint' => url('api/content-click.php'),
    'csrf' => csrf_token(),
    'consent' => $_COOKIE['ss_personalization'] ?? '',
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= url('assets/js/admin-tools.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>?v=3"></script>
<script src="<?= url('assets/js/ai.js') ?>"></script>
<script src="<?= url('assets/js/content-recommendations.js') ?>"></script>
<script src="<?= url('assets/js/read-aloud.js') ?>"></script>
<script src="<?= url('assets/js/engage.js') ?>?v=4"></script>
</body></html>
