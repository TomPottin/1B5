<?php
session_start();
require __DIR__ . '/../config/Connect.inc.php'; 


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email'] ?? '');
    $password = md5($_POST['password'] ?? '');

    $requete = $pdo->prepare('SELECT mdpHashed FROM Utilisateur WHERE email = ?');
    $requete->execute([$email]);
    $ligne = $requete->fetch(PDO::FETCH_ASSOC);

    
    
    if ($ligne === false) {
        $erreur = 'Identifiants incorrects. Vérifiez votre login et votre mot de passe.';
        header('Location: ../pages/FormConnexion.php?msgErreur=' . urlencode($erreur));
        exit();    
    } else {
        $hash = $ligne['mdpHashed'];
        if ($password === $hash) {
            session_regenerate_id(true);
            $_SESSION['authentifie'] = true;

            if(isset($_POST['remember'])){
                $requete = $pdo->prepare('SELECT idUser FROM Utilisateur WHERE email = ?');
                $requete->execute([$email]);
                $idUser = $requete->fetch(PDO::FETCH_ASSOC);
                setcookie('auth', $idUser['idUser'] ."=". $password . md5("OliVendeur") , [
                    'expires'  => time() + 3600*24*30,
                    'path'     => '/',
                    'httponly' => true,
                    'secure'   => false,   // true dès que tu es en HTTPS
                    'samesite' => 'Lax',
                ]);                
            }

            header('Location: ../pages/Compte.php');
            exit();
        }else{
            $erreur = 'Identifiants incorrects. Vérifiez votre login et votre mot de passe.';
            header('Location: ../pages/FormConnexion.php?msgErreur=' . urlencode($erreur));
        }
    }

    
}
