<?php
// rate.php - CREATE: save a rating for a cafe OR a menu item
require "auth.php";
require_login();

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $userID  = (int) $_SESSION["userID"];         // the logged-in user
    $target  = $_POST["target"] ?? "";            // "c:3" = cafe 3, "i:101" = item 101
    $score   = (int) ($_POST["score"] ?? 0);
    $comment = trim($_POST["comment"] ?? "");

    $cafeID = null;
    $itemID = null;
    if (preg_match('/^c:(\d+)$/', $target, $m)) {
        $cafeID = (int) $m[1];
    } elseif (preg_match('/^i:(\d+)$/', $target, $m)) {
        $itemID = (int) $m[1];
    }

    if ($cafeID === null && $itemID === null) {
        $error = "Please choose what you are rating.";
    } elseif ($score < 1 || $score > 5) {
        $error = "Score must be from 1 to 5.";
    } else {
        // Prepared statement: values are passed separately from the SQL
        $stmt = $pdo->prepare(
            "INSERT INTO ratings (userID, cafeID, itemID, score, comment)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$userID, $cafeID, $itemID, $score, $comment]);

        header("Location: cafes.php?saved=1");
        exit;
    }
}

// Data for the dropdown
$cafes = $pdo->query("SELECT cafeID, cafeName FROM cafes ORDER BY cafeName")->fetchAll();
$items = $pdo->query(
    "SELECT m.item_id, m.name, m.category, c.cafeName
     FROM menu_items m
     JOIN cafes c ON m.cafeID = c.cafeID
     ORDER BY c.cafeName, m.name"
)->fetchAll();

// Pre-select the cafe when coming from "Rate this cafe"
$selected = isset($_GET["cafeID"]) ? "c:" . (int) $_GET["cafeID"] : ($_POST["target"] ?? "");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rate - CafeRate</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "nav.php"; ?>

    <div class="container">
        <h1>Rate a cafe, coffee or food</h1>
        <p class="sub">Rating as <strong><?= e($_SESSION["username"]) ?></strong>. Share what you thought of a place or something you tried.</p>

        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <label for="target">What are you rating?</label>
                <select id="target" name="target" required>
                    <option value="">Choose a cafe or menu item</option>
                    <optgroup label="Cafes">
                        <?php foreach ($cafes as $c): ?>
                            <?php $v = "c:" . $c["cafeID"]; ?>
                            <option value="<?= e($v) ?>" <?= $selected === $v ? "selected" : "" ?>>
                                <?= e($c["cafeName"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Coffee and food">
                        <?php foreach ($items as $m): ?>
                            <?php $v = "i:" . $m["item_id"]; ?>
                            <option value="<?= e($v) ?>" <?= $selected === $v ? "selected" : "" ?>>
                                <?= e($m["name"]) ?> (<?= e($m["category"]) ?>) - <?= e($m["cafeName"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                </select>

                <label for="score">Score</label>
                <select id="score" name="score" required>
                    <option value="">Choose 1 to 5</option>
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <option value="<?= $i ?>" <?= (($_POST["score"] ?? "") == $i) ? "selected" : "" ?>>
                            <?= $i ?> ★
                        </option>
                    <?php endfor; ?>
                </select>

                <label for="comment">Comment</label>
                <textarea id="comment" name="comment" rows="4"
                    placeholder="Tell others what you thought"><?= e($_POST["comment"] ?? "") ?></textarea>

                <div class="actions">
                    <button type="submit" class="btn">Submit rating</button>
                    <a class="btn outline" href="cafes.php">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
