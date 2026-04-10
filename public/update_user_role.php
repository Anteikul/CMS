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

function resolveReturnTo(string $returnTo, string $default): string
{
    $returnTo = trim($returnTo);

    if ($returnTo === '') {
        return $default;
    }

    if (preg_match('~^(?:https?:)?//~i', $returnTo)) {
        return $default;
    }

    if (str_contains($returnTo, "\r") || str_contains($returnTo, "\n")) {
        return $default;
    }

    if (!preg_match('~^[A-Za-z0-9._?=&%#/-]+$~', $returnTo)) {
        return $default;
    }

    return $returnTo;
}

startAppSession();

$user = currentUser();
$returnTo = resolveReturnTo((string)($_POST['return_to'] ?? ''), 'users.php');

if (!$user || !isAdmin()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $returnTo);
    exit;
}

$userId = (int)($_POST['user_id'] ?? 0);
$role = (string)($_POST['role'] ?? '');

if ($userId <= 0 || !isValidCmsRole($role)) {
    header('Location: ' . $returnTo);
    exit;
}

if ($userId === (int)$user['id']) {
    header('Location: ' . $returnTo);
    exit;
}

$targetUser = getUserById($userId);

if (!$targetUser) {
    header('Location: ' . $returnTo);
    exit;
}

updateCmsUserRole($userId, $role);

header('Location: ' . $returnTo);
exit;