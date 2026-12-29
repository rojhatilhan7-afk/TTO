import '@fontsource-variable/inter';
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import '../css/app.css';

import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';

window.bootstrap = bootstrap;
window.Chart = Chart;

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
const root = document.documentElement;

/* ---------------- Tercihler (tema / sidebar) ---------------- */
function savePreference(data) {
    if (!document.body.dataset.prefUrl) return;
    fetch(document.body.dataset.prefUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
        body: JSON.stringify(data),
    }).catch(() => {});
}

function applyTheme(theme) {
    root.setAttribute('data-theme', theme);
    root.setAttribute('data-bs-theme', theme);
    localStorage.setItem('tto-theme', theme);
    document.querySelectorAll('[data-theme-icon]').forEach((el) => {
        el.className = theme === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
    });
    window.dispatchEvent(new CustomEvent('tto:theme', { detail: theme }));
}

document.addEventListener('DOMContentLoaded', () => {
    applyTheme(root.getAttribute('data-theme') || 'light');

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) =>
        btn.addEventListener('click', () => {
            const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            applyTheme(next);
            savePreference({ theme: next });
        })
    );

    /* Sidebar */
    const body = document.body;
    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) =>
        btn.addEventListener('click', () => {
            if (window.matchMedia('(min-width: 992px)').matches) {
                body.classList.toggle('sidebar-collapsed');
                const collapsed = body.classList.contains('sidebar-collapsed');
                localStorage.setItem('tto-sidebar', collapsed ? '1' : '0');
                savePreference({ sidebar_collapsed: collapsed });
                setTimeout(() => window.dispatchEvent(new Event('resize')), 260);
            } else {
                body.classList.toggle('sidebar-open');
            }
        })
    );
    document.querySelector('.sidebar-backdrop')?.addEventListener('click', () => body.classList.remove('sidebar-open'));

    /* Toast'ları otomatik kapat */
    document.querySelectorAll('.toast-tto').forEach((t) => setTimeout(() => t.remove(), 6000));

    /* Onay modali: data-confirm */
    const confirmModalEl = document.getElementById('confirmModal');
    if (confirmModalEl) {
        const modal = new bootstrap.Modal(confirmModalEl);
        let pendingForm = null;
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (form.dataset.confirm && !form.dataset.confirmed) {
                e.preventDefault();
                pendingForm = form;
                confirmModalEl.querySelector('[data-confirm-text]').textContent = form.dataset.confirm;
                modal.show();
            }
        });
        confirmModalEl.querySelector('[data-confirm-ok]').addEventListener('click', () => {
            if (pendingForm) {
                pendingForm.dataset.confirmed = '1';
                pendingForm.submit();
            }
        });
    }

    /* Çift gönderimi engelle */
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (form.dataset.confirm && !form.dataset.confirmed) return;
        form.querySelectorAll('button[type=submit]:not([data-no-lock])').forEach((b) => {
            setTimeout(() => (b.disabled = true), 0);
        });
    });

    initGlobalSearch();
    initCharts();
    initHeartbeat();
    initNotificationPolling();
});

/* ---------------- Canlı Bildirim Zili Polling (30 sn) ---------------- */
function initNotificationPolling() {
    const wrap = document.querySelector('[data-notif-poll-url]');
    if (!wrap) return;
    const url = wrap.dataset.notifPollUrl;
    const badge = wrap.querySelector('[data-notif-badge]');
    if (!url || !badge) return;
    const poll = () => {
        if (document.visibilityState === 'hidden') return;
        fetch(url, { headers: { Accept: 'application/json' } })
            .then((r) => (r.ok ? r.json() : null))
            .then((d) => {
                if (!d) return;
                if (d.unread > 0) {
                    badge.textContent = d.unread > 9 ? '9+' : String(d.unread);
                    badge.classList.remove('d-none');
                } else {
                    badge.classList.add('d-none');
                }
            })
            .catch(() => {});
    };
    setInterval(poll, 30000);
}

/* ---------------- Gerçek Zamanlı Oturum Heartbeat ---------------- */
function initHeartbeat() {
    const url = document.body.dataset.heartbeatUrl;
    if (!url || !csrf) return;
    const ping = () => {
        if (document.visibilityState === 'hidden') return;
        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            body: JSON.stringify({ path: window.location.pathname }),
        }).catch(() => {});
    };
    setInterval(ping, 60000);
}

