<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Transactions';
include __DIR__ . '/../includes/header.php';
?>

<div class="app-layout">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php render_topbar('Transactions'); ?>

        <div class="page-body" id="transactions-app"
             data-endpoint="../api/transactions.php"
             data-categories-endpoint="../api/categories.php">

            <section class="panel">
                <form id="filters-form" class="filters-grid" autocomplete="off">
                    <div class="field">
                        <label for="f-search">Search</label>
                        <input type="search" id="f-search" name="search"
                               placeholder="Description or category">
                    </div>

                    <div class="field">
                        <label for="f-type">Type</label>
                        <select id="f-type" name="type">
                            <option value="">All</option>
                            <option value="income">Income</option>
                            <option value="expense">Expense</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="f-category">Category</label>
                        <select id="f-category" name="category_id">
                            <option value="">All</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="f-month">Month</label>
                        <input type="month" id="f-month" name="month">
                    </div>

                    <div class="field">
                        <label for="f-from">From</label>
                        <input type="date" id="f-from" name="date_from">
                    </div>

                    <div class="field">
                        <label for="f-to">To</label>
                        <input type="date" id="f-to" name="date_to">
                    </div>

                    <div class="field field-action">
                        <button type="button" class="btn btn-secondary" id="filters-reset">Reset</button>
                    </div>
                </form>
            </section>

            <section class="summary-row">
                <div class="summary-chip">
                    <span>Income</span><strong id="sum-income" class="amount-income">—</strong>
                </div>
                <div class="summary-chip">
                    <span>Expenses</span><strong id="sum-expense" class="amount-expense">—</strong>
                </div>
                <div class="summary-chip">
                    <span>Balance</span><strong id="sum-balance">—</strong>
                </div>
                <div class="summary-chip">
                    <span>Results</span><strong id="sum-count">—</strong>
                </div>
            </section>

            <section class="panel">
                <div class="panel-header">
                    <h3>History</h3>
                    <a class="btn btn-primary btn-sm" href="add-transaction.php">＋ Add transaction</a>
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Category</th>
                                <th>Type</th>
                                <th class="text-right">Amount</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="transactions-body">
                            <tr><td colspan="6" class="table-empty">Loading…</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
