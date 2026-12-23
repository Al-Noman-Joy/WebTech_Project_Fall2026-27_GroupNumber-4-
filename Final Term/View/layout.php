<?php
// Shared view elements for the five pages in each portal.
if (!defined("BASE")) {
    http_response_code(404);
    exit;
}

$menus = [
    "admin" => [
        "dashboard" => "Dashboard",
        "members" => "Members",
        "donations" => "Donations",
        "reports" => "Reports",
        "profile" => "My Profile"
    ],
    "donor" => [
        "dashboard" => "Dashboard",
        "add_donation" => "Add Donation",
        "my_donations" => "My Donations",
        "history" => "Donation History",
        "profile" => "My Profile"
    ],
    "receiver" => [
        "dashboard" => "Dashboard",
        "find_food" => "Find Food",
        "my_requests" => "My Requests",
        "history" => "Request History",
        "profile" => "My Profile"
    ],
    "volunteer" => [
        "dashboard" => "Dashboard",
        "find_deliveries" => "Find Deliveries",
        "my_deliveries" => "My Deliveries",
        "reports" => "Delivery Report",
        "profile" => "My Profile"
    ]
];
$menu = $menus[$role] ?? [];

function csrfField()
{
    echo '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function dateLabel($value)
{
    return date('j M Y, g:i a', strtotime($value));
}

function printNotice()
{
    if (isset($_SESSION["flash"])) {
        list($message, $type) = $_SESSION["flash"];
        echo '<p class="notice ' . e($type) . '" role="status">' . e($message) . '</p>';
        unset($_SESSION["flash"]);
    }
}

// Return only the listing details that the signed-in participant may see.
function listingData($row, $user)
{
    $status = displayStatus($row);
    $role = $user['role'];
    $connected = in_array($status, ['approved','assigned','in_transit'], true);
    $private = $connected && ($row['method'] === 'pickup' || $role === 'volunteer');
    $details = [];
    if ($row['receiver_id']) {
        $details[] = $row['method'] === 'delivery' ? 'Volunteer delivery' : 'Self pickup';
        if ($role !== 'donor') {
            $details[] = 'Donor · ' . $row['donor'] . ($private ? ' · ' . $row['donor_phone'] : '');
        }
        if ($role !== 'receiver') {
            $details[] = 'Receiver · ' . $row['receiver'] . ($private ? ' · ' . $row['receiver_phone'] : '');
        }
        if ($row['volunteer'] && $role !== 'volunteer') {
            $details[] = 'Volunteer · ' . $row['volunteer'] . ($connected ? ' · ' . $row['volunteer_phone'] : '');
        } elseif ($status === 'approved' && $row['method'] === 'delivery') {
            $details[] = 'Waiting for a volunteer';
        } elseif ($status === 'requested') {
            $details[] = 'Waiting for donor approval';
        }
        if ($private || $role === 'donor') {
            $details[] = 'Pickup · ' . $row['pickup_address'];
        }
        if ($connected && $row['method'] === 'delivery' && in_array($role, ['volunteer','receiver'], true)) {
            $details[] = 'Drop-off · ' . $row['delivery_address'];
        }
    } elseif ($role === 'admin') {
        $details[] = 'Donor · ' . $row['donor'];
    }
    return [
        'id' => $row['id'], 'version' => $row['version'], 'title' => $row['title'],
        'category' => $row['category'], 'quantity' => $row['quantity'], 'area' => $row['area'],
        'notes' => $row['notes'], 'status' => $status, 'details' => $details,
        'time' => $status === 'completed' ? 'Completed ' . dateLabel($row['completed_at'])
            : 'Pick up by ' . dateLabel($row['deadline']),
        'edit' => $role === 'donor' && $status === 'available' && $row['donor_id'] === $user['id'],
        'actions' => $row['actions'] ?? []
    ];
}

function labelText($value)
{
    return ucfirst(str_replace("_", " ", $value));
}

function startPage($role, $menu, $page, $title, $description)
{
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>FoodLoop | <?= e($title) ?></title>
    <link rel="stylesheet" href="../../Design/style.css" />
    <script src="../../js/ajax.js" defer></script>
    <script src="../../js/validation.js" defer></script>
</head>
<body class="<?= e($role) ?> portal">
    <header class="portal-header">
        <div class="brand">
            <a href="dashboard.php">Food<span>Loop</span></a>
            <strong><?= ucfirst($role) ?> Portal</strong>
        </div>
        <nav>
            <?php foreach ($menu as $file => $label) { ?>
                <a href="<?= e(pageLink($file)) ?>" <?= $file === $page ? 'aria-current="page"' : '' ?>>
                    <?= e($label) ?>
                </a>
            <?php } ?>
        </nav>
        <form class="logout" method="POST" action="dashboard.php">
            <?php csrfField(); ?>
            <button type="submit" name="action" value="logout">Logout</button>
        </form>
    </header>
    <main class="content">
        <?php printNotice(); ?>
        <div class="page-title">
            <h1><?= e($title) ?></h1>
            <p><?= e($description) ?></p>
        </div>
<?php
}

function endPage()
{
?>
    </main>
</body>
</html>
<?php
}

function fieldError($name, $errors)
{
    echo '<p id="' . e($name) . '-error" class="error-message" role="alert">' . e($errors[$name] ?? '') . '</p>';
}

function field($label, $name, $type, $data, $errors, $length, $autocomplete = "off")
{
    $value = $type === "password" ? "" : ($data[$name] ?? "");
?>
    <div class="form-group">
        <label for="<?= e($name) ?>"><?= e($label) ?></label>
        <input required type="<?= e($type) ?>" id="<?= e($name) ?>" name="<?= e($name) ?>"
            maxlength="<?= (int) $length ?>" autocomplete="<?= e($autocomplete) ?>"
            value="<?= e($value) ?>" aria-describedby="<?= e($name) ?>-error" />
        <?php fieldError($name, $errors); ?>
    </div>
<?php
}

function choices($values, $selected)
{
    foreach ($values as $value) {
?>
        <option value="<?= e($value) ?>" <?= $value === $selected ? "selected" : "" ?>><?= e(labelText($value)) ?></option>
<?php
    }
}

function profilePage($user, $menu)
{
    $role = $user["role"];
    startPage($role, $menu, "profile", $menu["profile"], ucfirst($role) . " account · " . labelText($user["status"]));

    $details = [
        "Full name" => $user["name"],
        "Username" => $user["username"],
        "Email" => $user["email"],
        "Mobile number" => $user["phone"]
    ];
    if ($role !== "admin") {
        $details["Area"] = $user["area"];
        $details["Address"] = $user["address"];
        if ($role !== "donor") {
            $details["Gender"] = $user["gender"];
        }
        $details[OPTION_LABELS[$role]] = $user["extra"];
    }
?>
    <dl class="panel profile-grid">
        <?php foreach ($details as $label => $value) { ?>
            <div>
                <dt><?= e($label) ?></dt>
                <dd><?= e($value === "" ? "Not provided" : $value) ?></dd>
            </div>
        <?php } ?>
    </dl>
<?php
}

function filters($page, $statuses = [])
{
?>
    <form id="filters" class="panel filters" action="<?= in_array($page, ["history", "reports"], true) ? "dashboard" : e($page) ?>.php" method="GET">
        <?php if (in_array($page, ["history", "reports"], true)) { ?>
            <input type="hidden" name="tab" value="<?= e($page) ?>" />
        <?php } ?>
        <div class="search-field">
            <label for="q"><?= $page === "members" ? "Search members" : "Search food" ?></label>
            <input type="search" name="q" id="q" maxlength="90" value="<?= e(input($_GET, 'q')) ?>"
                placeholder="<?= $page === 'members' ? 'Name, username, role or email' : 'Food name or notes' ?>" />
        </div>
        <?php if ($page !== "members") { ?>
            <div>
                <label for="area">Area</label>
                <select id="area" name="area">
                    <option value="">All areas</option>
                    <?php choices(AREAS, input($_GET, "area")); ?>
                </select>
            </div>
        <?php } ?>
        <?php if ($statuses) { ?>
            <div>
                <label for="status">Status</label>
                <select name="status" id="status">
                    <option value="">All statuses</option>
                    <?php choices($statuses, input($_GET, "status")); ?>
                </select>
            </div>
        <?php } else { ?>
            <div>
                <label for="category">Food type</label>
                <select id="category" name="category">
                    <option value="">All types</option>
                    <?php choices(OPTIONS["donor"], input($_GET, "category")); ?>
                </select>
            </div>
        <?php } ?>
        <button type="submit">Search</button>
        <a class="clear" href="<?= e(pageLink($page)) ?>">Clear</a>
    </form>
    <p id="search-error" class="error-message" role="alert"></p>
<?php
}

function listingFields($item)
{
    csrfField();
?>
    <input type="hidden" name="id" value="<?= (int) $item["id"] ?>" />
    <input type="hidden" name="version" value="<?= (int) $item["version"] ?>" />
<?php
}

function foodDetails($item, $time)
{
?>
    <h3><?= e($item["title"]) ?></h3>
    <div class="facts">
        <span><?= (int) $item["quantity"] ?> <?= $item["quantity"] == 1 ? "portion" : "portions" ?></span>
        <span><?= e($item["area"]) ?></span>
        <span><?= e($time) ?></span>
    </div>
    <?php if ($item["notes"] !== "") { ?><p><?= e($item["notes"]) ?></p><?php } ?>
<?php
}

function donationCards($records, $user)
{
    if (!$records) {
        echo '<p class="empty">No matching donations.</p>';
    }
    foreach ($records as $record) {
        $item = listingData($record, $user);
?>
    <article class="panel listing" id="listing-<?= (int) $item["id"] ?>">
        <div class="between">
            <span class="kicker"><?= e($item["category"]) ?> · #<?= (int) $item["id"] ?></span>
            <span class="pill <?= e($item["status"]) ?>"><?= e(labelText($item["status"])) ?></span>
        </div>
        <?php foodDetails($item, $item["time"]); ?>
        <?php foreach ($item["details"] as $detail) { ?>
            <p class="detail"><?= e($detail) ?></p>
        <?php } ?>
        <?php if ($item["edit"] || $item["actions"]) { ?>
            <form class="actions" method="POST">
                <?php listingFields($item); ?>
                <?php if ($item["edit"]) { ?>
                    <a class="button outline" href="add_donation.php?id=<?= (int) $item["id"] ?>">Edit</a>
                <?php } ?>
                <?php foreach ($item["actions"] as $action => $text) {
                    $danger = in_array($action, ["cancel", "withdraw", "decline", "release"], true);
                ?>
                    <button name="action" value="<?= e($action) ?>" class="<?= $danger ? "danger" : "" ?>">
                        <?= e($text) ?>
                    </button>
                <?php } ?>
            </form>
        <?php } ?>
    </article>
<?php
    }
}

function recentActivity($events)
{
?>
    <section class="panel activity">
        <h2>Recent activity</h2>
        <?php if (!$events) { ?><p>No activity yet.</p><?php } ?>
        <?php foreach ($events as $event) { ?>
            <div class="between">
                <div>
                    <b><?= e(labelText($event["event"])) ?></b>
                    <?= e($event["title"] ?? "") ?> · @<?= e($event["username"]) ?>
                    <?= $event["member"] ? " → @" . e($event["member"]) : "" ?>
                </div>
                <small><?= e(dateLabel($event["timestamp"])) ?></small>
            </div>
        <?php } ?>
    </section>
<?php
}
