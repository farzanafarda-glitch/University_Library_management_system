/* University Library Management System - client-side helpers */

document.addEventListener('DOMContentLoaded', function () {
    // Mobile sidebar toggle
    const toggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('show');
    }
    if (toggle) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('show');
        });
    }
    if (overlay) overlay.addEventListener('click', closeSidebar);

    // Query accordions (SQL Queries page)
    document.querySelectorAll('.query-head').forEach(function (head) {
        head.addEventListener('click', function () {
            const body = head.nextElementSibling;
            if (!body || !body.classList.contains('query-body')) return;
            const opening = !body.classList.contains('open');
            document.querySelectorAll('.query-body.open').forEach(function (b) { b.classList.remove('open'); });
            if (opening) body.classList.add('open');
        });
    });

    // Generic tab switching: buttons with data-tab and panels with id
    document.querySelectorAll('[data-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-tab');
            const container = btn.closest('.card') || document;
            container.querySelectorAll('[data-tab]').forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            container.querySelectorAll('.tab-panel').forEach(function (p) {
                p.classList.toggle('active', p.id === 'tab-' + target);
            });
        });
    });

    // Confirm destructive actions
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (ev) {
            if (!window.confirm(el.getAttribute('data-confirm') || 'Are you sure?')) {
                ev.preventDefault();
            }
        });
    });

    // Auto-submit search filter changes
    document.querySelectorAll('[data-auto-submit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });

    // Dismiss alerts after 6 seconds
    document.querySelectorAll('.alert').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity .4s';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 400);
        }, 6000);
    });
});
