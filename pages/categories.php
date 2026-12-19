<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Categories';
include __DIR__ . '/../includes/header.php';
?>

<div class="app-layout">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php render_topbar('Categories'); ?>

        <div class="page-body" id="categories-app" data-endpoint="../api/categories.php">

            <section class="panel">
                <div class="panel-header"><h3>New category</h3></div>

                <form id="category-form" class="inline-form" data-validate data-ajax novalidate>
                    <div class="field">
                        <label for="category-name">Name</label>
                        <input type="text" id="category-name" name="name" maxlength="100"
                               placeholder="e.g. Subscriptions" required>
                    </div>

                    <div class="field">
                        <label for="category-type">Type</label>
                        <select id="category-type" name="type" required>
                            <option value="expense">Expense</option>
                            <option value="income">Income</option>
                        </select>
                    </div>

                    <div class="field field-action">
                        <button type="submit" class="btn btn-primary">Add category</button>
                    </div>
                </form>
            </section>

            <section class="grid-2">
                <article class="panel">
                    <div class="panel-header"><h3>Expense categories</h3></div>
                    <ul class="category-list" id="expense-categories">
                        <li class="empty-state">Loading…</li>
                    </ul>
                </article>

                <article class="panel">
                    <div class="panel-header"><h3>Income categories</h3></div>
                    <ul class="category-list" id="income-categories">
                        <li class="empty-state">Loading…</li>
                    </ul>
                </article>
            </section>

        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
