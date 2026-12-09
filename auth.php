<?php
// auth.php - starts the session and gives pages the login helpers
require_once "db.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return !empty($_SESSION["userID"]);
}

// Put this at the top of any page that needs a logged-in user
function require_login() {
    if (!is_logged_in()) {
        header("Location: index.php");
        exit;
    }
}

// Put this at the top of any admin page.
// It checks the role in the database every time, not just the session.
function require_admin() {
    global $pdo;
    require_login();

    $stmt = $pdo->prepare("SELECT role FROM users WHERE userID = ?");
    $stmt->execute([(int) $_SESSION["userID"]]);

    if ($stmt->fetchColumn() !== "admin") {
        header("Location: cafes.php");
        exit;
    }
}

// CSRF protection for admin forms: a secret token the form must send back
function csrf_token() {
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function csrf_check() {
    if (!hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"] ?? "")) {
        http_response_code(400);
        exit("Invalid request. Please go back and try again.");
    }
}
