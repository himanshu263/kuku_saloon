/**
 * assets/js/admin.js
 * Shared UI helpers, notifications, sidebar state, and smooth page transitions.
 */

// Theme Initialization (run immediately to prevent flash)
const COLOR_THEMES = {
    gold:      { name: 'Classic Gold',   primary: '#b8860b', dark: '#8a6204', accent: '#d4af37' },
    purple:    { name: 'Royal Purple',   primary: '#7c3aed', dark: '#5b21b6', accent: '#a78bfa' },
    blue:      { name: 'Ocean Blue',     primary: '#2563eb', dark: '#1d4ed8', accent: '#60a5fa' },
    emerald:   { name: 'Emerald',        primary: '#059669', dark: '#047857', accent: '#34d399' },
    rose:      { name: 'Rose Pink',      primary: '#e11d48', dark: '#be123c', accent: '#fb7185' },
    teal:      { name: 'Teal',           primary: '#0d9488', dark: '#0f766e', accent: '#2dd4bf' },
    orange:    { name: 'Sunset Orange',  primary: '#ea580c', dark: '#c2410c', accent: '#fb923c' },
    crimson:   { name: 'Crimson',        primary: '#b91c1c', dark: '#991b1b', accent: '#f87171' },
    slate:     { name: 'Midnight Slate', primary: '#334155', dark: '#1e293b', accent: '#64748b' },
    chocolate: { name: 'Chocolate',      primary: '#78350f', dark: '#451a03', accent: '#b45309' },
};

function hexToRgb(hex) {
    const m = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex || '');
    return m ? { r: parseInt(m[1], 16), g: parseInt(m[2], 16), b: parseInt(m[3], 16) } : { r: 184, g: 134, b: 11 };
}

function darkenHex(hex, amt = 30) {
    const { r, g, b } = hexToRgb(hex);
    const clamp = v => Math.max(0, Math.min(255, v - amt));
    return '#' + [clamp(r), clamp(g), clamp(b)].map(v => v.toString(16).padStart(2, '0')).join('');
}

function applyColorVars(primary, dark, accent) {
    const root = document.documentElement.style;
    const { r, g, b } = hexToRgb(primary);
    const d = dark || darkenHex(primary, 36);
    const a = accent || primary;
    root.setProperty('--primary', primary);
    root.setProperty('--primary-dark', d);
    root.setProperty('--primary-hover', d);
    root.setProperty('--primary-light', `rgba(${r}, ${g}, ${b}, 0.10)`);
    root.setProperty('--primary-glow', `rgba(${r}, ${g}, ${b}, 0.28)`);
    root.setProperty('--accent', a);
    root.setProperty('--grad', `linear-gradient(135deg, ${primary} 0%, ${d} 100%)`);
    root.setProperty('--grad-accent', `linear-gradient(135deg, ${d} 0%, ${a} 100%)`);
}

function applySavedColorTheme() {
    const saved = localStorage.getItem('userColorTheme');
    if (!saved) return;
    try {
        const obj = JSON.parse(saved);
        if (obj.key && COLOR_THEMES[obj.key]) {
            const t = COLOR_THEMES[obj.key];
            applyColorVars(t.primary, t.dark, t.accent);
        } else if (obj.custom) {
            applyColorVars(obj.custom, darkenHex(obj.custom, 36), obj.custom);
        }
    } catch (e) {}
}

let pendingTheme = null;

