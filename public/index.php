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

function buildIndexReturnTo(string $search, string $sort, string $anchor = ''): string
{
    $params = [];

    if ($search !== '') {
        $params['q'] = $search;
    }

    if ($sort !== 'newest') {
        $params['sort'] = $sort;
    }

    $url = 'index.php';

    if ($params !== []) {
        $url .= '?' . http_build_query($params);
    }

    if ($anchor !== '') {
        $url .= '#' . $anchor;
    }

    return $url;
}

startAppSession();

$user = currentUser();
$search = trim((string)($_GET['q'] ?? ''));
$sort = normalizeArticleSort((string)($_GET['sort'] ?? 'newest'));

$articles = getAllArticles($search, $sort);

$userVotes = [];
if ($user && canRateArticles()) {
    $userVotes = getUserVotesForArticles(array_column($articles, 'id'), (int)$user['id']);
}

$status = (string)($_GET['status'] ?? '');
$statusMessage = '';
$statusClass = 'w3-pale-green';
$targetArticleStatus = (int)($_GET['target_article'] ?? 0);

if ($status === 'created') {
    $statusMessage = tr('Article created successfully.');
} elseif ($status === 'updated') {
    $statusMessage = tr('Article updated successfully.');
} elseif ($status === 'deleted') {
    $statusMessage = tr('Article deleted successfully.');
} elseif ($status === 'comment_added') {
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
    <title><?= esc(tr('Homepage')) ?> - <?= esc(tr('Simple CMS')) ?></title>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/theme.js" defer></script>
</head>
<body>

<div class="w3-bar w3-dark-grey">
    <div class="w3-content" style="max-width:1100px;">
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

<div class="w3-content" style="max-width:1100px; margin-top:24px; margin-bottom:24px;">
    <div class="w3-card w3-white w3-padding-large">
        <h1><?= esc(tr('Homepage')) ?></h1>
        <p><?= esc(tr('This homepage supports article listing, role-based article management, simple article rating, comments and three UI languages.')) ?></p>

        <?php if ($statusMessage !== '' && $targetArticleStatus === 0): ?>
            <div class="w3-panel <?= esc($statusClass) ?> w3-border">
                <p><?= esc($statusMessage) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($user): ?>
            <div class="w3-panel w3-pale-green w3-border">
                <p><strong><?= esc(tr('Your role:')) ?></strong> <?= esc(roleLabel($user['role'])) ?></p>

                <?php if (isAdmin()): ?>
                    <p><?= esc(tr('You can manage all articles and all users.')) ?></p>
                <?php elseif (isEditor()): ?>
                    <p><?= esc(tr('You can create articles and manage your own articles.')) ?></p>
                <?php elseif (isReader()): ?>
                    <p><?= esc(tr('You can read articles, rate them and add comments.')) ?></p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="w3-panel w3-pale-yellow w3-border">
                <p><?= esc(tr('Guests can only read articles. To rate articles or access more features, please log in.')) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($user && canManageArticles()): ?>
            <p>
                <a class="w3-button w3-blue" href="article_form.php"><?= esc(tr('Create new article')) ?></a>
            </p>
        <?php endif; ?>
    </div>

    <div class="w3-card w3-white w3-padding-large" style="margin-top:24px;">
        <h2 style="margin-top:0;"><?= esc(tr('Search and sort articles')) ?></h2>

        <form method="get" class="w3-row-padding">
            <div class="w3-half">
                <label for="q"><?= esc(tr('Search')) ?></label>
                <input
                    id="q"
                    class="w3-input w3-border"
                    type="text"
                    name="q"
                    value="<?= esc($search) ?>"
                    placeholder="<?= esc(tr('Search by title or content')) ?>"
                >
            </div>

            <div class="w3-half">
                <label for="sort"><?= esc(tr('Sort by')) ?></label>
                <select id="sort" class="w3-select w3-border" name="sort">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= esc(tr('Newest first')) ?></option>
                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>><?= esc(tr('Oldest first')) ?></option>
                    <option value="most_liked" <?= $sort === 'most_liked' ? 'selected' : '' ?>><?= esc(tr('Most liked')) ?></option>
                </select>
            </div>

            <div class="w3-col s12" style="margin-top:12px;">
                <button class="w3-button w3-blue" type="submit"><?= esc(tr('Apply')) ?></button>
                <a class="w3-button w3-light-grey" href="index.php"><?= esc(tr('Reset')) ?></a>
            </div>
        </form>
    </div>

    <h2 id="articles-list" style="margin-top:24px;"><?= esc(tr('Articles')) ?></h2>

    <?php if (!$articles): ?>
        <div class="w3-card w3-white w3-padding">
            <?php if ($search !== ''): ?>
                <p><?= esc(tr('No articles match your search.')) ?></p>
            <?php else: ?>
                <p><?= esc(tr('No articles found.')) ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php foreach ($articles as $article): ?>
        <?php
            $articleAnchor = 'article-' . (int)$article['id'];
            $articleReturnTo = buildIndexReturnTo($search, $sort, $articleAnchor);
            $listReturnTo = buildIndexReturnTo($search, $sort, 'articles-list');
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
                    <?= esc(tr('Author:')) ?> <?= esc($article['jmeno'] . ' ' . $article['prijmeni']) ?><br>
                    <?= esc(tr('Published:')) ?> <?= esc($article['datum_cas']) ?><br>
                    <?= esc(tr('Comments')) ?>: <?= (int)$article['comment_count'] ?>
                </p>
                <?php if (articleNeedsReadMore($article['obsah'], 150)): ?>
                    <div class="article-content article-preview-clamped">
                        <?= $article['obsah'] ?>
                    </div>
                    <p style="margin-top:12px;">
                        <a class="w3-button w3-small w3-blue" href="<?= esc($articleDetailUrl) ?>"><?= esc(tr('Read more')) ?></a>
                    </p>
                <?php else: ?>
                    <div class="article-content">
                        <?= $article['obsah'] ?>
                    </div>
                    <p style="margin-top:12px;">
                        <a class="w3-button w3-small w3-blue" href="<?= esc($articleDetailUrl) ?>"><?= esc(tr('Comments')) ?></a>
                    </p>
                <?php endif; ?>
                <?php if ($statusMessage !== '' && $targetArticleStatus === (int)$article['id']): ?>
                    <div class="w3-panel <?= esc($statusClass) ?> w3-border">
                        <p><?= esc($statusMessage) ?></p>
                    </div>
                <?php endif; ?>
                <div class="reaction-row" style="margin-top:14px;">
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
                                👍 <?= esc(tr('Like')) ?> (<?= (int)$article['like'] ?>)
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
                        <a class="w3-button w3-small w3-blue" href="article_form.php?id=<?= (int)$article['id'] ?>"><?= esc(tr('Edit')) ?></a>

                        <form
                            method="post"
                            action="delete_article.php"
                            style="display:inline;"
                            onsubmit="return confirm('<?= esc(tr('Are you sure you want to delete this article?')) ?>');"
                        >
                            <input type="hidden" name="article_id" value="<?= (int)$article['id'] ?>">
                            <input type="hidden" name="return_to" value="<?= esc($listReturnTo) ?>">
                            <button class="w3-button w3-small w3-red" type="submit"><?= esc(tr('Delete')) ?></button>
                        </form>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

</body>
</html>
