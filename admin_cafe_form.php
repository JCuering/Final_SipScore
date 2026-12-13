<?php
// admin_cafe_form.php - ADMIN: one form used to ADD a cafe or EDIT an existing one
require "auth.php";
require_admin();

$id      = (int) ($_GET["id"] ?? $_POST["cafeID"] ?? 0);
$editing = false;
$cafe    = ["cafeName" => "", "address" => "", "city" => "", "locationLink" => "", "ownerID" => null];

// Editing? Load the existing cafe first
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT cafeID, cafeName, address, city, locationLink, ownerID FROM cafes WHERE cafeID = ?");
    $stmt->execute([$id]);
    $found = $stmt->fetch();

    if (!$found) {
        header("Location: admin_cafes.php");
        exit;
    }
    $cafe    = $found;
    $editing = true;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_check();

    $cafe["cafeName"] = trim($_POST["cafeName"] ?? "");
    $cafe["address"]  = trim($_POST["address"] ?? "");
    $cafe["city"]     = trim($_POST["city"] ?? "");
    $cafe["locationLink"] = trim($_POST["locationLink"] ?? "");
    $cafe["ownerID"]  = ($_POST["ownerID"] ?? "") === "" ? null : (int) $_POST["ownerID"];

    if ($cafe["cafeName"] === "") {
        $error = "Cafe name is required.";
    } elseif (strlen($cafe["cafeName"]) > 200 || strlen($cafe["address"]) > 200 || strlen($cafe["city"]) > 200) {
        $error = "Name, address and city must each be 200 characters or fewer.";
    } elseif ($cafe["locationLink"] !== "" &&
              (!preg_match('#^https?://#i', $cafe["locationLink"]) || strlen($cafe["locationLink"]) > 500)) {
        $error = "Location link must start with http:// or https:// (500 characters max).";
    } else {
        // Make sure the chosen owner really exists
        if ($cafe["ownerID"] !== null) {
            $chk = $pdo->prepare("SELECT 1 FROM owners WHERE ownerID = ?");
            $chk->execute([$cafe["ownerID"]]);
            if (!$chk->fetch()) {
                $error = "That owner does not exist.";
            }
        }

        if ($error === "") {
            if ($editing) {
                // UPDATE
                $stmt = $pdo->prepare(
                    "UPDATE cafes SET cafeName = ?, address = ?, city = ?, locationLink = ?, ownerID = ? WHERE cafeID = ?"
                );
                $stmt->execute([$cafe["cafeName"], $cafe["address"], $cafe["city"], $cafe["locationLink"] ?: null, $cafe["ownerID"], $id]);
                header("Location: admin_cafes.php?updated=1");
            } else {
                // CREATE
                $stmt = $pdo->prepare(
                    "INSERT INTO cafes (ownerID, cafeName, address, city, locationLink) VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->execute([$cafe["ownerID"], $cafe["cafeName"], $cafe["address"], $cafe["city"], $cafe["locationLink"] ?: null]);
                header("Location: admin_cafes.php?added=1");
            }
            exit;
        }
    }
}

$owners = $pdo->query("SELECT ownerID, fullName FROM owners ORDER BY fullName")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $editing ? "Edit" : "Add" ?> cafe - CafeRate</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include "nav.php"; ?>

    <div class="container">
        <h1><?= $editing ? "Edit cafe" : "Add a cafe" ?></h1>
        <p class="sub">Admin only.</p>

        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <?php if ($editing): ?>
                    <input type="hidden" name="cafeID" value="<?= (int) $id ?>">
                <?php endif; ?>

                <label for="cafeName">Cafe name</label>
                <input type="text" id="cafeName" name="cafeName" required maxlength="200"
                       value="<?= e($cafe["cafeName"]) ?>">

                <label for="address">Address</label>
                <input type="text" id="address" name="address" maxlength="200"
                       value="<?= e($cafe["address"]) ?>">

                <label for="city">City</label>
                <input type="text" id="city" name="city" maxlength="200"
                       value="<?= e($cafe["city"]) ?>">

                <label for="locationLink">Location link (Google Maps)</label>
                <input type="url" id="locationLink" name="locationLink" maxlength="500"
                       placeholder="https://maps.app.goo.gl/..."
                       value="<?= e($cafe["locationLink"] ?? "") ?>">

                <label for="ownerID">Owner</label>
                <select id="ownerID" name="ownerID">
                    <option value="">No owner</option>
                    <?php foreach ($owners as $o): ?>
                        <option value="<?= (int) $o["ownerID"] ?>"
                            <?= ((int) $cafe["ownerID"] === (int) $o["ownerID"] && $cafe["ownerID"] !== null) ? "selected" : "" ?>>
                            <?= e($o["fullName"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="actions">
                    <button type="submit" class="btn"><?= $editing ? "Save changes" : "Add cafe" ?></button>
                    <a class="btn outline" href="admin_cafes.php">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
