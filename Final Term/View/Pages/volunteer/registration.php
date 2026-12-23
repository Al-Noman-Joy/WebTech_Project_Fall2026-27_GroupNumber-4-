<?php
$page = "registration";
require_once __DIR__ . "/../../../Controller/volunteer/registration.controller.php";
require_once __DIR__ . "/../../layout.php";
?>

<!doctype html>
<html lang="en-US">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>FoodLoop | Volunteer Registration</title>
        <link rel="stylesheet" href="../../Design/style.css" />
        <script src="../../js/validation.js" defer></script>
    </head>

    <body class="account-page volunteer">
        <header class="login-header">
            <h1>Food<span>Loop</span></h1>
            <h2>Volunteer Registration</h2>
        </header>

        <nav class="topnav">
            <a href="../../../index.php">Home</a>
            <a href="./login.php">Login</a>
            <a href="./registration.php" class="active" aria-current="page">Registration</a>
        </nav>

        <main>
            <?php printNotice(); ?>
            <?php if ($Message !== "") { ?>
                <p class="notice error" role="alert"><?php echo e($Message); ?></p>
            <?php } ?>
            <p class="account-note">An administrator will review your registration before you can log in.</p>

            <form id="registrationForm" method="POST" action="registration.php">
                <?php csrfField(); ?>

                <fieldset class="registration-fieldset">
                    <legend>Volunteer Information</legend>
                    <table role="presentation">
                        <tr>
                            <td>
                                <label for="name">Full name</label>
                            </td>
                            <td>
                                <input
                                    type="text"
                                    id="name"
                                    name="name"
                                    placeholder="Enter your full name"
                                    maxlength="70"
                                    autocomplete="name"
                                    value="<?php echo e($Name); ?>"
                                    aria-describedby="name-error"
                                    required
                                />
                                <p class="error-message" id="name-error">
                                    <?php echo e($NameError); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="phone">Mobile number</label>
                            </td>
                            <td>
                                <input
                                    type="tel"
                                    id="phone"
                                    name="phone"
                                    placeholder="01XXXXXXXXX"
                                    maxlength="16"
                                    autocomplete="tel"
                                    value="<?php echo e($Phone); ?>"
                                    aria-describedby="phone-error"
                                    required
                                />
                                <p class="error-message" id="phone-error">
                                    <?php echo e($PhoneError); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="email">Email</label>
                            </td>
                            <td>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    placeholder="Enter your email"
                                    maxlength="190"
                                    autocomplete="email"
                                    value="<?php echo e($Email); ?>"
                                    aria-describedby="email-error"
                                    required
                                />
                                <p class="error-message" id="email-error">
                                    <?php echo e($EmailError); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="area">Area</label></td>
                            <td>
                                <select id="area" name="area" required>
                                    <option value="">Choose an area</option>
                                    <?php foreach (AREAS as $Option) { ?>
                                        <option
                                            value="<?php echo e($Option); ?>"
                                            <?php if ($Area === $Option) echo "selected"; ?>
                                        >
                                            <?php echo e($Option); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                                <p class="error-message" id="area-error"><?php echo e($AreaError); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="address">Address</label>
                            </td>
                            <td>
                                <input
                                    type="text"
                                    id="address"
                                    name="address"
                                    placeholder="Enter your full address"
                                    maxlength="200"
                                    autocomplete="street-address"
                                    value="<?php echo e($Address); ?>"
                                    aria-describedby="address-error"
                                    required
                                />
                                <p class="error-message" id="address-error">
                                    <?php echo e($AddressError); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td>Gender</td>
                            <td class="options">
                                <?php foreach (GENDERS as $Option) { ?>
                                    <label>
                                        <input type="radio" name="gender" required
                                            value="<?php echo e($Option); ?>"
                                            <?php if ($Gender === $Option) echo "checked"; ?>
                                        />
                                        <?php echo e($Option); ?>
                                    </label>
                                <?php } ?>
                                <p class="error-message" id="gender-error"><?php echo e($GenderError); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <td>Available on</td>
                            <td class="options">
                                <?php foreach (OPTIONS["volunteer"] as $Option) { ?>
                                    <label>
                                        <input
                                            type="checkbox"
                                            name="extra[]"
                                            value="<?php echo e($Option); ?>"
                                            <?php
                                            if (is_array($Availability) && in_array($Option, $Availability, true)) {
                                                echo "checked";
                                            }
                                            ?>
                                        />
                                        <?php echo e($Option); ?>
                                    </label>
                                <?php } ?>
                                <p class="error-message" id="extra-error"><?php echo e($AvailabilityError); ?></p>
                            </td>
                        </tr>
                    </table>
                </fieldset>

                <fieldset class="registration-fieldset">
                    <legend>Account Information</legend>
                    <table role="presentation">
                        <tr>
                            <td>
                                <label for="username">Username</label>
                            </td>
                            <td>
                                <input
                                    type="text"
                                    id="username"
                                    name="username"
                                    placeholder="4–20 letters, digits or underscores"
                                    maxlength="20"
                                    autocomplete="username"
                                    value="<?php echo e($Username); ?>"
                                    aria-describedby="username-error"
                                    required
                                />
                                <p class="error-message" id="username-error">
                                    <?php echo e($UsernameError); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="password">Password</label>
                            </td>
                            <td>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    placeholder="Create a password"
                                    maxlength="72"
                                    autocomplete="new-password"
                                    aria-describedby="password-error"
                                    required
                                />
                                <p class="error-message" id="password-error">
                                    <?php echo e($PasswordError); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="confirm">Confirm password</label>
                            </td>
                            <td>
                                <input
                                    type="password"
                                    id="confirm"
                                    name="confirm"
                                    placeholder="Enter the password again"
                                    maxlength="72"
                                    autocomplete="new-password"
                                    aria-describedby="confirm-error"
                                    required
                                />
                                <p class="error-message" id="confirm-error">
                                    <?php echo e($ConfirmPasswordError); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                    <small>Use at least 8 characters with uppercase, lowercase, a number and a symbol.</small>
                </fieldset>

                <div class="form-buttons">
                    <button type="submit" id="registration-submit">Register</button>
                    <button type="reset" class="outline">Clear</button>
                </div>
            </form>

            <p class="account-link">
                Already registered? <a href="login.php">Log in</a>
            </p>
        </main>
    </body>
</html>
