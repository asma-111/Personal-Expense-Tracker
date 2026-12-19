<?php
/**
 * API des transactions (revenus + dépenses)
 *
 * GET    ?type=&category_id=&month=YYYY-MM&date_from=&date_to=&search=  → liste + totaux
 * POST   {type, category_id, amount, description, transaction_date}      → création
 * PUT    {id, type, category_id, amount, description, transaction_date}  → modification
 * DELETE ?id=                                                            → suppression
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/database.php';

$input = api_boot(['GET', 'POST', 'PUT', 'DELETE']);
$userId = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

/**
 * Valide les données d'une transaction.
 * Retourne [données nettoyées, liste d'erreurs].
 */
function validate_transaction_input(PDO $pdo, int $userId, array $in): array
{
    $errors = [];

    $type = $in['type'] ?? '';
    $typeValid = in_array($type, ['income', 'expense'], true);
    if (!$typeValid) {
        $errors[] = 'Invalid transaction type.';
    }

    $amountRaw = str_replace(',', '.', trim((string) ($in['amount'] ?? '')));
    if ($amountRaw === '' || !is_numeric($amountRaw) || (float) $amountRaw <= 0) {
        $errors[] = 'Amount must be a number greater than 0.';
    } elseif ((float) $amountRaw > 99999999.99) {
        $errors[] = 'Amount is too large.';
    }
    $amount = round((float) $amountRaw, 2);

    $description = trim((string) ($in['description'] ?? ''));
    if (mb_strlen($description) > 255) {
        $errors[] = 'Description must be at most 255 characters.';
    }

    $date = (string) ($in['transaction_date'] ?? '');
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) {
        $errors[] = 'Invalid date.';
    }

    $categoryId = (int) ($in['category_id'] ?? 0);
    if ($categoryId <= 0) {
        $errors[] = 'Please choose a category.';
    } elseif ($typeValid) {
        // La catégorie doit appartenir à l'utilisateur ET correspondre au type.
        $stmt = $pdo->prepare('SELECT id FROM categories WHERE id = ? AND user_id = ? AND type = ?');
        $stmt->execute([$categoryId, $userId, $type]);
        if (!$stmt->fetch()) {
            $errors[] = 'Invalid category for this transaction type.';
        }
    }

    return [
        [
            'type' => $type,
            'category_id' => $categoryId,
            'amount' => $amount,
            'description' => $description,
            'transaction_date' => $date,
        ],
        $errors,
    ];
}

try {
    /* ---------------------------- GET ---------------------------- */
    if ($method === 'GET') {
        $where = ['t.user_id = ?'];
        $params = [$userId];

        $type = $_GET['type'] ?? '';
        if (in_array($type, ['income', 'expense'], true)) {
            $where[] = 't.type = ?';
            $params[] = $type;
        }

        $categoryId = (int) ($_GET['category_id'] ?? 0);
        if ($categoryId > 0) {
            $where[] = 't.category_id = ?';
            $params[] = $categoryId;
        }

        $month = $_GET['month'] ?? '';
        if ($month !== '') {
            $range = month_range($month);
            if (!$range) {
                json_response(['error' => 'Invalid month.'], 422);
            }
            $where[] = 't.transaction_date >= ? AND t.transaction_date < ?';
            array_push($params, $range[0], $range[1]);
        }

        foreach (['date_from' => '>=', 'date_to' => '<='] as $key => $operator) {
            $value = $_GET[$key] ?? '';
            if ($value !== '') {
                $d = DateTime::createFromFormat('Y-m-d', $value);
                if (!$d || $d->format('Y-m-d') !== $value) {
                    json_response(['error' => 'Invalid date filter.'], 422);
                }
                $where[] = "t.transaction_date $operator ?";
                $params[] = $value;
            }
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(t.description LIKE ? OR c.name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like);
        }

        $whereSql = implode(' AND ', $where);
        $from = 'FROM transactions t
                 JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id';

        $stmt = $pdo->prepare(
            "SELECT t.id, t.amount, t.description, t.type, t.transaction_date,
                    t.category_id, c.name AS category_name
             $from
             WHERE $whereSql
             ORDER BY t.transaction_date DESC, t.id DESC"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['category_id'] = (int) $row['category_id'];
            $row['amount'] = (float) $row['amount'];
        }
        unset($row);

        $stmt = $pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN t.type = 'income' THEN t.amount END), 0) AS income,
                COALESCE(SUM(CASE WHEN t.type = 'expense' THEN t.amount END), 0) AS expense
             $from
             WHERE $whereSql"
        );
        $stmt->execute($params);
        $sums = $stmt->fetch();
        $income = (float) $sums['income'];
        $expense = (float) $sums['expense'];

        json_response([
            'transactions' => $rows,
            'count' => count($rows),
            'totals' => [
                'income' => $income,
                'expense' => $expense,
                'balance' => round($income - $expense, 2),
            ],
        ]);
    }

    /* ---------------------------- POST ---------------------------- */
    if ($method === 'POST') {
        [$data, $errors] = validate_transaction_input($pdo, $userId, $input);
        if ($errors) {
            json_response(['error' => implode(' ', $errors)], 422);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO transactions (user_id, category_id, amount, description, type, transaction_date)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $data['category_id'],
            $data['amount'],
            $data['description'] !== '' ? $data['description'] : null,
            $data['type'],
            $data['transaction_date'],
        ]);

        json_response(['id' => (int) $pdo->lastInsertId(), 'message' => 'Transaction added.'], 201);
    }

    /* ---------------------------- PUT ---------------------------- */
    if ($method === 'PUT') {
        $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);

        $stmt = $pdo->prepare('SELECT id FROM transactions WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        if (!$stmt->fetch()) {
            json_response(['error' => 'Transaction not found.'], 404);
        }

        [$data, $errors] = validate_transaction_input($pdo, $userId, $input);
        if ($errors) {
            json_response(['error' => implode(' ', $errors)], 422);
        }

        $stmt = $pdo->prepare(
            'UPDATE transactions
             SET category_id = ?, amount = ?, description = ?, type = ?, transaction_date = ?
             WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([
            $data['category_id'],
            $data['amount'],
            $data['description'] !== '' ? $data['description'] : null,
            $data['type'],
            $data['transaction_date'],
            $id,
            $userId,
        ]);

        json_response(['id' => $id, 'message' => 'Transaction updated.']);
    }

    /* --------------------------- DELETE --------------------------- */
    $id = (int) ($_GET['id'] ?? $input['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM transactions WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);

    if ($stmt->rowCount() === 0) {
        json_response(['error' => 'Transaction not found.'], 404);
    }
    json_response(['message' => 'Transaction deleted.']);

} catch (PDOException $e) {
    error_log($e->getMessage());
    json_response(['error' => 'A database error occurred.'], 500);
}
