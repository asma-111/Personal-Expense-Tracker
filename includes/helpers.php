<?php
/**
 * Fonctions utilitaires partagées (pages, auth et API).
 * Compatible PHP 7.4+.
 */

date_default_timezone_set('Africa/Casablanca');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Échappe une valeur pour l'affichage HTML (protection XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid($token): bool
{
    return is_string($token)
        && $token !== ''
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/* ---------- Formatage ---------- */

function format_money($amount): string
{
    return number_format((float) $amount, 2, ',', ' ') . ' DH';
}

function format_date(string $date): string
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt ? $dt->format('d/m/Y') : $date;
}

/**
 * Transforme "2026-12" en [début, fin exclue] : ["2026-12-01", "2027-01-01"].
 * Retourne null si le format est invalide.
 */
function month_range(string $month): ?array
{
    if (!preg_match('/^(\d{4})-(\d{2})$/', $month, $m) || !checkdate((int) $m[2], 1, (int) $m[1])) {
        return null;
    }
    $start = $m[1] . '-' . $m[2] . '-01';
    $end = (new DateTime($start))->modify('+1 month')->format('Y-m-d');
    return [$start, $end];
}

/* ---------- Catégories par défaut ---------- */

function seed_default_categories(PDO $pdo, int $userId): void
{
    $defaults = [
        'expense' => ['Alimentation', 'Transport', 'Shopping', 'Logement', 'Santé', 'Loisirs'],
        'income'  => ['Salaire', 'Bourse d\'études', 'Aide familiale', 'Revenus supplémentaires'],
    ];

    $stmt = $pdo->prepare('INSERT INTO categories (user_id, name, type) VALUES (?, ?, ?)');
    foreach ($defaults as $type => $names) {
        foreach ($names as $name) {
            $stmt->execute([$userId, $name, $type]);
        }
    }
}

/* ---------- Interface ---------- */

function render_topbar(string $title): void
{
    $name = $_SESSION['user_name'] ?? '';
    $initial = $name !== '' ? mb_strtoupper(mb_substr($name, 0, 1)) : '?';

    echo '<header class="topbar">'
        . '<button type="button" class="menu-toggle" id="menu-toggle" aria-label="Open menu">☰</button>'
        . '<h1>' . e($title) . '</h1>'
        . '<div class="user-chip"><span class="user-avatar">' . e($initial) . '</span>'
        . '<span class="user-name">' . e($name) . '</span></div>'
        . '</header>';
}

/* ---------- API JSON ---------- */

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Prépare un endpoint API : en-têtes JSON, méthode autorisée,
 * utilisateur connecté, jeton CSRF (pour les requêtes qui modifient les données).
 * Retourne le corps de la requête décodé (JSON ou formulaire).
 */
function api_boot(array $allowedMethods): array
{
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');

    $method = $_SERVER['REQUEST_METHOD'];

    if (!in_array($method, $allowedMethods, true)) {
        header('Allow: ' . implode(', ', $allowedMethods));
        json_response(['error' => 'Method not allowed.'], 405);
    }

    if (empty($_SESSION['user_id'])) {
        json_response(['error' => 'Not authenticated.'], 401);
    }

    $input = [];
    if ($method !== 'GET') {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!csrf_valid($token)) {
            json_response(['error' => 'Invalid security token. Please reload the page.'], 403);
        }

        $decoded = json_decode((string) file_get_contents('php://input'), true);
        $input = is_array($decoded) ? $decoded : $_POST;
    }

    return $input;
}
