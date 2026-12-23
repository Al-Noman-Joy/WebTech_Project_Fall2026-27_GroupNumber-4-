<?php
$role = "donor";
require_once __DIR__ . "/../auth.php";
require_once __DIR__ . "/../../Model/options.php";
require_once __DIR__ . "/../donations.php";

// Validate Food Name
function validateFoodName($Title)
{
	if ($Title === "") {
		return "Food name is required.";
	}

	if (!validText($Title, 3, 90)) {
		return "Use 3–90 characters for the food name.";
	}

	return "";
}

// Validate Food Type
function validateCategory($Category)
{
	if (!in_array($Category, OPTIONS["donor"], true)) {
		return "Choose a food type.";
	}

	return "";
}

// Validate Number of Portions
function validateQuantity($Quantity)
{
	if ($Quantity === "") {
		return "Enter the number of portions.";
	}

	if (!filter_var($Quantity, FILTER_VALIDATE_INT) || $Quantity < 1 || $Quantity > 1000) {
		return "Enter 1–1,000 whole portions.";
	}

	return "";
}

// Validate Pickup Location
function validateArea($Area)
{
	if (!in_array($Area, AREAS, true)) {
		return "Choose a pickup area.";
	}

	return "";
}

function validatePickupAddress($Address)
{
	if (!validText($Address, 5, 200)) {
		return "Enter a pickup location of 5–200 characters.";
	}

	return "";
}

// Validate Pickup Date and Time
function validateDeadline($Deadline)
{
	if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $Deadline)) {
		return "Choose a pickup date and time.";
	}

	$DateObject = DateTime::createFromFormat("!Y-m-d\TH:i", $Deadline);

	if (!$DateObject || $DateObject->format("Y-m-d\TH:i") !== $Deadline) {
		return "Enter a valid pickup date.";
	}

	$PickupTime = $DateObject->getTimestamp();

	if ($PickupTime <= time() || $PickupTime > time() + 30 * 86400) {
		return "Choose a future pickup time within 30 days, in Bangladesh time.";
	}

	return "";
}

// Validate Public Notes
function validateNotes($Notes)
{
	if (!validText($Notes, 0, 400)) {
		return "Use at most 400 characters.";
	}

	return "";
}

// Initialize Variables
$DonorID = $user["id"];
$id = numberInput($_GET, "id");
$errors = [];

$data = [
	"title" => "",
	"category" => "",
	"quantity" => "",
	"area" => $user["area"],
	"pickup_address" => $user["address"],
	"deadline" => "",
	"notes" => "",
	"version" => 0
];

// Load the Donor's Existing Listing for Editing
if (isset($_GET["id"])) {
	$Donation = $db->donationById($id);

	if (
		!$Donation ||
		$Donation["donor_id"] !== $DonorID ||
		displayStatus($Donation) !== "available"
	) {
		stopRequest(403, "Only your own available donations can be edited.");
	}

	$data = $Donation;
	$data["deadline"] = date("Y-m-d\TH:i", strtotime($Donation["deadline"]));
}

// Form Submission
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
	if ($action !== "save") {
		stopRequest(400, "Invalid donation form.");
	}

	// Collect Form Data
	$Title = input($_POST, "title");
	$Category = input($_POST, "category");
	$Quantity = input($_POST, "quantity");
	$Area = input($_POST, "area");
	$PickupAddress = input($_POST, "pickup_address");
	$Deadline = input($_POST, "deadline");
	$Notes = input($_POST, "notes");
	$Version = numberInput($_POST, "version");

	// Validate Form Data
	$errors["title"] = validateFoodName($Title);
	$errors["category"] = validateCategory($Category);
	$errors["quantity"] = validateQuantity($Quantity);
	$errors["area"] = validateArea($Area);
	$errors["pickup_address"] = validatePickupAddress($PickupAddress);
	$errors["deadline"] = validateDeadline($Deadline);
	$errors["notes"] = validateNotes($Notes);

	// Prepare Donation Data
	$data = [
		"title" => $Title,
		"category" => $Category,
		"quantity" => $Quantity,
		"area" => $Area,
		"pickup_address" => $PickupAddress,
		"deadline" => $Deadline,
		"notes" => $Notes,
		"version" => $Version
	];

	// Save the Donation after All Validation Checks
	if (!array_filter($errors)) {
		$data["deadline"] = date("Y-m-d H:i:s", strtotime($Deadline));

		try {
			$db->transaction(function () use ($db, $DonorID, $id, $Version, $data) {
				if ($id) {
					$db->editDonation($DonorID, $id, $Version, $data);
				} else {
					$db->addDonation($DonorID, $data);
				}
			});

			$Message = $id ? "Donation updated." : "Donation published.";
			redirect(rolePath("donor", "my_donations"), $Message);
		} catch (DomainException $error) {
			redirect(rolePath("donor", "my_donations"), $error->getMessage(), "error");
		}
	}
}
