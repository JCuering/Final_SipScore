<?php
// index.php - landing page: LOGIN with username and password
require "auth.php";

// Already logged in? Go straight to the cafes
if (is_logged_in()) {
    header("Location: " . (($_SESSION["role"] ?? "user") === "admin" ? "admin_cafes.php" : "cafes.php"));
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare("SELECT userID, username, password, role FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // password_verify compares the typed password with the stored hash
    if ($user && $user["password"] !== null && password_verify($password, $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["userID"]   = (int) $user["userID"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"]     = $user["role"];

        // Admins land on the admin page, everyone else on the cafes
        header("Location: " . ($user["role"] === "admin" ? "admin_cafes.php" : "cafes.php"));
        exit;
    }
    // Same message for both cases so nobody can guess which usernames exist
    $error = "Wrong username or password.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in - SipScore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="nav">
        <a class="brand" href="index.php">SipScore</a>
    </div>

    <div class="container auth">
        <h1>Welcome to CafeRate</h1>
        <p class="sub">Log in to rate cafes, coffee and food.</p>

        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if (isset($_GET["loggedout"])): ?>
            <div class="notice">You have been logged out.</div>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus
                       value="<?= e($_POST["username"] ?? "") ?>">

                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>

                <button type="submit" class="btn">Log in</button>
            </form>
            <p class="switch">New here? <a href="register.php">Create an account</a></p>
        </div>
    </div>
</body>
</html>
