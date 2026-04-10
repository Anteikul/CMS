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
        $error = 'Article not found.';
    } elseif (!userCanManageSpecificArticle($user, $article)) {
        $error = 'You do not have permission to edit this article.';
    } else {
        $isEdit = true;
    }
}

$title = $article['nadpis'] ?? '';
$content = $article['obsah'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $title = trim((string)($_POST['title'] ?? ''));
    $content = trim((string)($_POST['content'] ?? ''));

    if ($title === '' || $content === '') {
        $error = 'Please fill in both title and content.';
    } else {
        if ($isEdit && $article !== null) {
            updateArticle((int)$article['id'], $title, $content);
            header('Location: index.php?status=updated');
            exit;
        }

        createArticle($title, $content, (int)$user['id']);
        header('Location: index.php?status=created');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/theme.js" defer></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit article' : 'Create article' ?> - CMS</title>
<script src="assets/tinymce/js/tinymce/tinymce.min.js"></script>
<script>
    function initCmsEditor() {
        const useDark = localStorage.getItem('cms-theme') === 'dark';

        tinymce.remove('#content');

        tinymce.init({
            selector: '#content',
            license_key: 'gpl',
            height: 420,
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
        });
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
                    alert('Please fill in both title and content.');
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
    <div class="w3-content" style="max-width:1100px;">
        <span class="w3-bar-item"><strong>Simple CMS</strong></span>
        <span class="w3-bar-item">
            Logged in as:
            <strong><?= esc($user['first_name'] . ' ' . $user['last_name']) ?></strong>
            (<?= esc(roleLabel($user['role'])) ?>)
        </span>
     <button id="theme-toggle" class="w3-bar-item theme-toggle w3-right" type="button"></button>
<a href="logout.php" class="w3-bar-item w3-button topbar-link w3-right">Logout</a>
<a href="index.php" class="w3-bar-item w3-button topbar-link w3-right">Homepage</a>

    </div>
</div>

<div class="w3-container" style="max-width:900px; margin:40px auto;">
    <div class="w3-card w3-white w3-padding-large">
        <h1><?= $isEdit ? 'Edit article' : 'Create article' ?></h1>

        <?php if ($error !== ''): ?>
            <div class="w3-panel w3-pale-red w3-border">
                <p><?= esc($error) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($error === '' || $article !== null || !$isEdit): ?>
            <form method="post" class="w3-container" id="article-form">
                <p>
                    <label>Title</label>
                    <input
                        class="w3-input w3-border"
                        type="text"
                        name="title"
                        value="<?= esc($title) ?>"
                        required
                    >
                </p>

                <p>
                    <label>Content</label>
                    <textarea
                    class="w3-input w3-border"
                    id="content"
                    name="content"
                    rows="14"
                ><?= esc($content) ?></textarea>
                </p>

                <p>
                    <button class="w3-button w3-blue" type="submit">
                        <?= $isEdit ? 'Save changes' : 'Create article' ?>
                    </button>
                    <a class="w3-button w3-light-grey" href="index.php">Cancel</a>
                </p>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>