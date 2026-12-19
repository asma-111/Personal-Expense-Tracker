
<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar">

    <div class="sidebar-logo">
        <span class="logo-icon">◈</span>
        <h2>Expense<span>Track</span></h2>
    </div>

    <nav class="sidebar-nav">

        <p class="nav-label">MAIN MENU</p>

        <a href="dashboard.php"
           class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            <span>▦</span> Dashboard
        </a>

        <a href="transactions.php"
           class="nav-link <?= $currentPage === 'transactions.php' ? 'active' : '' ?>">
            <span>⇄</span> Transactions
        </a>

        <a href="add-transaction.php"
           class="nav-link <?= $currentPage === 'add-transaction.php' ? 'active' : '' ?>">
            <span>＋</span> Add Transaction
        </a>

        <a href="categories.php"
           class="nav-link <?= $currentPage === 'categories.php' ? 'active' : '' ?>">
            <span>◫</span> Categories
        </a>

        <a href="statistics.php"
           class="nav-link <?= $currentPage === 'statistics.php' ? 'active' : '' ?>">
            <span>▥</span> Statistics
        </a>

    </nav>

    <div class="sidebar-bottom">
        <a href="../auth/logout.php" class="nav-link logout-link">
            <span>↪</span> Logout
        </a>
    </div>

</aside>