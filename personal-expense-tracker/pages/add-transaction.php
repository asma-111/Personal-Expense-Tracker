<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user_id'];

// Mode modification : add-transaction.php?id=12
$editId = (int) ($_GET['id'] ?? 0);
$tx = null;

if ($editId > 0) {
    $stmt = $pdo->prepare(
        'SELECT id, category_id, amount, description, type, transaction_date
         FROM transactions WHERE id = ? AND user_id = ?'
    );
    $stmt->execute([$editId, $userId]);
    $tx = $stmt->fetch();

    if (!$tx) {
        header('Location: transactions.php');
        exit;
    }
}

$type = $tx['type'] ?? 'expense';
$title = $tx ? 'Edit transaction' : 'Add transaction';

$pageTitle = $title;
include __DIR__ . '/../includes/header.php';
?>

<div class="app-layout">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?php render_topbar($title); ?>

        <div class="page-body">
            <section class="panel form-panel">

                <form id="transaction-form" data-validate data-ajax novalidate
                      data-endpoint="../api/transactions.php"
                      data-categories-endpoint="../api/categories.php"
                      data-id="<?= $tx ? (int) $tx['id'] : '' ?>"
                      data-category="<?= $tx ? (int) $tx['category_id'] : '' ?>"
                      data-redirect="transactions.php">

                    <div class="field">
                        <span class="label">Type</span>
                        <div class="type-toggle">
                            <label class="type-option type-expense">
                                <input type="radio" name="type" value="expense"
                                       <?= $type === 'expense' ? 'checked' : '' ?>>
                                <span>Expense</span>
                            </label>
                            <label class="type-option type-income">
                                <input type="radio" name="type" value="income"
                                       <?= $type === 'income' ? 'checked' : '' ?>>
                                <span>Income</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="field">
                            <label for="amount">Amount (DH)</label>
                            <input type="number" id="amount" name="amount" step="0.01" min="0.01"
                                   placeholder="0.00" inputmode="decimal"
                                   value="<?= $tx ? e($tx['amount']) : '' ?>" required>
                        </div>

                        <div class="field">
                            <label for="transaction_date">Date</label>
                            <input type="date" id="transaction_date" name="transaction_date"
                                   value="<?= e($tx['transaction_date'] ?? date('Y-m-d')) ?>" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Loading…</option>
                        </select>
                        <small class="hint">
                            Need another one? <a href="categories.php">Manage categories</a>.
                        </small>
                    </div>

                    <div class="field">
                        <label for="description">Description <span class="muted">(optional)</span></label>
                        <input type="text" id="description" name="description" maxlength="255"
                               placeholder="e.g. Groceries, scholarship, bus ticket…"
                               value="<?= $tx ? e($tx['description']) : '' ?>">
                    </div>

                    <div class="form-actions">
                        <a class="btn btn-secondary" href="transactions.php">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="transaction-submit">
                            <?= $tx ? 'Save changes' : 'Add transaction' ?>
                        </button>
                    </div>
                </form>

            </section>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
