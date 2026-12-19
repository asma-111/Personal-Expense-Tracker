<?php
/**
 * API des statistiques
 *
 * GET [?month=YYYY-MM] [&type=expense|income] [&months=6]
 *
 * Réponse :
 *  - totals       : revenus, dépenses, solde (sur le mois choisi, ou tout si aucun mois)
 *  - by_category  : répartition par catégorie pour le type demandé (graphique circulaire)
 *  - monthly      : revenus/dépenses des N derniers mois (graphique en barres)
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/database.php';

api_boot(['GET']);
$userId = (int) $_SESSION['user_id'];

try {
    $type = ($_GET['type'] ?? 'expense') === 'income' ? 'income' : 'expense';

    $month = $_GET['month'] ?? '';
    $range = null;
    if ($month !== '') {
        $range = month_range($month);
        if (!$range) {
            json_response(['error' => 'Invalid month.'], 422);
        }
    }

    $rangeSql = $range ? ' AND t.transaction_date >= ? AND t.transaction_date < ?' : '';
    $rangeParams = $range ?: [];

    /* ---- Totaux : R, D et S = R - D ---- */
    $stmt = $pdo->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN t.type = 'income' THEN t.amount END), 0) AS income,
            COALESCE(SUM(CASE WHEN t.type = 'expense' THEN t.amount END), 0) AS expense
         FROM transactions t
         WHERE t.user_id = ? $rangeSql"
    );
    $stmt->execute(array_merge([$userId], $rangeParams));
    $sums = $stmt->fetch();
    $income = (float) $sums['income'];
    $expense = (float) $sums['expense'];

    /* ---- Répartition par catégorie ---- */
    $stmt = $pdo->prepare(
        "SELECT c.name AS category, SUM(t.amount) AS total
         FROM transactions t
         JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
         WHERE t.user_id = ? AND t.type = ? $rangeSql
         GROUP BY c.id, c.name
         ORDER BY total DESC"
    );
    $stmt->execute(array_merge([$userId, $type], $rangeParams));
    $byCategory = $stmt->fetchAll();

    $grandTotal = 0.0;
    foreach ($byCategory as $row) {
        $grandTotal += (float) $row['total'];
    }
    foreach ($byCategory as &$row) {
        $row['total'] = (float) $row['total'];
        $row['percentage'] = $grandTotal > 0 ? round($row['total'] / $grandTotal * 100, 1) : 0;
    }
    unset($row);

    /* ---- Évolution mensuelle (N derniers mois, mois vides inclus) ---- */
    $n = max(1, min(24, (int) ($_GET['months'] ?? 6)));
    $first = (new DateTime('first day of this month'))->setTime(0, 0)->modify('-' . ($n - 1) . ' months');

    $stmt = $pdo->prepare(
        "SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS ym,
                SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS income,
                SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS expense
         FROM transactions
         WHERE user_id = ? AND transaction_date >= ?
         GROUP BY ym
         ORDER BY ym"
    );
    $stmt->execute([$userId, $first->format('Y-m-d')]);
    $byMonth = [];
    foreach ($stmt->fetchAll() as $row) {
        $byMonth[$row['ym']] = $row;
    }

    $labels = $incomeSeries = $expenseSeries = [];
    $cursor = clone $first;
    for ($i = 0; $i < $n; $i++) {
        $key = $cursor->format('Y-m');
        $labels[] = $key;
        $incomeSeries[] = isset($byMonth[$key]) ? (float) $byMonth[$key]['income'] : 0;
        $expenseSeries[] = isset($byMonth[$key]) ? (float) $byMonth[$key]['expense'] : 0;
        $cursor->modify('+1 month');
    }

    json_response([
        'month' => $month !== '' ? $month : null,
        'type' => $type,
        'totals' => [
            'income' => $income,
            'expense' => $expense,
            'balance' => round($income - $expense, 2),
        ],
        'by_category' => $byCategory,
        'monthly' => [
            'labels' => $labels,
            'income' => $incomeSeries,
            'expense' => $expenseSeries,
        ],
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    json_response(['error' => 'A database error occurred.'], 500);
}