function openThemeModal() {
    const savedRaw = localStorage.getItem('userColorTheme');
    let savedObj = { key: 'gold' };
    try { if (savedRaw) savedObj = JSON.parse(savedRaw); } catch (e) {}
    pendingTheme = { ...savedObj };
    const isDefault = !savedRaw || savedObj.key === 'gold';
    const customHex = savedObj.custom || (COLOR_THEMES[savedObj.key]?.primary || '#b8860b');

    const swatches = Object.entries(COLOR_THEMES).map(([key, t]) => `
        <button type="button" class="theme-swatch ${(savedObj.key === key && !savedObj.custom) ? 'active' : ''}" data-key="${key}" onclick="previewColorTheme('${key}')">
            <span class="theme-dot" style="background:linear-gradient(135deg, ${t.primary}, ${t.dark})"></span>
            <span>${t.name}</span>
        </button>
    `).join('');

    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">🎨 Colour Theme</h3>
            <button class="modal-close" onclick="cancelColorTheme()">✕</button>
        </div>
        <div class="modal-body">
            <div class="theme-grid">${swatches}</div>
            <div class="theme-custom-row">
                <label for="theme-custom-picker"><strong>Custom colour</strong></label>
                <div style="display:flex; align-items:center; gap:8px">
                    <input type="color" id="theme-custom-picker" value="${customHex}" oninput="previewCustomColor(this.value)">
                    <span class="mono" id="theme-custom-hex" style="font-size:12px; color:var(--muted)">${customHex}</span>
                </div>
            </div>
            <p style="font-size:12px; color:var(--muted); margin-top:12px; line-height:1.45">
                The panel previews your choice instantly.<br>
                <span id="theme-status-note">${isDefault ? 'You are using the salon default colour.' : 'Custom theme preview active.'}</span>
                Dark mode still works with every colour.
            </p>
        </div>
        <div class="modal-footer" style="justify-content:space-between; flex-wrap:wrap">
            <button type="button" class="btn btn-outline btn-sm" onclick="resetColorTheme()">Reset Default</button>
            <div style="display:flex; gap:8px">
                <button type="button" class="btn btn-outline btn-sm" onclick="cancelColorTheme()">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="saveColorThemeForMe()"><i class="fas fa-check"></i> Save for me</button>
            </div>
        </div>
    `);
}

function previewColorTheme(key) {
    const t = COLOR_THEMES[key];
    if (!t) return;
    pendingTheme = { key };
    applyColorVars(t.primary, t.dark, t.accent);
    document.querySelectorAll('.theme-swatch').forEach(el => el.classList.toggle('active', el.dataset.key === key));
    const picker = document.getElementById('theme-custom-picker');
    const hexEl = document.getElementById('theme-custom-hex');
    if (picker) picker.value = t.primary;
    if (hexEl) hexEl.textContent = t.primary;
    const note = document.getElementById('theme-status-note');
    if (note) note.textContent = `Previewing ${t.name}. Click "Save for me" to keep it.`;
}

function previewCustomColor(hex) {
    pendingTheme = { custom: hex };
    applyColorVars(hex, darkenHex(hex, 36), hex);
    document.querySelectorAll('.theme-swatch').forEach(el => el.classList.remove('active'));
    const hexEl = document.getElementById('theme-custom-hex');
    if (hexEl) hexEl.textContent = hex;
    const note = document.getElementById('theme-status-note');
    if (note) note.textContent = `Previewing custom colour ${hex}. Click "Save for me" to keep it.`;
}

function saveColorThemeForMe() {
    if (!pendingTheme || pendingTheme.key === 'gold') {
        localStorage.removeItem('userColorTheme');
        const g = COLOR_THEMES.gold;
        applyColorVars(g.primary, g.dark, g.accent);
    } else {
        localStorage.setItem('userColorTheme', JSON.stringify(pendingTheme));
    }
    closeModal();
    toast('Colour theme saved for you', 'success');
}

function resetColorTheme() {
    localStorage.removeItem('userColorTheme');
    const g = COLOR_THEMES.gold;
    applyColorVars(g.primary, g.dark, g.accent);
    pendingTheme = { key: 'gold' };
    closeModal();
    toast('Reset to salon default (Classic Gold)', 'info');
}

function cancelColorTheme() {
    const savedRaw = localStorage.getItem('userColorTheme');
    if (savedRaw) applySavedColorTheme();
    else {
        const g = COLOR_THEMES.gold;
        applyColorVars(g.primary, g.dark, g.accent);
    }
    closeModal();
}

(function () {
    const theme = localStorage.getItem('theme') || 'light';
    if (theme === 'dark') document.documentElement.classList.add('dark-mode');
    applySavedColorTheme();
})();

function toast(msg, type = 'info') {
    const icons = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
    const el = document.createElement('div');
    el.className = `toast toast-${type === 'warning' ? 'info' : type}`;
    el.innerHTML = `<span>${icons[type] || 'ℹ️'}</span> ${msg}`;
    const container = document.getElementById('toast-container');
    if (container) container.appendChild(el);
    setTimeout(() => el.remove(), 4000);
}

function showModal(html) {
    document.getElementById('modal-body').innerHTML = html;
    document.getElementById('modal-overlay').classList.add('open');
}

function closeModal() {
    document.getElementById('modal-overlay').classList.remove('open');
}

function confirmPin(title = 'Security Verification') {
    return new Promise((resolve) => {
        showModal(`
            <div class="modal-header">
                <h3 class="modal-title">${title}</h3>
                <button class="modal-close" onclick="closeModal(); window.pinResolver(null)">✕</button>
            </div>
            <div style="padding:30px; text-align:center">
                <div style="margin-bottom:15px; color:var(--muted); font-size:14px">Enter 4-Digit Owner Security PIN</div>
                <input type="password" id="modal-pin-input" maxlength="4" autocomplete="off"
                       style="width:200px; height:60px; text-align:center; font-size:32px; letter-spacing:12px; border-radius:16px; border:2px solid var(--primary); outline:none; background:var(--surface2); color:var(--text); box-shadow:0 4px 12px rgba(0,0,0,0.1)"
                       oninput="this.value=this.value.replace(/[^0-9]/g,''); if(this.value.length===4) document.getElementById('modal-pin-confirm').click()">
            </div>
            <div class="modal-footer" style="padding:15px 25px">
                <button class="btn btn-outline" onclick="closeModal(); window.pinResolver(null)">Cancel</button>
                <button class="btn btn-primary" id="modal-pin-confirm" style="padding:10px 25px" onclick="const p=document.getElementById('modal-pin-input').value; if(p.length===4){ closeModal(); window.pinResolver(p); } else toast('Enter 4 digits','warning')">Verify & Proceed</button>
            </div>
        `);
        window.pinResolver = resolve;
        setTimeout(() => {
            const input = document.getElementById('modal-pin-input');
            if (input) input.focus();
        }, 200);
    });
}

async function apiCall(url, method = 'GET', body = null) {
    if (url.startsWith('/api/')) {
        url = window.APP_BASE + url.substring(1);
    }
    const opts = { method, headers: { 'Content-Type': 'application/json' } };
    if (body) opts.body = JSON.stringify(body);
    try {
        const res = await fetch(url, opts);
        if (!res.ok) {
            const errData = await res.json().catch(() => ({}));
            return { success: false, error: errData.error || `HTTP ${res.status}` };
        }
        return await res.json();
    } catch (err) {
        console.error('API Error:', err);
        return { success: false, error: 'Network or Server Error' };
    }
}

function money(n) {
    return '₹' + parseFloat(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ── Notifications ─────────────────────────────────────────────────
let lastNotifCount = 0;

function playTrinTrin() {
    if (localStorage.getItem('notif_mute') === 'true') return;
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const ring = (time) => {
            const osc = ctx.createOscillator();
            const osc2 = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(580, time);
            osc.frequency.exponentialRampToValueAtTime(620, time + 0.15);
            osc2.type = 'square';
            osc2.frequency.setValueAtTime(585, time);
            osc2.frequency.exponentialRampToValueAtTime(625, time + 0.15);
            gain.gain.setValueAtTime(0, time);
            gain.gain.linearRampToValueAtTime(0.4, time + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.01, time + 0.3);
            osc.connect(gain); osc2.connect(gain); gain.connect(ctx.destination);
            osc.start(time); osc.stop(time + 0.3);
            osc2.start(time); osc2.stop(time + 0.3);
        };
        for (let i = 0; i < 3; i++) {
            const t = ctx.currentTime + (i * 0.9);
            ring(t); ring(t + 0.18);
        }
    } catch (e) {}
}

async function loadNotifs() {
    const list = document.getElementById('notif-list');
    const badge = document.querySelector('.notif-dot');
    if (!list || !badge) return;

    const [stats, up] = await Promise.all([
        apiCall('/api/reports/index.php?type=suite_stats'),
        apiCall('/api/reports/index.php?type=upcoming_appointments')
    ]);

    let items = [];
    const now = new Date();

    if (stats.success && stats.reorder_alerts > 0) {
        items.push({
            title: 'Low Stock Alert',
            desc: `${stats.reorder_alerts} items are below minimum levels.`,
            icon: 'fas fa-boxes-stacked',
            color: '#ef4444',
            bg: '#fee2e2',
            action: () => window.location.href = 'stock.php'
        });
    }

    if (up.success && Array.isArray(up.upcoming)) {
        up.upcoming.forEach(u => {
            const [h, m] = u.START_TIME.split(':');
            const apptTime = new Date(); apptTime.setHours(h, m, 0);
            if (now - apptTime > 10 * 60 * 1000 && u.STATUS === 'confirmed') {
                items.push({
                    title: 'Customer Late',
                    desc: `${u.FULL_NAME} is late for ${u.SERVICE_NAME}.`,
                    icon: 'fas fa-clock',
                    color: '#f59e0b',
                    bg: '#fef3c7',
                    action: () => window.location.href = 'index.php'
                });
            }
        });
    }

    badge.style.display = items.length ? 'block' : 'none';
    if (items.length > lastNotifCount) playTrinTrin();
    lastNotifCount = items.length;

    if (!items.length) {
        list.innerHTML = '<div class="notif-empty">No new notifications</div>';
        return;
    }

    list.innerHTML = items.map((it, idx) => `
        <div class="notif-item" data-idx="${idx}">
            <div class="notif-icon" style="background:${it.bg}; color:${it.color}"><i class="${it.icon}"></i></div>
            <div class="notif-content">
                <div class="notif-title">${it.title}</div>
                <div class="notif-desc">${it.desc}</div>
            </div>
        </div>
    `).join('');
    list.querySelectorAll('.notif-item').forEach((el, idx) => {
        el.addEventListener('click', items[idx].action);
    });
}

function toggleNotifs() {
    const p = document.getElementById('notif-panel');
    if (!p) return;
    p.classList.toggle('open');
    if (p.classList.contains('open')) loadNotifs();
}

function toggleMute() {
    const isMuted = localStorage.getItem('notif_mute') === 'true';
    localStorage.setItem('notif_mute', !isMuted);
    updateMuteUI();
    toast(isMuted ? 'Sound enabled' : 'Sound muted', isMuted ? 'success' : 'info');
}

function updateMuteUI() {
    const isMuted = localStorage.getItem('notif_mute') === 'true';
    const icon = document.getElementById('mute-icon');
    if (icon) {
        icon.className = isMuted ? 'fas fa-volume-mute' : 'fas fa-volume-up';
        icon.parentElement.style.color = isMuted ? '#ef4444' : 'inherit';
    }
}

// ── Sidebar & Smooth Navigation ───────────────────────────────────
function initSidebar() {
    const sb = document.getElementById('sidebar');
    const wrap = document.querySelector('.main-wrap');
    if (!sb) return;
    const isMobile = window.innerWidth <= 1024;
    const saved = localStorage.getItem('sidebarOpen');
    const shouldOpen = isMobile ? false : (saved === null ? true : saved === 'true');
    if (!shouldOpen) {
        sb.classList.add('collapsed');
        if (wrap) wrap.classList.add('full');
    }
}

function toggleSidebar() {
    const sb = document.getElementById('sidebar');
    const ov = document.getElementById('sidebar-overlay');
    const wrap = document.querySelector('.main-wrap');
    const isOpen = !sb.classList.contains('collapsed');

    if (isOpen) {
        sb.classList.add('collapsed');
        ov.classList.remove('open');
        if (wrap) wrap.classList.add('full');
        localStorage.setItem('sidebarOpen', 'false');
    } else {
        sb.classList.remove('collapsed');
        if (window.innerWidth <= 1024) ov.classList.add('open');
        if (wrap) wrap.classList.remove('full');
        localStorage.setItem('sidebarOpen', 'true');
    }
}

function closeSidebar() {
    const sb = document.getElementById('sidebar');
    const ov = document.getElementById('sidebar-overlay');
    const wrap = document.querySelector('.main-wrap');
    sb.classList.add('collapsed');
    ov.classList.remove('open');
    if (wrap) wrap.classList.add('full');
    localStorage.setItem('sidebarOpen', 'false');
}

function filterSidebarNav(query) {
    const q = (query || '').trim().toLowerCase();
    const items = document.querySelectorAll('.sb-nav .nav-item');
    const sections = document.querySelectorAll('.sb-nav .nav-section');
    const groups = document.querySelectorAll('.sb-nav .nav-group');

    items.forEach(el => {
        const label = (el.textContent || '').toLowerCase();
        el.style.display = (!q || label.includes(q)) ? '' : 'none';
    });

    if (q) {
        sections.forEach(s => s.classList.remove('is-collapsed'));
        groups.forEach(g => {
            const visible = Array.from(g.querySelectorAll('.nav-item')).some(i => i.style.display !== 'none');
            g.classList.remove('is-collapsed');
            g.style.display = visible ? '' : 'none';
            const prev = g.previousElementSibling;
            if (prev && prev.classList.contains('nav-section')) prev.style.display = visible ? '' : 'none';
        });
    } else {
        sections.forEach(s => s.style.display = '');
        groups.forEach(g => g.style.display = '');
    }
}

function toggleNavSection(secEl) {
    const grp = secEl.nextElementSibling;
    if (!grp || !grp.classList.contains('nav-group')) return;
    const collapsed = secEl.classList.toggle('is-collapsed');
    grp.classList.toggle('is-collapsed', collapsed);

    const key = secEl.dataset.sec || '';
    if (key) {
        let saved = [];
        try { saved = JSON.parse(localStorage.getItem('navCollapsedSections') || '[]'); } catch (e) {}
        if (collapsed && !saved.includes(key)) saved.push(key);
        if (!collapsed) saved = saved.filter(k => k !== key);
        localStorage.setItem('navCollapsedSections', JSON.stringify(saved));
    }
}

function initNavEnhancements() {
    const nav = document.querySelector('.sb-nav');
    if (nav) {
        const savedScroll = sessionStorage.getItem('sbScrollTop');
        if (savedScroll) nav.scrollTop = parseInt(savedScroll, 10) || 0;
        nav.addEventListener('scroll', () => {
            sessionStorage.setItem('sbScrollTop', String(nav.scrollTop));
        }, { passive: true });
    }

    let collapsed = [];
    try { collapsed = JSON.parse(localStorage.getItem('navCollapsedSections') || '[]'); } catch (e) {}
    document.querySelectorAll('.sb-nav .nav-section').forEach(sec => {
        const key = sec.dataset.sec || '';
        const grp = sec.nextElementSibling;
        const hasActive = grp && grp.querySelector('.nav-item.active');
        if (!hasActive && collapsed.includes(key) && grp) {
            sec.classList.add('is-collapsed');
            grp.classList.add('is-collapsed');
        }
    });

    document.querySelectorAll('.sb-nav .nav-item').forEach(link => {
        link.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || link.target === '_blank') return;
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#')) return;
            e.preventDefault();
            if (nav) sessionStorage.setItem('sbScrollTop', String(nav.scrollTop));
            const pc = document.querySelector('.page-content');
            if (pc) pc.classList.add('is-leaving');
            setTimeout(() => { window.location.href = href; }, 120);
        });
    });

    const searchInput = document.getElementById('sb-search-input');
    if (searchInput) {
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                const first = Array.from(document.querySelectorAll('.sb-nav .nav-item')).find(el => el.style.display !== 'none');
                if (first) first.click();
            } else if (e.key === 'Escape') {
                searchInput.value = '';
                filterSidebarNav('');
                searchInput.blur();
            }
        });
    }
}

document.addEventListener('keydown', (e) => {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        const sb = document.getElementById('sidebar');
        if (sb && sb.classList.contains('collapsed')) toggleSidebar();
        const inp = document.getElementById('sb-search-input');
        if (inp) { inp.focus(); inp.select(); }
    }
});

document.addEventListener('DOMContentLoaded', () => {
    loadNotifs();
    updateMuteUI();
    initSidebar();
    initNavEnhancements();
});
setInterval(loadNotifs, 120000);
