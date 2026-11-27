
<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember_me']);

$stmt = $conn->prepare(
    "SELECT id, username, email, password, role
     FROM users WHERE email = ? LIMIT 1"
);

$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user['password'])) {
    header('Location: login.php?message=' .
           urlencode('Invalid email or password.'));
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];
$_SESSION['last_activity'] = time();

if ($remember) {
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiry = date('Y-m-d H:i:s', time() + (30 * 86400));
    $id = (int) $user['id'];

    $update = $conn->prepare(
        "UPDATE users
         SET remember_token_hash = ?,
             remember_token_expiry = ?
         WHERE id = ?"
    );

    $update->bind_param("ssi", $tokenHash, $expiry, $id);
    $update->execute();
    $update->close();

    setcookie('remember_me', $id . ':' . $token, [
        'expires' => time() + (30 * 86400),
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS'])
                    && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
} else {
    $id = (int) $user['id'];

    $update = $conn->prepare(
        "UPDATE users
         SET remember_token_hash = NULL,
             remember_token_expiry = NULL
         WHERE id = ?"
    );

    $update->bind_param("i", $id);
    $update->execute();
    $update->close();

    setcookie('remember_me', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS'])
                    && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

header('Location: dashboard.php');
exit;
?>
