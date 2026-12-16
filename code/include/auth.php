<?php
// Démarre la session et redirige vers la connexion si l'utilisateur n'est pas authentifié.
require __DIR__ . '/../config/Connect.inc.php'; 

session_start();



if (!isset($_SESSION['authentifie']) || $_SESSION['authentifie'] !== true) {

    $_SESSION['redirection'] = $_SERVER['REQUEST_URI'];

    if(isset($_COOKIE['auth'])){
        $auth = $_COOKIE['auth'];
        $auth = explode("=",$auth);
        $requete = $pdo->prepare('SELECT * FROM Utilisateur WHERE idUser = ?');
        $requete->execute([$auth[0]]);
        $user = $requete->fetch(PDO::FETCH_ASSOC);

        $cle = $user['mdpHashed'] . md5("OliVendeur");
        if($cle == $auth[1]){
            session_regenerate_id(true);
            $_SESSION['idUser'] = $user['idUser'];
            $_SESSION['authentifie'] = true;
            $redirect = $_SESSION['redirection'];
            unset($_SESSION['redirection']);
            header('Location: ' . $redirect);
        }else{
            header('Location: ../pages/FormConnexion.php?msgErreur=' . urlencode("Veuillez d'abord vous connecter."));
            exit();
        }
    }else{
        header('Location: ../pages/FormConnexion.php?msgErreur=' . urlencode("Veuillez d'abord vous connecter."));
        exit();
    }
    
}
