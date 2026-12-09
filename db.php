<?php
// db.php - database connection, included by auth.php
// XAMPP defaults: user "root", empty password
$pdo = new PDO(
    "mysql:host=localhost;dbname=CafeRate;charset=utf8mb4",
    "root",
    "",
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

// Shortcut for safely printing text inside HTML
function e($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}
