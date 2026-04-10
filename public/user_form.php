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

if (!$user || !isAdmin()) {
    header('Location: index.php');
    exit;
}

$error = '';

$firstName = '';
$lastName = '';
$email = '';
$role = 'ctenar';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim((string)($_POST['first_name'] ?? ''));
    $lastName  = trim((string)($_POST['last_name'] ?? ''));
    $email     = trim((string)($_POST['email'] ?? ''));
    $password  = (string)($_POST['password'] ?? '');
    $role      = (string)($_POST['role'] ?? 'ctenar');

    if ($firstName === '' || $lastName === '' || $email === '' || $password === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid e-mail address.';
    } elseif (!isValidCmsRole($role)) {
        $error = 'Invalid role selected.';
    } elseif (cmsUserEmailExists($email)) {
        $error = 'This e-mail address is already used.';
    } else {
        createCmsUser($firstName, $lastName, $email, $password, $role);
        header('Location: users.php?status=created');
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
    <title>Create User - CMS</title>
</head>
<body>

<div class="w3-bar w3-dark-grey">
    <div class="w3-content" style="max-width:1100px;">
        <span class="w3-bar-item"><strong>Simple CMS</strong></span>
        <span class="w3-bar-item">
            Logged in as:
            <strong><?= esc($user['first_name'] . ' ' . $user['last_name']) ?></strong>
            (<?= esc(roleLabel($user['role'])) ?>)
        </span>
        <a href="logout.php" class="w3-bar-item w3-button w3-right">Logout</a>
        <a href="users.php" class="w3-bar-item w3-button w3-right">Users</a>
        <a href="index.php" class="w3-bar-item w3-button w3-right">Homepage</a>
        <button id="theme-toggle" class="w3-bar-item theme-toggle w3-right" type="button"></button>
    </div>
</div>

<div class="w3-container" style="max-width:900px; margin:40px auto;">
    <div class="w3-card w3-white w3-padding-large">
        <h1>Create User</h1>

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
                <label>Role</label>
                <select class="w3-select w3-border" name="role" required>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrator</option>
                    <option value="redaktor" <?= $role === 'redaktor' ? 'selected' : '' ?>>Editor</option>
                    <option value="ctenar" <?= $role === 'ctenar' ? 'selected' : '' ?>>Reader</option>
                </select>
            </p>

            <p>
                <button class="w3-button w3-blue" type="submit">Create user</button>
                <a class="w3-button w3-light-grey" href="users.php">Cancel</a>
            </p>
        </form>
    </div>
</div>

</body>
</html>