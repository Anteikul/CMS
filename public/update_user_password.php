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
$password = trim((string)($_POST['password'] ?? ''));

if ($userId <= 0) {
    header('Location: users.php?status=password_invalid');
    exit;
}

$targetUser = getUserById($userId);

if (!$targetUser) {
    header('Location: users.php?status=password_invalid');
    exit;
}

if ($password === '') {
    header('Location: users.php?status=password_empty');
    exit;
}

if (strlen($password) < 6) {
    header('Location: users.php?status=password_short');
    exit;
}

updateCmsUserPassword($userId, $password);

header('Location: users.php?status=password_updated');
exit;