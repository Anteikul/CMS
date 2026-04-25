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

$comments = getCommentsByArticleId($articleId);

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
$status = (string)($_GET['status'] ?? '');
$statusMessage = '';
$statusClass = 'w3-pale-green';

if ($status === 'comment_added') {
    $statusMessage = tr('Comment added successfully.');
} elseif ($status === 'comment_deleted') {
    $statusMessage = tr('Comment deleted successfully.');
} elseif ($status === 'comment_empty') {
    $statusMessage = tr('Please enter a comment.');
    $statusClass = 'w3-pale-red';
} elseif ($status === 'comment_missing') {
    $statusMessage = tr('The selected comment was not found.');
    $statusClass = 'w3-pale-red';
} elseif ($status === 'comment_forbidden') {
    $statusMessage = tr('You do not have permission to delete this comment.');
    $statusClass = 'w3-pale-red';
}
?>
<!DOCTYPE html>
<html lang="<?= esc(cmsHtmlLang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($article['nadpis']) ?> - <?= esc(tr('Simple CMS')) ?></title>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/theme.js" defer></script>
</head>
<body>

<div class="w3-bar w3-dark-grey">
    <div class="topbar-inner news-shell">
        <span class="w3-bar-item"><strong><?= esc(tr('Simple CMS')) ?></strong></span>

        <?php if ($user): ?>
            <span class="w3-bar-item">
                <?= esc(tr('Logged in as:')) ?>
                <strong><?= esc($user['first_name'] . ' ' . $user['last_name']) ?></strong>
                (<?= esc(roleLabel($user['role'])) ?>)
            </span>

            <?= renderLanguageSwitcher() ?>
            <?= renderThemeToggle() ?>
            <a href="logout.php" class="w3-bar-item w3-button topbar-link w3-right"><?= esc(tr('Logout')) ?></a>
            <a href="profile.php" class="w3-bar-item w3-button topbar-link w3-right"><?= esc(tr('My profile')) ?></a>

            <?php if (isAdmin()): ?>
                <a href="users.php" class="w3-bar-item w3-button topbar-link w3-right"><?= esc(tr('Users')) ?></a>
            <?php endif; ?>

        <?php else: ?>
            <span class="w3-bar-item"><?= esc(tr('You are browsing as guest.')) ?></span>
            <?= renderLanguageSwitcher() ?>
            <?= renderThemeToggle() ?>
            <a href="login.php" class="w3-bar-item w3-button w3-right"><?= esc(tr('Login')) ?></a>
            <a href="register.php" class="w3-bar-item w3-button w3-right"><?= esc(tr('Register')) ?></a>
        <?php endif; ?>
    </div>
</div>

<div class="news-shell article-page">
    <article class="w3-card w3-white w3-padding-large article-main-card">
        <p>
            <a class="w3-button w3-light-grey" href="<?= esc($returnTo) ?>">← <?= esc(tr('Back to homepage')) ?></a>
        </p>

        <?php if ($statusMessage !== ''): ?>
            <div class="w3-panel <?= esc($statusClass) ?> w3-border">
                <p><?= esc($statusMessage) ?></p>
            </div>
        <?php endif; ?>

        <?php if ((int)$article['is_featured'] === 1): ?>
            <div class="story-badge article-featured-badge"><?= esc(tr('Featured')) ?></div>
        <?php endif; ?>
        <h1><?= esc($article['nadpis']) ?></h1>

        <p class="w3-text-grey">
            <?= esc(tr('Author:')) ?> <?= esc($article['jmeno'] . ' ' . $article['prijmeni']) ?><br>
            <?= esc(tr('Published:')) ?> <?= esc($article['datum_cas']) ?><br>
            <?= esc(tr('Category')) ?>: <?= esc($article['category']) ?><br>
            <?= esc(tr('Reading time')) ?>: <?= esc(tr('{minutes} min read', ['minutes' => estimateReadingMinutes($article['obsah'])])) ?><br>
            <?= esc(tr('Comments')) ?>: <?= (int)$article['comment_count'] ?>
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
                        👍 <?= esc(tr('Like')) ?> (<?= (int)$article['like'] ?>)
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
                        👎 <?= esc(tr('Dislike')) ?> (<?= (int)$article['dislike'] ?>)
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
                    <?= esc(tr('Edit')) ?>
                </a>

                <form
                    method="post"
                    action="delete_article.php"
                    style="display:inline;"
                    onsubmit="return confirm('<?= esc(tr('Are you sure you want to delete this article?')) ?>');"
                >
                    <input type="hidden" name="article_id" value="<?= (int)$article['id'] ?>">
                    <input type="hidden" name="return_to" value="index.php#articles-list">
                    <button class="w3-button w3-small w3-red" type="submit"><?= esc(tr('Delete')) ?></button>
                </form>
            </p>
        <?php endif; ?>
    </article>

    <aside class="w3-card w3-white w3-padding-large article-comments-card">
        <h2 style="margin-top:0;"><?= esc(tr('Comments')) ?></h2>

        <?php if (!$comments): ?>
            <div class="w3-panel w3-pale-blue w3-border">
                <p><?= esc(tr('No comments yet. Be the first one to write something.')) ?></p>
            </div>
        <?php else: ?>
            <?php foreach ($comments as $comment): ?>
                <div class="comment-box">
                    <div class="comment-meta">
                        <strong><?= esc($comment['jmeno'] . ' ' . $comment['prijmeni']) ?></strong>
                        <span class="w3-text-grey">• <?= esc($comment['created_at']) ?></span>
                    </div>
                    <div class="comment-content"><?= renderCommentContent($comment['content']) ?></div>

                    <?php if (userCanDeleteComment($user, $comment)): ?>
                        <form method="post" action="delete_comment.php" style="margin-top:10px;">
                            <input type="hidden" name="comment_id" value="<?= (int)$comment['id'] ?>">
                            <input type="hidden" name="return_to" value="<?= esc($selfReturnTo) ?>">
                            <button class="w3-button w3-small w3-red" type="submit"><?= esc(tr('Delete comment')) ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <hr>

        <?php if ($user && canCommentArticles()): ?>
            <h3><?= esc(tr('Write a comment')) ?></h3>
            <form method="post" action="add_comment.php">
                <input type="hidden" name="article_id" value="<?= (int)$article['id'] ?>">
                <input type="hidden" name="return_to" value="<?= esc($selfReturnTo) ?>">
                <textarea class="w3-input w3-border" name="content" rows="5" maxlength="2000" required></textarea>
                <p style="margin-top:12px;">
                    <button class="w3-button w3-blue" type="submit"><?= esc(tr('Add comment')) ?></button>
                </p>
            </form>
        <?php else: ?>
            <div class="w3-panel w3-pale-yellow w3-border">
                <p><?= esc(tr('Guests can read comments, but only logged-in users can add them.')) ?></p>
            </div>
        <?php endif; ?>
    </aside>
</div>

</body>
</html>
