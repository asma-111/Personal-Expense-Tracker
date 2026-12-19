/* ==========================================================
   charts.js — graphiques Chart.js
   - Pie chart  : répartition par catégorie  (#expensePieChart)
   - Bar chart  : revenus vs dépenses / mois (#monthlyBarChart)
   Utilisé par le dashboard et la page Statistics.
   ========================================================== */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const pieCanvas = document.getElementById('expensePieChart');
        const barCanvas = document.getElementById('monthlyBarChart');
        if (!pieCanvas && !barCanvas) return;

        if (typeof Chart === 'undefined') {
            App.toast('Charts could not be loaded (Chart.js unavailable).', 'error');
            return;
        }

        const endpoint = (pieCanvas || barCanvas).dataset.endpoint;
        const monthInput = document.getElementById('stats-month');
        const typeSelect = document.getElementById('stats-type');
        const allTimeButton = document.getElementById('stats-all');
        const pieTitle = document.getElementById('pie-title');

        const palette = [
            '#4f46e5', '#16a34a', '#f59e0b', '#dc2626', '#0ea5e9',
            '#a855f7', '#14b8a6', '#f97316', '#64748b', '#ec4899',
        ];

        let pieChart = null;
        let barChart = null;

        function setEmpty(canvas, isEmpty) {
            canvas.classList.toggle('hidden', isEmpty);
            const message = canvas.parentElement.querySelector('.empty-state');
            if (message) message.classList.toggle('hidden', !isEmpty);
        }

        function monthLabel(key) {
            const parts = key.split('-');
            return new Date(Number(parts[0]), Number(parts[1]) - 1, 1).toLocaleDateString('en-GB', {
                month: 'short',
                year: 'numeric',
            });
        }

        function renderPie(data) {
            if (!pieCanvas) return;

            if (pieChart) {
                pieChart.destroy();
                pieChart = null;
            }

            const items = data.by_category;
            setEmpty(pieCanvas, items.length === 0);
            if (!items.length) return;

            pieChart = new Chart(pieCanvas, {
                type: 'pie',
                data: {
                    labels: items.map(function (i) { return i.category; }),
                    datasets: [{
                        data: items.map(function (i) { return i.total; }),
                        backgroundColor: items.map(function (_, idx) { return palette[idx % palette.length]; }),
                        borderColor: '#fff',
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    const item = items[ctx.dataIndex];
                                    return ' ' + item.category + ': ' + App.formatMoney(item.total) +
                                        ' (' + item.percentage + '%)';
                                },
                            },
                        },
                    },
                },
            });
        }

        function renderBar(data) {
            if (!barCanvas) return;

            if (barChart) {
                barChart.destroy();
                barChart = null;
            }

            const m = data.monthly;
            const hasData = m.income.concat(m.expense).some(function (v) { return v > 0; });
            setEmpty(barCanvas, !hasData);
            if (!hasData) return;

            barChart = new Chart(barCanvas, {
                type: 'bar',
                data: {
                    labels: m.labels.map(monthLabel),
                    datasets: [
                        { label: 'Income', data: m.income, backgroundColor: '#16a34a', borderRadius: 4 },
                        { label: 'Expenses', data: m.expense, backgroundColor: '#dc2626', borderRadius: 4 },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    return ' ' + ctx.dataset.label + ': ' + App.formatMoney(ctx.parsed.y);
                                },
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function (value) { return value.toLocaleString('fr-FR'); },
                            },
                        },
                    },
                },
            });
        }

        function renderSummary(data) {
            const income = document.getElementById('stat-income');
            const expense = document.getElementById('stat-expense');
            const balance = document.getElementById('stat-balance');
            const balanceCard = document.getElementById('stat-balance-card');

            if (income) income.textContent = App.formatMoney(data.totals.income);
            if (expense) expense.textContent = App.formatMoney(data.totals.expense);
            if (balance) balance.textContent = App.formatMoney(data.totals.balance);
            if (balanceCard) balanceCard.classList.toggle('is-negative', data.totals.balance < 0);

            if (pieTitle) {
                pieTitle.textContent = data.type === 'income'
                    ? 'Income by category'
                    : 'Expenses by category';
            }

            const tbody = document.getElementById('breakdown-body');
            if (tbody) {
                if (!data.by_category.length) {
                    tbody.innerHTML = '<tr><td colspan="3" class="table-empty">No data for this period.</td></tr>';
                } else {
                    tbody.innerHTML = data.by_category
                        .map(function (row) {
                            return '<tr><td>' + App.escapeHtml(row.category) + '</td>' +
                                '<td class="text-right amount">' + App.formatMoney(row.total) + '</td>' +
                                '<td class="text-right">' + row.percentage + ' %</td></tr>';
                        })
                        .join('');
                }
            }
        }

        async function load() {
            const params = new URLSearchParams();
            if (monthInput && monthInput.value) params.set('month', monthInput.value);
            params.set('type', typeSelect ? typeSelect.value : 'expense');
            params.set('months', '6');

            try {
                const data = await App.api(endpoint + '?' + params.toString());
                renderPie(data);
                renderBar(data);
                renderSummary(data);
            } catch (err) {
                App.toast(err.message, 'error');
            }
        }

        if (monthInput) monthInput.addEventListener('change', load);
        if (typeSelect) typeSelect.addEventListener('change', load);
        if (allTimeButton) {
            allTimeButton.addEventListener('click', function () {
                monthInput.value = '';
                load();
            });
        }

        load();
    });
})();
