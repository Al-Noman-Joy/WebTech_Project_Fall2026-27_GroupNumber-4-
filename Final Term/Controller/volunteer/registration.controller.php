<?php
$role = "volunteer";
require_once __DIR__ . "/../auth.php";
require_once __DIR__ . "/../../Model/options.php";

// Validate Full Name
function validateName($Name)
{
	if ($Name === "") {
		return "Full name is required.";
	}

	if (!preg_match("/^(?=.{3,70}$)[\p{L}][\p{L}\p{M} .'-]*$/uD", $Name)) {
		return "Use 3–70 characters. Start with a letter.";
	}

	return "";
}

// Validate Mobile Number
function validatePhone($Phone)
{
	if ($Phone === "") {
		return "Mobile number is required.";
	}

	if (!preg_match('/^(?:\+?88)?01[3-9]\d{8}$/D', $Phone)) {
		return "Enter a valid Bangladesh mobile number.";
	}

	return "";
}

// Validate Area
function validateArea($Area)
{
	if (!in_array($Area, AREAS, true)) {
		return "Choose an area.";
	}

	return "";
}

// Validate Address
function validateAddress($Address)
{
	if (!validText($Address, 5, 200)) {
		return "Enter an address of 5–200 characters.";
	}

	return "";
}

// Validate Gender
function validateGender($Gender)
{
	if (!in_array($Gender, GENDERS, true)) {
		return "Choose a response.";
	}

	return "";
}

// Validate Available on
function validateAvailability($Availability)
{
	if (!is_array($Availability) || count($Availability) === 0) {
		return "Select at least one option.";
	}

	foreach ($Availability as $Option) {
		if (!in_array($Option, OPTIONS["volunteer"], true)) {
			return "Select a valid option.";
		}
	}

	return "";
}

// Validate Email
function validateEmail($Email)
{
	if ($Email === "") {
		return "Email is required.";
	}

	if (strlen($Email) > 190 || !filter_var($Email, FILTER_VALIDATE_EMAIL)) {
		return "Enter a valid email address.";
	}

	return "";
}

// Validate Username
function validateUsername($Username)
{
	if ($Username === "") {
		return "Username is required.";
	}

	if (!preg_match('/^[a-zA-Z0-9_]{4,20}$/D', $Username)) {
		return "Use 4–20 letters, numbers or underscores.";
	}

	return "";
}

// Validate Password
function validatePassword($Password)
{
	if ($Password === "") {
		return "Password is required.";
	}

	if (strlen($Password) > 72 || strpos($Password, "\0") !== false) {
		return "Use a password of at most 72 bytes.";
	}

	if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9\s]).{8,}$/uD', $Password)) {
		return "Use at least 8 characters with uppercase, lowercase, a number and a symbol.";
	}

	return "";
}

// Validate Confirm Password
function validateConfirmPassword($Password, $ConfirmPassword)
{
	if ($ConfirmPassword === "") {
		return "Please confirm your password.";
	}

	if ($Password !== $ConfirmPassword) {
		return "Passwords do not match.";
	}

	return "";
}

// Initialize Variables
$Name = "";
$Phone = "";
$Area = "";
$Address = "";
$Gender = "";
$Availability = [];
$Email = "";
$Username = "";
$Password = "";
$ConfirmPassword = "";

$NameError = "";
$PhoneError = "";
$AreaError = "";
$AddressError = "";
$GenderError = "";
$AvailabilityError = "";
$EmailError = "";
$UsernameError = "";
$PasswordError = "";
$ConfirmPasswordError = "";
$Message = "";

// Form Submission
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
	// Collect Form Data
	$Name = input($_POST, "name");
	$Phone = input($_POST, "phone");
	$Area = input($_POST, "area");
	$Address = input($_POST, "address");
	$Gender = input($_POST, "gender");
	$Availability = $_POST["extra"] ?? [];
	$Email = input($_POST, "email");
	$Username = input($_POST, "username");
	$Password = input($_POST, "password", false);
	$ConfirmPassword = input($_POST, "confirm", false);

	// Validate Form Data
	$NameError = validateName($Name);
	$PhoneError = validatePhone($Phone);
	$AreaError = validateArea($Area);
	$AddressError = validateAddress($Address);
	$GenderError = validateGender($Gender);
	$AvailabilityError = validateAvailability($Availability);
	$EmailError = validateEmail($Email);
	$UsernameError = validateUsername($Username);
	$PasswordError = validatePassword($Password);
	$ConfirmPasswordError = validateConfirmPassword($Password, $ConfirmPassword);

	// Check All Validation Errors
	if (
		$NameError === "" &&
		$PhoneError === "" &&
		$AreaError === "" &&
		$AddressError === "" &&
		$GenderError === "" &&
		$AvailabilityError === "" &&
		$EmailError === "" &&
		$UsernameError === "" &&
		$PasswordError === "" &&
		$ConfirmPasswordError === ""
	) {
		// The first local registration can create the empty tables.
		if (!$db) {
			$db = new Database(true);
		}

		// Check Whether the Username or Email Already Exists
		if ($db->userExist($Username, $Email)) {
			$Message = "That username or email is already in use.";
		} else {
			// Prepare Registration Data
			$Data = [
				"email" => $Email,
				"username" => $Username,
				"name" => $Name,
				"phone" => $Phone,
				"area" => $Area,
				"address" => $Address,
				"gender" => $Gender,
				"extra" => implode(", ", array_unique($Availability))
			];

			try {
				// Insert the Account and Its Activity Record
				$db->transaction(function () use ($db, $Data, $Password, $role) {
					$db->createUser($Data, $Password, $role, "pending");
				});

				$Message = "Registration received. Wait for admin approval before logging in.";

				// Return to the Volunteer Login Page
				redirect(loginPath($role), $Message);
			} catch (mysqli_sql_exception $error) {
				if ($error->getCode() !== 1062) {
					throw $error;
				}

				$Message = "That username or email is already in use.";
			}
		}
	}
}
