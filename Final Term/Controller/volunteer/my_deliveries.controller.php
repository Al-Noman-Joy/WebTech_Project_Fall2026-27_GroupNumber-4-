<?php
$role = "volunteer";
require_once __DIR__ . "/../auth.php";
require_once __DIR__ . "/../../Model/options.php";
require_once __DIR__ . "/../donations.php";

// Validate Search Filters
function validateSearch($Search)
{
	if (!validText($Search, 0, 90)) {
		return "Enter up to 90 characters.";
	}

	return "";
}

function validateAreaFilter($Area)
{
	if ($Area !== "" && !in_array($Area, AREAS, true)) {
		return "Choose a valid area.";
	}

	return "";
}

function validateStatusFilter($Status, $Statuses)
{
	if ($Status !== "" && !in_array($Status, $Statuses, true)) {
		return "Choose an available status.";
	}

	return "";
}

// Check Ownership and the Current Donation Status
function allowedActions($row, $user)
{
	$status = displayStatus($row);
	if ($row["volunteer_id"] === $user["id"]) {
		if ($status === "assigned") {
			return ["collect" => "Mark picked up", "release" => "Release delivery"];
		}
		if ($status === "in_transit") {
			return ["deliver" => "Mark delivered"];
		}
	}
	return [];
}

function volunteerAction(&$row, $action, $user)
{
	if ($action === "release") {
		$row["volunteer_id"] = null;
		$row["status"] = "approved";
		return "delivery_released";
	}
	if ($action === "collect") {
		$row["status"] = "in_transit";
		return "food_collected";
	}
	$row["status"] = "completed";
	return "food_delivered";
}

// Process the Submitted Action
if (isPost()) {
	try {
		$message = changeDonation($db, $user, $action, "volunteerAction");
		$target = $action === "deliver" ? "reports" : "my_deliveries";
		redirect(rolePath($role, $target), $message);
	} catch (DomainException $error) {
		redirect(rolePath($role, $page), $error->getMessage(), "error");
	}
}

// Collect Search Fields
$statuses = ["assigned", "in_transit"];
$Search = input($_GET, "q");
$Area = input($_GET, "area");
$Status = input($_GET, "status");

// Validate Search Fields
$SearchError = validateSearch($Search);
$AreaError = validateAreaFilter($Area);
$StatusError = validateStatusFilter($Status, $statuses);

if ($SearchError !== "" || $AreaError !== "" || $StatusError !== "") {
	stopRequest(422, $SearchError . $AreaError . $StatusError);
}

// Retrieve the Donations for This Account
$Donations = $db->dashboard($user);
$records = [];

foreach ($Donations as $Donation) {
	$CurrentStatus = displayStatus($Donation);

	if (!in_array($CurrentStatus, $statuses, true)) {
		continue;
	}

	if ($Status !== "" && $CurrentStatus !== $Status) {
		continue;
	}

	if ($Area !== "" && $Donation["area"] !== $Area) {
		continue;
	}

	$Description = $Donation["title"] . " " . $Donation["category"] .
		" " . $Donation["notes"] . " #" . $Donation["id"];

	if ($Search !== "" && stripos($Description, $Search) === false) {
		continue;
	}

	// Only display buttons for actions this user may perform.
	$Donation["actions"] = allowedActions($Donation, $user);
	$records[] = $Donation;
}

// Display the Nearest Deadlines First
usort($records, function ($First, $Second) {
	return $First["deadline"] <=> $Second["deadline"];
});
