<?php

const ADMIN_SESSION_LIFETIME = 259200;

function startAdminSession()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (ini_set('session.gc_maxlifetime', (string) ADMIN_SESSION_LIFETIME) === false) {
        throw new RuntimeException('Unable to configure the admin session lifetime.');
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && strtolower($_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => ADMIN_SESSION_LIFETIME,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    if (!session_start()) {
        throw new RuntimeException('Unable to start the admin session.');
    }
}

function refreshAdminSessionExpiry()
{
    $expiresAt = time() + ADMIN_SESSION_LIFETIME;
    $_SESSION['admin_session_expires_at'] = $expiresAt;

    $cookieParams = session_get_cookie_params();
    $set = setcookie(session_name(), session_id(), [
        'expires' => $expiresAt,
        'path' => $cookieParams['path'] ?: '/',
        'domain' => $cookieParams['domain'],
        'secure' => $cookieParams['secure'],
        'httponly' => $cookieParams['httponly'],
        'samesite' => $cookieParams['samesite'] ?: 'Lax'
    ]);

    if (!$set) {
        throw new RuntimeException('Unable to refresh the admin session cookie.');
    }
}

function establishAdminSession($admin)
{
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Unable to renew the admin session ID.');
    }

    $_SESSION = [];
    $_SESSION['admin_user_id'] = (int) $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    refreshAdminSessionExpiry();
}

function clearAdminSession()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $_SESSION = [];
    $cookieParams = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $cookieParams['path'] ?: '/',
        'domain' => $cookieParams['domain'],
        'secure' => $cookieParams['secure'],
        'httponly' => $cookieParams['httponly'],
        'samesite' => $cookieParams['samesite'] ?: 'Lax'
    ]);
    session_destroy();
}

function adminSessionIsAuthenticated()
{
    if (
        empty($_SESSION['admin_user_id'])
        || empty($_SESSION['admin_session_expires_at'])
        || (int) $_SESSION['admin_session_expires_at'] <= time()
    ) {
        return false;
    }

    refreshAdminSessionExpiry();
    return true;
}

function requireAdminLogin()
{
    startAdminSession();

    if (!adminSessionIsAuthenticated()) {
        clearAdminSession();
        header('Location: index.php?expired=1');
        exit();
    }
}
