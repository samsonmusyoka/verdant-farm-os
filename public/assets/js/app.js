/* Verdant Farm OS — front-end controller (vanilla JS, no build step) */
(function () {
    'use strict';

    var APP = window.APP || {};
    var BASE = (APP.base || '').replace(/\/$/, '');
    var doc = document;
    var root = doc.documentElement;

    function appUrl(path) {
        if (!path) return BASE || '/';
        if (/^https?:\/\//i.test(path)) return path;
        return BASE + (path.charAt(0) === '/' ? path : '/' + path);
    }

    function $(sel, ctx) { return (ctx || doc).querySelector(sel); }
    function $all(sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); }

    /* ---------------------------------------------------------------------
       Theme
       --------------------------------------------------------------------- */
    function applyTheme(theme) {
        root.dataset.theme = theme;
        try { localStorage.setItem('verdant:theme', theme); } catch (e) {}
    }
    function initTheme() {
        var saved = null;
        try { saved = localStorage.getItem('verdant:theme'); } catch (e) {}
        if (saved) root.dataset.theme = saved;
        $all('[data-theme-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                applyTheme(root.dataset.theme === 'light' ? 'dark' : 'light');
                if (window.Chart && window.__verdantCharts) { refreshChartTheme(); }
            });
        });
    }

    /* ---------------------------------------------------------------------
       Toasts & confirm modal
       --------------------------------------------------------------------- */
    var ICONS = {
        success: '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        error: '<path d="M12 3l10 18H2L12 3Z"/><path d="M12 9v5M12 17h.01"/>',
        warning: '<path d="M12 3l10 18H2L12 3Z"/><path d="M12 9v5M12 17h.01"/>',
        info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>'
    };
    function svgIcon(name) {
        return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (ICONS[name] || ICONS.info) + '</svg>';
    }
    function showToast(message, type, title) {
        type = type || 'info';
        var stack = $('#toast-stack');
        if (!stack) return;
        var el = doc.createElement('div');
        el.className = 'toast toast--' + type;
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');
        var titleText = title || (type === 'success' ? 'Success' : type === 'error' ? 'Something went wrong' : type === 'warning' ? 'Heads up' : 'Notice');
        el.innerHTML = svgIcon(type) + '<div class="toast-content"><strong></strong><span></span></div><button type="button" class="toast-close" aria-label="Dismiss">×</button>';
        $('strong', el).textContent = titleText;
        $('span', el).textContent = message;
        function remove() {
            if (!el.parentNode) return;
            el.classList.add('is-leaving');
            setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 260);
        }
        $('.toast-close', el).addEventListener('click', remove);
        stack.appendChild(el);
        setTimeout(remove, type === 'error' ? 9000 : 5500);
    }
    window.showToast = showToast;

    function initServerFlash() {
        $all('.server-flash [data-flash-type]').forEach(function (el) {
            var type = el.getAttribute('data-flash-type') || 'info';
            showToast(el.getAttribute('data-flash-message') || '', type);
        });
    }

    function initConfirm() {
        var modal = $('#confirm-modal');
        if (!modal) return;
        var pendingForm = null;
        var textEl = $('#confirm-modal-text');
        var okBtn = $('[data-confirm-ok]', modal);
        var cancelBtn = $('[data-confirm-cancel]', modal);
        function close() {
            modal.hidden = true;
            pendingForm = null;
            if (okBtn) okBtn.disabled = false;
        }
        doc.addEventListener('submit', function (e) {
            var form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            var msg = form.getAttribute('data-confirm');
            if (!msg || form.dataset.confirmed === '1') return;
            e.preventDefault();
            pendingForm = form;
            textEl.textContent = msg;
            modal.hidden = false;
            okBtn.focus();
        });
        okBtn.addEventListener('click', function () {
            if (!pendingForm) return;
            var form = pendingForm;
            form.dataset.confirmed = '1';
            okBtn.disabled = true;
            okBtn.textContent = 'Working…';
            if (form.requestSubmit) form.requestSubmit(); else form.submit();
        });
        cancelBtn.addEventListener('click', close);
        modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
        doc.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) close(); });
    }

    /* ---------------------------------------------------------------------
       Navigation: sidebar drawer, dropdowns, auto-submit, shortcuts
       --------------------------------------------------------------------- */
    function initNav() {
        var sidebar = $('[data-sidebar]');
        var scrim = $('.sidebar-scrim');
        function setSidebar(open) {
            if (!sidebar) return;
            sidebar.classList.toggle('is-open', open);
            if (scrim) scrim.classList.toggle('is-visible', open);
            $all('[data-sidebar-toggle]').forEach(function (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); });
        }
        $all('[data-sidebar-toggle]').forEach(function (btn) { btn.addEventListener('click', function () { setSidebar(!sidebar.classList.contains('is-open')); }); });
        $all('[data-sidebar-close]').forEach(function (btn) { btn.addEventListener('click', function () { setSidebar(false); }); });
        if (scrim) scrim.addEventListener('click', function () { setSidebar(false); });

        $all('[data-dropdown]').forEach(function (dd) {
            var toggle = $('[data-dropdown-toggle]', dd);
            var menu = $('[data-dropdown-menu]', dd);
            if (!toggle || !menu) return;
            toggle.addEventListener('click', function (e) {
                e.stopPropagation();
                var willOpen = menu.hidden;
                $all('[data-dropdown]').forEach(function (other) {
                    other.classList.remove('is-open');
                    var m = $('[data-dropdown-menu]', other); if (m) m.hidden = true;
                    var t = $('[data-dropdown-toggle]', other); if (t) t.setAttribute('aria-expanded', 'false');
                });
                menu.hidden = !willOpen;
                dd.classList.toggle('is-open', willOpen);
                toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                if (willOpen && dd.querySelector('[data-notifications-list]')) loadNotifications();
            });
            menu.addEventListener('click', function (e) { e.stopPropagation(); });
        });
        doc.addEventListener('click', function () {
            $all('[data-dropdown]').forEach(function (dd) {
                dd.classList.remove('is-open');
                var m = $('[data-dropdown-menu]', dd); if (m) m.hidden = true;
                var t = $('[data-dropdown-toggle]', dd); if (t) t.setAttribute('aria-expanded', 'false');
            });
        });

        $all('[data-auto-submit]').forEach(function (el) {
            el.addEventListener('change', function () {
                var selected = el.options && el.options[el.selectedIndex];
                var redirect = selected && selected.getAttribute ? selected.getAttribute('data-redirect') : null;
                if (redirect) {
                    var base = (window.APP && APP.base) ? String(APP.base).replace(/\/+$/, '') : '';
                    window.location.href = /^https?:\/\//i.test(redirect) ? redirect : base + redirect;
                    return;
                }
                if (el.form) el.form.submit();
            });
        });

        doc.addEventListener('keydown', function (e) {
            if (e.key === '/' && !/^(INPUT|TEXTAREA|SELECT)$/.test((doc.activeElement || {}).tagName || '')) {
                var search = $('.topbar-search input'); if (search) { e.preventDefault(); search.focus(); }
            }
            if (e.key === 'Escape') {
                var sidebar = $('[data-sidebar]');
                if (sidebar && sidebar.classList.contains('is-open')) setSidebar(false);
            }
        });
    }

    /* ---------------------------------------------------------------------
       Display preferences (animated background / low data mode)
       --------------------------------------------------------------------- */
    var PREF_KEYS = { animated: 'verdant:animated-bg', lowdata: 'verdant:low-data' };
    function getPref(key, fallback) {
        try { var v = localStorage.getItem(key); return v === null ? fallback : v === '1'; } catch (e) { return fallback; }
    }
    function setPref(key, value) {
        try { localStorage.setItem(key, value ? '1' : '0'); } catch (e) {}
        doc.dispatchEvent(new CustomEvent('verdant:prefs-changed'));
    }
    function initPrefs() {
        var defaults = window.APP && APP.defaults ? APP.defaults : {};
        var animatedDefault = defaults.animated !== undefined ? !!defaults.animated : true;
        var lowDataDefault = defaults.lowData !== undefined ? !!defaults.lowData : false;
        var animated = getPref(PREF_KEYS.animated, animatedDefault);
        var lowData = getPref(PREF_KEYS.lowdata, lowDataDefault);
        $all('[data-pref-animated]').forEach(function (el) { el.checked = animated; });
        $all('[data-pref-lowdata]').forEach(function (el) { el.checked = lowData; });
        $all('[data-pref-animated]').forEach(function (el) {
            el.addEventListener('change', function () { setPref(PREF_KEYS.animated, el.checked); $all('[data-pref-animated]').forEach(function (o) { o.checked = el.checked; }); });
        });
        $all('[data-pref-lowdata]').forEach(function (el) {
            el.addEventListener('change', function () { setPref(PREF_KEYS.lowdata, el.checked); $all('[data-pref-lowdata]').forEach(function (o) { o.checked = el.checked; }); });
        });
    }
    function networkSaver() {
        var c = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
        if (!c) return false;
        if (c.saveData) return true;
        var type = c.effectiveType || '';
        return /(^|-)2g$/.test(type) || type === '3g';
    }
    function reducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }
    function videoAllowed() {
        return getPref(PREF_KEYS.animated, true) && !getPref(PREF_KEYS.lowdata, false) && !networkSaver() && !reducedMotion();
    }

    /* ---------------------------------------------------------------------
       Background video controller
       --------------------------------------------------------------------- */
    function initBackgrounds() {
        $all('[data-bg-video]').forEach(function (stage) {
            var video = $('.bg-video', stage);
            var canvas = $('[data-bg-particles]', stage);
            var variant = stage.getAttribute('data-variant') || 'hero';
            var state = { active: false, raf: 0, particles: [], inView: true, visible: !doc.hidden };
            var prefersReduced = reducedMotion();
            var allowAnimate = !prefersReduced && getPref(PREF_KEYS.animated, true) && !getPref(PREF_KEYS.lowdata, false);

            function setPlaying(on) { stage.classList.toggle('is-video-playing', !!on); }
            function fallback(kenburns) {
                state.active = false;
                stage.classList.add('is-fallback');
                stage.classList.toggle('is-kenburns', !!kenburns && allowAnimate);
                setPlaying(false);
                if (video) { try { video.pause(); } catch (e) {} }
                startParticles();
            }
            function enableVideo() {
                if (!video) { fallback(true); return; }
                if (!videoAllowed()) {
                    stage.classList.remove('is-fallback');
                    setPlaying(false);
                    if (videoAllowed() === false && (getPref(PREF_KEYS.lowdata, false) || networkSaver() || prefersReduced || !getPref(PREF_KEYS.animated, true))) {
                        fallback(false);
                        stage.classList.toggle('is-kenburns', !prefersReduced && getPref(PREF_KEYS.animated, true) && !getPref(PREF_KEYS.lowdata, false) && !networkSaver());
                        if (prefersReduced || getPref(PREF_KEYS.lowdata, false) || networkSaver()) stage.classList.remove('is-kenburns');
                    }
                    return;
                }
                stage.classList.remove('is-fallback');
                state.active = true;
                video.muted = true;
                video.defaultMuted = true;
                video.setAttribute('muted', '');
                video.playsInline = true;
                video.loop = true;
                if (video.readyState < 2) { try { video.load(); } catch (e) {} }
                var playPromise = video.play();
                if (playPromise && playPromise.then) {
                    playPromise.then(function () { if (state.inView && state.visible) setPlaying(true); stopParticles(); })
                        .catch(function () { fallback(true); });
                }
                video.addEventListener('playing', function () { if (!stage.classList.contains('is-fallback')) { setPlaying(true); stopParticles(); } });
                video.addEventListener('error', function () { fallback(true); }, { once: true });
                var lastSource = video.querySelector('source:last-of-type');
                if (lastSource) lastSource.addEventListener('error', function () { fallback(true); }, { once: true });
                video.addEventListener('stalled', function () { if (video.readyState < 2) fallback(true); });
            }
            function stopParticles() {
                if (state.raf) { cancelAnimationFrame(state.raf); state.raf = 0; }
                if (canvas) { var ctx = canvas.getContext('2d'); if (ctx) ctx.clearRect(0, 0, canvas.width, canvas.height); }
            }
            function startParticles() {
                if (!canvas || state.raf || prefersReduced || !getPref(PREF_KEYS.animated, true) || getPref(PREF_KEYS.lowdata, false) || networkSaver()) return;
                if (!state.inView || !state.visible) return;
                var ctx = canvas.getContext('2d');
                if (!ctx) return;
                var dpr = Math.min(window.devicePixelRatio || 1, 2);
                function resize() {
                    var w = stage.clientWidth || window.innerWidth, h = stage.clientHeight || window.innerHeight;
                    canvas.width = Math.max(1, Math.floor(w * dpr));
                    canvas.height = Math.max(1, Math.floor(h * dpr));
                }
                resize();
                if (!state.particles.length) {
                    var count = variant === 'dashboard' ? 28 : 48; // always <= 60
                    for (var i = 0; i < count; i++) {
                        state.particles.push({
                            x: Math.random(), y: Math.random(), r: 0.6 + Math.random() * 2.2,
                            vx: (Math.random() - 0.5) * 0.00035, vy: -0.00012 - Math.random() * 0.00038,
                            a: 0.12 + Math.random() * 0.45, phase: Math.random() * Math.PI * 2, speed: 0.0006 + Math.random() * 0.0012
                        });
                    }
                }
                var start = performance.now();
                function frame(now) {
                    if (!state.active) { draw(now); state.raf = requestAnimationFrame(frame); } else { state.raf = 0; }
                }
                function draw(now) {
                    var w = canvas.width, h = canvas.height;
                    ctx.clearRect(0, 0, w, h);
                    for (var i = 0; i < state.particles.length; i++) {
                        var p = state.particles[i];
                        p.x += p.vx; p.y += p.vy;
                        if (p.y < -0.03) { p.y = 1.03; p.x = Math.random(); }
                        if (p.x < -0.03) p.x = 1.03; if (p.x > 1.03) p.x = -0.03;
                        var flicker = 0.55 + 0.45 * Math.sin(p.phase + now * p.speed);
                        var x = p.x * w, y = p.y * h, r = p.r * dpr;
                        var grad = ctx.createRadialGradient(x, y, 0, x, y, r * 2.6);
                        grad.addColorStop(0, 'rgba(246, 198, 103, ' + (p.a * flicker).toFixed(3) + ')');
                        grad.addColorStop(1, 'rgba(246, 198, 103, 0)');
                        ctx.fillStyle = grad;
                        ctx.beginPath(); ctx.arc(x, y, r * 2.6, 0, Math.PI * 2); ctx.fill();
                    }
                }
                state.raf = requestAnimationFrame(frame);
            }
            function syncPlayback() {
                if (!videoAllowed()) {
                    fallback(false);
                    stage.classList.remove('is-kenburns');
                    if (!reducedMotion() && getPref(PREF_KEYS.animated, true) && !getPref(PREF_KEYS.lowdata, false) && !networkSaver()) stage.classList.add('is-kenburns');
                    stopParticles();
                    // On low-data/reduced-motion we keep a clean still poster; Ken Burns only when animation is allowed but data is constrained? Keep poster-only for reduced motion.
                    return;
                }
                if (!video) { fallback(true); return; }
                if (state.inView && state.visible) {
                    enableVideo();
                } else {
                    setPlaying(false);
                    try { video.pause(); } catch (e) {}
                }
            }
            var io = null;
            if ('IntersectionObserver' in window) {
                io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) { state.inView = entry.isIntersecting; });
                    syncPlayback();
                }, { threshold: 0.05 });
                io.observe(stage);
            }
            doc.addEventListener('visibilitychange', function () { state.visible = !doc.hidden; syncPlayback(); });
            doc.addEventListener('verdant:prefs-changed', syncPlayback);
            window.addEventListener('resize', function () { if (!state.active) startParticles(); }, { passive: true });
            // initial
            prefersReduced = reducedMotion();
            allowAnimate = !prefersReduced && getPref(PREF_KEYS.animated, true) && !getPref(PREF_KEYS.lowdata, false);
            if (window.matchMedia) {
                try { window.matchMedia('(prefers-reduced-motion: reduce)').addEventListener('change', function () { prefersReduced = reducedMotion(); syncPlayback(); }); } catch (e) {}
            }
            syncPlayback();
        });
    }

    /* ---------------------------------------------------------------------
       AJAX helper
       --------------------------------------------------------------------- */
    function apiFetch(path, options) {
        options = options || {};
        var headers = Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }, options.headers || {});
        if (options.method && options.method.toUpperCase() !== 'GET') {
            headers['X-CSRF-Token'] = APP.csrf || (doc.querySelector('meta[name="csrf-token"]') || {}).content || '';
            if (options.json !== undefined) {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(options.json);
            } else if (options.body && !(options.body instanceof FormData) && typeof options.body === 'object') {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(options.body);
            }
        }
        var fetchOpts = { method: options.method || 'GET', headers: headers, credentials: 'same-origin', body: options.body };
        return fetch(appUrl(path), fetchOpts).then(function (res) {
            return res.json().catch(function () { return { success: false, message: 'Unexpected server response (' + res.status + ').', errors: {} }; }).then(function (data) {
                if (!res.ok || data.success === false) {
                    var err = new Error(data.message || 'Request failed.');
                    err.status = res.status; err.errors = data.errors || {}; err.data = data;
                    throw err;
                }
                return data;
            });
        });
    }
    window.apiFetch = apiFetch;

    function timeAgo(iso) {
        if (!iso) return '';
        var t = new Date(String(iso).replace(' ', 'T'));
        if (isNaN(t.getTime())) return '';
        var s = Math.floor((Date.now() - t.getTime()) / 1000);
        if (s < 60) return 'just now';
        if (s < 3600) return Math.floor(s / 60) + 'm ago';
        if (s < 86400) return Math.floor(s / 3600) + 'h ago';
        if (s < 604800) return Math.floor(s / 86400) + 'd ago';
        return t.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
    }
    function escapeHtml(str) {
        return String(str == null ? '' : str).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    }

    /* ---------------------------------------------------------------------
       Notifications bell, badges, urgent announcement toasts
       --------------------------------------------------------------------- */
    function updateBadges(counts) {
        if (!counts) return;
        $all('[data-notification-badge]').forEach(function (el) {
            el.textContent = counts.notifications || 0;
            el.classList.toggle('is-zero', !(counts.notifications > 0));
        });
        $all('[data-announcement-badge]').forEach(function (el) {
            el.textContent = counts.announcements || 0;
            el.classList.toggle('is-zero', !(counts.announcements > 0));
        });
    }
    function loadNotifications() {
        var list = $('[data-notifications-list]');
        if (!list) return Promise.resolve();
        return apiFetch('/notifications/feed').then(function (res) {
            var data = res.data || {};
            updateBadges(data.unread);
            var items = data.notifications || [];
            if (!items.length) { list.innerHTML = '<p class="dropdown-empty">You are all caught up. New alerts will appear here.</p>'; }
            else {
                list.innerHTML = items.map(function (n) {
                    var unread = Number(n.is_read) === 0;
                    var title = n.link ? '<a href="' + escapeHtml(appUrl(n.link)) + '" data-notif-link="' + n.id + '">' + escapeHtml(n.title) + '</a>' : '<span class="notif-title">' + escapeHtml(n.title) + '</span>';
                    return '<div class="notif-item' + (unread ? ' is-unread' : '') + '" data-notif-id="' + n.id + '">' +
                        '<span class="notif-dot"></span><div class="notif-body">' + title +
                        (n.body ? '<p>' + escapeHtml(n.body) + '</p>' : '') +
                        '<time>' + escapeHtml(timeAgo(n.created_at)) + '</time></div>' +
                        (unread ? '<button type="button" class="notif-mark" data-notif-read="' + n.id + '" aria-label="Mark as read" title="Mark as read">' + svgIcon('success') + '</button>' : '') +
                        '</div>';
                }).join('');
            }
            (data.urgent || []).forEach(function (a) {
                var key = 'verdant:urgent-seen:' + a.id;
                try { if (sessionStorage.getItem(key)) return; sessionStorage.setItem(key, '1'); } catch (e) {}
                showToast(a.body || a.title, 'warning', 'Urgent — ' + a.title);
            });
        }).catch(function () { list.innerHTML = '<p class="dropdown-empty">Could not load notifications right now.</p>'; });
    }
    function initNotifications() {
        var list = $('[data-notifications-list]');
        if (list) {
            list.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-notif-read]');
                if (btn) {
                    e.preventDefault();
                    var id = btn.getAttribute('data-notif-read');
                    apiFetch('/api/v1/notifications/' + id + '/read', { method: 'POST' }).then(function (res) { updateBadges(res.data && res.data.unread); loadNotifications(); }).catch(function (err) { showToast(err.message, 'error'); });
                    return;
                }
                var link = e.target.closest('[data-notif-link]');
                if (link) {
                    var nid = link.getAttribute('data-notif-link');
                    apiFetch('/api/v1/notifications/' + nid + '/read', { method: 'POST', keepalive: true }).catch(function () {});
                }
            });
        }
        $all('[data-notifications-read-all]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                apiFetch('/notifications/read-all', { method: 'POST' }).then(function (res) { updateBadges(res.data && res.data.unread); loadNotifications(); showToast('All notifications marked as read.', 'success'); }).catch(function (err) { showToast(err.message, 'error'); });
            });
        });
        if (list) {
            loadNotifications();
            setInterval(function () { if (!doc.hidden) loadNotifications(); }, 60000);
            doc.addEventListener('visibilitychange', function () { if (!doc.hidden && APP.userId) loadNotifications(); });
        }
    }

    /* ---------------------------------------------------------------------
       AJAX forms, inline edit, bulk select, permission toggles
       --------------------------------------------------------------------- */
    function initAjaxForms() {
        $all('form[data-ajax]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var btn = form.querySelector('[type="submit"]');
                if (btn) { btn.classList.add('is-loading'); btn.disabled = true; }
                var method = (form.getAttribute('data-method') || form.method || 'POST').toUpperCase();
                var body = new FormData(form);
                apiFetch(form.getAttribute('action') || window.location.pathname, { method: method, body: body }).then(function (res) {
                    showToast(res.message || 'Saved.', 'success');
                    if (form.hasAttribute('data-ajax-reload')) setTimeout(function () { window.location.reload(); }, 550);
                    if (form.hasAttribute('data-ajax-redirect')) setTimeout(function () { window.location.href = appUrl(form.getAttribute('data-ajax-redirect')); }, 350);
                }).catch(function (err) {
                    showToast(err.message || 'Could not save.', 'error');
                    if (err.errors) {
                        $all('[data-error-for]', form).forEach(function (el) { el.textContent = ''; });
                        Object.keys(err.errors).forEach(function (key) {
                            var target = form.querySelector('[data-error-for="' + key + '"]');
                            if (target) target.textContent = err.errors[key];
                        });
                    }
                }).finally(function () { if (btn) { btn.classList.remove('is-loading'); btn.disabled = false; } });
            });
        });
    }

    function initInlineEdit() {
        $all('[data-inline-edit]').forEach(function (el) {
            var table = el.getAttribute('data-table');
            var id = el.getAttribute('data-id');
            var field = el.getAttribute('data-field');
            var original = el.textContent;
            el.addEventListener('click', function () {
                if (el.querySelector('input,select')) return;
                var current = el.getAttribute('data-value') || original.trim();
                var type = el.getAttribute('data-type') || 'text';
                var input;
                if (type === 'select') {
                    input = doc.createElement('select');
                    input.className = 'form-control';
                    (el.getAttribute('data-options') || '').split('|').forEach(function (pair) {
                        var parts = pair.split(':'); var opt = doc.createElement('option');
                        opt.value = parts[0]; opt.textContent = parts[1] || parts[0];
                        if (parts[0] === current) opt.selected = true; input.appendChild(opt);
                    });
                } else {
                    input = doc.createElement('input');
                    input.type = type === 'number' ? 'number' : 'text';
                    input.className = 'form-control'; input.value = current;
                }
                el.textContent = ''; el.appendChild(input); input.focus();
                var done = false;
                function finish(save) {
                    if (done) return; done = true;
                    if (!save) { el.textContent = original; return; }
                    var value = input.value;
                    apiFetch('/api/v1/ops/' + encodeURIComponent(table) + '/' + id + '/inline', { method: 'POST', json: { field: field, value: value } }).then(function (res) {
                        var row = res.data || {};
                        var display = row._display && row._display[field] !== undefined ? row._display[field] : value;
                        el.textContent = display; el.setAttribute('data-value', value);
                        showToast(res.message || 'Saved.', 'success');
                    }).catch(function (err) { el.textContent = original; showToast(err.message || 'Could not update.', 'error'); });
                }
                input.addEventListener('blur', function () { finish(true); });
                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') { e.preventDefault(); finish(true); }
                    if (e.key === 'Escape') { finish(false); }
                });
            });
        });
    }

    function initBulkActions() {
        var checkAll = $('[data-check-all]');
        var boxes = $all('[data-row-check]');
        var bar = $('[data-bulk-bar]');
        function selected() { return boxes.filter(function (b) { return b.checked; }).map(function (b) { return b.value; }); }
        function sync() {
            var count = selected().length;
            if (bar) { bar.hidden = count === 0; var c = $('[data-bulk-count]', bar); if (c) c.textContent = String(count); }
            $all('[data-bulk-target]').forEach(function (input) { input.value = selected().join(','); });
        }
        if (checkAll) checkAll.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = checkAll.checked; }); sync(); });
        boxes.forEach(function (b) { b.addEventListener('change', sync); });
        if (bar) {
            $all('[data-bulk-action]', bar).forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var form = $('[data-bulk-form]');
                    if (!form) return;
                    var action = btn.getAttribute('data-bulk-action');
                    $('[data-bulk-action-input]', form).value = action;
                    var ids = selected();
                    if (!ids.length) { showToast('Select at least one row first.', 'warning'); return; }
                    if (action === 'delete' && !window.confirm('Delete ' + ids.length + ' selected record(s)? This cannot be undone.')) return;
                    var idsField = $('[data-bulk-ids]', form); if (idsField) idsField.value = ids.join(',');
                    form.submit();
                });
            });
        }
    }

    function initRoleMatrix() {
        var form = $('[data-permission-form]');
        if (!form) return;
        var boxes = $all('input[name="permission_ids[]"]', form);
        function refresh() {
            var n = boxes.filter(function (b) { return b.checked; }).length;
            $all('[data-perm-count]').forEach(function (el) { el.textContent = String(n); });
        }
        boxes.forEach(function (b) { b.addEventListener('change', refresh); });
        $all('[data-module-toggle]').forEach(function (master) {
            master.addEventListener('change', function () {
                var module = master.getAttribute('data-module');
                $all('input[data-module="' + module + '"]', form).forEach(function (b) { b.checked = master.checked; });
                refresh();
            });
        });
        $all('[data-select-all-perms]').forEach(function (btn) { btn.addEventListener('click', function () { var on = btn.getAttribute('data-select-all-perms') === '1'; boxes.forEach(function (b) { b.checked = on; }); $all('[data-module-toggle]').forEach(function (m) { m.checked = on; }); refresh(); }); });
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var ids = boxes.filter(function (b) { return b.checked; }).map(function (b) { return Number(b.value); });
            var btn = form.querySelector('[type="submit"]');
            if (btn) { btn.disabled = true; btn.classList.add('is-loading'); }
            apiFetch(form.getAttribute('action'), { method: 'POST', json: { permission_ids: ids } }).then(function (res) {
                showToast(res.message || 'Permissions saved.', 'success');
            }).catch(function (err) { showToast(err.message || 'Could not save permissions.', 'error'); }).finally(function () { if (btn) { btn.disabled = false; btn.classList.remove('is-loading'); } });
        });
        refresh();
    }

    function initOverrideMatrix() {
        var form = $('[data-overrides-form]');
        if (!form) return;
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var overrides = {};
            $all('select[data-override-perm]', form).forEach(function (sel) { if (sel.value) overrides[sel.getAttribute('data-override-perm')] = sel.value; });
            var btn = form.querySelector('[type="submit"]');
            if (btn) { btn.disabled = true; btn.classList.add('is-loading'); }
            apiFetch(form.getAttribute('action'), { method: 'POST', json: { overrides: overrides } }).then(function (res) {
                showToast(res.message || 'Overrides saved.', 'success');
            }).catch(function (err) { showToast(err.message || 'Could not save overrides.', 'error'); }).finally(function () { if (btn) { btn.disabled = false; btn.classList.remove('is-loading'); } });
        });
    }

    /* ---------------------------------------------------------------------
       Forms: dirty warning, loading buttons, file names
       --------------------------------------------------------------------- */
    function initForms() {
        $all('form[data-dirty-check]').forEach(function (form) {
            var dirty = false;
            form.addEventListener('input', function () { dirty = true; });
            form.addEventListener('submit', function () { dirty = false; });
            window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
        });
        $all('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                if (form.dataset.confirmed !== '1' && form.hasAttribute('data-confirm')) return;
                var btn = form.querySelector('[type="submit"]:not([data-no-loading])');
                if (btn && !btn.disabled) { btn.classList.add('is-loading'); btn.disabled = true; setTimeout(function () { btn.disabled = false; btn.classList.remove('is-loading'); }, 8000); }
            });
        });
        $all('input[type="file"][data-file-label]').forEach(function (input) {
            input.addEventListener('change', function () {
                var label = doc.querySelector(input.getAttribute('data-file-label'));
                if (label) label.textContent = input.files && input.files.length ? input.files[0].name : '';
            });
        });
    }

    function initAnnouncementForm() {
        var audience = $('[data-audience-select]');
        if (audience) {
            var groups = $all('[data-audience-group]');
            function syncAudience() {
                groups.forEach(function (g) { g.hidden = g.getAttribute('data-audience-group') !== audience.value; });
            }
            audience.addEventListener('change', syncAudience); syncAudience();
        }
        var form = $('[data-announcement-form]');
        if (form) {
            var actionInput = $('[data-submit-action]', form);
            $all('[data-announcement-action]', form).forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (actionInput) actionInput.value = btn.getAttribute('data-announcement-action');
                    form.dataset.skipConfirm = '1';
                    if (form.requestSubmit) form.requestSubmit(); else form.submit();
                });
            });
        }
    }

    function initMessageForm() {
        var radios = $all('[data-message-type]');
        if (!radios.length) return;
        var groups = $all('[data-message-group]');
        function sync() {
            var checked = radios.filter(function (r) { return r.checked; })[0];
            var value = checked ? checked.value : 'direct';
            groups.forEach(function (g) { g.hidden = g.getAttribute('data-message-group') !== value; });
        }
        radios.forEach(function (r) { r.addEventListener('change', sync); });
        sync();
    }

    /* ---------------------------------------------------------------------
       Bulk SMS composer: live character + segment counter
       --------------------------------------------------------------------- */
    function initSmsCompose() {
        var input = $('[data-sms-input]');
        if (!input) return;
        var count = $('[data-sms-count]');
        var segments = $('[data-sms-segments]');
        function update() {
            var len = input.value.length;
            if (count) count.textContent = String(len);
            if (segments) segments.textContent = String(Math.max(1, Math.ceil(len / 160)));
        }
        input.addEventListener('input', update);
        update();
    }

    /* ---------------------------------------------------------------------
       Community group chat (polling feed + AJAX posting)
       --------------------------------------------------------------------- */
    function initCommunityChat() {
        var chatRoot = $('[data-chat]');
        if (!chatRoot) return;
        var feed = $('[data-chat-feed]', chatRoot);
        if (!feed) return;
        var input = $('[data-chat-input]', chatRoot);
        var form = $('[data-chat-form]', chatRoot);
        var statusEl = $('[data-chat-status]', chatRoot);
        var channelId = parseInt(chatRoot.getAttribute('data-channel-id') || '0', 10);
        var feedUrl = chatRoot.getAttribute('data-feed-url') || '/api/v1/community/messages';
        var postUrl = chatRoot.getAttribute('data-post-url') || '/community/messages';
        var canPost = chatRoot.getAttribute('data-can-post') === '1';
        var pollMs = parseInt(chatRoot.getAttribute('data-poll-ms') || '5000', 10);
        if (!pollMs || pollMs < 2000) pollMs = 5000;
        var latestId = parseInt(chatRoot.getAttribute('data-latest-id') || '0', 10) || 0;
        var polling = false;
        var failures = 0;

        function renderMessage(m) {
            var mine = !!m.mine;
            var body = escapeHtml(m.body || '').replace(/\r?\n/g, '<br>');
            return '<div class="chat-msg' + (mine ? ' is-mine' : '') + '" data-msg-id="' + Number(m.id) + '">' +
                '<span class="avatar chat-avatar" aria-hidden="true">' + escapeHtml(m.initials || '') + '</span>' +
                '<div class="chat-bubble">' +
                '<div class="chat-meta"><strong>' + escapeHtml(m.author || 'Member') + '</strong>' +
                (m.author_role ? '<span class="chat-role">' + escapeHtml(m.author_role) + '</span>' : '') +
                '<time datetime="' + escapeHtml(m.created_at || '') + '">' + escapeHtml(m.time_label || timeAgo(m.created_at)) + '</time></div>' +
                '<p class="chat-body">' + body + '</p>' +
                '</div></div>';
        }
        function nearBottom() {
            return (feed.scrollHeight - feed.scrollTop - feed.clientHeight) < 140;
        }
        function appendMessage(m, forceScroll) {
            if (!m || !m.id) return false;
            if (feed.querySelector('[data-msg-id="' + Number(m.id) + '"]')) return false;
            var empty = $('[data-chat-empty]', feed);
            if (empty) empty.remove();
            var stick = forceScroll || nearBottom();
            feed.insertAdjacentHTML('beforeend', renderMessage(m));
            if (Number(m.id) > latestId) latestId = Number(m.id);
            chatRoot.setAttribute('data-latest-id', String(latestId));
            if (stick) feed.scrollTop = feed.scrollHeight;
            return true;
        }
        function setStatus(text, tone) {
            if (!statusEl) return;
            statusEl.textContent = text;
            statusEl.className = 'badge ' + (tone || 'neutral');
        }
        function poll() {
            if (polling || doc.hidden || failures >= 3 || channelId <= 0) return;
            polling = true;
            apiFetch(feedUrl + '?channel=' + encodeURIComponent(channelId) + '&after_id=' + encodeURIComponent(latestId)).then(function (res) {
                failures = 0;
                setStatus('Live', 'ok');
                var list = (res.data && res.data.messages) || [];
                list.forEach(function (m) { appendMessage(m, false); });
            }).catch(function () {
                failures += 1;
                if (failures >= 3) setStatus('Paused — refresh to resume', 'warn');
            }).then(function () { polling = false; });
        }
        feed.scrollTop = feed.scrollHeight;
        setStatus('Live', 'ok');
        setInterval(poll, pollMs);
        doc.addEventListener('visibilitychange', function () {
            if (!doc.hidden) { failures = 0; poll(); }
        });

        if (input) {
            var counter = $('[data-chat-count]', chatRoot);
            var syncCount = function () { if (counter) counter.textContent = String(input.value.length); };
            input.addEventListener('input', syncCount);
            syncCount();
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                    e.preventDefault();
                    if (form && form.requestSubmit) form.requestSubmit(); else if (form) form.submit();
                }
            });
        }
        if (form) {
            form.addEventListener('submit', function (e) {
                if (!canPost) return;
                e.preventDefault();
                var text = input ? input.value.trim() : '';
                if (!text) { if (input) input.focus(); return; }
                var btn = $('[data-chat-send]', form);
                if (btn) { btn.disabled = true; btn.classList.add('is-loading'); }
                apiFetch(postUrl, { method: 'POST', json: { channel_id: channelId, body: text } }).then(function (res) {
                    var m = res.data && res.data.message;
                    if (m) appendMessage(m, true);
                    if (input) { input.value = ''; input.dispatchEvent(new Event('input')); input.focus(); }
                }).catch(function (err) {
                    showToast(err.message || 'Message could not be posted.', 'error');
                }).finally(function () {
                    if (btn) { btn.disabled = false; btn.classList.remove('is-loading'); }
                });
            });
        }
    }

    /* ---------------------------------------------------------------------
       Repeaters — add / remove rows (admin content editor)
       --------------------------------------------------------------------- */
    function initRepeaters() {
        $all('[data-repeater]').forEach(function (root) {
            var template = root.querySelector('template[data-repeater-template]');
            var list = root.querySelector('[data-repeater-items]');
            if (!list) return;
            root.addEventListener('click', function (ev) {
                var target = ev.target;
                if (!target || !target.closest) return;
                var addBtn = target.closest('[data-repeater-add]');
                var removeBtn = target.closest('[data-repeater-remove]');
                if (addBtn) {
                    ev.preventDefault();
                    if (!template) return;
                    var next = parseInt(root.getAttribute('data-repeater-next') || String(list.querySelectorAll('[data-repeater-item]').length), 10);
                    if (isNaN(next)) next = 0;
                    root.setAttribute('data-repeater-next', String(next + 1));
                    var holder = doc.createElement('div');
                    holder.innerHTML = template.innerHTML.replace(/__INDEX__/g, String(next)).trim();
                    var node = holder.firstElementChild;
                    if (!node) return;
                    list.appendChild(node);
                    var first = node.querySelector('input, select, textarea');
                    if (first) first.focus();
                    return;
                }
                if (removeBtn) {
                    ev.preventDefault();
                    var item = removeBtn.closest('[data-repeater-item]');
                    if (!item) return;
                    var items = list.querySelectorAll('[data-repeater-item]');
                    if (items.length > 1) {
                        item.remove();
                    } else {
                        item.querySelectorAll('input, select, textarea').forEach(function (f) {
                            if (f.tagName === 'SELECT') { f.selectedIndex = 0; } else { f.value = ''; }
                        });
                    }
                }
            });
        });
    }

    /* ---------------------------------------------------------------------
       Dashboard charts (Chart.js)
       --------------------------------------------------------------------- */
    function cssVar(name, fallback) {
        var v = getComputedStyle(root).getPropertyValue(name);
        return (v && v.trim()) || fallback;
    }
    var PALETTE = ['#34d399', '#f6c667', '#5eead4', '#f5ead3', '#fb7185', '#7dd3fc', '#a3e635', '#c4b5fd'];
    function chartDefaults() {
        if (!window.Chart) return;
        Chart.defaults.font.family = '"Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif';
        Chart.defaults.font.size = 11;
        Chart.defaults.color = root.dataset.theme === 'light' ? '#476057' : '#b9cec5';
        Chart.defaults.borderColor = root.dataset.theme === 'light' ? 'rgba(6,60,46,.08)' : 'rgba(255,255,255,.07)';
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.legend.labels.boxWidth = 8;
        Chart.defaults.plugins.legend.labels.padding = 14;
        Chart.defaults.maintainAspectRatio = false;
        Chart.defaults.animation = reducedMotion() ? false : { duration: 650 };
    }
    function baseOptions(extra) {
        var opts = {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: { backgroundColor: root.dataset.theme === 'light' ? 'rgba(255,255,255,.97)' : 'rgba(3,28,21,.96)', titleColor: root.dataset.theme === 'light' ? '#052e22' : '#f5ead3', bodyColor: root.dataset.theme === 'light' ? '#243a33' : '#d7e8e0', borderColor: 'rgba(52,211,153,.35)', borderWidth: 1, padding: 10, cornerRadius: 9, displayColors: true }
            }
        };
        return Object.assign(opts, extra || {});
    }
    function makeChart(id, config) {
        var canvas = doc.getElementById(id);
        if (!canvas) return null;
        var existing = Chart.getChart ? Chart.getChart(canvas) : null;
        if (existing) existing.destroy();
        return new Chart(canvas.getContext('2d'), config);
    }
    function renderCharts(data) {
        if (!window.Chart || !data) return;
        chartDefaults();
        var charts = {};
        var moneyTick = function (v) { return '$' + (Math.abs(v) >= 1000 ? (v / 1000).toFixed(v % 1000 === 0 ? 0 : 1) + 'k' : v); };

        if (data.yield_trend) {
            charts.yieldTrend = makeChart('chart-yield', {
                type: 'line',
                data: { labels: data.yield_trend.labels, datasets: [{ label: 'Harvest (kg)', data: data.yield_trend.datasets[0].data, borderColor: '#34d399', backgroundColor: 'rgba(52,211,153,.18)', fill: true, tension: .38, pointRadius: 2.5, pointHoverRadius: 5, borderWidth: 2.2 }] },
                options: baseOptions({ plugins: { legend: { display: false }, tooltip: baseOptions().plugins.tooltip }, scales: { x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } }, y: { beginAtZero: true, grace: '8%', ticks: { callback: function (v) { return Number(v).toLocaleString(); } } } } })
            });
        }
        if (data.plantings_status) {
            charts.plantingsStatus = makeChart('chart-plantings', {
                type: 'doughnut',
                data: { labels: data.plantings_status.labels, datasets: [{ data: data.plantings_status.datasets[0].data, backgroundColor: ['#34d399', '#f6c667', '#5eead4', '#fb7185'], borderColor: root.dataset.theme === 'light' ? '#ffffff' : 'rgba(2,44,34,.8)', borderWidth: 3, hoverOffset: 6 }] },
                options: baseOptions({ cutout: '64%', plugins: { legend: { display: true, position: 'bottom' }, tooltip: baseOptions().plugins.tooltip } })
            });
        }
        if (data.revenue_expense) {
            charts.revenueExpense = makeChart('chart-revenue', {
                type: 'bar',
                data: { labels: data.revenue_expense.labels, datasets: data.revenue_expense.datasets.map(function (d, i) { return { label: d.label, data: d.data, backgroundColor: i === 0 ? 'rgba(52,211,153,.82)' : 'rgba(251,113,133,.7)', borderRadius: 6, maxBarThickness: 16 }; }) },
                options: baseOptions({ plugins: { legend: { display: true, position: 'top', align: 'end' }, tooltip: baseOptions().plugins.tooltip }, scales: { x: { grid: { display: false }, ticks: { maxRotation: 0, maxTicksLimit: 6 } }, y: { beginAtZero: true, ticks: { callback: moneyTick } } } })
            });
        }
        if (data.cost_breakdown) {
            charts.costBreakdown = makeChart('chart-costs', {
                type: 'bar',
                data: { labels: data.cost_breakdown.labels, datasets: data.cost_breakdown.datasets.map(function (d, i) { return { label: d.label, data: d.data, backgroundColor: PALETTE[i % PALETTE.length], borderRadius: 4, maxBarThickness: 44 }; }) },
                options: baseOptions({ plugins: { legend: { display: true, position: 'top', align: 'end' }, tooltip: baseOptions().plugins.tooltip }, scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, beginAtZero: true, ticks: { callback: moneyTick } } } })
            });
        }
        if (data.livestock_production) {
            charts.livestockProduction = makeChart('chart-livestock', {
                type: 'line',
                data: { labels: data.livestock_production.labels, datasets: data.livestock_production.datasets.map(function (d, i) { return { label: d.label, data: d.data, borderColor: PALETTE[(i + 1) % PALETTE.length], backgroundColor: 'transparent', tension: .35, pointRadius: 2.2, borderWidth: 2.2 }; }) },
                options: baseOptions({ plugins: { legend: { display: true, position: 'top', align: 'end' }, tooltip: baseOptions().plugins.tooltip }, scales: { x: { grid: { display: false }, ticks: { maxRotation: 0, maxTicksLimit: 6 } }, y: { beginAtZero: true, grace: '8%' } } })
            });
        }
        if (data.budget_vs_actual) {
            charts.budgetVsActual = makeChart('chart-budget', {
                type: 'bar',
                data: { labels: data.budget_vs_actual.labels, datasets: data.budget_vs_actual.datasets.map(function (d, i) { var colors = ['rgba(52,211,153,.85)', 'rgba(52,211,153,.35)', 'rgba(246,198,103,.85)', 'rgba(246,198,103,.35)']; return { label: d.label, data: d.data, backgroundColor: colors[i % 4], borderRadius: 5, maxBarThickness: 10 }; }) },
                options: baseOptions({ plugins: { legend: { display: true, position: 'top', align: 'end', labels: { boxWidth: 8, padding: 10 } }, tooltip: baseOptions().plugins.tooltip }, scales: { x: { grid: { display: false }, ticks: { maxRotation: 0, maxTicksLimit: 6 } }, y: { beginAtZero: true, ticks: { callback: moneyTick } } } })
            });
        }
        if (data.inventory_levels) {
            charts.inventoryLevels = makeChart('chart-inventory', {
                type: 'bar',
                data: { labels: data.inventory_levels.labels, datasets: [
                    { type: 'bar', label: 'On hand', data: data.inventory_levels.datasets[0].data, backgroundColor: data.inventory_levels.datasets[0].data.map(function (v, i) { return Number(v) <= Number((data.inventory_levels.datasets[1].data || [])[i] || 0) ? 'rgba(251,113,133,.85)' : 'rgba(52,211,153,.8)'; }), borderRadius: 5, maxBarThickness: 22 },
                    { type: 'line', label: 'Reorder level', data: data.inventory_levels.datasets[1].data, borderColor: '#f6c667', backgroundColor: 'transparent', borderDash: [6, 4], pointRadius: 0, borderWidth: 2, tension: .1 }
                ] },
                options: baseOptions({ plugins: { legend: { display: true, position: 'top', align: 'end' }, tooltip: baseOptions().plugins.tooltip }, scales: { x: { grid: { display: false }, ticks: { maxRotation: 35, minRotation: 0, autoSkip: true, font: { size: 10 } } }, y: { beginAtZero: true, grace: '10%' } } })
            });
        }
        window.__verdantCharts = charts;
    }
    function refreshChartTheme() {
        if (!window.__verdantCharts || !window.Chart) return;
        chartDefaults();
        Object.keys(window.__verdantCharts).forEach(function (key) {
            var chart = window.__verdantCharts[key];
            if (!chart) return;
            chart.options.plugins = chart.options.plugins || {};
            if (chart.options.plugins.tooltip) { chart.options.plugins.tooltip.backgroundColor = root.dataset.theme === 'light' ? 'rgba(255,255,255,.97)' : 'rgba(3,28,21,.96)'; chart.options.plugins.tooltip.titleColor = root.dataset.theme === 'light' ? '#052e22' : '#f5ead3'; chart.options.plugins.tooltip.bodyColor = root.dataset.theme === 'light' ? '#243a33' : '#d7e8e0'; }
            chart.update('none');
        });
    }
    function initDashboardCharts() {
        if (!doc.getElementById('chart-yield')) return;
        if (!window.Chart) { $all('.chart-loading').forEach(function (el) { el.innerHTML = 'Chart library could not be loaded.'; }); return; }
        apiFetch('/api/v1/dashboard/charts').then(function (res) {
            $all('.chart-loading').forEach(function (el) { el.remove(); });
            renderCharts(res.data || {});
        }).catch(function (err) {
            $all('.chart-loading').forEach(function (el) { el.innerHTML = '<span>Charts are unavailable: ' + escapeHtml(err.message || 'request failed') + '</span>'; });
        });
    }

    /* ---------------------------------------------------------------------
       Boot
       --------------------------------------------------------------------- */
    doc.addEventListener('DOMContentLoaded', function () {
        initTheme();
        initServerFlash();
        initConfirm();
        initNav();
        initPrefs();
        initBackgrounds();
        initNotifications();
        initAjaxForms();
        initInlineEdit();
        initBulkActions();
        initRoleMatrix();
        initOverrideMatrix();
        initForms();
        initAnnouncementForm();
        initMessageForm();
        initRepeaters();
        initCommunityChat();
        initSmsCompose();
        initDashboardCharts();
    });
})();
