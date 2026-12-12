<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$method =$_SERVER['REQUEST_METHOD'] ?? 'GET';
$action =$_GET['action'] ?? '';

if ($method === 'GET' &&$action === 'session') {
    echo json_encode([
        'ok' => true,
        'user' => $_SESSION['user'] ?? null
    ]);
    exit;
}

if ($method === 'POST' && $action === 'login') {$input = json_decode(file_get_contents('php://input'), true) ?: [];
    $rawUser = trim((string)($input['username'] ?? ''));
    $password = (string)($input['password'] ?? '');

    $normalized = strtolower($rawUser);
    if ($normalized === 'arda') {$canonicalUser = 'Arda';
    } elseif ($normalized === 'irem') {$canonicalUser = 'Irem';
    } else {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Ongeldige inloggegevens.']);
        exit;
    }

    $stmt =$pdo->prepare('SELECT username, password_plain FROM users WHERE username = :username LIMIT 1');
    $stmt->execute(['username' =>$canonicalUser]);
    $row =$stmt->fetch();

    if (!$row || !hash_equals($row['password_plain'],$password)) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Ongeldige inloggegevens.']);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user'] =$row['username'];

    echo json_encode([
        'ok' => true,
        'user' => $row['username']
    ]);
    exit;
}

if ($method === 'POST' && $action === 'logout') {$_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],$params['domain'],
            $params['secure'],$params['httponly']
        );
    }
    session_destroy();
    echo json_encode(['ok' => true]);
    exit;
}

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Niet ingelogd.']);
    exit;
}

if ($method === 'GET' &&$action === 'load') {
    $stmt =$pdo->query('SELECT username, state_json, updated_at FROM user_states');
    $states = [];$updatedAt = [];

    while ($row = $stmt->fetch()) {$decoded = json_decode($row['state_json'], true);$states[$row['username']] = is_array($decoded) ? $decoded : [];$updatedAt[$row['username']] =$row['updated_at'];
    }

    echo json_encode([
        'ok' => true,
        'user' => $_SESSION['user'],
        'states' => $states,
        'updated_at' => $updatedAt
    ]);
    exit;
}

if ($method === 'POST' && $action === 'save') {$input = json_decode(file_get_contents('php://input'), true);
    $myState =$input['myState'] ?? null;

    if (!is_array($myState)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Ongeldige data.']);
        exit;
    }

    $encoded = json_encode($myState, JSON_UNESCAPED_UNICODE);
    if ($encoded === false) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'JSON-fout.']);
        exit;
    }

    $stmt = $pdo->prepare(' INSERT INTO user_states (username, state_json) VALUES (:username, :state_json) ON DUPLICATE KEY UPDATE state_json = VALUES(state_json) ');$stmt->execute([
        'username' => $_SESSION['user'],
        'state_json' => $encoded
    ]);

    echo json_encode([
        'ok' => true,
        'user' => $_SESSION['user']
    ]);
    exit;
}

if ($method === 'POST' && $action === 'reset_all') {$stmt = $pdo->prepare('UPDATE user_states SET state_json = :empty');$stmt->execute(['empty' => '{}']);
    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(404);
echo json_encode(['ok' => false, 'error' => 'Onbekende actie.']);