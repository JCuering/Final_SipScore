<?php
// ratings.php - READ all ratings, with filters
require "auth.php";
require_login();

$me = (int) $_SESSION["userID"];

// ----- Filters (they arrive in the URL, e.g. ratings.php?cafe=1&score=4) -----
$fCafe  = (int) ($_GET["cafe"] ?? 0);
$fType  = $_GET["type"] ?? "";
$fScore = (int) ($_GET["score"] ?? 0);
$fUser  = (int) ($_GET["user"] ?? 0);
$fQ     = trim($_GET["q"] ?? "");
$fSort  = $_GET["sort"] ?? "newest";
$fMine  = ($_GET["show"] ?? "") === "mine";   // "Only my ratings"

$where  = [];
$params = [];

if ($fCafe > 0) {
    // ratings of the cafe itself, plus ratings of that cafe's menu items
    $where[]  = "(r.cafeID = ? OR m.cafeID = ?)";
    $params[] = $fCafe;
    $params[] = $fCafe;
}
if ($fType === "cafe") {
    $where[] = "r.cafeID IS NOT NULL";
} elseif ($fType === "coffee" || $fType === "food") {
    $where[]  = "m.category = ?";
    $params[] = $fType;
}
if ($fScore >= 1 && $fScore <= 5) {
    $where[]  = "r.score = ?";
    $params[] = $fScore;
}
if ($fMine) {
    // only the logged-in user's own ratings
    $where[]  = "r.userID = ?";
    $params[] = $me;
} elseif ($fUser > 0) {
    // ratings made by the chosen user
    $where[]  = "r.userID = ?";
    $params[] = $fUser;
}
if ($fQ !== "") {
    $where[]  = "r.comment LIKE ?";
    $params[] = "%" . addcslashes($fQ, "%_\\") . "%";
}

// ----- Sorting (only these fixed choices are allowed) -----
$orders = [
    "newest"  => "r.dateCreated DESC, r.rating_id DESC",
    "oldest"  => "r.dateCreated ASC, r.rating_id ASC",
    "highest" => "r.score DESC, r.dateCreated DESC",
    "lowest"  => "r.score ASC, r.dateCreated DESC",
];
$orderBy = $orders[$fSort] ?? $orders["newest"];

// ----- READ: every matching rating with the user, cafe and item names -----
$sql = "SELECT r.rating_id, r.userID, r.score, r.comment, r.dateCreated,
               u.username,
               c.cafeName,
               m.name AS itemName, m.category,
               mc.cafeName AS itemCafe
        FROM ratings r
        JOIN users u            ON r.userID = u.userID
        LEFT JOIN cafes c       ON r.cafeID = c.cafeID
        LEFT JOIN menu_items m  ON r.itemID = m.item_id
        LEFT JOIN cafes mc      ON m.cafeID = mc.cafeID"
     . ($where ? " WHERE " . implode(" AND ", $where) : "")
     . " ORDER BY " . $orderBy;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ratings = $stmt->fetchAll();

// Lists for the filter dropdowns
$cafeList = $pdo->query("SELECT cafeID, cafeName FROM cafes ORDER BY cafeName")->fetchAll();
$userList = $pdo->query("SELECT userID, username FROM users ORDER BY username")->fetchAll();

