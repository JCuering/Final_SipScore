<?php
// register.php - CREATE a new user account
require "auth.php";

if (is_logged_in()) {
    header("Location: cafes.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm  = $_POST["confirm"] ?? "";

    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        $error = "Username must be 3 to 50 characters: letters, numbers, _ . or -";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "The two passwords do not match.";
    } else {
        $check = $pdo->prepare("SELECT 1 FROM users WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);

        if ($check->fetch()) {
            $error = "That username or email is already taken.";
        } else {
            // Never store the real password, only its hash
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare(
                "INSERT INTO users (username, email, password) VALUES (?, ?, ?)"
            );
            $ins->execute([$username, $email, $hash]);

            // Log the new user in right away
            session_regenerate_id(true);
            $_SESSION["userID"]   = (int) $pdo->lastInsertId();
            $_SESSION["username"] = $username;
            $_SESSION["role"]     = "user";   // new accounts are never admins
            header("Location: cafes.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account - SipScore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="nav">
        <a class="brand" href="index.php">SipScore</a>
    </div>

    <div class="container auth">
        <h1>Create an account</h1>
        <p class="sub">It only takes a moment.</p>

        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required
                       value="<?= e($_POST["username"] ?? "") ?>">

                <label for="email">Email</label>
                <input type="email" id="email" name="email" required
                       value="<?= e($_POST["email"] ?? "") ?>">

                <label for="password">Password (at least 6 characters)</label>
                <input type="password" id="password" name="password" required>

                <label for="confirm">Confirm password</label>
                <input type="password" id="confirm" name="confirm" required>

                <button type="submit" class="btn">Create account</button>
            </form>
            <p class="switch">Already have an account? <a href="index.php">Log in</a></p>
        </div>
    </div>
</body>
</html>
