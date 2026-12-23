<?php
$page = "home";
$role = "";
require_once __DIR__ . "/Controller/auth.php";
$summary = $setup ? null : $db->impact();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>FoodLoop | Welcome</title>
    <link rel="stylesheet" href="View/Design/style.css" />
</head>
<body class="home">
<main>
        <div class="welcome-heading">
            <h1>Welcome to <span>FoodLoop</span></h1>
            <p>Share surplus food, find a meal or make a delivery in your community.</p>
            <?php if ($setup) { ?>
                <p class="impact"><a href="View/Pages/admin/registration.php">First visit? Register the first admin →</a></p>
            <?php } else { ?>
                <p class="impact"><?= (int) $summary["available"] ?> available · <?= (int) $summary["shared"] ?> completed · <?= (int) $summary["portions"] ?> portions shared</p>
            <?php } ?>
        </div>
        <section class="panel portal-container">
            <h2>Choose your portal</h2>
            <div class="role-grid">
                <a class="role-card donor" href="View/Pages/donor/login.php">
                    <h3>Donor</h3>
                    <p>Share extra food and approve requests from receivers.</p>
                    <strong>Donor Login →</strong>
                </a>
                <a class="role-card receiver" href="View/Pages/receiver/login.php">
                    <h3>Receiver</h3>
                    <p>Find food and choose self pickup or volunteer delivery.</p>
                    <strong>Receiver Login →</strong>
                </a>
                <a class="role-card volunteer" href="View/Pages/volunteer/login.php">
                    <h3>Volunteer</h3>
                    <p>Collect approved donations and deliver them to receivers.</p>
                    <strong>Volunteer Login →</strong>
                </a>
                <a class="role-card admin" href="View/Pages/admin/login.php">
                    <h3>Admin</h3>
                    <p>Approve accounts, manage donations and review reports.</p>
                    <strong>Admin Login →</strong>
                </a>
            </div>
        </section>
</main>
</body>
</html>
