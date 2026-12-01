<?php
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('unilibrary_session');
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Attempt to log in with username and plain-text password. */
function attemptLogin(string $username, string $password): bool
{
    $user = Database::fetchOne('SELECT * FROM app_users WHERE Username = ? AND Status = ?', [$username, 'Active']);
    if (!$user || !password_verify($password, $user['Password_Hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'        => (int)$user['User_ID'],
        'username'  => $user['Username'],
        'name'      => $user['Full_Name'],
        'role'      => $user['Role'],
        'member_id' => $user['Member_ID'] ? (int)$user['Member_ID'] : null,
    ];
    Database::execute('UPDATE app_users SET Last_Login = NOW() WHERE User_ID = ?', [$user['User_ID']]);
    return true;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']);
}

function currentUser(): array
{
    return $_SESSION['user'] ?? [];
}

function userRole(): string
{
    return $_SESSION['user']['role'] ?? '';
}

function hasRole(array $roles): bool
{
    return in_array(userRole(), $roles, true);
}

function canManageCatalog(): bool
{
    return hasRole(['Admin', 'Librarian']);
}

function canManageUsers(): bool
{
    return hasRole(['Admin']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('Please log in to continue.', 'warning');
        redirect('index.php');
    }
}

function requireRole(array $roles): void
{
    requireLogin();
    if (!hasRole($roles)) {
        http_response_code(403);
        setFlash('You do not have permission to access that page.', 'danger');
        redirect('modules/dashboard.php');
    }
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
