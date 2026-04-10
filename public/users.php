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

$users = getAllUsers();

$status = (string)($_GET['status'] ?? '');
$statusMessage = '';
$statusClass = 'w3-pale-green';

if ($status === 'created') {
    $statusMessage = tr('User created successfully.');
} elseif ($status === 'role_updated') {
    $statusMessage = tr('User role updated successfully.');
} elseif ($status === 'deleted') {
    $statusMessage = tr('User deleted successfully.');
} elseif ($status === 'password_updated') {
    $statusMessage = tr('User password updated successfully.');
} elseif ($status === 'password_empty') {
    $statusMessage = tr('Please enter a new password.');
    $statusClass = 'w3-pale-red';
} elseif ($status === 'password_short') {
    $statusMessage = tr('Password must have at least 6 characters.');
    $statusClass = 'w3-pale-red';
} elseif ($status === 'password_invalid') {
    $statusMessage = tr('Selected user was not found.');
    $statusClass = 'w3-pale-red';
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
    <title><?= esc(tr('User Administration - CMS')) ?></title>
</head>
<body>

<div class="w3-bar w3-dark-grey">
    <div class="w3-content" style="max-width:1400px;">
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
        <a href="profile.php" class="w3-bar-item w3-button topbar-link w3-right"><?= esc(tr('My profile')) ?></a>
    </div>
</div>

<div class="w3-content" style="max-width:1400px; margin-top:24px; margin-bottom:24px;">
    <div class="w3-card w3-white w3-padding-large">
        <h1><?= esc(tr('User Administration')) ?></h1>
        <p><?= esc(tr('Only administrators can manage users.')) ?></p>

        <?php if ($statusMessage !== ''): ?>
            <div class="w3-panel <?= esc($statusClass) ?> w3-border">
                <p><?= esc($statusMessage) ?></p>
            </div>
        <?php endif; ?>

        <p>
            <a class="w3-button w3-blue" href="user_form.php"><?= esc(tr('Create new user')) ?></a>
        </p>

        <div class="w3-responsive">
            <table class="w3-table w3-bordered w3-striped">
                <tr>
                    <th><?= esc(tr('ID')) ?></th>
                    <th><?= esc(tr('First name')) ?></th>
                    <th><?= esc(tr('Last name')) ?></th>
                    <th><?= esc(tr('E-mail')) ?></th>
                    <th><?= esc(tr('Role')) ?></th>
                    <th><?= esc(tr('Password')) ?></th>
                    <th><?= esc(tr('Actions')) ?></th>
                </tr>

                <?php foreach ($users as $row): ?>
                    <tr>
                        <td><?= (int)$row['id'] ?></td>
                        <td><?= esc($row['jmeno']) ?></td>
                        <td><?= esc($row['prijmeni']) ?></td>
                        <td><?= esc($row['mail']) ?></td>

                        <td style="min-width:260px;">
                            <?php if ((int)$row['id'] === (int)$user['id']): ?>
                                <strong><?= esc(roleLabel($row['role'])) ?></strong><br>
                                <span class="w3-text-grey"><em><?= esc(tr('You cannot change your own role')) ?></em></span>
                            <?php else: ?>
                                <form method="post" action="update_user_role.php" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                    <input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>">
                                    <select class="w3-select w3-border" name="role" style="width:auto; min-width:150px;">
                                        <option value="admin" <?= $row['role'] === 'admin' ? 'selected' : '' ?>><?= esc(tr('Administrator')) ?></option>
                                        <option value="redaktor" <?= $row['role'] === 'redaktor' ? 'selected' : '' ?>><?= esc(tr('Editor')) ?></option>
                                        <option value="ctenar" <?= $row['role'] === 'ctenar' ? 'selected' : '' ?>><?= esc(tr('Reader')) ?></option>
                                    </select>
                                    <button class="w3-button w3-small w3-green" type="submit"><?= esc(tr('Save role')) ?></button>
                                </form>
                            <?php endif; ?>
                        </td>

                        <td style="min-width:280px;">
                            <form method="post" action="update_user_password.php" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                <input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>">

                                <input
                                    class="w3-input w3-border"
                                    type="password"
                                    name="password"
                                    placeholder="<?= esc(tr('New password')) ?>"
                                    style="width:180px;"
                                    required
                                >

                                <button class="w3-button w3-small w3-blue" type="submit">
                                    <?= esc(tr('Change password')) ?>
                                </button>
                            </form>
                        </td>

                        <td style="min-width:180px;">
                            <?php if ((int)$row['id'] === (int)$user['id']): ?>
                                <span class="w3-text-grey"><em><?= esc(tr('You cannot delete yourself')) ?></em></span>
                            <?php else: ?>
                                <form
                                    method="post"
                                    action="delete_user.php"
                                    style="display:inline;"
                                    onsubmit="return confirm('<?= esc(tr('Are you sure you want to delete this user?')) ?>');"
                                >
                                    <input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>">
                                    <button class="w3-button w3-small w3-red" type="submit"><?= esc(tr('Delete')) ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</div>

</body>
</html>