/* ---------------- Global Arama (Ctrl + K) ---------------- */
function initGlobalSearch() {
    const modalEl = document.getElementById('searchModal');
    if (!modalEl) return;
    const modal = new bootstrap.Modal(modalEl);
    const input = modalEl.querySelector('input');
    const results = modalEl.querySelector('.search-results');
    const url = modalEl.dataset.url;
    let timer = null;
    let controller = null;

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const open = () => { modal.show(); };
    document.querySelectorAll('[data-search-open]').forEach((el) => el.addEventListener('click', open));
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            modalEl.classList.contains('show') ? modal.hide() : open();
        }
    });
    modalEl.addEventListener('shown.bs.modal', () => input.focus());
    modalEl.addEventListener('hidden.bs.modal', () => { input.value = ''; results.innerHTML = hint(); });

    const hint = () => '<div class="empty-state py-4"><i class="bi bi-search"></i><p class="mb-0 mt-2">Stok, demirbaş, personel, stajyer, dosya ve kurumsal verilerde arayın.<br><small>En az 2 karakter</small></p></div>';
    results.innerHTML = hint();

    async function run(q) {
        if (controller) controller.abort();
        controller = new AbortController();
        results.innerHTML = '<div class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm"></div></div>';
        try {
            const res = await fetch(`${url}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal: controller.signal });
            const data = await res.json();
            if (!data.groups.length) {
                results.innerHTML = `<div class="empty-state py-4"><i class="bi bi-emoji-neutral"></i><p class="mb-0 mt-2">“${esc(q)}” için sonuç bulunamadı.</p></div>`;
                return;
            }
            results.innerHTML = data.groups.map((g) => `
                <div class="search-group-title"><i class="bi ${esc(g.icon)} me-1"></i>${esc(g.label)}</div>
                ${g.items.map((i) => `<a class="search-item" href="${esc(i.url)}"><div><div class="fw-medium">${esc(i.title)}</div>${i.subtitle ? `<small>${esc(i.subtitle)}</small>` : ''}</div></a>`).join('')}
            `).join('');
        } catch (err) {
            if (err.name !== 'AbortError') results.innerHTML = '<div class="empty-state py-4"><p class="mb-0">Arama sırasında bir hata oluştu.</p></div>';
        }
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) { results.innerHTML = hint(); return; }
        timer = setTimeout(() => run(q), 250);
    });
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') results.querySelector('.search-item')?.click();
    });
}

/* ---------------- Grafikler ---------------- */
const charts = [];
function cssVar(name) { return getComputedStyle(root).getPropertyValue(name).trim(); }

function initCharts() {
    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const cfg = JSON.parse(canvas.dataset.chart);
        const build = () => {
            const existing = Chart.getChart(canvas);
            if (existing) existing.destroy();
            const text = cssVar('--tto-muted');
            const grid = cssVar('--tto-border');
            Chart.defaults.font.family = "'Inter Variable', 'Inter', sans-serif";
            Chart.defaults.color = text;
            const isCircular = ['doughnut', 'pie'].includes(cfg.type);
            const palette = [cssVar('--tto-primary'), cssVar('--tto-success'), cssVar('--tto-warning'), cssVar('--tto-info'), cssVar('--tto-danger'), '#8B5CF6', '#EC4899', '#64748B'];
            cfg.data.datasets.forEach((ds, i) => {
                if (isCircular) { ds.backgroundColor = ds.backgroundColor || palette; ds.borderColor = cssVar('--tto-surface'); ds.borderWidth = 2; }
                else { ds.backgroundColor = ds.backgroundColor || palette[i % palette.length]; ds.borderColor = ds.borderColor || palette[i % palette.length]; ds.borderRadius = ds.borderRadius ?? 6; }
            });
            new Chart(canvas, {
                type: cfg.type,
                data: cfg.data,
                options: {
                    responsive: true, maintainAspectRatio: false,
                    onHover: (evt, elems) => {
                        if (cfg.clickUrls && cfg.clickUrls.length) {
                            evt.native.target.style.cursor = elems.length ? 'pointer' : 'default';
                        }
                    },
                    onClick: (evt, elems) => {
                        if (elems.length && cfg.clickUrls && cfg.clickUrls[elems[0].index]) {
                            window.location.href = cfg.clickUrls[elems[0].index];
                        }
                    },
                    plugins: { legend: { position: isCircular ? 'bottom' : 'top', labels: { usePointStyle: true, boxWidth: 8 } } },
                    scales: isCircular ? {} : { x: { grid: { display: false }, ticks: { color: text } }, y: { beginAtZero: true, grid: { color: grid }, ticks: { color: text, precision: 0 } } },
                    cutout: cfg.type === 'doughnut' ? '68%' : undefined,
                },
            });
        };
        build();
        window.addEventListener('tto:theme', build);
    });
}
