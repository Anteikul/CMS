<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Ensures that the CMS database schema exists.
 * This function is called automatically from getPdo(),
 * so missing tables should be recreated on normal page load.
 */
function ensureCmsSchema(PDO $pdo): void
{
    /*
     * 1) First create authors table,
     * because articles and comments depend on authors.
     */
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

    /*
     * 2) Then create articles table.
     */
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS clanky (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nadpis VARCHAR(255) NOT NULL,
            obsah MEDIUMTEXT NOT NULL,
            autor INT NOT NULL,
            datum_cas DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            category VARCHAR(80) NOT NULL DEFAULT 'News',
            is_featured TINYINT(1) NOT NULL DEFAULT 0,
            `like` INT NOT NULL DEFAULT 0,
            dislike INT NOT NULL DEFAULT 0,
            CONSTRAINT fk_clanky_autor
                FOREIGN KEY (autor) REFERENCES autori(id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    ensureColumnExists($pdo, 'clanky', 'updated_at', "ALTER TABLE clanky ADD COLUMN updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP AFTER datum_cas");
    ensureColumnExists($pdo, 'clanky', 'category', "ALTER TABLE clanky ADD COLUMN category VARCHAR(80) NOT NULL DEFAULT 'News' AFTER updated_at");
    ensureColumnExists($pdo, 'clanky', 'is_featured', "ALTER TABLE clanky ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER category");
    ensureIndexExists($pdo, 'clanky', 'idx_clanky_category', "CREATE INDEX idx_clanky_category ON clanky (category)");
    ensureIndexExists($pdo, 'clanky', 'idx_clanky_featured_date', "CREATE INDEX idx_clanky_featured_date ON clanky (is_featured, datum_cas)");

    /*
     * 3) Create votes table.
     */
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

    /*
     * 4) Create comments table.
     */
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
 * Adds a column when upgrading an older installation in-place.
 */
function ensureColumnExists(PDO $pdo, string $table, string $column, string $alterSql): void
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS cnt
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
    " );
    $stmt->execute([$table, $column]);

    if ((int)$stmt->fetch()['cnt'] === 0) {
        $pdo->exec($alterSql);
    }
}

/**
 * Adds an index when upgrading an older installation in-place.
 */
function ensureIndexExists(PDO $pdo, string $table, string $index, string $createSql): void
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS cnt
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND INDEX_NAME = ?
    ");
    $stmt->execute([$table, $index]);

    if ((int)$stmt->fetch()['cnt'] === 0) {
        $pdo->exec($createSql);
    }
}

/**
 * Ensures that the CMS has at least basic demo data.
 * This version is more robust than the original one:
 * - if some users are missing, it recreates them
 * - if there are no articles, it recreates demo articles
 */
function ensureCmsSeedData(PDO $pdo): void
{
    $adminId  = ensureDemoUser(
        $pdo,
        'Admin',
        'User',
        'admin@example.com',
        'admin123',
        'admin'
    );

    $editorId = ensureDemoUser(
        $pdo,
        'Eva',
        'Editor',
        'editor@example.com',
        'editor123',
        'redaktor'
    );

    $readerId = ensureDemoUser(
        $pdo,
        'Robert',
        'Reader',
        'reader@example.com',
        'reader123',
        'ctenar'
    );

    $articleCount = (int)$pdo->query("SELECT COUNT(*) AS cnt FROM clanky")->fetch()['cnt'];

    if ($articleCount > 0) {
        return;
    }

    $insertArticle = $pdo->prepare("
        INSERT INTO clanky (nadpis, obsah, autor, category, is_featured, `like`, dislike)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $insertArticle->execute([
        'Welcome to the CMS',
        '<p>This article was recreated automatically by the runtime bootstrap.</p>',
        $adminId,
        'Announcement',
        1,
        0,
        0
    ]);

    $insertArticle->execute([
        'Editor test article',
        '<p>This sample article belongs to the editor account and can be used for testing role permissions.</p>',
        $editorId,
        'Editorial',
        0,
        0,
        0
    ]);

    $insertArticle->execute([
        'Reader information',
        '<p>The reader account can only read articles and use like or dislike.</p>',
        $readerId,
        'Guide',
        0,
        0,
        0
    ]);
}

/**
 * Ensures that one demo user exists.
 * If the user already exists (by e-mail), returns its ID.
 * If not, creates it and returns the new ID.
 */
function ensureDemoUser(
    PDO $pdo,
    string $firstName,
    string $lastName,
    string $email,
    string $password,
    string $role
): int {
    $select = $pdo->prepare("
        SELECT id
        FROM autori
        WHERE mail = ?
        LIMIT 1
    ");
    $select->execute([$email]);

    $existing = $select->fetch();

    if ($existing) {
        return (int)$existing['id'];
    }

    $insert = $pdo->prepare("
        INSERT INTO autori (jmeno, prijmeni, mail, heslo, role)
        VALUES (?, ?, ?, ?, ?)
    ");
    $insert->execute([
        $firstName,
        $lastName,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $role
    ]);

    return (int)$pdo->lastInsertId();
}
