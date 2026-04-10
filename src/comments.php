<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

/**
 * Returns all comments for one article.
 */
function getCommentsByArticleId(int $articleId): array
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        SELECT
            c.id,
            c.article_id,
            c.user_id,
            c.content,
            c.created_at,
            c.updated_at,
            a.jmeno,
            a.prijmeni,
            a.role
        FROM comments c
        INNER JOIN autori a ON a.id = c.user_id
        WHERE c.article_id = ?
        ORDER BY c.created_at ASC, c.id ASC
    ");
    $stmt->execute([$articleId]);

    return $stmt->fetchAll();
}

/**
 * Returns one comment by ID.
 */
function getCommentById(int $commentId): ?array
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        SELECT id, article_id, user_id, content, created_at, updated_at
        FROM comments
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$commentId]);

    $comment = $stmt->fetch();

    return $comment ?: null;
}

/**
 * Creates a new comment.
 */
function createComment(int $articleId, int $userId, string $content): int
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        INSERT INTO comments (article_id, user_id, content, created_at, updated_at)
        VALUES (?, ?, ?, NOW(), NOW())
    ");
    $stmt->execute([$articleId, $userId, $content]);

    return (int)$pdo->lastInsertId();
}

/**
 * Deletes a comment.
 */
function deleteComment(int $commentId): void
{
    $pdo = getPdo();

    $stmt = $pdo->prepare('DELETE FROM comments WHERE id = ?');
    $stmt->execute([$commentId]);
}

/**
 * Returns true when the current user can delete a comment.
 */
function userCanDeleteComment(?array $user, array $comment): bool
{
    if ($user === null) {
        return false;
    }

    if ($user['role'] === 'admin') {
        return true;
    }

    return (int)$user['id'] === (int)$comment['user_id'];
}

/**
 * Escapes and formats a plain-text comment.
 */
function renderCommentContent(string $content): string
{
    return nl2br(esc($content), false);
}
