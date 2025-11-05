<?php
/* === FILE: /public/logout.php === */

// Clear all session data and redirect to homepage

session_start();

// Unset all session variables
$_SESSION = [];

// Delete the session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

// Destroy the session
session_destroy();

// Regenerate a fresh session ID
session_start();
session_regenerate_id(true);

header('Location: index.php');
exit;
