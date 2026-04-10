<?php
declare(strict_types=1);

/**
 * Main installer entry point.
 */
function runInstaller(): void
{
    $configFile = __DIR__ . '/../config/config.php';
    $lockFile   = __DIR__ . '/../storage/install.lock';

    if (file_exists($configFile) || file_exists($lockFile)) {
        echo renderPage('CMS Installer', '
            <div class="w3-container" style="max-width:800px; margin:40px auto;">
                <div class="w3-card w3-white w3-padding">
                    <h1>CMS Installer</h1>
                    <div class="w3-panel w3-yellow w3-border">
                        <p><strong>The system is already installed.</strong></p>
                        <p>If you want to reinstall it, delete:</p>
                        <ul>
                            <li><code>config/config.php</code></li>
                            <li><code>storage/install.lock</code></li>
                        </ul>
                    </div>
                    <p><a class="w3-button w3-blue" href="index.php">Go to homepage</a></p>
                </div>
            </div>
        ');
        return;
    }

    $checks = runEnvironmentChecks();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $result = handleInstallSubmit($_POST);

        if ($result['success']) {
            echo renderSuccessPage($result['message']);
            return;
        }

        echo renderInstallForm($checks, $result['message'], $_POST);
        return;
    }

    echo renderInstallForm($checks);
}

/**
 * Basic environment checks.
 */
function runEnvironmentChecks(): array
{
    return [
        'PHP version >= 8.1'        => version_compare(PHP_VERSION, '8.1.0', '>='),
        'PDO extension'             => extension_loaded('pdo'),
        'PDO MySQL extension'       => extension_loaded('pdo_mysql'),
        'mbstring extension'        => extension_loaded('mbstring'),
        'XML extension'             => extension_loaded('xml'),
        'Config directory writable' => is_writable(__DIR__ . '/../config'),
        'Storage directory writable'=> is_writable(__DIR__ . '/../storage'),
    ];
}

/**
 * Handles installer form submission.
 */
