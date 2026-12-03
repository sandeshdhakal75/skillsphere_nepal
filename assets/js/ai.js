document.addEventListener('DOMContentLoaded', () => {
  const text = window.AI_TEXT || {};
  const widget = document.querySelector('.ai-widget');
  const panel = document.getElementById('aiWidgetPanel');
  const toggle = document.getElementById('aiWidgetToggle');
  const close = document.getElementById('aiWidgetClose');
  const form = document.getElementById('aiForm');
  const input = document.getElementById('aiPrompt');
  const messages = document.getElementById('chatMessages');
  const send = document.getElementById('sendAi');
  const csrf = document.getElementById('csrfToken');
  if (!form || !input || !messages || !send || !csrf) return;

  const setOpen = open => {
    if (!panel || !toggle) return;
    panel.hidden = !open;
    panel.setAttribute('aria-hidden', String(!open));
    toggle.setAttribute('aria-expanded', String(open));
    if (open) input.focus();
    else toggle.focus();
  };

  if (toggle) toggle.addEventListener('click', () => setOpen(panel.hidden));
  if (close) close.addEventListener('click', () => setOpen(false));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && panel && !panel.hidden) setOpen(false);
  });

  document.addEventListener('click', event => {
    if (!(event.target instanceof Element)) return;
    const link = event.target.closest('a[href]');
    if (!link || !widget) return;
    const destination = new URL(link.href, window.location.href);
    const appBaseUrl = new URL(window.APP_BASE_URL || '/', window.location.origin);
    const tutorPath = new URL('ai-tutor', appBaseUrl).pathname;
    const legacyTutorPath = new URL('ai-tutor.php', appBaseUrl).pathname;
    if (destination.origin === window.location.origin && [tutorPath, legacyTutorPath].includes(destination.pathname)) {
      event.preventDefault();
      setOpen(true);
    }
  });

  const history = [];
  const addMessage = (content, role) => {
    const row = document.createElement('div');
    row.className = 'chat-message ' + role;
    const avatar = document.createElement('span');
    avatar.className = 'message-avatar';
    avatar.setAttribute('aria-hidden', 'true');
    avatar.textContent = role === 'assistant' ? '✦' : (text.you || 'You');
    const bubble = document.createElement('div');
    bubble.className = 'message-bubble';
    const paragraph = document.createElement('p');
    paragraph.textContent = content;
    bubble.appendChild(paragraph);
    row.append(avatar, bubble);
    messages.appendChild(row);
    messages.scrollTop = messages.scrollHeight;
    return paragraph;
  };

  document.querySelectorAll('[data-prompt]').forEach(button => {
    button.addEventListener('click', () => {
      input.value = button.dataset.prompt || '';
      input.focus();
    });
  });

  if (window.AI_OPEN_ON_LOAD) setOpen(true);

  form.addEventListener('submit', async event => {
    event.preventDefault();
    const message = input.value.trim();
    if (!message) return;

    addMessage(message, 'user');
    input.value = '';
    input.disabled = true;
    send.disabled = true;
    const pending = addMessage(text.thinking || 'Thinking…', 'assistant');

    try {
      const response = await fetch((window.APP_BASE_URL || '/') + 'api/ai-chat.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf.value
        },
        body: JSON.stringify({ action: 'chat', message, history: history.slice(-8) })
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || text.connectionError || 'Unable to get a response.');
      if (typeof data.answer !== 'string' || !data.answer.trim()) {
        throw new Error(text.connectionError || 'Unable to get a response.');
      }
      pending.textContent = data.answer;
      history.push({ role: 'user', content: message }, { role: 'assistant', content: data.answer });
    } catch (error) {
      pending.textContent = error.message || text.connectionError || 'Could not connect to the AI service. Please try again.';
    } finally {
      input.disabled = false;
      send.disabled = false;
      input.focus();
      messages.scrollTop = messages.scrollHeight;
    }
  });
});
