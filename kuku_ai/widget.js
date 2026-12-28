(function () {
  const cfg = window.KUKU_AI_CONFIG || { mode: 'public', apiBase: '', brand: 'KUKU Saloon' };
  const mode = cfg.mode === 'admin' ? 'admin' : 'public';
  const apiUrl = (cfg.apiBase || '/') + 'kuku_ai/api.php';
  const storeKey = 'kuku_ai_hist_' + mode;

  const welcome = mode === 'admin'
    ? {
        role: 'bot',
        text: "Hi! I'm KUKU AI — your live ERP assistant. Ask about today's revenue, bookings, staff attendance, low stock, pending tickets, or feedback ratings.",
        links: [
          { label: 'POS & Billing', url: (cfg.apiBase || '/') + 'admin/billing.php' },
          { label: 'Bookings', url: (cfg.apiBase || '/') + 'admin/bookings.php' }
        ]
      }
    : {
        role: 'bot',
        text: "Welcome to " + (cfg.brand || 'KUKU Saloon') + "! I'm KUKU AI. Ask me about services & prices, packages, branch hours, booking online, tickets, or feedback.",
        links: [
          { label: 'Book Online', url: (cfg.apiBase || '/') + 'online_booking.php' },
          { label: 'Services', url: '#services' }
        ]
      };

  const defaultSugs = mode === 'admin'
    ? ['Today revenue', 'Today bookings', 'Staff attendance', 'Low stock', 'Pending tickets', 'Feedback rating']
    : ['Our services', 'Book appointment', 'Branches & hours', 'Packages', 'Track ticket', 'Give feedback'];

  let history = [];
  try {
    const saved = JSON.parse(sessionStorage.getItem(storeKey) || '[]');
    history = Array.isArray(saved) && saved.length ? saved : [welcome];
  } catch (e) {
    history = [welcome];
  }

  function saveHistory() {
    try { sessionStorage.setItem(storeKey, JSON.stringify(history.slice(-24))); } catch (e) {}
  }

  function buildUI() {
    if (document.getElementById('kuku-ai-fab')) return;

    const fab = document.createElement('button');
    fab.type = 'button';
    fab.id = 'kuku-ai-fab';
    fab.className = 'kuku-ai-fab';
    fab.setAttribute('aria-label', 'Open KUKU AI Assistant');
    fab.innerHTML = '<span class="ai-dot"></span><i class="fas fa-sparkles"></i><span>KUKU AI</span>';

    const panel = document.createElement('section');
    panel.id = 'kuku-ai-panel';
    panel.className = 'kuku-ai-panel';
    panel.setAttribute('aria-label', 'KUKU AI Chat');

    panel.innerHTML = `
      <div class="kuku-ai-head">
        <div class="kuku-ai-head-brand">
          <div class="kuku-ai-avatar"><i class="fas fa-sparkles"></i></div>
          <div>
            <div class="kuku-ai-title">KUKU AI</div>
            <div class="kuku-ai-sub">${mode === 'admin' ? 'Live ERP Assistant' : 'Salon Concierge'}</div>
          </div>
        </div>
        <div style="display:flex;gap:5px">
          <button type="button" class="kuku-ai-hbtn" id="kuku-ai-clear" title="Clear chat"><i class="fas fa-rotate-right"></i></button>
          <button type="button" class="kuku-ai-hbtn" id="kuku-ai-close" title="Close"><i class="fas fa-times"></i></button>
        </div>
      </div>
      <div class="kuku-ai-msgs" id="kuku-ai-msgs"></div>
      <div class="kuku-ai-sugs" id="kuku-ai-sugs"></div>
      <form class="kuku-ai-form" id="kuku-ai-form">
        <input type="text" class="kuku-ai-input" id="kuku-ai-input" maxlength="500" placeholder="${mode === 'admin' ? 'Ask about sales, bookings, stock…' : 'Ask about services, hours, booking…'}" autocomplete="off">
        <button type="submit" class="kuku-ai-send" id="kuku-ai-send" aria-label="Send"><i class="fas fa-paper-plane"></i></button>
      </form>
    `;

    document.body.appendChild(fab);
    document.body.appendChild(panel);

    fab.addEventListener('click', () => {
      panel.classList.toggle('open');
      if (panel.classList.contains('open')) {
        setTimeout(() => document.getElementById('kuku-ai-input')?.focus(), 80);
        scrollBottom();
      }
    });
    document.getElementById('kuku-ai-close').addEventListener('click', () => panel.classList.remove('open'));
    document.getElementById('kuku-ai-clear').addEventListener('click', () => {
      history = [welcome];
      saveHistory();
      renderMessages();
      renderSuggestions(defaultSugs);
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && panel.classList.contains('open')) panel.classList.remove('open');
    });

    document.getElementById('kuku-ai-form').addEventListener('submit', (e) => {
      e.preventDefault();
      const inp = document.getElementById('kuku-ai-input');
      const txt = inp.value.trim();
      if (!txt) return;
      inp.value = '';
      sendMessage(txt);
    });

    renderMessages();
    renderSuggestions(defaultSugs);
  }

  function renderMessages() {
    const wrap = document.getElementById('kuku-ai-msgs');
    if (!wrap) return;
    wrap.innerHTML = '';
    history.forEach(m => {
      const div = document.createElement('div');
      div.className = 'kuku-ai-msg ' + (m.role === 'user' ? 'user' : 'bot');
      div.textContent = m.text || '';
      if (m.role !== 'user' && Array.isArray(m.links) && m.links.length) {
        const lwrap = document.createElement('div');
        lwrap.className = 'kuku-ai-links';
        m.links.forEach(l => {
          const a = document.createElement('a');
          a.className = 'kuku-ai-link';
          a.href = l.url || '#';
          a.textContent = l.label || 'Open';
          lwrap.appendChild(a);
        });
        div.appendChild(lwrap);
      }
      wrap.appendChild(div);
    });
    scrollBottom();
  }

  function renderSuggestions(list) {
    const wrap = document.getElementById('kuku-ai-sugs');
    if (!wrap) return;
    wrap.innerHTML = '';
    (list || defaultSugs).forEach(s => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'kuku-ai-chip';
      btn.textContent = s;
      btn.addEventListener('click', () => sendMessage(s));
      wrap.appendChild(btn);
    });
  }

  function scrollBottom() {
    const wrap = document.getElementById('kuku-ai-msgs');
    if (wrap) wrap.scrollTop = wrap.scrollHeight;
  }

  async function sendMessage(text) {
    history.push({ role: 'user', text });
    saveHistory();
    renderMessages();

    const sendBtn = document.getElementById('kuku-ai-send');
    if (sendBtn) sendBtn.disabled = true;

    const wrap = document.getElementById('kuku-ai-msgs');
    const typing = document.createElement('div');
    typing.className = 'kuku-ai-msg bot';
    typing.textContent = 'Thinking…';
    wrap?.appendChild(typing);
    scrollBottom();

    try {
      const res = await fetch(apiUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ mode, message: text })
      });
      const d = await res.json();
      typing.remove();
      if (d.success) {
        history.push({ role: 'bot', text: d.reply || '', links: d.links || [] });
        renderSuggestions(d.suggestions || defaultSugs);
      } else {
        history.push({ role: 'bot', text: d.error || 'Could not answer right now.', links: [] });
      }
    } catch (e) {
      typing.remove();
      history.push({ role: 'bot', text: 'Network error — please try again.', links: [] });
    } finally {
      if (sendBtn) sendBtn.disabled = false;
      saveHistory();
      renderMessages();
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', buildUI);
  } else {
    buildUI();
  }
})();
