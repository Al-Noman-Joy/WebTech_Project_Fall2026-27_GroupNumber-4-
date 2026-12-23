<?php
$page = "my_donations";
require_once __DIR__ . "/../../../Controller/donor/my_donations.controller.php";
require_once __DIR__ . "/../../layout.php";

startPage($role, $menu, $page, $menu[$page], "Edit available donations and review requests.");
?>
<?php filters($page, $statuses); ?>
<section id="results" aria-live="polite">
    <h2>My Donations (<?= count($records) ?>)</h2>
    <div class="listings">
        <?php donationCards($records, $user); ?>
    </div>
</section>
<?php endPage(); ?>
