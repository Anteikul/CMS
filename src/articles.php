<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

/**
 * Returns all articles with author information.
 */
function getAllArticles(): array
{
    $pdo = getPdo();

    $stmt = $pdo->query("
        SELECT
            c.id,
            c.nadpis,
            c.obsah,
            c.autor AS autor_id,
            c.datum_cas,
            c.`like`,
            c.dislike,
            a.jmeno,
            a.prijmeni
        FROM clanky c
        INNER JOIN autori a ON c.autor = a.id
        ORDER BY c.datum_cas DESC, c.id DESC
    ");

    return $stmt->fetchAll();
}

/**
 * Returns one article by ID or null.
 */
function getArticleById(int $id): ?array
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        SELECT
            c.id,
            c.nadpis,
            c.obsah,
            c.autor AS autor_id,
            c.datum_cas,
            c.`like`,
            c.dislike,
            a.jmeno,
            a.prijmeni
        FROM clanky c
        INNER JOIN autori a ON c.autor = a.id
        WHERE c.id = ?
        LIMIT 1
    ");
    $stmt->execute([$id]);

    $article = $stmt->fetch();

    return $article ?: null;
}

/**
 * Checks whether the current user can edit/delete this article.
 */
function userCanManageSpecificArticle(?array $user, array $article): bool
{
    if ($user === null) {
        return false;
    }

    if ($user['role'] === 'admin') {
        return true;
    }

    if ($user['role'] === 'redaktor' && (int)$user['id'] === (int)$article['autor_id']) {
        return true;
    }

    return false;
}

/**
 * Creates a new article and returns its ID.
 */
function createArticle(string $title, string $content, int $authorId): int
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        INSERT INTO clanky (nadpis, obsah, autor, datum_cas, `like`, dislike)
        VALUES (?, ?, ?, NOW(), 0, 0)
    ");
    $stmt->execute([$title, $content, $authorId]);

    return (int)$pdo->lastInsertId();
}

/**
 * Updates an existing article.
 */
function updateArticle(int $id, string $title, string $content): void
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        UPDATE clanky
        SET nadpis = ?, obsah = ?
        WHERE id = ?
    ");
    $stmt->execute([$title, $content, $id]);
}

/**
 * Deletes an article by ID.
 */
function deleteArticle(int $id): void
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("DELETE FROM clanky WHERE id = ?");
    $stmt->execute([$id]);
}

/**
 * Adds one like or dislike to an article.
 */
function rateArticle(int $articleId, string $type): void
{
    $pdo = getPdo();

    if ($type === 'like') {
        $stmt = $pdo->prepare("UPDATE clanky SET `like` = `like` + 1 WHERE id = ?");
        $stmt->execute([$articleId]);
        return;
    }

    if ($type === 'dislike') {
        $stmt = $pdo->prepare("UPDATE clanky SET dislike = dislike + 1 WHERE id = ?");
        $stmt->execute([$articleId]);
        return;
    }

    throw new InvalidArgumentException('Invalid rating type.');
}