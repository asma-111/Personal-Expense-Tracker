<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Statistics';
include __DIR__ . '/../includes/header.php';
?>

<div class="app-layout">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php render_topbar('Statistics'); ?>

        <div class="page-body">

            <section class="panel">
                <div class="filters-grid filters-compact">
                    <div class="field">
                        <label for="stats-month">Month</label>
                        <input type="month" id="stats-month" value="<?= e(date('Y-m')) ?>">
                    </div>

                    <div class="field">
                        <label for="stats-type">Breakdown of</label>
                        <select id="stats-type">
                            <option value="expense">Expenses</option>
                            <option value="income">Income</option>
                        </select>
                    </div>

                    <div class="field field-action">
                        <button type="button" class="btn btn-secondary" id="stats-all">All time</button>
                    </div>
                </div>
            </section>

            <section class="stats-grid">
                <article class="stat-card stat-income">
                    <div class="stat-icon">↓</div>
                    <div>
                        <p class="stat-label">Income</p>
                        <p class="stat-value" id="stat-income">—</p>
                    </div>
                </article>

                <article class="stat-card stat-expense">
                    <div class="stat-icon">↑</div>
                    <div>
                        <p class="stat-label">Expenses</p>
                        <p class="stat-value" id="stat-expense">—</p>
                    </div>
                </article>

                <article class="stat-card stat-balance" id="stat-balance-card">
                    <div class="stat-icon">＝</div>
                    <div>
                        <p class="stat-label">Balance</p>
                        <p class="stat-value" id="stat-balance">—</p>
                    </div>
                </article>
            </section>

            <section class="charts-grid">
                <article class="panel">
                    <div class="panel-header"><h3 id="pie-title">Breakdown by category</h3></div>
                    <div class="chart-box">
                        <canvas id="expensePieChart" data-endpoint="../api/statistics.php"></canvas>
                        <p class="empty-state hidden">No data for this period.</p>
                    </div>
                </article>

                <article class="panel">
                    <div class="panel-header"><h3>Income vs expenses (6 months)</h3></div>
                    <div class="chart-box">
                        <canvas id="monthlyBarChart" data-endpoint="../api/statistics.php"></canvas>
                        <p class="empty-state hidden">No data for the last 6 months.</p>
                    </div>
                </article>
            </section>

            <section class="panel">
                <div class="panel-header"><h3>Details by category</h3></div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th class="text-right">Total</th>
                                <th class="text-right">Share</th>
                            </tr>
                        </thead>
                        <tbody id="breakdown-body">
                            <tr><td colspan="3" class="table-empty">Loading…</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
