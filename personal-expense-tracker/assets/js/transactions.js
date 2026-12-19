/* ==========================================================
   transactions.js — gestion des opérations
   - formulaire d'ajout / modification (add-transaction.php)
   - liste filtrable avec suppression (transactions.php)
   Dépend de main.js (window.App).
   ========================================================== */

(function () {
    'use strict';

    /* ---------- Formulaire ajout / modification ---------- */

    function initTransactionForm() {
        const form = document.getElementById('transaction-form');
        if (!form) return;

        const endpoint = form.dataset.endpoint;
        const categoriesEndpoint = form.dataset.categoriesEndpoint;
        const select = form.elements.category_id;
        const submit = document.getElementById('transaction-submit');
        let preselected = form.dataset.category || '';

        function currentType() {
            return form.querySelector('input[name="type"]:checked').value;
        }

        async function loadCategories() {
            select.disabled = true;
            select.innerHTML = '<option value="">Loading…</option>';

            try {
                const data = await App.api(categoriesEndpoint + '?type=' + currentType());
                const options = data.categories
                    .map(function (c) {
                        return '<option value="' + c.id + '">' + App.escapeHtml(c.name) + '</option>';
                    })
                    .join('');

                select.innerHTML = '<option value="">Choose a category</option>' + options;

                if (preselected) {
                    select.value = preselected;
                    preselected = '';
                }
            } catch (err) {
                select.innerHTML = '<option value="">Could not load categories</option>';
                App.toast(err.message, 'error');
            } finally {
                select.disabled = false;
            }
        }

        form.querySelectorAll('input[name="type"]').forEach(function (radio) {
            radio.addEventListener('change', loadCategories);
        });

        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (window.Validation && !window.Validation.validateForm(form)) return;

            const id = form.dataset.id;
            const payload = {
                type: currentType(),
                category_id: Number(select.value),
                amount: form.elements.amount.value,
                description: form.elements.description.value.trim(),
                transaction_date: form.elements.transaction_date.value,
            };
            if (id) payload.id = Number(id);

            submit.disabled = true;

            try {
                const result = await App.api(endpoint, {
                    method: id ? 'PUT' : 'POST',
                    body: payload,
                });
                App.toast(result.message);
                setTimeout(function () {
                    window.location.href = form.dataset.redirect;
                }, 500);
            } catch (err) {
                App.toast(err.message, 'error');
                submit.disabled = false;
            }
        });

        loadCategories();
    }

    /* ---------- Liste des transactions ---------- */

    function initTransactionsList() {
        const root = document.getElementById('transactions-app');
        if (!root) return;

        const endpoint = root.dataset.endpoint;
        const categoriesEndpoint = root.dataset.categoriesEndpoint;
        const form = document.getElementById('filters-form');
        const body = document.getElementById('transactions-body');
        const typeSelect = document.getElementById('f-type');
        const categorySelect = document.getElementById('f-category');
        const resetButton = document.getElementById('filters-reset');

        const sumIncome = document.getElementById('sum-income');
        const sumExpense = document.getElementById('sum-expense');
        const sumBalance = document.getElementById('sum-balance');
        const sumCount = document.getElementById('sum-count');

        let categories = [];
        let requestId = 0;
        let searchTimer = null;

        /* Catégories du filtre : limitées au type choisi */
        function fillCategoryFilter() {
            const type = typeSelect.value;
            const previous = categorySelect.value;

            const items = categories.filter(function (c) {
                return !type || c.type === type;
            });

            categorySelect.innerHTML =
                '<option value="">All</option>' +
                items
                    .map(function (c) {
                        const suffix = type ? '' : ' (' + (c.type === 'income' ? 'income' : 'expense') + ')';
                        return '<option value="' + c.id + '">' + App.escapeHtml(c.name + suffix) + '</option>';
                    })
                    .join('');

            if (items.some(function (c) { return String(c.id) === previous; })) {
                categorySelect.value = previous;
            }
        }

        function buildQuery() {
            const params = new URLSearchParams();
            new FormData(form).forEach(function (value, key) {
                const clean = String(value).trim();
                if (clean !== '') params.append(key, clean);
            });
            return params.toString();
        }

        function renderRows(transactions) {
            if (!transactions.length) {
                body.innerHTML = '<tr><td colspan="6" class="table-empty">No transactions found.</td></tr>';
                return;
            }

            body.innerHTML = transactions
                .map(function (t) {
                    const isIncome = t.type === 'income';
                    const description = t.description
                        ? App.escapeHtml(t.description)
                        : '<span class="muted">—</span>';

                    return (
                        '<tr>' +
                        '<td>' + App.formatDate(t.transaction_date) + '</td>' +
                        '<td>' + description + '</td>' +
                        '<td>' + App.escapeHtml(t.category_name) + '</td>' +
                        '<td><span class="badge badge-' + t.type + '">' + (isIncome ? 'Income' : 'Expense') + '</span></td>' +
                        '<td class="text-right amount amount-' + t.type + '">' +
                        (isIncome ? '+' : '−') + App.formatMoney(t.amount) + '</td>' +
                        '<td class="actions">' +
                        '<a class="btn btn-secondary btn-sm" href="add-transaction.php?id=' + t.id + '">Edit</a>' +
                        '<button type="button" class="btn btn-danger btn-sm" data-action="delete" data-id="' + t.id + '">Delete</button>' +
                        '</td></tr>'
                    );
                })
                .join('');
        }

        function renderSummary(data) {
            sumIncome.textContent = App.formatMoney(data.totals.income);
            sumExpense.textContent = App.formatMoney(data.totals.expense);
            sumBalance.textContent = App.formatMoney(data.totals.balance);
            sumBalance.className = data.totals.balance < 0 ? 'amount-expense' : '';
            sumCount.textContent = data.count;
        }

        async function load() {
            const current = ++requestId;
            const query = buildQuery();

            try {
                const data = await App.api(endpoint + (query ? '?' + query : ''));
                if (current !== requestId) return; // une requête plus récente est partie
                renderRows(data.transactions);
                renderSummary(data);
            } catch (err) {
                if (current !== requestId) return;
                body.innerHTML = '<tr><td colspan="6" class="table-empty">Could not load transactions.</td></tr>';
                App.toast(err.message, 'error');
            }
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
        });

        // Recherche texte : on attend la fin de la saisie
        form.addEventListener('input', function (event) {
            if (event.target.name === 'search') {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(load, 300);
            }
        });

        // Autres filtres : application immédiate
        form.addEventListener('change', function (event) {
            if (event.target === typeSelect) fillCategoryFilter();
            if (event.target.name !== 'search') load();
        });

        resetButton.addEventListener('click', function () {
            form.reset();
            fillCategoryFilter();
            load();
        });

        body.addEventListener('click', async function (event) {
            const button = event.target.closest('button[data-action="delete"]');
            if (!button) return;

            if (!window.confirm('Delete this transaction? This cannot be undone.')) return;

            button.disabled = true;
            try {
                const result = await App.api(endpoint + '?id=' + button.dataset.id, { method: 'DELETE' });
                App.toast(result.message);
                load(); // le solde est recalculé par le serveur
            } catch (err) {
                App.toast(err.message, 'error');
                button.disabled = false;
            }
        });

        async function init() {
            try {
                const data = await App.api(categoriesEndpoint);
                categories = data.categories;
                fillCategoryFilter();
            } catch (err) {
                App.toast(err.message, 'error');
            }
            load();
        }

        init();
    }

    document.addEventListener('DOMContentLoaded', function () {
        initTransactionForm();
        initTransactionsList();
    });
})();
