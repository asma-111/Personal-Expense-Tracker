/* ==========================================================
   main.js — interactions générales
   - window.App : helpers partagés (api, formatMoney, toast…)
   - menu mobile
   - page Categories
   ========================================================== */

(function () {
    'use strict';

    const base = document.body.dataset.base || '../';

    function csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : '';
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    const moneyFormatter = new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    function formatMoney(amount) {
        return moneyFormatter.format(Number(amount) || 0) + ' DH';
    }

    /** 2026-12-05 → 05/12/2026 */
    function formatDate(isoDate) {
        const parts = String(isoDate).split('-');
        return parts.length === 3 ? parts.reverse().join('/') : isoDate;
    }

    function toast(message, type) {
        let container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }

        const el = document.createElement('div');
        el.className = 'toast toast-' + (type === 'error' ? 'error' : 'success');
        el.setAttribute('role', 'status');
        el.textContent = message;
        container.appendChild(el);

        setTimeout(function () {
            el.remove();
        }, 4000);
    }

    /**
     * Appel JSON vers l'API.
     * Ajoute le jeton CSRF pour les requêtes qui modifient les données,
     * redirige vers la connexion si la session a expiré.
     */
    async function api(url, options) {
        options = options || {};
        const method = options.method || 'GET';

        const init = {
            method: method,
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        };

        if (method !== 'GET') {
            init.headers['Content-Type'] = 'application/json';
            init.headers['X-CSRF-Token'] = csrfToken();
            if (options.body !== undefined) {
                init.body = JSON.stringify(options.body);
            }
        }

        let response;
        try {
            response = await fetch(url, init);
        } catch (err) {
            throw new Error('Network error. Please check your connection.');
        }

        let data = null;
        try {
            data = await response.json();
        } catch (err) {
            /* réponse non JSON */
        }

        if (response.status === 401) {
            window.location.href = base + 'auth/login.php';
            throw new Error('Session expired.');
        }

        if (!response.ok) {
            throw new Error((data && data.error) || 'Something went wrong.');
        }

        return data;
    }

    window.App = {
        api: api,
        escapeHtml: escapeHtml,
        formatMoney: formatMoney,
        formatDate: formatDate,
        toast: toast,
    };

    /* ---------- Menu mobile ---------- */

    function initMobileMenu() {
        const toggle = document.getElementById('menu-toggle');
        const backdrop = document.getElementById('sidebar-backdrop');
        if (!toggle) return;

        toggle.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                document.body.classList.remove('sidebar-open');
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                document.body.classList.remove('sidebar-open');
            }
        });
    }

    /* ---------- Page Categories ---------- */

    function initCategories() {
        const root = document.getElementById('categories-app');
        if (!root) return;

        const endpoint = root.dataset.endpoint;
        const form = document.getElementById('category-form');
        const lists = {
            income: document.getElementById('income-categories'),
            expense: document.getElementById('expense-categories'),
        };

        function render(categories) {
            ['income', 'expense'].forEach(function (type) {
                const items = categories.filter(function (c) {
                    return c.type === type;
                });

                if (!items.length) {
                    lists[type].innerHTML = '<li class="empty-state">No categories yet.</li>';
                    return;
                }

                lists[type].innerHTML = items
                    .map(function (c) {
                        return (
                            '<li data-id="' + c.id + '" data-name="' + escapeHtml(c.name) + '">' +
                            '<div><span class="cat-name">' + escapeHtml(c.name) + '</span>' +
                            '<small>' + c.transactions_count + ' transaction(s)</small></div>' +
                            '<div class="row-actions">' +
                            '<button type="button" class="btn btn-secondary btn-sm" data-action="rename">Rename</button>' +
                            '<button type="button" class="btn btn-danger btn-sm" data-action="delete">Delete</button>' +
                            '</div></li>'
                        );
                    })
                    .join('');
            });
        }

        async function load() {
            try {
                const data = await api(endpoint);
                render(data.categories);
            } catch (err) {
                toast(err.message, 'error');
            }
        }

        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (window.Validation && !window.Validation.validateForm(form)) return;

            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;

            try {
                const result = await api(endpoint, {
                    method: 'POST',
                    body: {
                        name: form.elements.name.value.trim(),
                        type: form.elements.type.value,
                    },
                });
                toast(result.message);
                form.elements.name.value = '';
                load();
            } catch (err) {
                toast(err.message, 'error');
            } finally {
                button.disabled = false;
            }
        });

        root.addEventListener('click', async function (event) {
            const button = event.target.closest('button[data-action]');
            if (!button) return;

            const item = button.closest('li');
            const id = Number(item.dataset.id);
            const name = item.dataset.name;

            try {
                if (button.dataset.action === 'rename') {
                    const newName = window.prompt('New category name:', name);
                    if (newName === null || newName.trim() === '' || newName.trim() === name) return;

                    const result = await api(endpoint, {
                        method: 'PUT',
                        body: { id: id, name: newName.trim() },
                    });
                    toast(result.message);
                } else if (button.dataset.action === 'delete') {
                    if (!window.confirm('Delete the category "' + name + '"?')) return;

                    const result = await api(endpoint + '?id=' + id, { method: 'DELETE' });
                    toast(result.message);
                }
                load();
            } catch (err) {
                toast(err.message, 'error');
            }
        });

        load();
    }

    document.addEventListener('DOMContentLoaded', function () {
        initMobileMenu();
        initCategories();
    });
})();
