<?php
$page = "dashboard";
require_once __DIR__ . "/../../../Controller/receiver/dashboard.controller.php";
require_once __DIR__ . "/../../layout.php";

if ($page === "profile") {
    profilePage($user, $menu);
} elseif ($page === "history") {
    startPage($role, $menu, $page, $menu[$page], "Review your past requests and portions received.");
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
    startPage($role, $menu, $page, "Welcome, " . $user["name"], "Find donations and track your food requests.");
?>
<div class="stats">
    <div><span>Active</span><b><?= count($active) ?></b></div>
    <div><span>Completed</span><b><?= $completed ?></b></div>
    <div><span>Portions shared</span><b><?= $portions ?></b></div>
</div>
<div class="quick-links">
    <a class="panel" href="find_food.php">
        <h2>Find Food →</h2>
        <p>Search for available food and choose how to collect it.</p>
    </a>
    <a class="panel" href="my_requests.php">
        <h2>My Requests →</h2>
        <p>Check approval and confirm self pickup.</p>
    </a>
    <a class="panel" href="dashboard.php?tab=history">
        <h2>Request History →</h2>
        <p>Review your past requests and portions received.</p>
    </a>
</div>
<section class="panel pickups">
    <h2>Upcoming pickups</h2>
    <?php if (!$next) { ?><p>No upcoming pickups.</p><?php } ?>
    <?php foreach ($next as $item) { ?>
        <div class="between">
            <a href="my_requests.php#listing-<?= (int) $item["id"] ?>"><?= e($item["title"]) ?></a>
            <span><?= e($item["area"]) ?> · <?= e(dateLabel($item["deadline"])) ?></span>
        </div>
    <?php } ?>
</section>
<?php recentActivity($events); ?>
<?php
}
endPage();
?>
