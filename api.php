<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'session') {
    $user = $_SESSION['user'] ?? null;
    echo json_encode([
        'ok' => true,
        'user' => $user
    ]);
    exit;
}

if ($method === 'POST' && $action === 'login') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $rawUser = trim((string)($input['username'] ?? ''));
    $password = (string)($input['password'] ?? '');

    $normalized = strtolower($rawUser);
    if ($normalized === 'arda') {
        $canonicalUser = 'Arda';
    } elseif ($normalized === 'irem') {
        $canonicalUser = 'Irem';
    } else {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Ongeldige inloggegevens.']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = :username LIMIT 1');
    $stmt->execute(['username' => $canonicalUser]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($password, $row['password_hash'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Ongeldige inloggegevens.']);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user'] = $row['username'];

    echo json_encode([
        'ok' => true,
        'user' => $row['username']
    ]);
    exit;
}

if ($method === 'POST' && $action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    echo json_encode(['ok' => true]);
    exit;
}

// Alle volgende acties vereisen een geldige ingelogde sessie
if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Niet ingelogd.']);
    exit;
}

if ($method === 'GET' && $action === 'load') {
    $stmt = $pdo->query('SELECT state_json, updated_by, updated_at FROM app_state WHERE id = 1 LIMIT 1');
    $row = $stmt->fetch();

    $decoded = null;
    if ($row && !empty($row['state_json'])) {
        $tmp = json_decode($row['state_json'], true);
        if (is_array($tmp) && !empty($tmp)) {
            $decoded = $tmp;
        }
    }

    echo json_encode([
        'ok' => true,
        'user' => $_SESSION['user'],
        'state' => $decoded,
        'updated_by' => $row['updated_by'] ?? null,
        'updated_at' => $row['updated_at'] ?? null
    ]);
    exit;
}

if ($method === 'POST' && $action === 'save') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input) || !isset($input['state']) || !is_array($input['state'])) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Ongeldige state-data.']);
        exit;
    }

    $encoded = json_encode($input['state'], JSON_UNESCAPED_UNICODE);
    if ($encoded === false) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'JSON-codering mislukt.']);
        exit;
    }

    $stmt = $pdo->prepare('
        INSERT INTO app_state (id, state_json, updated_by)
        VALUES (1, :state_json, :updated_by)
        ON DUPLICATE KEY UPDATE
            state_json = VALUES(state_json),
            updated_by = VALUES(updated_by)
    ');
    $stmt->execute([
        'state_json' => $encoded,
        'updated_by' => $_SESSION['user']
    ]);

    echo json_encode([
        'ok' => true,
        'updated_by' => $_SESSION['user']
    ]);
    exit;
}

http_response_code(404);
echo json_encode(['ok' => false, 'error' => 'Onbekende actie.']);