<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Returns all users ordered by ID.
 */
function getAllUsers(): array
{
    $pdo = getPdo();

    $stmt = $pdo->query("
        SELECT id, jmeno, prijmeni, mail, role
        FROM autori
        ORDER BY id ASC
    ");

    return $stmt->fetchAll();
}

/**
 * Returns one user by ID or null.
 */
function getUserById(int $id): ?array
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        SELECT id, jmeno, prijmeni, mail, role
        FROM autori
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$id]);

    $user = $stmt->fetch();

    return $user ?: null;
}

/**
 * Creates a new user.
 */
function createCmsUser(
    string $firstName,
    string $lastName,
    string $email,
    string $password,
    string $role
): void {
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        INSERT INTO autori (jmeno, prijmeni, mail, heslo, role)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $firstName,
        $lastName,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $role
    ]);
}

/**
 * Updates user role.
 */
function updateCmsUserRole(int $id, string $role): void
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        UPDATE autori
        SET role = ?
        WHERE id = ?
    ");
    $stmt->execute([$role, $id]);
}

/**
 * Updates user public profile data.
 */
function updateCmsUserProfile(int $id, string $firstName, string $lastName, string $email): void
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        UPDATE autori
        SET jmeno = ?, prijmeni = ?, mail = ?
        WHERE id = ?
    ");
    $stmt->execute([$firstName, $lastName, $email, $id]);
}

/**
 * Updates user password.
 */
function updateCmsUserPassword(int $id, string $newPassword): void
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        UPDATE autori
        SET heslo = ?
        WHERE id = ?
    ");
    $stmt->execute([
        password_hash($newPassword, PASSWORD_DEFAULT),
        $id
    ]);
}

/**
 * Deletes a user.
 */
function deleteCmsUser(int $id): void
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("DELETE FROM autori WHERE id = ?");
    $stmt->execute([$id]);
}

/**
 * Checks whether e-mail already exists.
 */
function cmsUserEmailExists(string $email): bool
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS cnt
        FROM autori
        WHERE mail = ?
    ");
    $stmt->execute([$email]);

    $row = $stmt->fetch();

    return ((int)$row['cnt']) > 0;
}

/**
 * Checks whether e-mail already exists for another user.
 */
function cmsUserEmailExistsExceptId(string $email, int $userId): bool
{
    $pdo = getPdo();

    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS cnt
        FROM autori
        WHERE mail = ? AND id <> ?
    ");
    $stmt->execute([$email, $userId]);

    $row = $stmt->fetch();

    return ((int)$row['cnt']) > 0;
}

/**
 * Validates role value.
 */
function isValidCmsRole(string $role): bool
{
    return in_array($role, ['admin', 'redaktor', 'ctenar'], true);
}