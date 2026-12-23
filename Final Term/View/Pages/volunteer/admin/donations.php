<?php
$page = "donations";
require_once __DIR__ . "/../../../Controller/admin/donations.controller.php";
require_once __DIR__ . "/../../layout.php";

startPage($role, $menu, $page, $menu[$page], "Track the status of all current donations.");
?>
<?php filters($page, $statuses); ?>
<section id="results" aria-live="polite">
    <h2>Donations (<?= count($records) ?>)</h2>
    <div class="listings">
        <?php donationCards($records, $user); ?>
    </div>
</section>
<?php endPage(); ?>
