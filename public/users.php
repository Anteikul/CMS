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

$status = $_GET['status'] ?? '';
$statusMessage = '';

if ($status === 'created') {
    $statusMessage = 'User created successfully.';
} elseif ($status === 'role_updated') {
    $statusMessage = 'User role updated successfully.';
} elseif ($status === 'deleted') {
    $statusMessage = 'User deleted successfully.';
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
    <title>User Administration - CMS</title>
</head>
<body>

<div class="w3-bar w3-dark-grey">
    <div class="w3-content" style="max-width:1200px;">
        <span class="w3-bar-item"><strong>Simple CMS</strong></span>
        <span class="w3-bar-item">
            Logged in as:
            <strong><?= esc($user['first_name'] . ' ' . $user['last_name']) ?></strong>
            (<?= esc(roleLabel($user['role'])) ?>)
        </span>
        <button id="theme-toggle" class="w3-bar-item theme-toggle w3-right" type="button"></button>
        <a href="logout.php" class="w3-bar-item w3-button topbar-link w3-right">Logout</a>
        <a href="index.php" class="w3-bar-item w3-button topbar-link w3-right">Homepage</a>
    </div>
</div>

<div class="w3-content" style="max-width:1200px; margin-top:24px; margin-bottom:24px;">
    <div class="w3-card w3-white w3-padding-large">
        <h1 id="users-list">User Administration</h1>
        <p>Only administrators can manage users.</p>

        <?php if ($statusMessage !== ''): ?>
            <div class="w3-panel w3-pale-green w3-border">
                <p><?= esc($statusMessage) ?></p>
            </div>
        <?php endif; ?>

        <p>
            <a class="w3-button w3-blue" href="user_form.php">Create new user</a>
        </p>

        <table class="w3-table w3-bordered w3-striped">
            <tr>
                <th>ID</th>
                <th>First name</th>
                <th>Last name</th>
                <th>E-mail</th>
                <th>Role</th>
                <th>Actions</th>
            </tr>

            <?php foreach ($users as $row): ?>
                <?php $userAnchor = 'user-' . (int)$row['id']; ?>
                <tr id="<?= esc($userAnchor) ?>">
                    <td><?= (int)$row['id'] ?></td>
                    <td><?= esc($row['jmeno']) ?></td>
                    <td><?= esc($row['prijmeni']) ?></td>
                    <td><?= esc($row['mail']) ?></td>
                    <td>
                        <?php if ((int)$row['id'] === (int)$user['id']): ?>
                            <strong><?= esc(roleLabel($row['role'])) ?></strong><br>
                            <span class="w3-text-grey"><em>You cannot change your own role</em></span>
                        <?php else: ?>
                            <form method="post" action="update_user_role.php" style="display:flex; gap:8px; align-items:center;">
                                <input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>">
                                <input type="hidden" name="return_to" value="users.php#<?= esc($userAnchor) ?>">
                                <select class="w3-select w3-border" name="role" style="width:auto;">
                                    <option value="admin" <?= $row['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                                    <option value="redaktor" <?= $row['role'] === 'redaktor' ? 'selected' : '' ?>>Editor</option>
                                    <option value="ctenar" <?= $row['role'] === 'ctenar' ? 'selected' : '' ?>>Reader</option>
                                </select>
                                <button class="w3-button w3-small w3-green" type="submit">Save role</button>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int)$row['id'] === (int)$user['id']): ?>
                            <span class="w3-text-grey"><em>You cannot delete yourself</em></span>
                        <?php else: ?>
                            <form
                                method="post"
                                action="delete_user.php"
                                style="display:inline;"
                                onsubmit="return confirm('Are you sure you want to delete this user?');"
                            >
                                <input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>">
                                <input type="hidden" name="return_to" value="users.php#<?= esc($userAnchor) ?>">
                                <button class="w3-button w3-small w3-red" type="submit">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

</body>
</html>