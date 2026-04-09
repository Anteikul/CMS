<?php
declare(strict_types=1);

$configFile = __DIR__ . '/../config/config.php';
$lockFile   = __DIR__ . '/../storage/install.lock';

if (!file_exists($configFile) || !file_exists($lockFile)) {
    header('Location: install.php');
    exit;
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CMS</title>
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
</head>
<body class="w3-light-grey">
    <div class="w3-container" style="max-width:900px; margin:40px auto;">
        <div class="w3-card w3-white w3-padding-large">
            <h1>CMS installed successfully</h1>
            <p>The installer works. Next we will build login, logout and article management.</p>
            <p><a class="w3-button w3-blue" href="install.php">Installer</a></p>
        </div>
    </div>
</body>
</html>