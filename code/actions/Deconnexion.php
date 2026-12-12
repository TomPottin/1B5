<?php
session_start();

// Vide la session
$_SESSION = [];

// Supprime le cookie "se souvenir de moi"
setcookie('auth', '', [
    'expires'  => time() - 3600,
    'path'     => '/',
    'httponly' => true,
    'secure'   => false,   // true en HTTPS
    'samesite' => 'Lax',
]);

// Supprime le cookie de session (PHPSESSID)
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $p['path'],
        'domain'   => $p['domain'],
        'secure'   => $p['secure'],
        'httponly' => $p['httponly'],
        'samesite' => 'Lax',
    ]);
}

session_destroy();

header('Location: ../pages/FormConnexion.php');
exit();