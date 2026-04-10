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

$user = currentUser();

if (!$user) {
    header('Location: login.php');
    exit;
}

$profileUser = getUserById((int)$user['id']);

if (!$profileUser) {
    header('Location: logout.php');
    exit;
}

$status = (string)($_GET['status'] ?? '');
$statusMessage = '';
$statusClass = 'w3-pale-green';

if ($status === 'updated') {
    $statusMessage = tr('Your profile was updated successfully.');
} elseif ($status === 'email_invalid') {
    $statusMessage = tr('Please enter a valid e-mail address.');
    $statusClass = 'w3-pale-red';
} elseif ($status === 'email_exists') {
    $statusMessage = tr('This e-mail address is already used by another user.');
    $statusClass = 'w3-pale-red';
} elseif ($status === 'password_short') {
    $statusMessage = tr('New password must have at least 6 characters.');
    $statusClass = 'w3-pale-red';
} elseif ($status === 'required') {
    $statusMessage = tr('Please fill in first name, last name and e-mail.');
    $statusClass = 'w3-pale-red';
}
?>
<!DOCTYPE html>
<html lang="<?= esc(cmsHtmlLang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc(tr('My profile - CMS')) ?></title>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/theme.js" defer></script>
</head>
<body>

<div class="w3-bar w3-dark-grey">
    <div class="w3-content" style="max-width:1100px;">
        <span class="w3-bar-item"><strong><?= esc(tr('Simple CMS')) ?></strong></span>
        <span class="w3-bar-item">
            <?= esc(tr('Logged in as:')) ?>
            <strong><?= esc($user['first_name'] . ' ' . $user['last_name']) ?></strong>
            (<?= esc(roleLabel($user['role'])) ?>)
        </span>

        <?= renderLanguageSwitcher() ?>
        <?= renderThemeToggle() ?>
        <a href="logout.php" class="w3-bar-item w3-button topbar-link w3-right"><?= esc(tr('Logout')) ?></a>
        <a href="index.php" class="w3-bar-item w3-button topbar-link w3-right"><?= esc(tr('Homepage')) ?></a>

        <?php if (isAdmin()): ?>
            <a href="users.php" class="w3-bar-item w3-button topbar-link w3-right"><?= esc(tr('Users')) ?></a>
        <?php endif; ?>
    </div>
</div>

<div class="w3-content" style="max-width:900px; margin-top:24px; margin-bottom:24px;">
    <div class="w3-card w3-white w3-padding-large">
        <h1><?= esc(tr('My profile')) ?></h1>
        <p><?= esc(tr('Here you can update your personal information and optionally set a new password.')) ?></p>

        <?php if ($statusMessage !== ''): ?>
            <div class="w3-panel <?= esc($statusClass) ?> w3-border">
                <p><?= esc($statusMessage) ?></p>
            </div>
        <?php endif; ?>

        <form method="post" action="update_profile.php">
            <p>
                <label><?= esc(tr('First name')) ?></label>
                <input
                    class="w3-input w3-border"
                    type="text"
                    name="first_name"
                    value="<?= esc($profileUser['jmeno']) ?>"
                    required
                >
            </p>

            <p>
                <label><?= esc(tr('Last name')) ?></label>
                <input
                    class="w3-input w3-border"
                    type="text"
                    name="last_name"
                    value="<?= esc($profileUser['prijmeni']) ?>"
                    required
                >
            </p>

            <p>
                <label><?= esc(tr('E-mail')) ?></label>
                <input
                    class="w3-input w3-border"
                    type="email"
                    name="email"
                    value="<?= esc($profileUser['mail']) ?>"
                    required
                >
            </p>

            <p>
                <label><?= esc(tr('Role')) ?></label>
                <input
                    class="w3-input w3-border"
                    type="text"
                    value="<?= esc(roleLabel($profileUser['role'])) ?>"
                    disabled
                >
            </p>

            <p>
                <label><?= esc(tr('New password')) ?></label>
                <input
                    class="w3-input w3-border"
                    type="password"
                    name="password"
                    placeholder="<?= esc(tr('Leave blank to keep your current password')) ?>"
                >
            </p>

            <p>
                <button class="w3-button w3-blue" type="submit"><?= esc(tr('Save profile')) ?></button>
                <a class="w3-button w3-light-grey" href="index.php"><?= esc(tr('Back to homepage')) ?></a>
            </p>
        </form>
    </div>
</div>

</body>
</html>
