<?php
$role = "admin";
require_once __DIR__ . "/../../common.php";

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

if ($Tab === "profile") {
	$page = "profile";

	// Initialize the Profile
	$data = $user;
	$errors = [];

	if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
		if ($action === "profile") {
			// Collect Personal Details
			$data["name"] = input($_POST, "name");
			$data["phone"] = input($_POST, "phone");

			// Validate Full Name and Mobile Number
			if (!preg_match("/^(?=.{3,70}$)[\p{L}][\p{L}\p{M} .'-]*$/uD", $data["name"])) {
				$errors["name"] = "Use 3–70 characters. Start with a letter.";
			}

			if (!preg_match('/^(?:\+?88)?01[3-9]\d{8}$/D', $data["phone"])) {
				$errors["phone"] = "Enter a valid Bangladesh mobile number.";
			}

			// Update Profile
			if (!$errors) {
				$db->updateProfile($user["id"], $data);
				redirect(rolePath($role, "profile"), "Your profile has been updated.");
			}
		} elseif ($action === "password") {
			// Collect Password Data
			$CurrentPassword = input($_POST, "current", false);
			$Password = input($_POST, "password", false);
			$ConfirmPassword = input($_POST, "confirm", false);

			$Account = $db->findAccount($user["username"]);

			// Verify the Old Password
			if (
				!$Account ||
				$CurrentPassword === "" ||
				strlen($CurrentPassword) > 72 ||
				strpos($CurrentPassword, "\0") !== false ||
				!password_verify($CurrentPassword, $Account["password"])
			) {
				$errors["current"] = "Your current password is incorrect.";
			}

			// Check the New Password and Confirmation
			if (
				strlen($Password) > 72 ||
				!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9\s])[^\x00\r\n]{8,}$/uD', $Password)
			) {
				$errors["password"] = "Use 8 or more characters with uppercase, lowercase, a number and a symbol.";
			}

			if ($Password !== $ConfirmPassword) {
				$errors["confirm"] = "Passwords do not match.";
			}

			if (!array_filter($errors)) {
				// Revoke earlier sign-ins when the password changes.
				$db->transaction(function () use ($db, $user, $Password) {
					$db->changePassword($user["id"], $Password);
				});

				closeSession($db);
				redirect(loginPath($role), "Password updated. Please log in again.");
			}
		} else {
			stopRequest(400, "Choose a valid profile action.");
		}
	}

	return;
}

if (isPost()) {
	stopRequest(405, "Use a dashboard form.");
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
