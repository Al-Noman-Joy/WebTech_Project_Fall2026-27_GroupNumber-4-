<?php
$page = "dashboard";
require_once __DIR__ . "/../../../Controller/admin/dashboard.controller.php";
require_once __DIR__ . "/../../layout.php";

if ($page === "profile") {
    startPage($role, $menu, $page, $menu[$page], $user["name"] . " · @" . $user["username"] . " · " . $user["email"]);
?>
<div class="profile-grid">
    <form class="panel" id="profileForm" method="POST">
        <?php csrfField(); ?>
        <input type="hidden" name="action" value="profile" />
        <h2>Personal details</h2>
        <?php personalFields($role, $data, $errors); ?>
        <button type="submit">Save changes</button>
    </form>
    <form class="panel" id="passwordForm" method="POST">
        <?php csrfField(); ?>
        <input type="hidden" name="action" value="password" />
        <h2>Change password</h2>
        <?php field("Current password", "current", "password", [], $errors, 72, "current-password"); ?>
        <?php newPasswordFields($errors); ?>
        <button type="submit">Update password</button>
    </form>
</div>
<?php
} elseif ($page === "reports") {
    startPage($role, $menu, $page, $menu[$page], "Review past listings, totals by area and recent activity.");
?>
<?php filters($page, $statuses); ?>
<section id="results" aria-live="polite">
    <div class="stats">
        <div><span>Completed</span><b><?= $totals["completed"] ?></b></div>
        <div><span>Cancelled</span><b><?= $totals["cancelled"] ?></b></div>
        <div><span>Expired</span><b><?= $totals["expired"] ?></b></div>
        <div><span>Portions shared</span><b id="portions"><?= (int) $shared ?></b></div>
    </div>
    <div class="panel by-area">
        <h2>Completed portions by area</h2>
        <?php foreach ($byArea as $area => $count) { ?>
            <span><?= e($area) ?> <b><?= (int) $count ?></b></span>
        <?php } ?>
    </div>
    <h2>Past listings (<?= count($records) ?>)</h2>
    <div class="listings">
        <?php donationCards($records, $user); ?>
    </div>
</section>
<?php recentActivity($events); ?>
<?php
} else {
    startPage($role, $menu, $page, "Welcome, " . $user["name"], "Manage accounts and monitor food donations.");
?>
<div class="stats">
    <div><span>Active</span><b><?= count($active) ?></b></div>
    <div><span>Completed</span><b><?= $completed ?></b></div>
    <div><span>Portions shared</span><b><?= $portions ?></b></div>
    <div><span>Pending members</span><b><?= $pending ?></b></div>
</div>
<div class="quick-links">
    <a class="panel" href="members.php">
        <h2>Members →</h2>
        <p>Approve new registrations or update account access.</p>
    </a>
    <a class="panel" href="donations.php">
        <h2>Donations →</h2>
        <p>Track the status of all current donations.</p>
    </a>
    <a class="panel" href="dashboard.php?tab=reports">
        <h2>Reports →</h2>
        <p>Review past listings, totals by area and recent activity.</p>
    </a>
</div>
<section class="panel pickups">
    <h2>Upcoming pickups</h2>
    <?php if (!$next) { ?><p>No upcoming pickups.</p><?php } ?>
    <?php foreach ($next as $item) { ?>
        <div class="between">
            <a href="donations.php#listing-<?= (int) $item["id"] ?>"><?= e($item["title"]) ?></a>
            <span><?= e($item["area"]) ?> · <?= e(dateLabel($item["deadline"])) ?></span>
        </div>
    <?php } ?>
</section>
<?php recentActivity($events); ?>
<?php
}
endPage();
?>
