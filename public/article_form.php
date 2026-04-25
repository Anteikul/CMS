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

$isEdit = false;
$article = null;
$error = '';

if (isset($_GET['id'])) {
    if (!ctype_digit((string)$_GET['id'])) {
        header('Location: index.php');
        exit;
    }

    $articleId = (int)$_GET['id'];
    $article = getArticleById($articleId);

    if (!$article) {
        $error = tr('Article not found.');
    } elseif (!userCanManageSpecificArticle($user, $article)) {
        $error = tr('You do not have permission to edit this article.');
    } else {
        $isEdit = true;
    }
}

$title = $article['nadpis'] ?? '';
$content = $article['obsah'] ?? '';
$category = $article['category'] ?? 'News';
$isFeatured = (int)($article['is_featured'] ?? 0) === 1;
$tinymceLanguage = cmsTinyMceLanguageConfig();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $title = trim((string)($_POST['title'] ?? ''));
    $content = trim((string)($_POST['content'] ?? ''));
    $category = normalizeArticleCategory((string)($_POST['category'] ?? ''), 'News');
    $isFeatured = isset($_POST['is_featured']) && isAdmin();

    if ($title === '' || $content === '') {
        $error = tr('Please fill in both title and content.');
    } else {
        if ($isEdit && $article !== null) {
            updateArticle((int)$article['id'], $title, $content, $category, $isFeatured);
            header('Location: index.php?status=updated');
            exit;
        }

        createArticle($title, $content, (int)$user['id'], $category, $isFeatured);
        header('Location: index.php?status=created');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= esc(cmsHtmlLang()) ?>">
<head>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/theme.js" defer></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($isEdit ? tr('Edit article') : tr('Create article')) ?> - <?= esc(tr('Simple CMS')) ?></title>
    <script src="assets/tinymce/js/tinymce/tinymce.min.js"></script>
    <script>
        const cmsTinyLanguage = <?= json_encode($tinymceLanguage['language'] ?? '') ?>;
        const cmsTinyLanguageUrl = <?= json_encode($tinymceLanguage['language_url'] ?? '') ?>;

        function initCmsEditor() {
            const useDark = localStorage.getItem('cms-theme') === 'dark';

            tinymce.remove('#content');

            const config = {
                selector: '#content',
                license_key: 'gpl',
                height: Math.max(560, Math.min(window.innerHeight * 0.72, 760)),
                menubar: true,
                skin: useDark ? 'oxide-dark' : 'oxide',
                content_css: useDark ? 'dark' : 'default',
                plugins: 'lists link image table code help wordcount',
                toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright alignjustify | bullist numlist | link image table | code help',
                automatic_uploads: true,
                images_upload_url: 'upload_image.php',
                file_picker_types: 'image',
                image_title: true,
                branding: false,
                promotion: false
            };

            if (cmsTinyLanguage !== '' && cmsTinyLanguageUrl !== '') {
                config.language = cmsTinyLanguage;
                config.language_url = cmsTinyLanguageUrl;
            }

            tinymce.init(config);
        }

        document.addEventListener('DOMContentLoaded', function () {
            initCmsEditor();

            const form = document.getElementById('article-form');
            if (form) {
                form.addEventListener('submit', function (e) {
                    tinymce.triggerSave();

                    const title = document.querySelector('input[name="title"]').value.trim();
                    const content = document.querySelector('textarea[name="content"]').value.trim();

                    if (title === '' || content === '') {
                        e.preventDefault();
                        alert(<?= json_encode(tr('Please fill in both title and content.')) ?>);
                    }
                });
            }

            window.addEventListener('cms-theme-changed', function () {
                initCmsEditor();
            });
        });
    </script>
</head>
<body>

<div class="w3-bar w3-dark-grey">
    <div class="topbar-inner news-shell">
        <span class="w3-bar-item"><strong><?= esc(tr('Simple CMS')) ?></strong></span>
        <span class="w3-bar-item">
            <?= esc(tr('Logged in as:')) ?>
            <strong><?= esc($user['first_name'] . ' ' . $user['last_name']) ?></strong>
            (<?= esc(roleLabel($user['role'])) ?>)
        </span>
        <?= renderLanguageSwitcher() ?>
        <?= renderThemeToggle() ?>
        <a href="logout.php" class="w3-bar-item w3-button topbar-link w3-right"><?= esc(tr('Logout')) ?></a>
        <a href="index.php" class="w3-bar-item w3-button topbar-link w3-right"><?= esc(tr('Homepage')) ?></a>
    </div>
</div>

<div class="editor-shell editor-shell--wide">
    <div class="w3-card w3-white w3-padding-large editor-card">
        <div class="editor-header">
            <div>
                <div class="editorial-kicker">Simple CMS</div>
                <h1 class="editorial-title editorial-title--compact"><?= esc($isEdit ? tr('Edit article') : tr('Create article')) ?></h1>
            </div>
            <a class="w3-button w3-light-grey editor-cancel-inline" href="index.php"><?= esc(tr('Cancel')) ?></a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="w3-panel w3-pale-red w3-border">
                <p><?= esc($error) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($error === '' || $article !== null || !$isEdit): ?>
            <form method="post" class="editor-form" id="article-form">
                <p>
                    <label><?= esc(tr('Title')) ?></label>
                    <input
                        class="w3-input w3-border"
                        type="text"
                        name="title"
                        value="<?= esc($title) ?>"
                        required
                    >
                </p>

                <div class="editor-meta-grid">
                    <p>
                        <label><?= esc(tr('Category')) ?></label>
                        <input
                            class="w3-input w3-border"
                            type="text"
                            name="category"
                            value="<?= esc($category) ?>"
                            maxlength="80"
                            list="category-suggestions"
                            required
                        >
                        <datalist id="category-suggestions">
                            <option value="News">
                            <option value="Announcement">
                            <option value="Editorial">
                            <option value="Guide">
                            <option value="Release notes">
                        </datalist>
                    </p>

                    <?php if (isAdmin()): ?>
                        <p class="featured-toggle-wrap">
                            <label class="featured-toggle">
                                <input type="checkbox" name="is_featured" value="1" <?= $isFeatured ? 'checked' : '' ?>>
                                <span><?= esc(tr('Mark as featured')) ?></span>
                            </label>
                        </p>
                    <?php endif; ?>
                </div>

                <p>
                    <label><?= esc(tr('Content')) ?></label>
                    <textarea
                        class="w3-input w3-border"
                        id="content"
                        name="content"
                        rows="14"
                    ><?= esc($content) ?></textarea>
                </p>

                <p>
                    <button class="w3-button w3-blue editor-submit" type="submit">
                        <?= esc($isEdit ? tr('Save changes') : tr('Create article')) ?>
                    </button>
                </p>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
