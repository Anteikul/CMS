<?php
declare(strict_types=1);

$configFile = __DIR__ . '/../config/config.php';
$lockFile   = __DIR__ . '/../storage/install.lock';

if (!file_exists($configFile) || !file_exists($lockFile)) {
    header('Location: install.php');
    exit;
}

require_once __DIR__ . '/../src/auth.php';

startAppSession();

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$status = (string)($_GET['status'] ?? '');
$statusMessage = '';

if ($status === 'registered') {
    $statusMessage = tr('Account created successfully. You can log in now.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = tr('Please enter both e-mail and password.');
    } elseif (!loginUser($email, $password)) {
        $error = tr('Invalid e-mail or password.');
    } else {
        header('Location: index.php');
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
    <title><?= esc(tr('Login - CMS')) ?></title>
</head>
<body>

<div class="w3-container" style="max-width:700px; margin:40px auto;">
    <div class="w3-right" style="margin-bottom:12px;">
        <?= renderLanguageSwitcher() ?>
    </div>
    <div style="clear:both;"></div>
    <div class="w3-card w3-white w3-padding-large">
        <h1><?= esc(tr('Login')) ?></h1>
        <p><?= esc(tr('Please sign in to access role-based features of the CMS.')) ?></p>

        <?php if ($statusMessage !== ''): ?>
            <div class="w3-panel w3-pale-green w3-border">
                <p><?= esc($statusMessage) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="w3-panel w3-pale-red w3-border">
                <p><?= esc($error) ?></p>
            </div>
        <?php endif; ?>

        <form method="post" class="w3-container">
            <p>
                <label><?= esc(tr('E-mail')) ?></label>
                <input class="w3-input w3-border" type="email" name="email" required>
            </p>

            <p>
                <label><?= esc(tr('Password')) ?></label>
                <input class="w3-input w3-border" type="password" name="password" required>
            </p>

            <p>
                <button class="w3-button w3-blue" type="submit"><?= esc(tr('Login')) ?></button>
                <a class="w3-button w3-light-grey" href="register.php"><?= esc(tr('Register')) ?></a>
                <a class="w3-button w3-light-grey" href="index.php"><?= esc(tr('Back to homepage')) ?></a>
            </p>
        </form>
    </div>
</div>

</body>
</html>
