<?php
declare(strict_types=1);

$configFile = __DIR__ . '/../config/config.php';
$lockFile   = __DIR__ . '/../storage/install.lock';

if (!file_exists($configFile) || !file_exists($lockFile)) {
    header('Location: install.php');
    exit;
}

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/users.php';

startAppSession();

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

$firstName = '';
$lastName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim((string)($_POST['first_name'] ?? ''));
    $lastName  = trim((string)($_POST['last_name'] ?? ''));
    $email     = trim((string)($_POST['email'] ?? ''));
    $password  = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password_confirm'] ?? '');

    if ($firstName === '' || $lastName === '' || $email === '' || $password === '' || $password2 === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid e-mail address.';
    } elseif (cmsUserEmailExists($email)) {
        $error = 'This e-mail address is already used.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must have at least 6 characters.';
    } elseif ($password !== $password2) {
        $error = 'Passwords do not match.';
    } else {
        /*
         * Public registration always creates only Reader accounts.
         * Role is hard-coded on the server side for safety.
         */
        createCmsUser($firstName, $lastName, $email, $password, 'ctenar');
        header('Location: login.php?status=registered');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
<link rel="stylesheet" href="assets/css/app.css">
<script src="assets/js/theme.js" defer></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - CMS</title>
</head>
<body>

<div class="w3-container" style="max-width:700px; margin:40px auto;">
    <div class="w3-card w3-white w3-padding-large">
        <h1>Register</h1>
        <p>Create your reader account. Public registration always creates a Reader account.</p>

        <?php if ($error !== ''): ?>
            <div class="w3-panel w3-pale-red w3-border">
                <p><?= esc($error) ?></p>
            </div>
        <?php endif; ?>

        <form method="post" class="w3-container">
            <p>
                <label>First name</label>
                <input class="w3-input w3-border" type="text" name="first_name" value="<?= esc($firstName) ?>" required>
            </p>

            <p>
                <label>Last name</label>
                <input class="w3-input w3-border" type="text" name="last_name" value="<?= esc($lastName) ?>" required>
            </p>

            <p>
                <label>E-mail</label>
                <input class="w3-input w3-border" type="email" name="email" value="<?= esc($email) ?>" required>
            </p>

            <p>
                <label>Password</label>
                <input class="w3-input w3-border" type="password" name="password" required>
            </p>

            <p>
                <label>Confirm password</label>
                <input class="w3-input w3-border" type="password" name="password_confirm" required>
            </p>

            <p>
                <button class="w3-button w3-blue" type="submit">Create account</button>
                <a class="w3-button w3-light-grey" href="login.php">Back to login</a>
                <a class="w3-button w3-light-grey" href="index.php">Homepage</a>
            </p>
        </form>
    </div>
</div>

</body>
</html>