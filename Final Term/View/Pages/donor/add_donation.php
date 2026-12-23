<?php
$page = "add_donation";
require_once __DIR__ . "/../../../Controller/donor/add_donation.controller.php";
require_once __DIR__ . "/../../layout.php";

startPage($role, $menu, $page, $id ? "Edit Donation" : "Add Donation", "Choose a pickup time within 30 days. Keep private directions in the address field.");
?>
<form class="panel donation-form" id="donationForm" method="POST">
    <?php csrfField(); ?>
    <input type="hidden" name="action" value="save" />
    <input type="hidden" name="version" value="<?= (int) $data["version"] ?>" />
    <?php field("Food name", "title", "text", $data, $errors, 90); ?>
    <div class="form-pair">
        <div class="form-group">
            <label for="category">Food type</label>
            <select name="category" id="category" required>
                <option value="">Choose a food type</option>
                <?php choices(OPTIONS["donor"], $data["category"] ?? ""); ?>
            </select>
            <?php fieldError("category", $errors); ?>
        </div>
        <div class="form-group">
            <label for="quantity">Portions</label>
            <input type="number" min="1" max="1000" name="quantity" id="quantity"
                value="<?= e($data["quantity"] ?? "") ?>" required />
            <?php fieldError("quantity", $errors); ?>
        </div>
        <div class="form-group">
            <label for="area">Area</label>
            <select id="area" name="area" required>
                <option value="">Choose an area</option>
                <?php choices(AREAS, $data["area"]); ?>
            </select>
            <?php fieldError("area", $errors); ?>
        </div>
        <div class="form-group">
            <label for="deadline">Pick up by (Dhaka time)</label>
            <input type="datetime-local" id="deadline" name="deadline" required
                value="<?= e($data["deadline"] ?? "") ?>" />
            <?php fieldError("deadline", $errors); ?>
        </div>
    </div>
    <?php field("Pickup address", "pickup_address", "text", $data, $errors, 200); ?>
    <div class="form-group">
        <label for="notes">Public notes (optional)</label>
        <textarea id="notes" name="notes" maxlength="400" rows="3"><?= e($data["notes"] ?? "") ?></textarea>
        <?php fieldError("notes", $errors); ?>
    </div>
    <button type="submit" id="publish"><?= $id ? "Save changes" : "Publish donation" ?></button>
    <a class="clear" href="my_donations.php">My Donations</a>
</form>
<?php endPage(); ?>
