/**
 * AutoShare — JavaScript Vanilla (ES6)
 * Améliorations UX uniquement — les CRUD passent par les formulaires Blade.
 */
document.addEventListener('DOMContentLoaded', () => {
    initDeleteConfirmations();
    initImagePreviews();
    initSidebarToggle();
    initAjaxSearch();
    initNotificationBadge();
});

/** Confirmation de suppression */
function initDeleteConfirmations() {
    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.dataset.confirm || 'Confirmer la suppression ?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
}

/** Prévisualisation d'images uploadées */
function initImagePreviews() {
    document.querySelectorAll('[data-image-preview]').forEach((input) => {
        const targetId = input.dataset.imagePreview;
        const target = document.getElementById(targetId);
        if (!target) return;

        input.addEventListener('change', () => {
            const file = input.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                target.src = e.target.result;
                target.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });
    });
}

/** Toggle sidebar mobile */
function initSidebarToggle() {
    const toggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => sidebar.classList.toggle('show'));
    }
}

/** Recherche instantanée AJAX (pages avec data-ajax-search) */
function initAjaxSearch() {
    const form = document.querySelector('[data-ajax-search]');
    if (!form) return;

    const input = form.querySelector('input[name="search"]');
    const results = document.getElementById('ajax-search-results');
    if (!input || !results) return;

    let timeout;
    let controller;
    let lastQuery = input.value.trim();

    input.addEventListener('input', () => {
        const query = input.value.trim();
        if (query === lastQuery) return;

        clearTimeout(timeout);
        timeout = setTimeout(async () => {
            lastQuery = query;
            if (controller) controller.abort();
            controller = new AbortController();

            const params = new URLSearchParams(new FormData(form));
            try {
                const response = await fetch(`${form.action}?${params}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                    signal: controller.signal,
                });
                if (response.ok) {
                    results.innerHTML = await response.text();
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.warn('Recherche AJAX interrompue.');
                }
            }
        }, 500);
    });
}

/** Badge notifications (AJAX léger) */
function initNotificationBadge() {
    const badge = document.querySelector('[data-notification-count]');
    const endpoint = document.querySelector('meta[name="notifications-endpoint"]')?.content;
    if (!badge || !endpoint) return;

    fetch(endpoint, { headers: { Accept: 'application/json' } })
        .then((r) => r.json())
        .then((data) => {
            const count = data?.unread_count ?? data?.data?.unread_count ?? 0;
            badge.textContent = count;
            badge.classList.toggle('d-none', count === 0);
        })
        .catch(() => {});
}