function handleInstallSubmit(array $data): array
{
    $dbHost = trim((string)($data['db_host'] ?? ''));
    $dbName = trim((string)($data['db_name'] ?? ''));
    $dbUser = trim((string)($data['db_user'] ?? ''));
    $dbPass = (string)($data['db_pass'] ?? '');

    $adminFirst = trim((string)($data['admin_first_name'] ?? ''));
    $adminLast  = trim((string)($data['admin_last_name'] ?? ''));
    $adminMail  = trim((string)($data['admin_email'] ?? ''));
    $adminPass  = (string)($data['admin_password'] ?? '');

    if (
        $dbHost === '' || $dbName === '' || $dbUser === '' ||
        $adminFirst === '' || $adminLast === '' || $adminMail === '' || $adminPass === ''
    ) {
        return ['success' => false, 'message' => 'Please fill in all required fields.'];
    }

    if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName)) {
        return ['success' => false, 'message' => 'Database name may contain only letters, numbers and underscore.'];
    }

    if (!filter_var($adminMail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Administrator e-mail is not valid.'];
    }

    try {
        $pdo = new PDO(
            "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
            $dbUser,
            $dbPass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        createTables($pdo);
        seedUsersAndArticles($pdo, $adminFirst, $adminLast, $adminMail, $adminPass);
        writeConfigFile($dbHost, $dbName, $dbUser, $dbPass);
        writeLockFile();

        return ['success' => true, 'message' => 'Installation completed successfully.'];
    } catch (Throwable $e) {
        return ['success' => false, 'message' => 'Installation failed: ' . $e->getMessage()];
    }
}

/**
 * Creates required tables if they do not exist.
 */
function createTables(PDO $pdo): void
{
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
            CONSTRAINT fk_clanky_autor FOREIGN KEY (autor)
                REFERENCES autori(id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS article_votes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            article_id INT NOT NULL,
            user_id INT NOT NULL,
            vote ENUM('like', 'dislike') NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_article_user (article_id, user_id),
            CONSTRAINT fk_article_votes_article
                FOREIGN KEY (article_id) REFERENCES clanky(id)
                ON DELETE CASCADE,
            CONSTRAINT fk_article_votes_user
                FOREIGN KEY (user_id) REFERENCES autori(id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            article_id INT NOT NULL,
            user_id INT NOT NULL,
            content TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_comments_article
                FOREIGN KEY (article_id) REFERENCES clanky(id)
                ON DELETE CASCADE,
            CONSTRAINT fk_comments_user
                FOREIGN KEY (user_id) REFERENCES autori(id)
                ON DELETE CASCADE,
            INDEX idx_comments_article_created (article_id, created_at, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

/**
 * Creates admin, editor, reader and sample articles.
 */
function seedUsersAndArticles(
    PDO $pdo,
    string $adminFirst,
    string $adminLast,
    string $adminMail,
    string $adminPass
): void {
    $count = (int)$pdo->query("SELECT COUNT(*) AS cnt FROM autori")->fetch()['cnt'];

    if ($count > 0) {
        return;
    }

    $insertUser = $pdo->prepare("
        INSERT INTO autori (jmeno, prijmeni, mail, heslo, role)
        VALUES (?, ?, ?, ?, ?)
    ");

    $insertUser->execute([
        $adminFirst,
        $adminLast,
        $adminMail,
        password_hash($adminPass, PASSWORD_DEFAULT),
        'admin'
    ]);
    $adminId = (int)$pdo->lastInsertId();

    $insertUser->execute([
        'Eva',
        'Editor',
        'editor@example.com',
        password_hash('editor123', PASSWORD_DEFAULT),
        'redaktor'
    ]);
    $editorId = (int)$pdo->lastInsertId();

    $insertUser->execute([
        'Robert',
        'Reader',
        'reader@example.com',
        password_hash('reader123', PASSWORD_DEFAULT),
        'ctenar'
    ]);
    $readerId = (int)$pdo->lastInsertId();

    $insertArticle = $pdo->prepare("
        INSERT INTO clanky (nadpis, obsah, autor, `like`, dislike)
        VALUES (?, ?, ?, ?, ?)
    ");

    $insertArticle->execute([
        'Welcome to the CMS',
        '<p>This is the first article created automatically during installation.</p>',
        $adminId,
        3,
        0
    ]);

    $insertArticle->execute([
        'Editor test article',
        '<p>This sample article belongs to the editor account and can be used for testing role permissions later.</p>',
        $editorId,
        1,
        0
    ]);

    $insertArticle->execute([
        'Reader information',
        '<p>The reader account can only read articles and use like or dislike.</p>',
        $readerId,
        0,
        0
    ]);
}

/**
 * Writes application config file.
 */
function writeConfigFile(string $dbHost, string $dbName, string $dbUser, string $dbPass): void
{
    $configPath = __DIR__ . '/../config/config.php';

    $config = [
        'db_host'   => $dbHost,
        'db_name'   => $dbName,
        'db_user'   => $dbUser,
        'db_pass'   => $dbPass,
        'installed' => true,
    ];

    $content = "<?php\nreturn " . var_export($config, true) . ";\n";

    if (file_put_contents($configPath, $content) === false) {
        throw new RuntimeException('Could not write config/config.php');
    }
}

/**
 * Writes install lock file.
 */
function writeLockFile(): void
{
    $lockPath = __DIR__ . '/../storage/install.lock';

    if (file_put_contents($lockPath, 'Installed on ' . date('Y-m-d H:i:s')) === false) {
        throw new RuntimeException('Could not write storage/install.lock');
    }
}

/**
 * Renders the installer form.
 */
function renderInstallForm(array $checks, string $message = '', array $old = []): string
{
    $checksHtml = '';

    foreach ($checks as $label => $ok) {
        $checksHtml .= '
            <tr>
                <td>' . esc($label) . '</td>
                <td>' . ($ok
                    ? '<span class="w3-text-green"><strong>OK</strong></span>'
                    : '<span class="w3-text-red"><strong>FAIL</strong></span>') . '</td>
            </tr>';
    }

    $messageHtml = '';
    if ($message !== '') {
        $messageHtml = '
            <div class="w3-panel w3-pale-red w3-border">
                <p>' . esc($message) . '</p>
            </div>';
    }

    $body = '
    <div class="w3-container" style="max-width:900px; margin:40px auto;">
        <div class="w3-card w3-white w3-padding-large">
            <h1>CMS Installer</h1>
            <p>This installer will prepare the application configuration, create the required tables and insert sample data.</p>

            ' . $messageHtml . '

            <h3>Environment check</h3>
            <table class="w3-table w3-bordered w3-striped">
                <tr>
                    <th>Check</th>
                    <th>Status</th>
                </tr>
                ' . $checksHtml . '
            </table>

            <form method="post" class="w3-container" style="margin-top:24px;">
                <h3>Database settings</h3>

                <p>
                    <label>Database host</label>
                    <input class="w3-input w3-border" type="text" name="db_host" value="' . escAttr($old['db_host'] ?? 'localhost') . '" required>
                </p>

                <p>
                    <label>Database name</label>
                    <input class="w3-input w3-border" type="text" name="db_name" value="' . escAttr($old['db_name'] ?? 'cms_db') . '" required>
                </p>

                <p>
                    <label>Database user</label>
                    <input class="w3-input w3-border" type="text" name="db_user" value="' . escAttr($old['db_user'] ?? 'cms_user') . '" required>
                </p>

                <p>
                    <label>Database password</label>
                    <input class="w3-input w3-border" type="password" name="db_pass">
                </p>

                <h3>Administrator account</h3>

                <p>
                    <label>First name</label>
                    <input class="w3-input w3-border" type="text" name="admin_first_name" value="' . escAttr($old['admin_first_name'] ?? '') . '" required>
                </p>

                <p>
                    <label>Last name</label>
                    <input class="w3-input w3-border" type="text" name="admin_last_name" value="' . escAttr($old['admin_last_name'] ?? '') . '" required>
                </p>

                <p>
                    <label>E-mail</label>
                    <input class="w3-input w3-border" type="email" name="admin_email" value="' . escAttr($old['admin_email'] ?? '') . '" required>
                </p>

                <p>
                    <label>Password</label>
                    <input class="w3-input w3-border" type="password" name="admin_password" required>
                </p>

                <p>
                    <button class="w3-button w3-blue" type="submit">Install CMS</button>
                </p>
            </form>
        </div>
    </div>';

    return renderPage('CMS Installer', $body);
}

/**
 * Success page after installation.
 */
function renderSuccessPage(string $message): string
{
    $body = '
    <div class="w3-container" style="max-width:900px; margin:40px auto;">
        <div class="w3-card w3-white w3-padding-large">
            <h1>Installation successful</h1>

            <div class="w3-panel w3-pale-green w3-border">
                <p>' . esc($message) . '</p>
            </div>

            <h3>Demo accounts created</h3>
            <ul class="w3-ul w3-border">
                <li><strong>Editor:</strong> editor@example.com / editor123</li>
                <li><strong>Reader:</strong> reader@example.com / reader123</li>
            </ul>

            <p style="margin-top:20px;">
                <a class="w3-button w3-green" href="index.php">Open CMS</a>
            </p>
        </div>
    </div>';

    return renderPage('CMS Installer', $body);
}

/**
 * General HTML page layout.
 */
function renderPage(string $title, string $body): string
{
    return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . esc($title) . '</title>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
</head>
<body class="w3-light-grey">
' . $body . '
</body>
</html>';
}

/**
 * Escapes HTML.
 */
function esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Escapes HTML attribute values.
 */
function escAttr(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}