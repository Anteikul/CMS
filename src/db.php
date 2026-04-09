<?php
declare(strict_types=1);

/**
 * Returns application configuration from config/config.php.
 */
function getConfig(): array
{
    $configFile = __DIR__ . '/../config/config.php';

    if (!file_exists($configFile)) {
        throw new RuntimeException('Configuration file not found.');
    }

    $config = require $configFile;

    if (!is_array($config) || empty($config['installed'])) {
        throw new RuntimeException('Application is not installed yet.');
    }

    return $config;
}

/**
 * Returns a shared PDO connection.
 */
function getPdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = getConfig();

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=utf8mb4',
        $config['db_host'],
        $config['db_name']
    );

    $pdo = new PDO(
        $dsn,
        $config['db_user'],
        $config['db_pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    return $pdo;
}