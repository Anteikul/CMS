<?php
declare(strict_types=1);

$configFile = __DIR__ . '/../config/config.php';
$lockFile   = __DIR__ . '/../storage/install.lock';

if (!file_exists($configFile) || !file_exists($lockFile)) {
    header('Location: install.php');
    exit;
}

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/comments.php';

function resolveReturnTo(string $returnTo, string $default): string
{
    $returnTo = trim($returnTo);

    if ($returnTo === '') {
        return $default;
    }

    if (preg_match('~^(?:https?:)?//~i', $returnTo)) {
        return $default;
    }

    if (str_contains($returnTo, "\r") || str_contains($returnTo, "\n")) {
        return $default;
    }

    if (!preg_match('~^[A-Za-z0-9._?=&%#/-]+$~', $returnTo)) {
        return $default;
    }

    return $returnTo;
}

function appendStatusToReturnTo(string $returnTo, string $status, int $articleId = 0): string
{
    $parts = parse_url($returnTo);
    $path = $parts['path'] ?? 'index.php';
    $query = [];

    if (isset($parts['query'])) {
        parse_str($parts['query'], $query);
    }

    $query['status'] = $status;
    if ($articleId > 0) {
        $query['target_article'] = $articleId;
    }

    $url = $path;
    if ($query !== []) {
        $url .= '?' . http_build_query($query);
    }

    if (isset($parts['fragment']) && $parts['fragment'] !== '') {
        $url .= '#' . $parts['fragment'];
    }

    return $url;
}

startAppSession();

$user = currentUser();
if (!$user || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$commentId = (int)($_POST['comment_id'] ?? 0);
$returnTo = resolveReturnTo((string)($_POST['return_to'] ?? ''), 'index.php');
$comment = $commentId > 0 ? getCommentById($commentId) : null;

if (!$comment) {
    header('Location: ' . appendStatusToReturnTo($returnTo, 'comment_missing'));
    exit;
}

if (!userCanDeleteComment($user, $comment)) {
    header('Location: ' . appendStatusToReturnTo($returnTo, 'comment_forbidden', (int)$comment['article_id']));
    exit;
}

deleteComment($commentId);

header('Location: ' . appendStatusToReturnTo($returnTo, 'comment_deleted', (int)$comment['article_id']));
exit;
