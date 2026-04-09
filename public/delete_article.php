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

if (!$user || !canManageArticles()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$articleId = (int)($_POST['article_id'] ?? 0);

if ($articleId <= 0) {
    header('Location: index.php');
    exit;
}

$article = getArticleById($articleId);

if (!$article) {
    header('Location: index.php');
    exit;
}

if (!userCanManageSpecificArticle($user, $article)) {
    header('Location: index.php');
    exit;
}

deleteArticle($articleId);

header('Location: index.php?status=deleted');
exit;