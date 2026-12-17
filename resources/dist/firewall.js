/*
 * Laravel Firewall dashboard. Hand-written, no dependencies.
 * Everything here is an enhancement: every action also works as a plain form post or link.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'firewall-theme';
    var root = document.documentElement;

    root.classList.add('fw-js');

    // ---- Theme: set before first paint (this script is loaded in <head>) ----
    function storedTheme() {
        try { return localStorage.getItem(STORAGE_KEY); } catch (e) { return null; }
    }

    function systemTheme() {
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function applyTheme(theme) {
        root.setAttribute('data-theme', theme);
        var buttons = document.querySelectorAll('[data-fw-theme-toggle]');
        buttons.forEach(function (button) {
            button.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
        });
    }

    applyTheme(storedTheme() || systemTheme());

    if (window.matchMedia) {
        var media = window.matchMedia('(prefers-color-scheme: dark)');
        var onSystemChange = function (event) {
            if (!storedTheme()) { applyTheme(event.matches ? 'dark' : 'light'); }
        };
        if (media.addEventListener) { media.addEventListener('change', onSystemChange); }
    }

    function ready(fn) {
        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', fn); } else { fn(); }
    }

    ready(function () {
        // Re-sync pressed state now that the buttons exist.
        applyTheme(root.getAttribute('data-theme') || 'light');

        // ---- Theme toggle ----
        document.addEventListener('click', function (event) {
            var toggle = event.target.closest('[data-fw-theme-toggle]');
            if (!toggle) { return; }
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            try { localStorage.setItem(STORAGE_KEY, next); } catch (e) { /* storage unavailable */ }
            applyTheme(next);
        });

        // ---- Mobile navigation ----
        var shell = document.querySelector('.fw-shell');
        var menuButton = document.querySelector('[data-fw-menu]');

        function setNav(open) {
            if (!shell || !menuButton) { return; }
            if (open) { shell.setAttribute('data-nav-open', ''); } else { shell.removeAttribute('data-nav-open'); }
            menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        if (menuButton) {
            menuButton.addEventListener('click', function () { setNav(!shell.hasAttribute('data-nav-open')); });
        }

        document.addEventListener('click', function (event) {
            if (event.target.closest('.fw-scrim')) { setNav(false); }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && shell && shell.hasAttribute('data-nav-open')) {
                setNav(false);
                if (menuButton) { menuButton.focus(); }
            }
        });

        // ---- Dialogs and drawers (native <dialog>) ----
        document.addEventListener('click', function (event) {
            var opener = event.target.closest('[data-fw-open]');
            if (opener) {
                var dialog = document.getElementById(opener.getAttribute('data-fw-open'));
                if (dialog && typeof dialog.showModal === 'function') {
                    event.preventDefault();
                    dialog.showModal();
                }
                return;
            }

            var closer = event.target.closest('[data-fw-close]');
            if (closer) {
                var parent = closer.closest('dialog');
                if (parent) { event.preventDefault(); parent.close(); }
                return;
            }

            // Click on the backdrop closes the dialog.
            if (event.target.tagName === 'DIALOG' && event.target.hasAttribute('open')) {
                event.target.close();
            }
        });

        // ---- Toasts ----
        document.addEventListener('click', function (event) {
            var dismiss = event.target.closest('[data-fw-dismiss]');
            if (dismiss) {
                var toast = dismiss.closest('.fw-toast');
                if (toast) { toast.remove(); }
            }
        });

        document.querySelectorAll('.fw-toast[data-fw-autohide]').forEach(function (toast) {
            window.setTimeout(function () { toast.remove(); }, 6000);
        });


        // ---- Confirm before a destructive submit ----
        var confirmDialog = document.getElementById('fw-confirm');
        var pending = null;

        document.addEventListener('click', function (event) {
            var trigger = event.target.closest('[data-fw-confirm]');
            if (!trigger || !confirmDialog || typeof confirmDialog.showModal !== 'function') { return; }
            event.preventDefault();
            pending = trigger;
            var text = confirmDialog.querySelector('[data-fw-confirm-text]');
            var message = trigger.getAttribute('data-fw-confirm');
            var count = document.querySelector('[data-fw-bulk-count]');
            if (trigger.closest('[data-fw-bulk]') && count) { message = message.replace(':count', count.textContent); }
            if (text) { text.textContent = message; }
            confirmDialog.showModal();
        });

        document.addEventListener('click', function (event) {
            if (!event.target.closest('[data-fw-confirm-yes]') || !pending) { return; }
            var trigger = pending;
            pending = null;
            confirmDialog.close();
            if (trigger.form && trigger.form.requestSubmit) { trigger.form.requestSubmit(trigger); } else if (trigger.form) { trigger.form.submit(); }
        });

        // ---- Bulk selection ----
        var bulk = document.querySelector('[data-fw-bulk]');
        if (bulk) {
            var boxes = function () { return Array.prototype.slice.call(document.querySelectorAll('[data-fw-select]')); };
            var master = document.querySelector('[data-fw-select-all]');
            var bar = bulk.querySelector('.fw-bulkbar');
            var counter = bulk.querySelector('[data-fw-bulk-count]');
            var refresh = function () {
                var all = boxes();
                var checked = all.filter(function (box) { return box.checked; }).length;
                if (counter) { counter.textContent = checked; }
                if (bar) { bar.classList.toggle('is-active', checked > 0); }
                if (master) { master.checked = checked > 0 && checked === all.length; master.indeterminate = checked > 0 && checked < all.length; }
            };
            document.addEventListener('change', function (event) {
                if (event.target === master) {
                    boxes().forEach(function (box) { box.checked = master.checked; });
                }
                if (event.target === master || event.target.hasAttribute('data-fw-select')) { refresh(); }
            });
            refresh();
        }

        // ---- Expiry presets ----
        document.addEventListener('change', function (event) {
            var select = event.target.closest('[data-fw-expiry-preset]');
            if (!select) { return; }
            var input = document.getElementById(select.getAttribute('data-fw-expiry-preset'));
            if (!input) { return; }
            var hours = { '1h': 1, '24h': 24, '7d': 168 }[select.value];
            if (select.value === 'never') { input.value = ''; return; }
            if (!hours) { return; }
            var when = new Date(Date.now() + hours * 3600000);
            var pad = function (n) { return (n < 10 ? '0' : '') + n; };
            input.value = when.getFullYear() + '-' + pad(when.getMonth() + 1) + '-' + pad(when.getDate()) + 'T' + pad(when.getHours()) + ':' + pad(when.getMinutes());
        });

        // ---- Import preview (a rough check; the server has the final say) ----
        function looksValid(value) {
            var parts = value.split('/');
            if (parts.length > 2) { return false; }
            var address = parts[0];
            var mask = parts.length === 2 ? parts[1] : null;
            if (mask !== null && !/^\d{1,3}$/.test(mask)) { return false; }
            if (/^\d{1,3}(\.\d{1,3}){3}$/.test(address)) {
                var ok = address.split('.').every(function (octet) { return Number(octet) <= 255; });
                return ok && (mask === null || Number(mask) <= 32);
            }
            if (address.indexOf(':') !== -1 && /^[0-9a-fA-F:.]+$/.test(address) && (address.match(/::/g) || []).length <= 1) {
                return mask === null || Number(mask) <= 128;
            }
            return false;
        }

        document.querySelectorAll('[data-fw-import]').forEach(function (box) {
            var area = box.querySelector('[data-fw-import-text]');
            var out = box.querySelector('[data-fw-import-preview]');
            if (!area || !out) { return; }
            var update = function () {
                var lines = area.value.split(/\r?\n/).map(function (l) { return l.trim(); }).filter(Boolean);
                if (!lines.length) { out.textContent = out.getAttribute('data-empty'); return; }
                var seen = {}, valid = 0, duplicate = 0, invalid = 0;
                lines.forEach(function (line) {
                    var value = line.split(',')[0].trim();
                    if (!looksValid(value)) { invalid++; } else if (seen[value]) { duplicate++; } else { seen[value] = true; valid++; }
                });
                out.textContent = out.getAttribute('data-template').replace(':valid', valid).replace(':duplicate', duplicate).replace(':invalid', invalid);
            };
            area.addEventListener('input', update);
            update();
        });

        // ---- Keyboard shortcuts: g o / g l / g r / g s to go, / to search, ? for help ----
        var goKey = null, goTimer = null;
        document.addEventListener('keydown', function (event) {
            if (event.ctrlKey || event.metaKey || event.altKey) { return; }
            var target = event.target;
            var typing = target && (/^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName) || target.isContentEditable);
            if (typing || document.querySelector('dialog[open]')) { return; }

            if (goKey) {
                var pages = { o: 'overview', l: 'logs', r: 'rules', s: 'system' };
                var link = pages[event.key] ? document.querySelector('[data-fw-nav="' + pages[event.key] + '"]') : null;
                goKey = null;
                window.clearTimeout(goTimer);
                if (link) { event.preventDefault(); window.location.href = link.href; }
                return;
            }

            if (event.key === 'g') {
                goKey = true;
                goTimer = window.setTimeout(function () { goKey = null; }, 1000);
            } else if (event.key === '/') {
                var search = document.querySelector('main input[type="search"]');
                if (search) { event.preventDefault(); search.focus(); }
            } else if (event.key === '?') {
                var help = document.getElementById('fw-help');
                if (help && typeof help.showModal === 'function') { event.preventDefault(); help.showModal(); }
            }
        });

        // ---- Copy to clipboard ----
        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-fw-copy]');
            if (!button) { return; }
            var text = button.getAttribute('data-fw-copy');
            var done = function () {
                var original = button.getAttribute('title');
                button.setAttribute('title', button.getAttribute('data-fw-copied') || 'Copied');
                window.setTimeout(function () { button.setAttribute('title', original); }, 1500);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done, function () {});
            }
        });
    });
})();
