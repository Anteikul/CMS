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

startAppSession();

$user = currentUser();

if (!$user || !canRateArticles()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$articleId = (int)($_POST['article_id'] ?? 0);
$vote = (string)($_POST['vote'] ?? '');

if ($articleId <= 0) {
    header('Location: index.php');
    exit;
}

$article = getArticleById($articleId);

if (!$article) {
    header('Location: index.php');
    exit;
}

if ($vote !== 'like' && $vote !== 'dislike') {
    header('Location: index.php');
    exit;
}

$result = rateArticle($articleId, (int)$user['id'], $vote);

if ($result === 'saved') {
    header('Location: index.php?status=vote_saved');
    exit;
}

if ($result === 'changed') {
    header('Location: index.php?status=vote_changed');
    exit;
}

header('Location: index.php?status=vote_unchanged');
exit;