<?php
// edit_rating.php - UPDATE the score and comment of one of YOUR ratings
require "auth.php";
require_login();

$me = (int) $_SESSION["userID"];
$id = (int) ($_GET["id"] ?? $_POST["rating_id"] ?? 0);

// The "AND r.userID = ?" makes sure you can only open your own rating
$stmt = $pdo->prepare(
    "SELECT r.rating_id, r.score, r.comment,
            c.cafeName,
            m.name AS itemName
     FROM ratings r
     LEFT JOIN cafes c      ON r.cafeID = c.cafeID
     LEFT JOIN menu_items m ON r.itemID = m.item_id
     WHERE r.rating_id = ? AND r.userID = ?"
);
$stmt->execute([$id, $me]);
$rating = $stmt->fetch();

if (!$rating) {
    header("Location: ratings.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $score   = (int) ($_POST["score"] ?? 0);
    $comment = trim($_POST["comment"] ?? "");

    if ($score < 1 || $score > 5) {
        $error = "Score must be from 1 to 5.";
    } else {
        $upd = $pdo->prepare(
            "UPDATE ratings SET score = ?, comment = ? WHERE rating_id = ? AND userID = ?"
        );
        $upd->execute([$score, $comment, $id, $me]);
        header("Location: ratings.php?updated=1");
        exit;
    }
    // keep what the user typed if there was an error
    $rating["score"]   = $score;
    $rating["comment"] = $comment;
}

$what = $rating["cafeName"] ?? $rating["itemName"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit rating - CafeRate</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "nav.php"; ?>

    <div class="container">
        <h1>Edit rating</h1>
        <p class="sub">Your rating of <strong><?= e($what) ?></strong></p>

        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <input type="hidden" name="rating_id" value="<?= (int) $rating["rating_id"] ?>">

                <label for="score">Score</label>
                <select id="score" name="score" required>
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <option value="<?= $i ?>" <?= ((int) $rating["score"] === $i) ? "selected" : "" ?>>
                            <?= $i ?> ★
                        </option>
                    <?php endfor; ?>
                </select>

                <label for="comment">Comment</label>
                <textarea id="comment" name="comment" rows="4"><?= e($rating["comment"]) ?></textarea>

                <div class="actions">
                    <button type="submit" class="btn">Save changes</button>
                    <a class="btn outline" href="ratings.php">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
