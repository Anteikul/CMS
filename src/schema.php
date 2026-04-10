<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Ensures that the CMS schema exists.
 */
function ensureCmsSchema(PDO $pdo): void
{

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
            FOREIGN KEY (article_id) REFERENCES clanky(id) ON DELETE CASCADE,
        CONSTRAINT fk_article_votes_user
            FOREIGN KEY (user_id) REFERENCES autori(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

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
}

/**
 * Seeds demo data only if there are no users.
 */
function ensureCmsSeedData(PDO $pdo): void
{
    $count = (int)$pdo->query("SELECT COUNT(*) AS cnt FROM autori")->fetch()['cnt'];

    if ($count > 0) {
        return;
    }

    $insertUser = $pdo->prepare("
        INSERT INTO autori (jmeno, prijmeni, mail, heslo, role)
        VALUES (?, ?, ?, ?, ?)
    ");

    $insertUser->execute([
        'Admin',
        'User',
        'admin@example.com',
        password_hash('admin123', PASSWORD_DEFAULT),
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

    $insertUser->execute([
        'Robert',
        'Reader',
        'reader@example.com',
        password_hash('reader123', PASSWORD_DEFAULT),
        'ctenar'
    ]);

    $insertArticle = $pdo->prepare("
        INSERT INTO clanky (nadpis, obsah, autor, `like`, dislike)
        VALUES (?, ?, ?, ?, ?)
    ");

    $insertArticle->execute([
        'Welcome to the CMS',
        '<p>This article was recreated automatically by the runtime bootstrap.</p>',
        $adminId,
        0,
        0
    ]);
}