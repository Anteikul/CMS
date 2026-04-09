<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Starts session only once.
 */
function startAppSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

/**
 * Attempts to log in the user by e-mail and password.
 */
function loginUser(string $email, string $password): bool
{
    startAppSession();

    $pdo = getPdo();

    $stmt = $pdo->prepare("
        SELECT id, jmeno, prijmeni, mail, heslo, role
        FROM autori
        WHERE mail = ?
        LIMIT 1
    ");
    $stmt->execute([$email]);

    $user = $stmt->fetch();

    if (!$user) {
        return false;
    }

    if (!password_verify($password, $user['heslo'])) {
        return false;
    }

    session_regenerate_id(true);
    
    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'first_name' => $user['jmeno'],
        'last_name' => $user['prijmeni'],
        'email' => $user['mail'],
        'role' => $user['role'],
    ];

    return true;
}

/**
 * Logs out the current user.
 */
function logoutUser(): void
{
    startAppSession();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Returns the currently logged-in user or null.
 */
function currentUser(): ?array
{
    startAppSession();

    return $_SESSION['user'] ?? null;
}

/**
 * Returns true if a user is logged in.
 */
function isLoggedIn(): bool
{
    return currentUser() !== null;
}

/**
 * Returns true if current user is admin.
 */
function isAdmin(): bool
{
    $user = currentUser();
    return $user !== null && $user['role'] === 'admin';
}

/**
 * Returns true if current user is editor.
 */
function isEditor(): bool
{
    $user = currentUser();
    return $user !== null && $user['role'] === 'redaktor';
}

/**
 * Returns true if current user is reader.
 */
function isReader(): bool
{
    $user = currentUser();
    return $user !== null && $user['role'] === 'ctenar';
}

/**
 * Returns true if current user can create articles.
 */
function canManageArticles(): bool
{
    return isAdmin() || isEditor();
}

/**
 * Returns true if the current user can rate articles.
 */
function canRateArticles(): bool
{
    return isLoggedIn();
}

/**
 * Returns a human-readable role label.
 */
function roleLabel(?string $role): string
{
    return match ($role) {
        'admin' => 'Administrator',
        'redaktor' => 'Editor',
        'ctenar' => 'Reader',
        default => 'Guest',
    };
}

/**
 * Simple HTML escape helper.
 */
function esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}