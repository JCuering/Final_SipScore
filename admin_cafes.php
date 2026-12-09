<?php
// admin_cafes.php - ADMIN: list all cafes, with Add, Edit and Delete
require "auth.php";
require_admin();

// DELETE: runs when a Delete button is pressed
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete") {
    csrf_check();
    $stmt = $pdo->prepare("DELETE FROM cafes WHERE cafeID = ?");
    $stmt->execute([(int) $_POST["cafeID"]]);
    header("Location: admin_cafes.php?deleted=1");
    exit;
}

// READ: every cafe with its owner and how many items and ratings it has
$cafes = $pdo->query(
    "SELECT c.cafeID, c.cafeName, c.address, c.city, o.fullName AS owner,
            (SELECT COUNT(*) FROM menu_items m WHERE m.cafeID = c.cafeID) AS itemCount,
            (SELECT COUNT(*) FROM ratings r    WHERE r.cafeID = c.cafeID) AS ratingCount
     FROM cafes c
     LEFT JOIN owners o ON c.ownerID = o.ownerID
     ORDER BY c.cafeName"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin: cafes - CafeRate</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "nav.php"; ?>

    <div class="container wide">
        <div class="toolbar">
            <div>
                <h1>Manage cafes</h1>
                <p class="sub">Admin only. Add, edit or delete cafes.</p>
            </div>
            <a class="btn" href="admin_cafe_form.php">+ Add a cafe</a>
        </div>

        <?php if (isset($_GET["added"])): ?>
            <div class="notice">Cafe added.</div>
        <?php endif; ?>
        <?php if (isset($_GET["updated"])): ?>
            <div class="notice">Cafe updated.</div>
        <?php endif; ?>
        <?php if (isset($_GET["deleted"])): ?>
            <div class="notice">Cafe deleted.</div>
        <?php endif; ?>

        <div class="card table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cafe</th>
                        <th>Address</th>
                        <th>Owner</th>
                        <th>Menu items</th>
                        <th>Ratings</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cafes as $c): ?>
                        <tr>
                            <td><?= (int) $c["cafeID"] ?></td>
                            <td><strong><?= e($c["cafeName"]) ?></strong></td>
                            <td><?= e($c["address"]) ?>, <?= e($c["city"]) ?></td>
                            <td><?= e($c["owner"] ?? "Not assigned") ?></td>
                            <td><?= (int) $c["itemCount"] ?></td>
                            <td><?= (int) $c["ratingCount"] ?></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn small"
                                       href="admin_menu.php?cafeID=<?= (int) $c["cafeID"] ?>">Menu</a>
                                    <a class="btn outline small"
                                       href="admin_cafe_form.php?id=<?= (int) $c["cafeID"] ?>">Edit</a>
                                    <form method="POST" style="margin: 0"
                                          data-name="<?= e($c["cafeName"]) ?>"
                                          onsubmit="return confirm('Delete ' + this.dataset.name + '? This also deletes its menu items and all ratings of it.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="cafeID" value="<?= (int) $c["cafeID"] ?>">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <button type="submit" class="btn danger small">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$cafes): ?>
                        <tr><td colspan="7">No cafes yet. Click "Add a cafe".</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
