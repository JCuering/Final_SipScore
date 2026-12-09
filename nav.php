<?php // nav.php - top bar for logged-in pages ?>
<div class="nav">
    <a class="brand" href="cafes.php">SipScore</a>
    <div>
        <a class="link" href="cafes.php">Cafes</a>
        <a class="link" href="ratings.php">All ratings</a>
        <a class="link" href="rate.php">Rate something</a>
        <?php if (($_SESSION["role"] ?? "user") === "admin"): ?>
            <a class="link" href="admin_cafes.php">Admin</a>
        <?php endif; ?>
        <a class="link" href="logout.php">Log out (<?= e($_SESSION["username"]) ?>)</a>
    </div>
</div>
