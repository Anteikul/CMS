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
 * Returns current user's votes for the provided articles.
 * Result format: [article_id => 'like'|'dislike']
 */
function getUserVotesForArticles(array $articleIds, int $userId): array
{
    $pdo = getPdo();

    $articleIds = array_values(array_unique(array_map('intval', $articleIds)));
    $articleIds = array_filter($articleIds, static fn (int $id): bool => $id > 0);

    if ($userId <= 0 || $articleIds === []) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($articleIds), '?'));

    $params = array_merge([$userId], $articleIds);

    $stmt = $pdo->prepare("
        SELECT article_id, vote
        FROM article_votes
        WHERE user_id = ?
          AND article_id IN ($placeholders)
    ");
    $stmt->execute($params);

    $votes = [];
    foreach ($stmt->fetchAll() as $row) {
        $votes[(int)$row['article_id']] = $row['vote'];
    }

    return $votes;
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
 * Saves one vote per user per article.
 * - first vote adds 1 point
 * - clicking the same vote again removes it
 * - clicking the opposite vote switches the vote
 *
 * Returns:
 * - saved
 * - changed
 * - removed
 */
function rateArticle(int $articleId, int $userId, string $type): string
{
    $pdo = getPdo();

    if ($type !== 'like' && $type !== 'dislike') {
        throw new InvalidArgumentException('Invalid rating type.');
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("
            SELECT id, vote
            FROM article_votes
            WHERE article_id = ? AND user_id = ?
            LIMIT 1
            FOR UPDATE
        ");
        $stmt->execute([$articleId, $userId]);
        $existingVote = $stmt->fetch();

        /*
         * First vote: save it and increase the matching counter.
         */
        if (!$existingVote) {
            $stmt = $pdo->prepare("
                INSERT INTO article_votes (article_id, user_id, vote)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$articleId, $userId, $type]);

            if ($type === 'like') {
                $stmt = $pdo->prepare("
                    UPDATE clanky
                    SET `like` = `like` + 1
                    WHERE id = ?
                ");
            } else {
                $stmt = $pdo->prepare("
                    UPDATE clanky
                    SET dislike = dislike + 1
                    WHERE id = ?
                ");
            }
            $stmt->execute([$articleId]);

            $pdo->commit();
            return 'saved';
        }

        /*
         * Clicking the same vote again removes the vote completely.
         */
        if ($existingVote['vote'] === $type) {
            $stmt = $pdo->prepare("
                DELETE FROM article_votes
                WHERE id = ?
            ");
            $stmt->execute([$existingVote['id']]);

            if ($type === 'like') {
                $stmt = $pdo->prepare("
                    UPDATE clanky
                    SET `like` = GREATEST(`like` - 1, 0)
                    WHERE id = ?
                ");
            } else {
                $stmt = $pdo->prepare("
                    UPDATE clanky
                    SET dislike = GREATEST(dislike - 1, 0)
                    WHERE id = ?
                ");
            }
            $stmt->execute([$articleId]);

            $pdo->commit();
            return 'removed';
        }

        /*
         * Opposite vote: switch the existing vote.
         */
        $stmt = $pdo->prepare("
            UPDATE article_votes
            SET vote = ?
            WHERE id = ?
        ");
        $stmt->execute([$type, $existingVote['id']]);

        if ($existingVote['vote'] === 'like') {
            $stmt = $pdo->prepare("
                UPDATE clanky
                SET `like` = GREATEST(`like` - 1, 0)
                WHERE id = ?
            ");
            $stmt->execute([$articleId]);

            $stmt = $pdo->prepare("
                UPDATE clanky
                SET dislike = dislike + 1
                WHERE id = ?
            ");
            $stmt->execute([$articleId]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE clanky
                SET dislike = GREATEST(dislike - 1, 0)
                WHERE id = ?
            ");
            $stmt->execute([$articleId]);

            $stmt = $pdo->prepare("
                UPDATE clanky
                SET `like` = `like` + 1
                WHERE id = ?
            ");
            $stmt->execute([$articleId]);
        }

        $pdo->commit();
        return 'changed';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}