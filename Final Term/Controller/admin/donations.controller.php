<?php
$role = "admin";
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
	if (in_array($status, ["available", "requested", "approved", "assigned", "in_transit"], true)) {
		return ["cancel" => "Cancel listing"];
	}
	return [];
}

function adminAction(&$row, $action, $user)
{
	$row["status"] = "cancelled";
	return "donation_cancelled";
}

// Process the Submitted Action
if (isPost()) {
	try {
		$message = changeDonation($db, $user, $action, "adminAction");
		$target = $action === "cancel" ? "reports" : "donations";
		redirect(rolePath($role, $target), $message);
	} catch (DomainException $error) {
		redirect(rolePath($role, $page), $error->getMessage(), "error");
	}
}

// Collect Search Fields
$statuses = ["available", "requested", "approved", "assigned", "in_transit"];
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
