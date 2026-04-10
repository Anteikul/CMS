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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php');
    exit;
}

$userId = (int)($_POST['user_id'] ?? 0);
$role = (string)($_POST['role'] ?? '');

if ($userId <= 0 || !isValidCmsRole($role)) {
    header('Location: users.php');
    exit;
}

if ($userId === (int)$user['id']) {
    header('Location: users.php');
    exit;
}

$targetUser = getUserById($userId);

if (!$targetUser) {
    header('Location: users.php');
    exit;
}

updateCmsUserRole($userId, $role);

header('Location: users.php?status=role_updated');
exit;