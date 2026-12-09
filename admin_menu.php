<?php
// admin_menu.php - ADMIN: add, edit and delete the menu items of ONE cafe
require "auth.php";
require_admin();

$cafeID = (int) ($_GET["cafeID"] ?? $_POST["cafeID"] ?? 0);

// Which cafe is this?
$stmt = $pdo->prepare("SELECT cafeID, cafeName FROM cafes WHERE cafeID = ?");
$stmt->execute([$cafeID]);
$cafe = $stmt->fetch();

if (!$cafe) {
    header("Location: admin_cafes.php");
    exit;
}

$error   = "";
$editing = false;
$form    = ["item_id" => 0, "name" => "", "category" => "coffee", "price" => ""];

// EDIT button pressed: load that item into the form (only if it belongs to this cafe)
if (isset($_GET["edit"])) {
    $stmt = $pdo->prepare(
        "SELECT item_id, name, category, price FROM menu_items WHERE item_id = ? AND cafeID = ?"
    );
    $stmt->execute([(int) $_GET["edit"], $cafeID]);
    $found = $stmt->fetch();
    if ($found) {
        $form    = $found;
        $editing = true;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_check();
    $action = $_POST["action"] ?? "";

    if ($action === "delete") {
        // DELETE (its ratings are removed too by ON DELETE CASCADE)
        $stmt = $pdo->prepare("DELETE FROM menu_items WHERE item_id = ? AND cafeID = ?");
        $stmt->execute([(int) $_POST["item_id"], $cafeID]);
        header("Location: admin_menu.php?cafeID=$cafeID&deleted=1");
        exit;
    }

    // ADD or UPDATE
    $form["item_id"]  = (int) ($_POST["item_id"] ?? 0);
    $form["name"]     = trim($_POST["name"] ?? "");
    $form["category"] = $_POST["category"] ?? "";
    $form["price"]    = trim($_POST["price"] ?? "");
    $editing          = $form["item_id"] > 0;

    if ($form["name"] === "" || strlen($form["name"]) > 100) {
        $error = "Item name is required (up to 100 characters).";
    } elseif (!in_array($form["category"], ["coffee", "food"], true)) {
        $error = "Please choose coffee or food.";
    } elseif (!is_numeric($form["price"]) || $form["price"] < 0 || $form["price"] > 999999.99) {
        $error = "Please enter a valid price.";
    } else {
        $price = round((float) $form["price"], 2);

        if ($editing) {
            // UPDATE
            $stmt = $pdo->prepare(
                "UPDATE menu_items SET name = ?, category = ?, price = ?
                 WHERE item_id = ? AND cafeID = ?"
            );
            $stmt->execute([$form["name"], $form["category"], $price, $form["item_id"], $cafeID]);
            header("Location: admin_menu.php?cafeID=$cafeID&updated=1");
        } else {
            // CREATE
            $stmt = $pdo->prepare(
                "INSERT INTO menu_items (cafeID, name, category, price) VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$cafeID, $form["name"], $form["category"], $price]);
            header("Location: admin_menu.php?cafeID=$cafeID&added=1");
        }
        exit;
    }
}

// READ: this cafe's menu
$stmt = $pdo->prepare(
    "SELECT item_id, name, category, price FROM menu_items
     WHERE cafeID = ? ORDER BY category, name"
);
$stmt->execute([$cafeID]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin: menu - CafeRate</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "nav.php"; ?>

    <div class="container wide">
        <div class="toolbar">
            <div>
                <h1>Menu: <?= e($cafe["cafeName"]) ?></h1>
                <p class="sub">Admin only. Add, edit or delete this cafe's coffee and food.</p>
            </div>
            <a class="btn outline" href="admin_cafes.php">&larr; Back to cafes</a>
        </div>

        <?php if (isset($_GET["added"])): ?>
            <div class="notice">Menu item added.</div>
        <?php endif; ?>
        <?php if (isset($_GET["updated"])): ?>
            <div class="notice">Menu item updated.</div>
        <?php endif; ?>
        <?php if (isset($_GET["deleted"])): ?>
            <div class="notice">Menu item deleted.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- ADD / EDIT form -->
        <div class="card">
            <h2><?= $editing ? "Edit menu item" : "Add a menu item" ?></h2>
            <form method="POST">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="cafeID" value="<?= (int) $cafeID ?>">
                <input type="hidden" name="item_id" value="<?= (int) $form["item_id"] ?>">

                <label for="name">Item name</label>
                <input type="text" id="name" name="name" required maxlength="100"
                       placeholder="e.g. Caramel Latte" value="<?= e($form["name"]) ?>">

                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <option value="coffee" <?= $form["category"] === "coffee" ? "selected" : "" ?>>Coffee</option>
                    <option value="food"   <?= $form["category"] === "food"   ? "selected" : "" ?>>Food</option>
                </select>

                <label for="price">Price (₱)</label>
                <input type="number" id="price" name="price" required min="0" step="0.01"
                       placeholder="e.g. 150.00" value="<?= e($form["price"]) ?>">

                <div class="actions">
                    <button type="submit" class="btn"><?= $editing ? "Save changes" : "Add item" ?></button>
                    <?php if ($editing): ?>
                        <a class="btn outline" href="admin_menu.php?cafeID=<?= (int) $cafeID ?>">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Current menu -->
        <div class="card table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $m): ?>
                        <tr>
                            <td><strong><?= e($m["name"]) ?></strong></td>
                            <td><?= e($m["category"]) ?></td>
                            <td>₱<?= number_format($m["price"], 2) ?></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn outline small"
                                       href="admin_menu.php?cafeID=<?= (int) $cafeID ?>&edit=<?= (int) $m["item_id"] ?>">Edit</a>
                                    <form method="POST" style="margin: 0"
                                          data-name="<?= e($m["name"]) ?>"
                                          onsubmit="return confirm('Delete ' + this.dataset.name + '? This also deletes its ratings.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="cafeID" value="<?= (int) $cafeID ?>">
                                        <input type="hidden" name="item_id" value="<?= (int) $m["item_id"] ?>">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <button type="submit" class="btn danger small">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$items): ?>
                        <tr><td colspan="4">No menu items yet. Add the first one above.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
