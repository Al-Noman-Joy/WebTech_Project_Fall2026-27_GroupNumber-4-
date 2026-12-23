<?php
$page = "find_deliveries";
require_once __DIR__ . "/../../../Controller/volunteer/find_deliveries.controller.php";
require_once __DIR__ . "/../../layout.php";

startPage($role, $menu, $page, $menu[$page], "Take a delivery after the donor approves the request.");
?>
<?php filters($page); ?>
<section id="results" aria-live="polite">
    <h2>Available deliveries (<?= count($items) ?>)</h2>
    <?php if (!$items) { ?><p class="empty">No matching listings. Try another area or check again later.</p><?php } ?>
    <div class="listings">
        <?php foreach ($items as $item) { ?>
            <article class="panel listing">
                <span class="kicker"><?= e($item["category"]) ?></span>
                <?php foodDetails($item, "Pick up by " . dateLabel($item["deadline"])); ?>
                <form method="POST" class="actions">
                    <?php listingFields($item); ?>
                    <button name="action" value="claim">Take delivery</button>
                </form>
            </article>
        <?php } ?>
    </div>
</section>
<?php endPage(); ?>
