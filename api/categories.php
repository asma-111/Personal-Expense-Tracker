<?php
/**
 * API des catégories
 *
 * GET    [?type=income|expense]  → liste avec le nombre de transactions
 * POST   {name, type}            → création
 * PUT    {id, name}              → renommer (le type ne change pas)
 * DELETE ?id=                    → suppression (refusée si la catégorie est utilisée)
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/database.php';

$input = api_boot(['GET', 'POST', 'PUT', 'DELETE']);
$userId = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

function clean_category_name($value): string
{
    return trim((string) $value);
}

try {
    /* ---------------------------- GET ---------------------------- */
    if ($method === 'GET') {
        $sql = 'SELECT c.id, c.name, c.type, COUNT(t.id) AS transactions_count
                FROM categories c
                LEFT JOIN transactions t ON t.category_id = c.id AND t.user_id = c.user_id
                WHERE c.user_id = ?';
        $params = [$userId];

        $type = $_GET['type'] ?? '';
        if (in_array($type, ['income', 'expense'], true)) {
            $sql .= ' AND c.type = ?';
            $params[] = $type;
        }

        $sql .= ' GROUP BY c.id, c.name, c.type ORDER BY c.type, c.name';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $categories = $stmt->fetchAll();

        foreach ($categories as &$cat) {
            $cat['id'] = (int) $cat['id'];
            $cat['transactions_count'] = (int) $cat['transactions_count'];
        }
        unset($cat);

        json_response(['categories' => $categories]);
    }

    /* ---------------------------- POST ---------------------------- */
    if ($method === 'POST') {
        $name = clean_category_name($input['name'] ?? '');
        $type = $input['type'] ?? '';

        if ($name === '' || mb_strlen($name) > 100) {
            json_response(['error' => 'Category name is required (100 characters max).'], 422);
        }
        if (!in_array($type, ['income', 'expense'], true)) {
            json_response(['error' => 'Invalid category type.'], 422);
        }

        $stmt = $pdo->prepare('SELECT id FROM categories WHERE user_id = ? AND type = ? AND name = ?');
        $stmt->execute([$userId, $type, $name]);
        if ($stmt->fetch()) {
            json_response(['error' => 'This category already exists.'], 409);
        }

        $stmt = $pdo->prepare('INSERT INTO categories (user_id, name, type) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $name, $type]);

        json_response(['id' => (int) $pdo->lastInsertId(), 'message' => 'Category added.'], 201);
    }

    /* ---------------------------- PUT ---------------------------- */
    if ($method === 'PUT') {
        $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
        $name = clean_category_name($input['name'] ?? '');

        if ($name === '' || mb_strlen($name) > 100) {
            json_response(['error' => 'Category name is required (100 characters max).'], 422);
        }

        $stmt = $pdo->prepare('SELECT type FROM categories WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        $category = $stmt->fetch();
        if (!$category) {
            json_response(['error' => 'Category not found.'], 404);
        }

        $stmt = $pdo->prepare(
            'SELECT id FROM categories WHERE user_id = ? AND type = ? AND name = ? AND id <> ?'
        );
        $stmt->execute([$userId, $category['type'], $name, $id]);
        if ($stmt->fetch()) {
            json_response(['error' => 'This category already exists.'], 409);
        }

        $stmt = $pdo->prepare('UPDATE categories SET name = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$name, $id, $userId]);

        json_response(['id' => $id, 'message' => 'Category renamed.']);
    }

    /* --------------------------- DELETE --------------------------- */
    $id = (int) ($_GET['id'] ?? $input['id'] ?? 0);

    $stmt = $pdo->prepare('SELECT id FROM categories WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    if (!$stmt->fetch()) {
        json_response(['error' => 'Category not found.'], 404);
    }

    // Le schéma SQL supprime en cascade les transactions d'une catégorie :
    // on refuse donc la suppression pour ne jamais perdre de données par accident.
    $stmt = $pdo->prepare('SELECT COUNT(*) AS n FROM transactions WHERE category_id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    $count = (int) $stmt->fetch()['n'];
    if ($count > 0) {
        json_response([
            'error' => "This category is used by $count transaction(s). "
                     . 'Move or delete them first.',
        ], 409);
    }

    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);

    json_response(['message' => 'Category deleted.']);

} catch (PDOException $e) {
    error_log($e->getMessage());
    json_response(['error' => 'A database error occurred.'], 500);
}
