<?php
$page = "dashboard";
require_once __DIR__ . "/../../../Controller/donor/dashboard.controller.php";
require_once __DIR__ . "/../../layout.php";

if ($page === "profile") {
    profilePage($user, $menu);
} elseif ($page === "history") {
    startPage($role, $menu, $page, $menu[$page], "Review completed, expired and cancelled donations.");
?>
<?php filters($page, $statuses); ?>
<section id="results" aria-live="polite">
    <div class="stats">
        <div><span>Completed</span><b><?= $totals["completed"] ?></b></div>
        <div><span>Cancelled</span><b><?= $totals["cancelled"] ?></b></div>
        <div><span>Expired</span><b><?= $totals["expired"] ?></b></div>
        <div><span>Portions shared</span><b id="portions"><?= (int) $shared ?></b></div>
    </div>
    <h2>Past listings (<?= count($records) ?>)</h2>
    <div class="listings">
        <?php donationCards($records, $user); ?>
    </div>
</section>
<?php
} else {
    startPage($role, $menu, $page, "Welcome, " . $user["name"], "Share surplus food and manage requests.");
?>
<div class="stats">
    <div><span>Active</span><b><?= count($active) ?></b></div>
    <div><span>Completed</span><b><?= $completed ?></b></div>
    <div><span>Portions shared</span><b><?= $portions ?></b></div>
</div>
<div class="quick-links">
    <a class="panel" href="add_donation.php">
        <h2>Add Donation →</h2>
        <p>Publish a listing with a pickup address and deadline.</p>
    </a>
    <a class="panel" href="my_donations.php">
        <h2>My Donations →</h2>
        <p>Edit available donations and review requests.</p>
    </a>
    <a class="panel" href="dashboard.php?tab=history">
        <h2>Donation History →</h2>
        <p>Review completed, expired and cancelled donations.</p>
    </a>
</div>
<section class="panel pickups">
    <h2>Upcoming pickups</h2>
    <?php if (!$next) { ?><p>No upcoming pickups.</p><?php } ?>
    <?php foreach ($next as $item) { ?>
        <div class="between">
            <a href="my_donations.php#listing-<?= (int) $item["id"] ?>"><?= e($item["title"]) ?></a>
            <span><?= e($item["area"]) ?> · <?= e(dateLabel($item["deadline"])) ?></span>
        </div>
    <?php } ?>
</section>
<?php recentActivity($events); ?>
<?php
}
endPage();
?>
