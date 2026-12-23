<?php
$page = "dashboard";
require_once __DIR__ . "/../../../Controller/volunteer/dashboard.controller.php";
require_once __DIR__ . "/../../layout.php";

if ($page === "profile") {
    profilePage($user, $menu);
} elseif ($page === "reports") {
    startPage($role, $menu, $page, $menu[$page], "Review past deliveries and portions delivered.");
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
    startPage($role, $menu, $page, "Welcome, " . $user["name"], "Find approved deliveries and track your pickups.");
?>
<div class="stats">
    <div><span>Active</span><b><?= count($active) ?></b></div>
    <div><span>Completed</span><b><?= $completed ?></b></div>
    <div><span>Portions shared</span><b><?= $portions ?></b></div>
</div>
<div class="quick-links">
    <a class="panel" href="find_deliveries.php">
        <h2>Find Deliveries →</h2>
        <p>Take a delivery after the donor approves the request.</p>
    </a>
    <a class="panel" href="my_deliveries.php">
        <h2>My Deliveries →</h2>
        <p>Collect food and confirm delivery to the receiver.</p>
    </a>
    <a class="panel" href="dashboard.php?tab=reports">
        <h2>Delivery Report →</h2>
        <p>Review past deliveries and portions delivered.</p>
    </a>
</div>
<section class="panel pickups">
    <h2>Upcoming pickups</h2>
    <?php if (!$next) { ?><p>No upcoming pickups.</p><?php } ?>
    <?php foreach ($next as $item) { ?>
        <div class="between">
            <a href="my_deliveries.php#listing-<?= (int) $item["id"] ?>"><?= e($item["title"]) ?></a>
            <span><?= e($item["area"]) ?> · <?= e(dateLabel($item["deadline"])) ?></span>
        </div>
    <?php } ?>
</section>
<?php recentActivity($events); ?>
<?php
}
endPage();
?>
