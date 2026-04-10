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

$firstName = '';
$lastName = '';
$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim((string)($_POST['first_name'] ?? ''));
    $lastName = trim((string)($_POST['last_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

    if ($firstName === '' || $lastName === '' || $email === '' || $password === '' || $passwordConfirm === '') {
        $error = tr('Please fill in all required fields.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = tr('Please enter a valid e-mail address.');
    } elseif (cmsUserEmailExists($email)) {
        $error = tr('This e-mail address is already used.');
    } elseif (strlen($password) < 6) {
        $error = tr('Password must have at least 6 characters.');
    } elseif ($password !== $passwordConfirm) {
        $error = tr('Passwords do not match.');
    } else {
        createCmsUser($firstName, $lastName, $email, $password, 'ctenar');
        header('Location: login.php?status=registered');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= esc(cmsHtmlLang()) ?>">
<head>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/theme.js" defer></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc(tr('Register - CMS')) ?></title>
</head>
<body>

<div class="w3-container" style="max-width:700px; margin:40px auto;">
    <div class="w3-right" style="margin-bottom:12px;">
        <?= renderLanguageSwitcher() ?>
    </div>
    <div style="clear:both;"></div>
    <div class="w3-card w3-white w3-padding-large">
        <h1><?= esc(tr('Register')) ?></h1>
        <p><?= esc(tr('Create your reader account.')) ?></p>

        <?php if ($error !== ''): ?>
            <div class="w3-panel w3-pale-red w3-border">
                <p><?= esc($error) ?></p>
            </div>
        <?php endif; ?>

        <form method="post" class="w3-container">
            <p>
                <label><?= esc(tr('First name')) ?></label>
                <input class="w3-input w3-border" type="text" name="first_name" value="<?= esc($firstName) ?>" required>
            </p>

            <p>
                <label><?= esc(tr('Last name')) ?></label>
                <input class="w3-input w3-border" type="text" name="last_name" value="<?= esc($lastName) ?>" required>
            </p>

            <p>
                <label><?= esc(tr('E-mail')) ?></label>
                <input class="w3-input w3-border" type="email" name="email" value="<?= esc($email) ?>" required>
            </p>

            <p>
                <label><?= esc(tr('Password')) ?></label>
                <input class="w3-input w3-border" type="password" name="password" required>
            </p>

            <p>
                <label><?= esc(tr('Confirm password')) ?></label>
                <input class="w3-input w3-border" type="password" name="password_confirm" required>
            </p>

            <p>
                <button class="w3-button w3-blue" type="submit"><?= esc(tr('Create account')) ?></button>
                <a class="w3-button w3-light-grey" href="login.php"><?= esc(tr('Login')) ?></a>
                <a class="w3-button w3-light-grey" href="index.php"><?= esc(tr('Back to homepage')) ?></a>
            </p>
        </form>
    </div>
</div>

</body>
</html>
