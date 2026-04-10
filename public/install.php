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
$articles = getAllArticles();

$userVotes = [];
if ($user && canRateArticles()) {
    $userVotes = getUserVotesForArticles(array_column($articles, 'id'), (int)$user['id']);
}

$status = $_GET['status'] ?? '';
$statusMessage = '';

if ($status === 'created') {
    $statusMessage = 'Article created successfully.';
} elseif ($status === 'updated') {
    $statusMessage = 'Article updated successfully.';
} elseif ($status === 'deleted') {
    $statusMessage = 'Article deleted successfully.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CMS Homepage</title>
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
        <?php endif; ?>
    </div>
</div>

<div class="w3-content" style="max-width:1100px; margin-top:24px; margin-bottom:24px;">
    <div class="w3-card w3-white w3-padding-large">
        <h1>Homepage</h1>
        <p>This homepage supports article listing, role-based article management and simple article rating.</p>

        <?php if ($statusMessage !== ''): ?>
            <div class="w3-panel w3-pale-green w3-border">
                <p><?= esc($statusMessage) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($user): ?>
            <div class="w3-panel w3-pale-green w3-border">
                <p><strong>Your role:</strong> <?= esc(roleLabel($user['role'])) ?></p>

                <?php if (isAdmin()): ?>
                    <p>You can manage all articles and all users.</p>
                <?php elseif (isEditor()): ?>
                    <p>You can create articles and manage your own articles.</p>
                <?php elseif (isReader()): ?>
                    <p>You can read articles and rate them.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="w3-panel w3-pale-yellow w3-border">
                <p>Guests can only read articles. To rate articles or access more features, please log in.</p>
            </div>
        <?php endif; ?>

        <?php if ($user && canManageArticles()): ?>
            <p>
                <a class="w3-button w3-blue" href="article_form.php">Create new article</a>
            </p>
        <?php endif; ?>
    </div>

    <h2 id="articles-list" style="margin-top:24px;">Articles</h2>

    <?php if (!$articles): ?>
        <div class="w3-card w3-white w3-padding">
            <p>No articles found.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($articles as $article): ?>
        <?php
            $articleAnchor = 'article-' . (int)$article['id'];
            $articleReturnTo = 'index.php#' . $articleAnchor;
            $articleDetailUrl = 'article.php?id=' . (int)$article['id'] . '&return_to=' . rawurlencode($articleReturnTo);

            $currentVote = $userVotes[(int)$article['id']] ?? '';
            $likeClass = 'reaction-button like';
            $dislikeClass = 'reaction-button dislike';

            if ($currentVote === 'like') {
                $likeClass .= ' selected';
            }

            if ($currentVote === 'dislike') {
                $dislikeClass .= ' selected';
            }
        ?>
        <div id="<?= esc($articleAnchor) ?>" class="w3-card w3-white w3-margin-bottom">
            <div class="w3-container w3-padding-large">
                <h3><?= esc($article['nadpis']) ?></h3>

                <p class="w3-text-grey">
                    Author: <?= esc($article['jmeno'] . ' ' . $article['prijmeni']) ?><br>
                    Published: <?= esc($article['datum_cas']) ?>
                </p>

                <div class="w3-container w3-padding-0 article-content">
                    <?php if (articleNeedsReadMore($article['obsah'], 150)): ?>
                        <p><?= esc(getArticleExcerpt($article['obsah'], 150)) ?></p>
                        <p>
                            <a class="w3-button w3-small w3-blue" href="<?= esc($articleDetailUrl) ?>">Read more</a>
                        </p>
                    <?php else: ?>
                        <?= $article['obsah'] ?>
                    <?php endif; ?>
                </div>

                <hr>

                <div class="reaction-row">
                    <?php if (canRateArticles()): ?>
                        <form method="post" action="rate_article.php" style="display:inline;">
                            <input type="hidden" name="article_id" value="<?= (int)$article['id'] ?>">
                            <input type="hidden" name="vote" value="like">
                            <input type="hidden" name="return_to" value="<?= esc($articleReturnTo) ?>">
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
                            <input type="hidden" name="return_to" value="<?= esc($articleReturnTo) ?>">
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
    <?php endforeach; ?>
</div>

</body>
</html>