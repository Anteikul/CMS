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
$returnTo = resolveReturnTo((string)($_GET['return_to'] ?? ''), 'index.php');

$idRaw = (string)($_GET['id'] ?? '');
if ($idRaw === '' || !ctype_digit($idRaw)) {
    header('Location: ' . $returnTo);
    exit;
}

$articleId = (int)$idRaw;
$article = getArticleById($articleId);

if (!$article) {
    header('Location: ' . $returnTo);
    exit;
}

$currentVote = '';
if ($user && canRateArticles()) {
    $votes = getUserVotesForArticles([$articleId], (int)$user['id']);
    $currentVote = $votes[$articleId] ?? '';
}

$likeClass = 'reaction-button like';
$dislikeClass = 'reaction-button dislike';

if ($currentVote === 'like') {
    $likeClass .= ' selected';
}

if ($currentVote === 'dislike') {
    $dislikeClass .= ' selected';
}

$selfReturnTo = 'article.php?id=' . $articleId . '&return_to=' . rawurlencode($returnTo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($article['nadpis']) ?> - CMS</title>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/theme.js" defer></script>
</head>
<body>

<div class="w3-bar w3-dark-grey">
    <div class="w3-content" style="max-width:1100px;">
        <span class="w3-bar-item"><strong>Simple CMS</strong></span>

        <?php if ($user): ?>
            <span class="w3-bar-item">
                Logged in as:
                <strong><?= esc($user['first_name'] . ' ' . $user['last_name']) ?></strong>
                (<?= esc(roleLabel($user['role'])) ?>)
            </span>

            <button id="theme-toggle" class="w3-bar-item theme-toggle w3-right" type="button"></button>
            <a href="logout.php" class="w3-bar-item w3-button topbar-link w3-right">Logout</a>

            <?php if (isAdmin()): ?>
                <a href="users.php" class="w3-bar-item w3-button topbar-link w3-right">Users</a>
            <?php endif; ?>

        <?php else: ?>
            <span class="w3-bar-item">You are browsing as guest.</span>
            <button id="theme-toggle" class="w3-bar-item theme-toggle w3-right" type="button"></button>
            <a href="login.php" class="w3-bar-item w3-button w3-right">Login</a>
            <a href="register.php" class="w3-bar-item w3-button w3-right">Register</a>
            <a href="profile.php" class="w3-bar-item w3-button topbar-link w3-right">My profile</a>
        <?php endif; ?>
    </div>
</div>

<div class="w3-content" style="max-width:1100px; margin-top:24px; margin-bottom:24px;">
    <div class="w3-card w3-white w3-padding-large">
        <p>
            <a class="w3-button w3-light-grey" href="<?= esc($returnTo) ?>">← Back to homepage</a>
        </p>

        <h1><?= esc($article['nadpis']) ?></h1>

        <p class="w3-text-grey">
            Author: <?= esc($article['jmeno'] . ' ' . $article['prijmeni']) ?><br>
            Published: <?= esc($article['datum_cas']) ?>
        </p>

        <div class="article-content">
            <?= $article['obsah'] ?>
        </div>

        <hr>

        <div class="reaction-row">
            <?php if (canRateArticles()): ?>
                <form method="post" action="rate_article.php" style="display:inline;">
                    <input type="hidden" name="article_id" value="<?= (int)$article['id'] ?>">
                    <input type="hidden" name="vote" value="like">
                    <input type="hidden" name="return_to" value="<?= esc($selfReturnTo) ?>">
                    <button
                        class="<?= esc($likeClass) ?>"
                        type="submit"
                        aria-pressed="<?= $currentVote === 'like' ? 'true' : 'false' ?>"
                    >
                        👍 Like (<?= (int)$article['like'] ?>)
                    </button>
                </form>

                <form method="post" action="rate_article.php" style="display:inline;">
                    <input type="hidden" name="article_id" value="<?= (int)$article['id'] ?>">
                    <input type="hidden" name="vote" value="dislike">
                    <input type="hidden" name="return_to" value="<?= esc($selfReturnTo) ?>">
                    <button
                        class="<?= esc($dislikeClass) ?>"
                        type="submit"
                        aria-pressed="<?= $currentVote === 'dislike' ? 'true' : 'false' ?>"
                    >
                        👎 Dislike (<?= (int)$article['dislike'] ?>)
                    </button>
                </form>
            <?php else: ?>
                <span><strong>👍 <?= (int)$article['like'] ?></strong></span>
                <span><strong>👎 <?= (int)$article['dislike'] ?></strong></span>
            <?php endif; ?>
        </div>

        <?php if (userCanManageSpecificArticle($user, $article)): ?>
            <p style="margin-top:12px;">
                <a
                    class="w3-button w3-small w3-blue"
                    href="article_form.php?id=<?= (int)$article['id'] ?>"
                >
                    Edit
                </a>

                <form
                    method="post"
                    action="delete_article.php"
                    style="display:inline;"
                    onsubmit="return confirm('Are you sure you want to delete this article?');"
                >
                    <input type="hidden" name="article_id" value="<?= (int)$article['id'] ?>">
                    <input type="hidden" name="return_to" value="index.php#articles-list">
                    <button class="w3-button w3-small w3-red" type="submit">Delete</button>
                </form>
            </p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>