$filtering = $where ? true : false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>All ratings - CafeRate</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "nav.php"; ?>

    <div class="container wide">
        <!-- This whole block (title, filters, count) stays on screen while you scroll -->
        <div class="sticky-head">
        <h1>All ratings</h1>
        <p class="sub">Every rating and comment from all users.</p>

        <!-- Filters -->
        <div class="card filter-card">
            <form method="GET" class="filters">
                <div>
                    <label for="show">Show</label>
                    <select id="show" name="show" onchange="this.form.submit()">
                        <option value="">Everyone</option>
                        <option value="mine" <?= $fMine ? "selected" : "" ?>>Only mine</option>
                    </select>
                </div>

                <div>
                    <label for="cafe">Cafe</label>
                    <select id="cafe" name="cafe" onchange="this.form.submit()">
                        <option value="0">All cafes</option>
                        <?php foreach ($cafeList as $c): ?>
                            <option value="<?= (int) $c["cafeID"] ?>" <?= $fCafe === (int) $c["cafeID"] ? "selected" : "" ?>>
                                <?= e($c["cafeName"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="type">Type</label>
                    <select id="type" name="type" onchange="this.form.submit()">
                        <option value="">All types</option>
                        <option value="cafe"   <?= $fType === "cafe"   ? "selected" : "" ?>>Cafe ratings</option>
                        <option value="coffee" <?= $fType === "coffee" ? "selected" : "" ?>>Coffee ratings</option>
                        <option value="food"   <?= $fType === "food"   ? "selected" : "" ?>>Food ratings</option>
                    </select>
                </div>

                <div>
                    <label for="score">Score</label>
                    <select id="score" name="score" onchange="this.form.submit()">
                        <option value="0">All scores</option>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <option value="<?= $i ?>" <?= $fScore === $i ? "selected" : "" ?>><?= $i ?> ★</option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div>
                    <label for="user">Rated by</label>
                    <select id="user" name="user" onchange="this.form.submit()" <?= $fMine ? "disabled" : "" ?>>
                        <option value="0">All users</option>
                        <?php foreach ($userList as $u): ?>
                            <option value="<?= (int) $u["userID"] ?>" <?= $fUser === (int) $u["userID"] ? "selected" : "" ?>>
                                <?= e($u["username"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="sort">Sort by</label>
                    <select id="sort" name="sort" onchange="this.form.submit()">
                        <option value="newest"  <?= $fSort === "newest"  ? "selected" : "" ?>>Newest first</option>
                        <option value="oldest"  <?= $fSort === "oldest"  ? "selected" : "" ?>>Oldest first</option>
                        <option value="highest" <?= $fSort === "highest" ? "selected" : "" ?>>Highest score</option>
                        <option value="lowest"  <?= $fSort === "lowest"  ? "selected" : "" ?>>Lowest score</option>
                    </select>
                </div>

                <div class="search-field">
                    <label for="q">Search comments</label>
                    <input type="text" id="q" name="q" placeholder="e.g. wifi" value="<?= e($fQ) ?>">
                </div>

                <div class="filter-buttons">
                    <button type="submit" class="btn">Apply</button>
                    <a class="btn outline" href="ratings.php">Reset</a>
                </div>
            </form>
        </div>

        <p class="meta count">
            Showing <strong><?= count($ratings) ?></strong> rating<?= count($ratings) === 1 ? "" : "s" ?><?= $filtering ? " (filtered)" : "" ?>
        </p>
        </div>

        <div class="grid">
        <?php foreach ($ratings as $r): ?>
            <div class="card">
                <div class="card-head">
                    <h2>
                        <?php if ($r["cafeName"] !== null): ?>
                            <?= e($r["cafeName"]) ?>
                        <?php else: ?>
                            <?= e($r["itemName"]) ?>
                            <span class="muted">(<?= e($r["category"]) ?> at <?= e($r["itemCafe"]) ?>)</span>
                        <?php endif; ?>
                    </h2>
                    <span class="score"><?= (int) $r["score"] ?> ★</span>
                </div>
                <p class="meta">
                    by <?= e($r["username"]) ?><?= (int) $r["userID"] === $me ? " (you)" : "" ?> ·
                    <?= $r["cafeName"] !== null ? "Cafe rating" : "Menu item rating" ?> ·
                    <?= e($r["dateCreated"]) ?>
                </p>
                <p><?= e($r["comment"] ?: "No comment.") ?></p>
            </div>
        <?php endforeach; ?>
        </div>

        <?php if (!$ratings): ?>
            <div class="card">
                <?php if ($filtering): ?>
                    No ratings match these filters. <a href="ratings.php">Reset the filters.</a>
                <?php else: ?>
                    No ratings yet. <a href="rate.php">Add the first one.</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
