<?php
$page = "my_requests";
require_once __DIR__ . "/../../../Controller/receiver/my_requests.controller.php";
require_once __DIR__ . "/../../layout.php";

startPage($role, $menu, $page, $menu[$page], "Check approval and confirm self pickup.");
?>
<?php filters($page, $statuses); ?>
<section id="results" aria-live="polite">
    <h2>My Requests (<?= count($records) ?>)</h2>
    <div class="listings">
        <?php donationCards($records, $user); ?>
    </div>
</section>
<?php endPage(); ?>
