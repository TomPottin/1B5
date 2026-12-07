<?php
// Démarre la session et redirige vers la connexion si l'utilisateur n'est pas authentifié.

session_start();

if (!isset($_SESSION['authentifie']) || $_SESSION['authentifie'] !== true) {
    header('Location: ../pages/FormConnexion.php?msgErreur=' . urlencode("Veuillez d'abord vous connecter."));
    exit();
}
