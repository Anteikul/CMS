<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

/**
 * Normalizes allowed article sort values.
 */
function normalizeArticleSort(string $sort): string
{
    $allowed = ['newest', 'oldest', 'most_liked', 'most_discussed'];

    return in_array($sort, $allowed, true) ? $sort : 'newest';
}

/**
 * Normalizes a human category label for filtering and storage.
 */
function normalizeArticleCategory(string $category, string $fallback = ''): string
{
    $category = trim(strip_tags($category));
    $category = preg_replace('/\s+/u', ' ', $category) ?? $category;

    if ($category === '') {
        return $fallback;
    }

    if (cmsTextLength($category) > 80) {
        $category = function_exists('mb_substr') ? mb_substr($category, 0, 80, 'UTF-8') : substr($category, 0, 80);
    }

    return $category;
}

/**
 * Returns all article categories with article counts.
 */
function getArticleCategories(): array
{
    $pdo = getPdo();
    $stmt = $pdo->query("
        SELECT category, COUNT(*) AS article_count
        FROM clanky
        GROUP BY category
        ORDER BY article_count DESC, category ASC
    ");

    return $stmt->fetchAll();
}

/**
 * Returns lightweight publication statistics for dashboard cards.
 */
function getArticleStats(): array
{
    $pdo = getPdo();
    $row = $pdo->query("
        SELECT
            COUNT(*) AS article_count,
            COALESCE(SUM(`like`), 0) AS likes,
            COALESCE(SUM(dislike), 0) AS dislikes
        FROM clanky
    ")->fetch();
    $comments = (int)$pdo->query("SELECT COUNT(*) AS cnt FROM comments")->fetch()['cnt'];

    return [
        'article_count' => (int)($row['article_count'] ?? 0),
        'likes' => (int)($row['likes'] ?? 0),
        'dislikes' => (int)($row['dislikes'] ?? 0),
        'comments' => $comments,
    ];
}

/**
 * Returns all articles with author information.
 * Supports optional search and sorting.
 */
function getAllArticles(string $search = '', string $sort = 'newest', string $category = ''): array
{
    $pdo = getPdo();

    $search = trim($search);
    $sort = normalizeArticleSort($sort);
    $category = normalizeArticleCategory($category);

    $sql = "
        SELECT
            c.id,
            c.nadpis,
            c.obsah,
            c.autor AS autor_id,
            c.datum_cas,
            c.updated_at,
            c.category,
            c.is_featured,
            c.`like`,
            c.dislike,
            a.jmeno,
            a.prijmeni,
            (
                SELECT COUNT(*)
                FROM comments cm
                WHERE cm.article_id = c.id
            ) AS comment_count
        FROM clanky c
        INNER JOIN autori a ON c.autor = a.id
    ";

    $params = [];

    $where = [];

    if ($search !== '') {
        $where[] = "(c.nadpis LIKE ? OR c.obsah LIKE ? OR CONCAT(a.jmeno, ' ', a.prijmeni) LIKE ?)";

        $searchLike = '%' . $search . '%';
        $params[] = $searchLike;
        $params[] = $searchLike;
        $params[] = $searchLike;
    }

    if ($category !== '') {
        $where[] = 'c.category = ?';
        $params[] = $category;
    }

    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    if ($sort === 'oldest') {
        $sql .= ' ORDER BY c.datum_cas ASC, c.id ASC';
    } elseif ($sort === 'most_liked') {
        $sql .= ' ORDER BY c.`like` DESC, c.dislike ASC, c.datum_cas DESC, c.id DESC';
    } elseif ($sort === 'most_discussed') {
        $sql .= ' ORDER BY comment_count DESC, c.datum_cas DESC, c.id DESC';
    } else {
        $sql .= ' ORDER BY c.is_featured DESC, c.datum_cas DESC, c.id DESC';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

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
            c.updated_at,
            c.category,
            c.is_featured,
            c.`like`,
            c.dislike,
            a.jmeno,
            a.prijmeni,
            (
                SELECT COUNT(*)
                FROM comments cm
                WHERE cm.article_id = c.id
            ) AS comment_count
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
function createArticle(string $title, string $content, int $authorId, string $category = 'News', bool $isFeatured = false): int
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        INSERT INTO clanky (nadpis, obsah, autor, datum_cas, category, is_featured, `like`, dislike)
        VALUES (?, ?, ?, NOW(), ?, ?, 0, 0)
    ");
    $stmt->execute([$title, $content, $authorId, normalizeArticleCategory($category, 'News'), $isFeatured ? 1 : 0]);

    return (int)$pdo->lastInsertId();
}

/**
 * Updates an existing article.
 */
function updateArticle(int $id, string $title, string $content, string $category = 'News', bool $isFeatured = false): void
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        UPDATE clanky
        SET nadpis = ?, obsah = ?, category = ?, is_featured = ?
        WHERE id = ?
    ");
    $stmt->execute([$title, $content, normalizeArticleCategory($category, 'News'), $isFeatured ? 1 : 0, $id]);
}

/**
 * Deletes an article by ID.
 */
function deleteArticle(int $id): void
{
    $pdo = getPdo();

    $stmt = $pdo->prepare('DELETE FROM clanky WHERE id = ?');
    $stmt->execute([$id]);
}

/**
 * Returns length of string with UTF-8 support when available.
 */
function cmsTextLength(string $text): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }

    return strlen($text);
}

/**
 * Converts article HTML to normalized plain text for previews.
 */
function getArticlePlainText(string $html): string
{
    $html = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', ' ', $html) ?? $html;
    $html = preg_replace('~</(p|div|li|blockquote|tr|h[1-6]|br)>~i', '$0 ', $html) ?? $html;

    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

    return trim($text);
}

/**
 * Returns a trimmed plain-text article preview.
 */
function getArticlePreviewText(string $html, int $limit = 240): string
{
    $text = getArticlePlainText($html);

    if (cmsTextLength($text) <= $limit) {
        return $text;
    }

    if (function_exists('mb_substr')) {
        $preview = mb_substr($text, 0, $limit, 'UTF-8');
    } else {
        $preview = substr($text, 0, $limit);
    }

    $preview = preg_replace('/\s+\S*$/u', '', $preview) ?? $preview;
    $preview = rtrim($preview, " \	\n\r,.;:-");

    return $preview . '…';
}

/**
 * Estimates article reading time in whole minutes.
 */
function estimateReadingMinutes(string $html): int
{
    $plain = getArticlePlainText($html);
    $wordCount = str_word_count($plain);

    if ($wordCount <= 0 && $plain !== '') {
        $wordCount = max(1, (int)ceil(cmsTextLength($plain) / 6));
    }

    return max(1, (int)ceil($wordCount / 220));
}

/**
 * Returns true if article text is longer than the configured preview limit.
 */
function articleNeedsReadMore(string $html, int $limit = 150): bool
{
    return cmsTextLength(getArticlePlainText($html)) > $limit;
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
