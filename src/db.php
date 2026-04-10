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

    if (!is_array($config) || empty($config['db_host']) || empty($config['db_name']) || empty($config['db_user'])) {
        throw new RuntimeException('Invalid configuration file.');
    }

    return $config;
}

/**
 * Returns a shared PDO connection and repairs database/schema if needed.
 */
function getPdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = getConfig();

    $host = $config['db_host'];
    $db   = $config['db_name'];
    $user = $config['db_user'];
    $pass = $config['db_pass'];

    try {
        $pdo = new PDO(
            "mysql:host={$host};dbname={$db};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    } catch (PDOException $e) {
        $serverPdo = new PDO(
            "mysql:host={$host};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $pdo = new PDO(
            "mysql:host={$host};dbname={$db};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }

    require_once __DIR__ . '/schema.php';
    ensureCmsSchema($pdo);
    ensureCmsSeedData($pdo);

    return $pdo;
}