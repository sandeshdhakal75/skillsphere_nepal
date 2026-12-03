<?php
require_once __DIR__ . '/../config/config.php';
require_permission('settings.manage');

$pageTitle = 'AI website suggestions';
$suggestionRows = db()->query(
    'SELECT suggestions_json,created_at FROM site_improvement_suggestions ORDER BY id DESC LIMIT 5'
)->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<section class="section admin-page">
  <span class="eyebrow">SITE IMPROVEMENT</span>
  <h1>AI website suggestions</h1>
  <p>Request practical ideas for improving the public website. Suggestions use public site content and anonymized click trends from at least five visitors. AI does not change or publish anything automatically.</p>
  <?php if (!AI_API_KEY || !AI_API_URL_CONFIGURED): ?><p class="form-error" role="status">AI is not configured. Set AI_API_KEY and AI_API_URL in the server environment to enable automatic article reviews and on-demand website suggestions.</p><?php endif; ?>
  <div class="admin-form-card">
    <button class="btn btn-primary" type="button" id="generateSiteSuggestions" <?= (!AI_API_KEY || !AI_API_URL_CONFIGURED) ? 'disabled' : '' ?>>Generate suggestions now</button>
    <p id="siteSuggestionStatus" role="status" aria-live="polite"></p>
  </div>
  <div class="admin-form-card">
    <h2>Recent suggestions</h2>
    <div class="site-suggestion-list" id="siteSuggestionList">
      <?php foreach ($suggestionRows as $row): ?>
        <?php $suggestions = json_decode((string)$row['suggestions_json'], true); ?>
        <?php if (is_array($suggestions)): ?>
          <section class="site-suggestion-batch">
            <h3>Generated <?= e(date('M j, Y · g:i a', strtotime((string)$row['created_at']))) ?></h3>
            <?php foreach ($suggestions as $suggestion): if (!is_array($suggestion)) continue; ?>
              <article class="site-suggestion-card">
                <h4><?= e((string)($suggestion['title'] ?? '')) ?></h4>
                <p><strong>Observation:</strong> <?= e((string)($suggestion['observation'] ?? '')) ?></p>
                <p><strong>Suggested change:</strong> <?= e((string)($suggestion['proposed_change'] ?? '')) ?></p>
                <small><?= e((string)($suggestion['location'] ?? '')) ?> · <?= e(ucfirst((string)($suggestion['priority'] ?? ''))) ?> priority</small>
              </article>
            <?php endforeach; ?>
          </section>
        <?php endif; ?>
      <?php endforeach; ?>
      <?php if (!$suggestionRows): ?><p>No suggestions have been generated yet.</p><?php endif; ?>
    </div>
  </div>
</section>
<script>
(() => {
  const button = document.getElementById('generateSiteSuggestions');
  const status = document.getElementById('siteSuggestionStatus');
  const list = document.getElementById('siteSuggestionList');
  button.addEventListener('click', async () => {
    button.disabled = true;
    status.textContent = 'Reviewing public content and anonymized trends…';
    try {
      const response = await fetch((window.APP_BASE_URL || '/') + 'api/ai-chat.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.getElementById('csrfToken')?.value || ''},
        body: JSON.stringify({action: 'site_improvement_suggestions'})
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'AI suggestions could not be generated.');
      const batch = document.createElement('section');
      batch.className = 'site-suggestion-batch';
      const heading = document.createElement('h3');
      heading.textContent = 'Generated just now';
      batch.appendChild(heading);
      data.suggestions.forEach(item => {
        const card = document.createElement('article');
        card.className = 'site-suggestion-card';
        const title = document.createElement('h4');
        title.textContent = item.title;
        const observation = document.createElement('p');
        observation.textContent = `Observation: ${item.observation}`;
        const change = document.createElement('p');
        change.textContent = `Suggested change: ${item.proposed_change}`;
        const meta = document.createElement('small');
        meta.textContent = `${item.location} · ${item.priority} priority`;
        card.append(title, observation, change, meta);
        batch.appendChild(card);
      });
      list.prepend(batch);
      const empty = list.querySelector(':scope > p');
      if (empty) empty.remove();
      status.textContent = 'Suggestions generated. Review and apply only the changes you approve.';
    } catch (error) {
      status.textContent = error.message || 'AI suggestions could not be generated.';
    } finally {
      button.disabled = false;
    }
  });
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
