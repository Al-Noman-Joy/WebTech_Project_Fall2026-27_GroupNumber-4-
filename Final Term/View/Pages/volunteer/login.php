<?php
$page = "login";
require_once __DIR__ . "/../../../Controller/volunteer/login.controller.php";
require_once __DIR__ . "/../../layout.php";
?>

<!doctype html>
<html lang="en-US">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>FoodLoop | Volunteer Login</title>
        <link rel="stylesheet" href="../../Design/style.css" />
        <script src="../../js/validation.js" defer></script>
    </head>

    <body class="account-page volunteer">
        <header class="login-header">
            <h1>Food<span>Loop</span></h1>
            <h2>Volunteer Login</h2>
        </header>

        <nav class="topnav">
            <a href="../../../index.php">Home</a>
            <a href="./login.php" class="active" aria-current="page">Login</a>
            <a href="./registration.php">Registration</a>
        </nav>

        <main>
            <?php if ($setup) { ?>
                <p class="account-note">
                    <a href="../admin/registration.php">Register the first admin</a> to enable sign-in.
                </p>
            <?php } ?>
            <?php printNotice(); ?>
            <?php if ($Message !== "") { ?>
                <p class="notice error" role="alert"><?php echo e($Message); ?></p>
            <?php } ?>

            <form id="loginForm" method="POST" action="login.php">
                <?php csrfField(); ?>

                <fieldset class="login-fieldset">
                    <legend>Volunteer Account Login</legend>
                    <table role="presentation">
                        <tr>
                            <td>
                                <label for="username">Username or email</label>
                            </td>
                            <td>
                                <input
                                    type="text"
                                    id="username"
                                    name="username"
                                    placeholder="Enter your username or email"
                                    maxlength="190"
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
                                    placeholder="Enter your password"
                                    maxlength="72"
                                    autocomplete="current-password"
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
                                <label for="remember">Remember me</label>
                            </td>
                            <td>
                                <label class="remember">
                                    <input
                                        type="checkbox"
                                        id="remember"
                                        name="remember"
                                        value="1"
                                        <?php if ($Remember) echo "checked"; ?>
                                    />
                                    Stay signed in for 7 days
                                </label>
                            </td>
                        </tr>
                    </table>
                </fieldset>

                <div class="form-buttons">
                    <button type="submit" id="login-submit">Login</button>
                    <button type="reset" class="outline">Clear</button>
                </div>
            </form>

            <p class="account-link">
                Need an account? <a href="registration.php">Register</a>
            </p>
        </main>
    </body>
</html>
