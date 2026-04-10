<?php
declare(strict_types=1);

$configFile = __DIR__ . '/../config/config.php';
$lockFile   = __DIR__ . '/../storage/install.lock';

if (!file_exists($configFile) || !file_exists($lockFile)) {
    header('Location: install.php');
    exit;
}

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/articles.php';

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

startAppSession();

$user = currentUser();
$returnTo = resolveReturnTo((string)($_POST['return_to'] ?? ''), 'index.php');

if (!$user || !canRateArticles()) {
    header('Location: ' . $returnTo);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $returnTo);
    exit;
}

$articleId = (int)($_POST['article_id'] ?? 0);
$vote = (string)($_POST['vote'] ?? '');

if ($articleId <= 0) {
    header('Location: ' . $returnTo);
    exit;
}

$article = getArticleById($articleId);

if (!$article) {
    header('Location: ' . $returnTo);
    exit;
}

if ($vote !== 'like' && $vote !== 'dislike') {
    header('Location: ' . $returnTo);
    exit;
}

rateArticle($articleId, (int)$user['id'], $vote);

header('Location: ' . $returnTo);
exit;