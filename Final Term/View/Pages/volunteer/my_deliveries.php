<?php
$page = "my_deliveries";
require_once __DIR__ . "/../../../Controller/volunteer/my_deliveries.controller.php";
require_once __DIR__ . "/../../layout.php";

startPage($role, $menu, $page, $menu[$page], "Collect food and confirm delivery to the receiver.");
?>
<?php filters($page, $statuses); ?>
<section id="results" aria-live="polite">
    <h2>My Deliveries (<?= count($records) ?>)</h2>
    <div class="listings">
        <?php donationCards($records, $user); ?>
    </div>
</section>
<?php endPage(); ?>
