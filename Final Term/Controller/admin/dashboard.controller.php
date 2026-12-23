<?php
$role = "admin";
require_once __DIR__ . "/../auth.php";
require_once __DIR__ . "/../../Model/options.php";
require_once __DIR__ . "/../donations.php";

// Logout
if (isPost() && $action === "logout") {
	$db->logEvent($user["id"], "logged_out");
	closeSession($db);
	redirect(loginPath($role), "You have logged out.");
}

// The dashboard contains the profile and past donations.
$Tab = input($_GET, "tab");
if (!in_array($Tab, ["", "profile", "reports"], true)) {
	stopRequest(404, "Choose a valid dashboard section.");
}

if (isPost()) {
	stopRequest(405, "Use a dashboard form.");
}

if ($Tab === "profile") {
	$page = "profile";
	return;
}

if ($Tab === "reports") {
	$page = "reports";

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

	// Count Completed, Cancelled and Expired Donations
	$totals = [
		"completed" => 0,
		"cancelled" => 0,
		"expired" => 0
	];

	$byArea = array_fill_keys(AREAS, 0);
	$shared = 0;

	// Collect Search Fields
	$statuses = ["completed", "cancelled", "expired"];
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

		$records[] = $Donation;
		$totals[$CurrentStatus]++;

		if ($CurrentStatus === "completed") {
			$shared += $Donation["quantity"];
			$byArea[$Donation["area"]] += $Donation["quantity"];
		}
	}

	// Recent Account and Donation Activity
	$events = $db->activity($user);

	return;
}

// Load the Admin Dashboard
$Donations = $db->dashboard($user);
$active = [];
$completed = 0;
$portions = 0;

foreach ($Donations as $Donation) {
	$Status = displayStatus($Donation);

	if ($Status === "completed") {
		$completed++;
		$portions += $Donation["quantity"];
	} elseif ($Status !== "cancelled" && $Status !== "expired") {
		$active[] = $Donation;
	}
}

// Show the Nearest Pickups First
usort($active, function ($First, $Second) {
	return $First["deadline"] <=> $Second["deadline"];
});

$next = array_slice($active, 0, 3);
$events = array_slice($db->activity($user), 0, 6);

// Count Accounts Waiting for Approval
$pending = 0;
foreach ($db->members($user["id"]) as $Member) {
	if ($Member["status"] === "pending") {
		$pending++;
	}
}
