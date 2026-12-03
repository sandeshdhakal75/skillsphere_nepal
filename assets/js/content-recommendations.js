document.addEventListener('DOMContentLoaded', () => {
  const config = window.CONTENT_TRACKING_CONFIG || {};
  const banner = document.getElementById('personalizationBanner');
  const status = document.getElementById('personalizationStatus');
  const basePath = new URL(window.APP_BASE_URL || '/', window.location.origin).pathname.replace(/\/?$/, '/');
  const cookieOptions = `Path=${basePath}; SameSite=Lax${window.location.protocol === 'https:' ? '; Secure' : ''}`;
  let consent = config.consent || '';

  const setCookie = (name, value, maxAge) => {
    document.cookie = `${name}=${encodeURIComponent(value)}; Max-Age=${maxAge}; ${cookieOptions}`;
  };
  const expireCookie = name => {
    document.cookie = `${name}=; Max-Age=0; ${cookieOptions}`;
  };
  const ensureVisitorId = () => {
    if (document.cookie.split('; ').some(cookie => cookie.startsWith('ss_visitor_id='))) return;
    const bytes = new Uint8Array(16);
    if (window.crypto && window.crypto.getRandomValues) window.crypto.getRandomValues(bytes);
    else bytes.forEach((_, index) => { bytes[index] = Math.floor(Math.random() * 256); });
    setCookie('ss_visitor_id', Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join(''), 2592000);
  };
  const setConsent = value => {
    consent = value;
    config.consent = value;
    setCookie('ss_personalization', value, 15552000);
  };

  if (banner && consent !== 'accepted' && consent !== 'declined') banner.hidden = false;
  document.querySelectorAll('[data-open-personalization]').forEach(button => {
    button.addEventListener('click', () => {
      if (!banner) return;
      banner.hidden = false;
      if (status) status.textContent = '';
    });
  });

  document.querySelectorAll('[data-personalization-choice]').forEach(button => {
    button.addEventListener('click', async () => {
      const choice = button.dataset.personalizationChoice;
      if (choice === 'accepted') {
        setConsent('accepted');
        ensureVisitorId();
        if (banner) banner.hidden = true;
        return;
      }
      if (choice !== 'declined') return;

      setConsent('declined');
      button.disabled = true;
      if (status) status.textContent = 'Deleting saved click history…';
      try {
        const response = await fetch(config.endpoint, {
          method: 'POST',
          headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf || ''},
          body: JSON.stringify({action: 'forget'}),
          keepalive: true
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || 'Click history could not be deleted.');
        expireCookie('ss_visitor_id');
        if (status) status.textContent = 'Personalized tracking is off and saved click history was deleted.';
        window.setTimeout(() => { if (banner) banner.hidden = true; }, 1800);
      } catch (error) {
        if (status) status.textContent = `${error.message || 'Click history could not be deleted.'} Tracking is off; try again from Personalization settings.`;
      } finally {
        button.disabled = false;
      }
    });
  });

  const sentClicks = new Set();
  document.addEventListener('click', event => {
    if (consent !== 'accepted' || !(event.target instanceof Element)) return;
    const link = event.target.closest('a[data-content-click-type][data-content-click-id]');
    if (!link || !config.endpoint) return;
    ensureVisitorId();
    const type = link.dataset.contentClickType;
    const id = link.dataset.contentClickId;
    const key = `${type}:${id}`;
    if (sentClicks.has(key)) return;
    sentClicks.add(key);
    fetch(config.endpoint, {
      method: 'POST',
      headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf || ''},
      body: JSON.stringify({action: 'record', type, id}),
      keepalive: true
    }).then(async response => {
      if (!response.ok) {
        const result = await response.json();
        throw new Error(result.error || 'Click activity could not be saved.');
      }
    }).catch(error => console.error('Personalized recommendations:', error));
  });
});
