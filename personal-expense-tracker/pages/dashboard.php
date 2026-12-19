<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user_id'];

// Totaux généraux : R, D et S = R - D
$stmt = $pdo->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount END), 0) AS income,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount END), 0) AS expense
     FROM transactions
     WHERE user_id = ?"
);
$stmt->execute([$userId]);
$totals = $stmt->fetch();
$income = (float) $totals['income'];
$expense = (float) $totals['expense'];
$balance = $income - $expense;

// Totaux du mois en cours
[$monthStart, $monthEnd] = month_range(date('Y-m'));
$stmt = $pdo->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount END), 0) AS income,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount END), 0) AS expense
     FROM transactions
     WHERE user_id = ? AND transaction_date >= ? AND transaction_date < ?"
);
$stmt->execute([$userId, $monthStart, $monthEnd]);
$month = $stmt->fetch();
$monthIncome = (float) $month['income'];
$monthExpense = (float) $month['expense'];

// 5 dernières transactions
$stmt = $pdo->prepare(
    'SELECT t.amount, t.description, t.type, t.transaction_date, c.name AS category_name
     FROM transactions t
     JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
     WHERE t.user_id = ?
     ORDER BY t.transaction_date DESC, t.id DESC
     LIMIT 5'
);
$stmt->execute([$userId]);
$recent = $stmt->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="app-layout">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php render_topbar('Dashboard'); ?>

        <div class="page-body">

            <section class="stats-grid">
                <article class="stat-card stat-income">
                    <div class="stat-icon">↓</div>
                    <div>
                        <p class="stat-label">Income</p>
                        <p class="stat-value"><?= format_money($income) ?></p>
                        <p class="stat-sub">This month: <?= format_money($monthIncome) ?></p>
                    </div>
                </article>

                <article class="stat-card stat-expense">
                    <div class="stat-icon">↑</div>
                    <div>
                        <p class="stat-label">Expenses</p>
                        <p class="stat-value"><?= format_money($expense) ?></p>
                        <p class="stat-sub">This month: <?= format_money($monthExpense) ?></p>
                    </div>
                </article>

                <article class="stat-card stat-balance <?= $balance < 0 ? 'is-negative' : '' ?>">
                    <div class="stat-icon">＝</div>
                    <div>
                        <p class="stat-label">Available balance</p>
                        <p class="stat-value"><?= format_money($balance) ?></p>
                        <p class="stat-sub">Income − Expenses</p>
                    </div>
                </article>
            </section>

            <section class="charts-grid">
                <article class="panel">
                    <div class="panel-header"><h3>Expenses by category</h3></div>
                    <div class="chart-box">
                        <canvas id="expensePieChart" data-endpoint="../api/statistics.php"></canvas>
                        <p class="empty-state hidden">No expenses recorded yet.</p>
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
                <div class="panel-header">
                    <h3>Recent transactions</h3>
                    <a class="link" href="transactions.php">View all</a>
                </div>

                <?php if (!$recent): ?>
                    <p class="empty-state">
                        No transactions yet.
                        <a href="add-transaction.php">Add your first one</a>.
                    </p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Category</th>
                                    <th class="text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent as $t): ?>
                                    <tr>
                                        <td><?= e(format_date($t['transaction_date'])) ?></td>
                                        <td><?= $t['description'] !== null && $t['description'] !== ''
                                                ? e($t['description'])
                                                : '<span class="muted">—</span>' ?></td>
                                        <td><?= e($t['category_name']) ?></td>
                                        <td class="text-right amount amount-<?= e($t['type']) ?>">
                                            <?= $t['type'] === 'income' ? '+' : '−' ?><?= format_money($t['amount']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
