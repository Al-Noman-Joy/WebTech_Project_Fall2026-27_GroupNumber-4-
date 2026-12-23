<?php
$role = "donor";
require_once __DIR__ . "/../auth.php";

// Validate Username or Email
function validateLoginName($Username)
{
	if ($Username === "") {
		return "Enter your username or email.";
	}

	if (strpos($Username, "@") !== false) {
		if (strlen($Username) > 190 || !filter_var($Username, FILTER_VALIDATE_EMAIL)) {
			return "Enter a valid email address.";
		}
	} elseif (!preg_match('/^[a-zA-Z0-9_]{4,20}$/D', $Username)) {
		return "Use 4–20 letters, numbers or underscores.";
	}

	return "";
}

// Validate Password
function validatePassword($Password)
{
	if ($Password === "") {
		return "Enter your password.";
	}

	if (strlen($Password) > 72 || strpos($Password, "\0") !== false) {
		return "Enter a valid password.";
	}

	return "";
}

// Initialize Variables
$Username = "";
$Password = "";
$Remember = false;

$UsernameError = "";
$PasswordError = "";
$Message = "";

// Form Submission
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
	// Collect Form Data
	$Username = input($_POST, "username");
	$Password = input($_POST, "password", false);
	$Remember = isset($_POST["remember"]);

	// Validate Form Data
	$UsernameError = validateLoginName($Username);
	$PasswordError = validatePassword($Password);

	if ($UsernameError === "" && $PasswordError === "") {
		if ($setup) {
			$Message = "The first administrator must register before login is available.";
		} else {
			// Find the Donor Account
			$Donor = $db->findAccount($Username);

			// Verify the Password and Selected Portal
			if (
				!$Donor ||
				$Donor["role"] !== $role ||
				!password_verify($Password, $Donor["password"])
			) {
				$Message = "Check your username or email, password and selected role.";
			} elseif ($Donor["status"] === "pending") {
				$Message = "Waiting for admin approval.";
			} elseif ($Donor["status"] !== "approved") {
				$Message = "Your account is " . $Donor["status"] . ". Please contact the administrator.";
			} else {
				// Start the Donor Session
				session_regenerate_id(true);
				$_SESSION = [];
				$_SESSION["uid"] = $Donor["id"];
				$_SESSION["version"] = $Donor["session_version"];
				$_SESSION["csrf"] = bin2hex(random_bytes(32));

				// Remember Me Cookie
				if ($Remember) {
					$Token = bin2hex(random_bytes(32));
					$db->remember($Donor["id"], $Token);

					setcookie(
						"fl_remember",
						$Token,
						COOKIE_OPTIONS + ["expires" => time() + 7 * 86400]
					);
				}

				// Record Login and Open Dashboard
				$db->logEvent($Donor["id"], "logged_in");

				header("Location: dashboard.php", true, 303);
				exit();
			}
		}
	}
}
