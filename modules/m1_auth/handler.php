<?php
declare(strict_types=1);

/**
 * ITCS333 Project starter — m1_auth handler (module under construction).
 * Implement the endpoints in contracts/ for your module.
 * The routing context is in $GLOBALS['__route'] ('area', 'rest', 'uri').
 * Use db() from src/db.php and the helpers in src/http.php.
 */

$rest = $GLOBALS['__route']['rest'] ?? '';

// TODO: implement your module's endpoints here (see contracts/).

$method = http_method();
$pdo = db();

function find_user_by_username(PDO $pdo, string $username): ?array
{
    $stmt = $pdo->prepare('SELECT id, username, password_hash, is_admin FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user === false) {
        return null;
    }
    return $user;
}

if ($method === 'POST' && $rest === '/register') {
    $body = json_body();
    $username = trim((string) ($body['username'] ?? ''));
    $password = (string) ($body['password'] ?? '');
    $is_admin = 0;
    if (!empty($body['is_admin'])) {
        $is_admin = 1;
    }

    $fields = [];
    if ($username === '') {
        $fields['username'] = 'required';
    }
    if ($password === '') {
        $fields['password'] = 'required';
    }
    if (count($fields) > 0) {
        send_error(422, 'VALIDATION', ['fields' => $fields]);
    }

    if (find_user_by_username($pdo, $username) !== null) {
        send_error(409, 'USERNAME_TAKEN');
    }

    $id = db_insert_and_get_id($pdo, 'users', [
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'is_admin' => $is_admin,
    ]);

    send_json(201, ['id' => $id, 'username' => $username, 'is_admin' => $is_admin]);
}

send_error(404, 'NOT_FOUND');