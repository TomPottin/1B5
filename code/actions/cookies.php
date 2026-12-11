<?php
// Page de retour : par défaut l'accueil
$retour = '/index.php';

// On accepte seulement une adresse du site (qui commence par un seul "/")
if (isset($_POST['retour']) && substr($_POST['retour'], 0, 1) == '/' && substr($_POST['retour'], 0, 2) != '//') {
    $retour = $_POST['retour'];
}

if (isset($_POST['choix'])) {
    if ($_POST['choix'] == 'accepter') {
        $valeur = 'tout';
    } elseif ($_POST['choix'] == 'refuser') {
        $valeur = 'essentiels';
    } elseif ($_POST['choix'] == 'enregistrer') {
        // seul cas où on regarde la case "suivi"
        if (isset($_POST['suivi'])) {
            $valeur = 'tout';
        } else {
            $valeur = 'essentiels';
        }
    }

    // cookie valable 6 mois (180 jours), "/" pour qu'il marche sur tout le site
    setcookie('consentement_cookies', $valeur, time() + 180 * 24 * 3600, '/');
}

header('Location: ' . $retour);
exit;