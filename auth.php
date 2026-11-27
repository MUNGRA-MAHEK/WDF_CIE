
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS'])
                    && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

require_once __DIR__ . '/db.php';

define('SESSION_TIMEOUT', 300);

function restoreRememberedLogin(): void {
    global $conn;

    if (isset($_SESSION['user_id']) ||
        empty($_COOKIE['remember_me'])) {
        return;
    }

    $parts = explode(':', $_COOKIE['remember_me'], 2);

    if (count($parts) !== 2 ||
        !ctype_digit($parts[0]) ||
        strlen($parts[1]) !== 64) {
        return;
    }

    $id = (int) $parts[0];
    $token = $parts[1];

    $stmt = $conn->prepare(
        "SELECT id, username, email, role,
                remember_token_hash, remember_token_expiry
         FROM users WHERE id = ? LIMIT 1"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user ||
        empty($user['remember_token_hash']) ||
        empty($user['remember_token_expiry']) ||
        strtotime($user['remember_token_expiry']) <= time() ||
        !hash_equals(
            $user['remember_token_hash'],
            hash('sha256', $token)
        )) {
        return;
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['last_activity'] = time();

    // Rotate the persistent token after successful restoration.
    $newToken = bin2hex(random_bytes(32));
    $newHash = hash('sha256', $newToken);
    $expiry = date('Y-m-d H:i:s', time() + (30 * 86400));

    $update = $conn->prepare(
        "UPDATE users
         SET remember_token_hash = ?,
             remember_token_expiry = ?
         WHERE id = ?"
    );
    $update->bind_param("ssi", $newHash, $expiry, $id);
    $update->execute();
    $update->close();

    setcookie('remember_me', $id . ':' . $newToken, [
        'expires' => time() + (30 * 86400),
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS'])
                    && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

function requireLogin(): void {
    restoreRememberedLogin();

    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $lastActivity = $_SESSION['last_activity'] ?? time();

    if (time() - $lastActivity > SESSION_TIMEOUT) {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax'
            ]);
        }

        session_destroy();
        header('Location: timeout.php');
        exit;
    }

    $_SESSION['last_activity'] = time();
}

function requireRole(string $requiredRole): void {
    requireLogin();

    if (($_SESSION['role'] ?? '') !== $requiredRole) {
        http_response_code(403);
        exit('403 Forbidden: You are not authorized to access this page.');
    }
}
?>
