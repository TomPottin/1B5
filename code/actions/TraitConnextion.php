<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === 'Joe' && $password === 'Biden') {
        session_regenerate_id(true);
        $_SESSION['authentifie'] = true;
        $_SESSION['SPottinTom']  = 'ok';
        setcookie('CPottinTom', $login, time() + 3600, '/');
        header('Location: ../index.php');
        exit();
    }

    $erreur = 'Identifiants incorrects. Vérifiez votre login et votre mot de passe.';
    header('Location: ../pages/FormConnexion.php?msgErreur=' . urlencode($erreur));
    exit();
}
