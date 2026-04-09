<?php
declare(strict_types=1);

$configFile = __DIR__ . '/../config/config.php';
$lockFile   = __DIR__ . '/../storage/install.lock';

if (!file_exists($configFile) || !file_exists($lockFile)) {
    header('Location: install.php');
    exit;
}

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/db.php';

startAppSession();

$user = currentUser();
$pdo = getPdo();

$stmt = $pdo->query("
    SELECT
        c.id,
        c.nadpis,
        c.obsah,
        c.datum_cas,
        c.`like`,
        c.dislike,
        a.jmeno,
        a.prijmeni
    FROM clanky c
    INNER JOIN autori a ON c.autor = a.id
    ORDER BY c.datum_cas DESC, c.id DESC
");

$articles = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CMS Homepage</title>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
</head>
<body class="w3-light-grey">

<div class="w3-bar w3-dark-grey">
    <div class="w3-content" style="max-width:1100px;">
        <span class="w3-bar-item"><strong>Simple CMS</strong></span>

        <?php if ($user): ?>
            <span class="w3-bar-item">
                Logged in as:
                <strong><?= esc($user['first_name'] . ' ' . $user['last_name']) ?></strong>
                (<?= esc(roleLabel($user['role'])) ?>)
            </span>
            <a href="logout.php" class="w3-bar-item w3-button w3-right">Logout</a>
        <?php else: ?>
            <span class="w3-bar-item">You are browsing as guest.</span>
            <a href="login.php" class="w3-bar-item w3-button w3-right">Login</a>
        <?php endif; ?>
    </div>
</div>

<div class="w3-content" style="max-width:1100px; margin-top:24px; margin-bottom:24px;">
    <div class="w3-card w3-white w3-padding-large">
        <h1>Homepage</h1>
        <p>This is the first functional homepage of the CMS. At this stage, users can already log in and the system recognizes their roles.</p>

        <?php if ($user): ?>
            <div class="w3-panel w3-pale-green w3-border">
                <p>
                    <strong>Your role:</strong> <?= esc(roleLabel($user['role'])) ?>
                </p>

                <?php if (isAdmin()): ?>
                    <p>You can manage all articles and all users.</p>
                <?php elseif (isEditor()): ?>
                    <p>You will be able to manage your own articles.</p>
                <?php elseif (isReader()): ?>
                    <p>You will be able to read and rate articles.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="w3-panel w3-pale-yellow w3-border">
                <p>Guests can only read articles. To access more features, please log in.</p>
            </div>
        <?php endif; ?>
    </div>

    <h2 style="margin-top:24px;">Articles</h2>

    <?php if (!$articles): ?>
        <div class="w3-card w3-white w3-padding">
            <p>No articles found.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($articles as $article): ?>
        <div class="w3-card w3-white w3-margin-bottom">
            <div class="w3-container w3-padding-large">
                <h3><?= esc($article['nadpis']) ?></h3>

                <p class="w3-text-grey">
                    Author: <?= esc($article['jmeno'] . ' ' . $article['prijmeni']) ?><br>
                    Published: <?= esc($article['datum_cas']) ?>
                </p>

                <div class="w3-container w3-padding-0">
                    <?= $article['obsah'] ?>
                </div>

                <hr>

                <p>
                    👍 Likes: <strong><?= (int)$article['like'] ?></strong>
                    &nbsp;&nbsp;
                    👎 Dislikes: <strong><?= (int)$article['dislike'] ?></strong>
                </p>

                <?php if (isAdmin()): ?>
                    <p class="w3-text-blue"><em>Administrator tools for this article will be added in the next step.</em></p>
                <?php elseif (isEditor()): ?>
                    <p class="w3-text-blue"><em>Editor tools for own articles will be added in the next step.</em></p>
                <?php elseif (isReader()): ?>
                    <p class="w3-text-blue"><em>Rating buttons will be added in the next step.</em></p>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

</body>
</html>