<?php
session_start();
require_once "db.php";

// If already authenticated via active session, redirect to dashboard
if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

// Auto-login via Remember-Me token cookie
if (!isset($_SESSION["user_id"]) && isset($_COOKIE["remember_token"])) {
    $raw_token = $_COOKIE["remember_token"];
    $token_hash = hash("sha256", $raw_token);

    $stmt = $conn->prepare(
        "SELECT id, username, email, role 
         FROM users 
         WHERE remember_token_hash = ? AND remember_token_expiry > NOW() 
         LIMIT 1"
    );
    $stmt->bind_param("s", $token_hash);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["email"] = $user["email"];
        $_SESSION["role"] = $user["role"];
        $_SESSION["last_activity"] = time();

        $stmt->close();
        $conn->close();
        header("Location: dashboard.php");
        exit;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Secure Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>Secure Login</h2>

    <?php if (isset($_GET["error"])): ?>
        <p class="error"><?php echo htmlspecialchars($_GET["error"]); ?></p>
    <?php endif; ?>

    <?php if (isset($_GET["message"])): ?>
        <p class="success"><?php echo htmlspecialchars($_GET["message"]); ?></p>
    <?php endif; ?>

    <form action="authenticate.php" method="POST">
        <label>Email:</label>
        <input type="email" name="email" required>

        <label>Password:</label>
        <input type="password" name="password" required>

        <div class="checkbox-container">
            <input type="checkbox" id="remember_me" name="remember_me" value="1">
            <label for="remember_me">Remember Me (30 Days)</label>
        </div>

        <button type="submit">Login</button>
    </form>
</div>

</body>
</html>