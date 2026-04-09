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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter both e-mail and password.';
    } elseif (!loginUser($email, $password)) {
        $error = 'Invalid e-mail or password.';
    } else {
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CMS</title>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
</head>
<body class="w3-light-grey">

<div class="w3-container" style="max-width:700px; margin:40px auto;">
    <div class="w3-card w3-white w3-padding-large">
        <h1>Login</h1>
        <p>Please sign in to access role-based features of the CMS.</p>

        <?php if ($error !== ''): ?>
            <div class="w3-panel w3-pale-red w3-border">
                <p><?= esc($error) ?></p>
            </div>
        <?php endif; ?>

        <form method="post" class="w3-container">
            <p>
                <label>E-mail</label>
                <input class="w3-input w3-border" type="email" name="email" required>
            </p>

            <p>
                <label>Password</label>
                <input class="w3-input w3-border" type="password" name="password" required>
            </p>

            <p>
                <button class="w3-button w3-blue" type="submit">Login</button>
                <a class="w3-button w3-light-grey" href="index.php">Back to homepage</a>
            </p>
        </form>

        <div class="w3-panel w3-pale-blue w3-border" style="margin-top:24px;">
            <p><strong>Demo accounts for testing:</strong></p>
            <ul>
                <li><strong>Editor:</strong> editor@example.com / editor123</li>
                <li><strong>Reader:</strong> reader@example.com / reader123</li>
            </ul>
            <p>You can also use the administrator account you created during installation.</p>
        </div>
    </div>
</div>

</body>
</html>