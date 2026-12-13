<?php
// cafes.php - READ: list every cafe with its average rating and menu items
require "auth.php";
require_login();

// Cafes + owner name + average of cafe ratings
$cafes = $pdo->query(
    "SELECT c.cafeID, c.cafeName, c.address, c.city, c.locationLink, o.fullName AS owner,
            ROUND(AVG(r.score), 1) AS avgScore,
            COUNT(r.rating_id)     AS totalRatings
     FROM cafes c
     LEFT JOIN owners  o ON c.ownerID = o.ownerID
     LEFT JOIN ratings r ON r.cafeID  = c.cafeID
     GROUP BY c.cafeID, c.cafeName, c.address, c.city, c.locationLink, o.fullName
     ORDER BY c.cafeName"
)->fetchAll();

// Menu items + average of item ratings
$itemRows = $pdo->query(
    "SELECT m.item_id, m.cafeID, m.name, m.category, m.price,
            ROUND(AVG(r.score), 1) AS avgScore
     FROM menu_items m
     LEFT JOIN ratings r ON r.itemID = m.item_id
     GROUP BY m.item_id, m.cafeID, m.name, m.category, m.price
     ORDER BY m.category, m.name"
)->fetchAll();

// Group the items by cafe so each cafe card can list its own
$itemsByCafe = [];
foreach ($itemRows as $row) {
    $itemsByCafe[$row["cafeID"]][] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cafes - CafeRate</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "nav.php"; ?>

    <div class="container wide">
        <!-- Title stays on screen while you scroll -->
        <div class="sticky-head">
            <h1>Cafes</h1>
            <p class="sub">Hi, <?= e($_SESSION["username"]) ?>! See how customers rated each cafe and its coffee and food.</p>
        </div>

        <?php if (isset($_GET["saved"])): ?>
            <div class="notice">Thank you! Your rating was saved.</div>
        <?php endif; ?>

        <div class="grid">
        <?php foreach ($cafes as $c): ?>
            <div class="card">
                <div class="card-head">
                    <h2><?= e($c["cafeName"]) ?></h2>
                    <?php if ($c["totalRatings"] > 0): ?>
                        <span class="score"><?= e($c["avgScore"]) ?> ★
                            <span class="muted">(<?= (int) $c["totalRatings"] ?> ratings)</span>
                        </span>
                    <?php else: ?>
                        <span class="muted">No ratings yet</span>
                    <?php endif; ?>
                </div>
                <p class="meta"><?= e($c["address"]) ?>, <?= e($c["city"]) ?></p>
                <?php
                    // Use the saved link; if none yet, fall back to a Google Maps search
                    $mapUrl = $c["locationLink"]
                        ?: "https://www.google.com/maps/search/?api=1&query="
                           . urlencode($c["cafeName"] . " " . $c["address"] . " " . $c["city"]);
                ?>
                <p class="meta"><a class="map-link" href="<?= e($mapUrl) ?>" target="_blank" rel="noopener">📍 View location</a></p>
                <p class="meta">Owner: <?= e($c["owner"] ?? "Not assigned") ?></p>

                <?php if (!empty($itemsByCafe[$c["cafeID"]])): ?>
                    <div class="items">
                        <?php foreach ($itemsByCafe[$c["cafeID"]] as $m): ?>
                            <div class="item">
                                <span>
                                    <strong><?= e($m["name"]) ?></strong>
                                    <span class="muted">· <?= e($m["category"]) ?> · ₱<?= number_format($m["price"], 2) ?></span>
                                </span>
                                <span>
                                    <?php if ($m["avgScore"] !== null): ?>
                                        <span class="score"><?= e($m["avgScore"]) ?> ★</span>
                                    <?php else: ?>
                                        <span class="muted">Not rated yet</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <p class="rate-link">
                    <a class="btn outline" href="rate.php?cafeID=<?= (int) $c["cafeID"] ?>">Rate this cafe</a>
                </p>
            </div>
        <?php endforeach; ?>
        </div>

        <?php if (!$cafes): ?>
            <div class="card">No cafes yet.</div>
        <?php endif; ?>
    </div>
</body>
</html>
