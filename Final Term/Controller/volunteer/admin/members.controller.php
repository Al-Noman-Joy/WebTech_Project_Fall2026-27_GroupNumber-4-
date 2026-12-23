<?php
$role = "admin";
require_once __DIR__ . "/../../common.php";

// Validate Member ID
function validateMemberID($MemberID, $AdminID)
{
	if ($MemberID < 1) {
		return "Select a valid member.";
	}

	if ($MemberID === $AdminID) {
		return "You cannot change your own access.";
	}

	return "";
}

// Validate the Requested Account Status
function validateStatusChange($CurrentStatus, $NewStatus)
{
	$Changes = [
		"pending" => ["approved", "rejected"],
		"approved" => ["suspended"],
		"suspended" => ["approved"],
		"rejected" => ["approved"]
	];

	if (!isset($Changes[$CurrentStatus])) {
		return "Check the current account status.";
	}

	if (!in_array($NewStatus, $Changes[$CurrentStatus], true)) {
		return "Select a valid account action.";
	}

	return "";
}

// Initialize Variables
$AdminID = $user["id"];
$MemberID = 0;
$CurrentStatus = "";
$NewStatus = "";
$MemberIDError = "";
$StatusError = "";

// Form Submission
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
	// Collect Form Data
	$MemberID = numberInput($_POST, "id");
	$CurrentStatus = input($_POST, "old");
	$NewStatus = input($_POST, "status");

	// Validate Form Data
	$MemberIDError = validateMemberID($MemberID, $AdminID);
	$StatusError = validateStatusChange($CurrentStatus, $NewStatus);

	if ($MemberIDError !== "" || $StatusError !== "") {
		stopRequest(400, $MemberIDError . $StatusError);
	}

	try {
		// Change Account Status and Record the Administrator's Action
		$db->transaction(function () use ($db, $AdminID, $MemberID, $CurrentStatus, $NewStatus) {
			$db->setMemberStatus(
				$AdminID,
				$MemberID,
				$CurrentStatus,
				$NewStatus
			);
		});

		redirect(rolePath("admin", "members"), "Account " . $NewStatus . ".");
	} catch (DomainException $error) {
		redirect(rolePath("admin", "members"), $error->getMessage(), "error");
	}
}

// Collect Member Search Fields
$Search = input($_GET, "q");
$Status = input($_GET, "status");
$StatusOptions = ["pending", "approved", "suspended", "rejected"];

if (!validText($Search, 0, 90)) {
	stopRequest(422, "Search text must be at most 90 characters.");
}

if ($Status !== "" && !in_array($Status, $StatusOptions, true)) {
	stopRequest(422, "Choose a valid member status.");
}

// Display Matching Accounts
$members = [];
$AllMembers = $db->members($AdminID);

foreach ($AllMembers as $Member) {
	if ($Status !== "" && $Member["status"] !== $Status) {
		continue;
	}

	$Details = $Member["name"] . " " . $Member["username"] . " " .
		$Member["role"] . " " . $Member["email"];

	if ($Search !== "" && stripos($Details, $Search) === false) {
		continue;
	}

	$members[] = $Member;
}
