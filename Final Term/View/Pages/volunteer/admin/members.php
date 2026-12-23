<?php
$page = "members";
require_once __DIR__ . "/../../../Controller/admin/members.controller.php";
require_once __DIR__ . "/../../layout.php";

startPage($role, $menu, $page, $menu[$page], "Approve new registrations or update account access.");
?>
<?php filters($page, ["pending", "approved", "suspended", "rejected"]); ?>
<section id="results" aria-live="polite">
    <h2>Members (<?= count($members) ?>)</h2>
    <?php if (!$members) { ?><p class="empty">No matching members.</p><?php } ?>
    <div class="listings">
        <?php foreach ($members as $member) {
            $status = $member["status"];
        ?>
            <article class="panel">
                <div class="between">
                    <span class="kicker"><?= e($member["role"]) ?> · <?= e($member["area"]) ?></span>
                    <span class="pill <?= e($status) ?>"><?= e(labelText($status)) ?></span>
                </div>
                <h3><?= e($member["name"]) ?> · @<?= e($member["username"]) ?></h3>
                <p><?= e($member["email"]) ?> · <?= e($member["phone"]) ?></p>
                <p><?= e($member["extra"]) ?></p>
                <form method="POST" class="actions">
                    <?php csrfField(); ?>
                    <input type="hidden" name="id" value="<?= (int) $member["id"] ?>" />
                    <input type="hidden" name="old" value="<?= e($status) ?>" />
                    <?php if ($status === "approved") { ?>
                        <button class="danger" name="status" value="suspended">Suspend</button>
                    <?php } else { ?>
                        <button name="status" value="approved"><?= $status === "suspended" ? "Restore" : "Approve" ?></button>
                        <?php if ($status === "pending") { ?>
                            <button class="danger" name="status" value="rejected">Reject</button>
                        <?php } ?>
                    <?php } ?>
                </form>
            </article>
        <?php } ?>
    </div>
</section>
<?php endPage(); ?>
