<?php
$page = "find_food";
require_once __DIR__ . "/../../../Controller/receiver/find_food.controller.php";
require_once __DIR__ . "/../../layout.php";

startPage($role, $menu, $page, $menu[$page], "Volunteer delivery is available within your area. Choose self pickup for other areas.");
?>
<p class="address">Delivery in <?= e($user["area"]) ?> · <?= e($user["address"]) ?> · <a href="dashboard.php?tab=profile">View profile</a></p>
<?php filters($page); ?>
<section id="results" aria-live="polite">
    <h2>Available donations (<?= count($items) ?>)</h2>
    <?php if (!$items) { ?><p class="empty">No matching listings. Try another area or check again later.</p><?php } ?>
    <div class="listings">
        <?php foreach ($items as $item) { ?>
            <article class="panel listing">
                <span class="kicker"><?= e($item["category"]) ?></span>
                <?php foodDetails($item, "Pick up by " . dateLabel($item["deadline"])); ?>
                <form method="POST" class="actions">
                    <?php listingFields($item); ?>
                    <select name="method" aria-label="Collection method">
                        <option value="pickup">Self pickup</option>
                        <option value="delivery" <?= $item["area"] !== $user["area"] ? "disabled" : "" ?>>
                            Volunteer delivery
                        </option>
                    </select>
                    <button name="action" value="request">Request food</button>
                </form>
            </article>
        <?php } ?>
    </div>
</section>
<?php endPage(); ?>
