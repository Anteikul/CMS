<?php
declare(strict_types=1);

function runInstaller(): void
{
    $configFile = __DIR__ . '/../config/config.php';
    $lockFile   = __DIR__ . '/../storage/install.lock';

    if (file_exists($configFile) || file_exists($lockFile)) {
        echo renderPage('Already installed', '
            <div class="w3-panel w3-yellow w3-padding">
                <h3>Installation already completed</h3>
                <p>The CMS is already installed. Delete config/config.php and storage/install.lock only if you really want to reinstall it.</p>
                <p><a href="index.php" class="w3-button w3-blue">Go to homepage</a></p>
            </div>
        ');
        return;
    }

    $checks = runEnvironmentChecks();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $result = handleInstallSubmit($_POST);

        if ($result['success']) {
            file_put_contents($lockFile, "installed on " . date('Y-m-d H:i:s'));
            header('Location: index.php');
            exit;
        }

        echo renderInstallForm($checks, $result['message']);
        return;
    }

    echo renderInstallForm($checks);
}

function runEnvironmentChecks(): array
{
    return [
        'php_version'   => version_compare(PHP_VERSION, '8.1.0', '>='),
        'pdo'           => extension_loaded('pdo'),
        'pdo_mysql'     => extension_loaded('pdo_mysql'),
        'mbstring'      => extension_loaded('mbstring'),
        'xml'           => extension_loaded('xml'),
        'config_writable' => is_writable(__DIR__ . '/../config'),
        'storage_writable' => is_writable(__DIR__ . '/../storage'),
    ];
}

function handleInstallSubmit(array $data): array
{
    $dbHost = trim($data['db_host'] ?? '');
    $dbName = trim($data['db_name'] ?? '');
    $dbUser = trim($data['db_user'] ?? '');
    $dbPass = (string)($data['db_pass'] ?? '');

    $adminFirst = trim($data['admin_first_name'] ?? '');
    $adminLast  = trim($data['admin_last_name'] ?? '');
    $adminMail  = trim($data['admin_email'] ?? '');
    $adminPass  = (string)($data['admin_password'] ?? '');

    if (
        $dbHost === '' || $dbName === '' || $dbUser === '' ||
        $adminFirst === '' || $adminLast === '' || $adminMail === '' || $adminPass === ''
    ) {
        return ['success' => false, 'message' => 'Please fill in all required fields.'];
    }

    try {
        $pdo = new PDO("mysql:host={$dbHost};charset=utf8mb4", $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$dbName}`");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS autori (
                id INT AUTO_INCREMENT PRIMARY KEY,
                jmeno VARCHAR(100) NOT NULL,
                prijmeni VARCHAR(100) NOT NULL,
                mail VARCHAR(190) NOT NULL UNIQUE,
                heslo VARCHAR(255) NOT NULL,
                role ENUM('admin', 'redaktor', 'ctenar') NOT NULL DEFAULT 'ctenar'
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS clanky (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nadpis VARCHAR(255) NOT NULL,
                obsah MEDIUMTEXT NOT NULL,
                autor INT NOT NULL,
                datum_cas DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `like` INT NOT NULL DEFAULT 0,
                dislike INT NOT NULL DEFAULT 0,
                CONSTRAINT fk_autor FOREIGN KEY (autor) REFERENCES autori(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $passwordHash = password_hash($adminPass, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            INSERT INTO autori (jmeno, prijmeni, mail, heslo, role)
            VALUES (?, ?, ?, ?, 'admin')
        ");
        $stmt->execute([$adminFirst, $adminLast, $adminMail, $passwordHash]);

        $adminId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare("
            INSERT INTO clanky (nadpis, obsah, autor, `like`, dislike)
            VALUES (?, ?, ?, 0, 0)
        ");
        $stmt->execute([
            'Welcome to the CMS',
            '<p>This is the first sample article created by the installer.</p>',
            $adminId
        ]);

        $configContent = "<?php\nreturn " . var_export([
            'db_host' => $dbHost,
            'db_name' => $dbName,
            'db_user' => $dbUser,
            'db_pass' => $dbPass,
            'installed' => true,
        ], true) . ";\n";

        file_put_contents(__DIR__ . '/../config/config.php', $configContent);

        return ['success' => true, 'message' => 'Installation completed successfully.'];
    } catch (Throwable $e) {
        return ['success' => false, 'message' => 'Installation failed: ' . $e->getMessage()];
    }
}

function renderInstallForm(array $checks, string $message = ''): string
{
    $checksHtml = '';
    foreach ($checks as $name => $ok) {
        $checksHtml .= '<li class="w3-padding-small">' .
            htmlspecialchars($name) . ': ' .
            ($ok ? '<span class="w3-text-green">OK</span>' : '<span class="w3-text-red">FAIL</span>') .
            '</li>';
    }

    $messageHtml = '';
    if ($message !== '') {
        $messageHtml = '<div class="w3-panel w3-pale-red w3-border">' . htmlspecialchars($message) . '</div>';
    }

    $body = '
    <div class="w3-container" style="max-width: 760px; margin: 40px auto;">
        <div class="w3-card w3-white w3-padding">
            <h1>CMS Installer</h1>
            <p>This installer will create the database structure and the first admin account.</p>

            ' . $messageHtml . '

            <h3>Environment checks</h3>
            <ul class="w3-ul w3-border">' . $checksHtml . '</ul>

            <h3>Database settings</h3>
            <form method="post" class="w3-container">
                <p><label>DB Host</label><input class="w3-input w3-border" type="text" name="db_host" value="localhost" required></p>
                <p><label>DB Name</label><input class="w3-input w3-border" type="text" name="db_name" value="cms_db" required></p>
                <p><label>DB User</label><input class="w3-input w3-border" type="text" name="db_user" required></p>
                <p><label>DB Password</label><input class="w3-input w3-border" type="password" name="db_pass"></p>

                <h3>Administrator account</h3>
                <p><label>First name</label><input class="w3-input w3-border" type="text" name="admin_first_name" required></p>
                <p><label>Last name</label><input class="w3-input w3-border" type="text" name="admin_last_name" required></p>
                <p><label>Email</label><input class="w3-input w3-border" type="email" name="admin_email" required></p>
                <p><label>Password</label><input class="w3-input w3-border" type="password" name="admin_password" required></p>

                <p><button class="w3-button w3-blue" type="submit">Install CMS</button></p>
            </form>
        </div>
    </div>';

    return renderPage('CMS Installer', $body);
}

function renderPage(string $title, string $body): string
{
    return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($title) . '</title>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
</head>
<body class="w3-light-grey">
' . $body . '
</body>
</html>';
}