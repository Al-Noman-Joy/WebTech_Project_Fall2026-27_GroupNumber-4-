<?php
$role = "receiver";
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

function validateCategory($Category)
{
	if ($Category !== "" && !in_array($Category, OPTIONS["donor"], true)) {
		return "Select a valid food type.";
	}

	return "";
}

// Check Availability and Process the Request
function allowedActions($row, $user)
{
	if (displayStatus($row) === "available") {
		return ["request" => "Request food"];
	}
	return [];
}

function requestFood(&$row, $action, $user)
{
	$method = input($_POST, "method");
	if (!in_array($method, ["pickup", "delivery"], true)) {
		throw new DomainException("Choose pickup or delivery.");
	}
	if ($method === "delivery" && $row["area"] !== $user["area"]) {
		throw new DomainException("For another area, choose self pickup or update your delivery address.");
	}
	$row["delivery_address"] = $method === "delivery" ? $user["address"] : null;
	$row["receiver_id"] = $user["id"];
	$row["method"] = $method;
	$row["status"] = "requested";
	return "food_requested";
}

if (isPost()) {
	try {
		$message = changeDonation($db, $user, $action, "requestFood");
		redirect(rolePath($role, "my_requests"), $message);
	} catch (DomainException $error) {
		redirect(rolePath($role, $page), $error->getMessage(), "error");
	}
}

// Collect Form Data
$Search = input($_GET, "q");
$Area = input($_GET, "area");
$Category = input($_GET, "category");

// Validate Form Data
$SearchError = validateSearch($Search);
$AreaError = validateAreaFilter($Area);
$CategoryError = validateCategory($Category);

if (
	$SearchError !== "" ||
	$AreaError !== "" ||
	$CategoryError !== ""
) {
	stopRequest(422, $SearchError . $AreaError . $CategoryError);
}

// The Search Form and AJAX Both Use the Same Query
$items = $db->search(
	$role,
	$Search,
	$Area,
	$Category
);
