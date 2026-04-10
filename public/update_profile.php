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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profile.php');
    exit;
}

$userId = (int)$user['id'];
$firstName = trim((string)($_POST['first_name'] ?? ''));
$lastName  = trim((string)($_POST['last_name'] ?? ''));
$email     = trim((string)($_POST['email'] ?? ''));
$password  = trim((string)($_POST['password'] ?? ''));

if ($firstName === '' || $lastName === '' || $email === '') {
    header('Location: profile.php?status=required');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: profile.php?status=email_invalid');
    exit;
}

if (cmsUserEmailExistsExceptId($email, $userId)) {
    header('Location: profile.php?status=email_exists');
    exit;
}

if ($password !== '' && strlen($password) < 6) {
    header('Location: profile.php?status=password_short');
    exit;
}

updateCmsUserProfile($userId, $firstName, $lastName, $email);

if ($password !== '') {
    updateCmsUserPassword($userId, $password);
}

/*
 * Best-effort session refresh for common session layouts.
 */
if (isset($_SESSION['cms_user']) && is_array($_SESSION['cms_user'])) {
    $_SESSION['cms_user']['first_name'] = $firstName;
    $_SESSION['cms_user']['last_name'] = $lastName;
    $_SESSION['cms_user']['email'] = $email;
}

if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    $_SESSION['user']['first_name'] = $firstName;
    $_SESSION['user']['last_name'] = $lastName;
    $_SESSION['user']['email'] = $email;
}

header('Location: profile.php?status=updated');
exit;