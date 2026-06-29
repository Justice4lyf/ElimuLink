/* =====================================================================
   ElimuLink - Front-end behaviour
   - Light/Dark theme toggle (persists to localStorage + cookie)
   - Mobile nav burger
   - Simulated "send credentials" buttons
   ===================================================================== */
(function () {
    'use strict';

    var root = document.documentElement;

    function setTheme(theme) {
        if (theme === 'dark') {
            root.classList.add('dark-mode');
        } else {
            root.classList.remove('dark-mode');
        }
        localStorage.setItem('elimulink-theme', theme);
        // 1-year cookie so PHP loads the right state on next request
        document.cookie = 'theme=' + theme + ';path=/;max-age=' + (60 * 60 * 24 * 365);
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Sync stored theme
        var saved = localStorage.getItem('elimulink-theme');
        if (saved) setTheme(saved);

        document.querySelectorAll('.theme-toggle').forEach(function (toggle) {
            toggle.addEventListener('click', function () {
                var isDark = root.classList.contains('dark-mode');
                setTheme(isDark ? 'light' : 'dark');
            });
        });

        // Password show / hide
        document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = btn.parentNode.querySelector('input');
                if (!input) return;
                input.type = input.type === 'password' ? 'text' : 'password';
                btn.style.opacity = input.type === 'text' ? '1' : '0.6';
            });
        });

        // Mobile burger menu
        var burger = document.getElementById('navBurger');
        var nav = document.getElementById('mainNav');
        if (burger && nav) {
            burger.addEventListener('click', function () {
                nav.classList.toggle('open');
            });
        }

        // Simulated SMS / email sending
        document.querySelectorAll('[data-simulate]').forEach(function (btn) {
            btn.addEventListener('click', function (ev) {
                ev.preventDefault();
                var msg = btn.getAttribute('data-simulate') || 'Message sent (simulated).';
                var original = btn.textContent;
                btn.textContent = '✓ Sent (simulated)';
                btn.disabled = true;
                alert('📨 Simulation only — no real SMS/email is sent.\n\n' + msg);
                setTimeout(function () {
                    btn.textContent = original;
                    btn.disabled = false;
                }, 2500);
            });
        });

        // Auto-dismiss flash alerts
        document.querySelectorAll('.alert[data-auto]').forEach(function (el) {
            setTimeout(function () { el.style.display = 'none'; }, 4000);
        });

        // Confirm destructive actions
        document.querySelectorAll('[data-confirm]').forEach(function (el) {
            el.addEventListener('click', function (ev) {
                if (!confirm(el.getAttribute('data-confirm'))) ev.preventDefault();
            });
        });

        initDashboardTabs();
    });

    /* ----------------------------------------------------------------
       Dashboard tabs: sidebar links switch panels instead of scrolling
       ---------------------------------------------------------------- */
    function initDashboardTabs() {
        var links  = document.querySelectorAll('.dash-sidebar a[data-tab]');
        var panels = document.querySelectorAll('.tab-panel');
        if (!links.length || !panels.length) return;

        function activate(name) {
            var found = false;
            panels.forEach(function (p) {
                var on = p.getAttribute('data-tab') === name;
                p.classList.toggle('active', on);
                if (on) found = true;
            });
            if (!found) {
                // fall back to the first panel
                name = panels[0].getAttribute('data-tab');
                panels[0].classList.add('active');
            }
            links.forEach(function (l) {
                l.classList.toggle('active', l.getAttribute('data-tab') === name);
            });
            // keep the URL hash in sync (so POST-redirects with #tab work too)
            if (history.replaceState) {
                history.replaceState(null, '', '#' + name);
            }
            var main = document.querySelector('.dash-main');
            if (main) main.scrollIntoView({ block: 'start' });
        }

        links.forEach(function (l) {
            l.addEventListener('click', function (ev) {
                ev.preventDefault();
                activate(l.getAttribute('data-tab'));
            });
        });

        // Initial tab from URL hash (e.g. ...#news) or first panel
        var initial = (location.hash || '').replace('#', '');
        activate(initial || panels[0].getAttribute('data-tab'));

        // Let the "Select Child" dropdown preserve the active tab on reload
        var childSel = document.querySelector('select[name="child"][data-keep-tab]');
        if (childSel) {
            childSel.addEventListener('change', function () {
                var active = document.querySelector('.dash-sidebar a.active[data-tab]');
                var tab = active ? active.getAttribute('data-tab') : 'overview';
                window.location.href = 'parent_dashboard.php?child=' + this.value + '#' + tab;
            });
        }
    }
})();
