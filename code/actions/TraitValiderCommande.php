<?php
require_once("../config/Connect.inc.php");
require_once("../include/auth.php");

// On n'accepte que l'envoi d'un formulaire par un utilisateur connecté
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['idUser'])) {
    header('Location: Commande.php');
    exit();
}

// Quel formulaire ? (le bouton "Paiement" n'envoie pas d'action : livraison)
$type = ($_POST['action'] ?? '') === 'facturation' ? 'facturation' : 'livraison';
$suffixe = $type === 'facturation' ? '_fac' : '';
$cleErreur = 'msgErreur' . $suffixe;

function retourErreur(string $cle, string $message): void {
    header('Location: Commande.php?' . $cle . '=' . urlencode($message));
    exit();
}

/* Récupération des champs */
$pays       = trim($_POST['pays' . $suffixe] ?? '');
$ville      = trim($_POST['ville' . $suffixe] ?? '');
$cp         = trim($_POST['cp' . $suffixe] ?? '');
$rue        = trim($_POST['rue' . $suffixe] ?? '');
$numero     = trim($_POST['numero' . $suffixe] ?? '');
$complement = trim($_POST['complement' . $suffixe] ?? '');

$R_nom    = "#(?=.{1,200}$)\p{L}+(?:[ '’-]\p{L}+)*$#uD"; // BD peut-être a modifier le u correspond UTF-8 pour é à ç par exemple
$R_cp     = "#^[0-9]{5}$#";
$R_numero = "#^[0-9]{1,}$#";

/* Vérifie qu'il ne manque rien pour l'adresse */
$champsAdresse = [$pays, $ville, $cp, $rue, $numero];
$nbRemplis = count(array_filter($champsAdresse, fn($v) => $v !== ''));

if ($ville !== '' && !preg_match($R_nom, $ville)) {
    retourErreur($cleErreur, "Nom de ville invalide vérifier l'orthographe");
} elseif ($rue !== '' && !preg_match($R_nom, $rue)) {
    retourErreur($cleErreur, "Nom de rue invalide vérifier l'orthographe");
} elseif ($cp !== '' && !preg_match($R_cp, $cp)) {
    retourErreur($cleErreur, "Code postal invalide doit uniquement contenir 5 chiffres");
} elseif ($numero !== '' && !preg_match($R_numero, $numero)) {
    retourErreur($cleErreur, "Numéro de rue invalide doit uniquement contenir des chiffres");
} elseif ($nbRemplis > 0 && $nbRemplis < count($champsAdresse)) {
    retourErreur($cleErreur, "Pour enregistrer une adresse, vous devez remplir tous les champs (le complément est facultatif).");
}

// Formulaire vide : rien à enregistrer
if ($nbRemplis === 0) {
    header('Location: Commande.php');
    exit();
}

try {
    $stmt = $pdo->prepare('SELECT idCli FROM Client WHERE idUser = ?');
    $stmt->execute([$_SESSION['idUser']]);
    $idCli = $stmt->fetchColumn();
    if ($idCli === false) {
        retourErreur($cleErreur, "Client introuvable");
    }

    $requete = $pdo->prepare("CALL modif_adresse(?, ?, ?, ?, ?, ?, ?, ?, @retour)");
    $requete->execute([
        $idCli,
        $type,
        $pays,
        $ville,
        $cp,
        $rue,
        $numero,
        $complement !== '' ? $complement : null
    ]);
    $requete->closeCursor();

    $retour = (int) $pdo->query("SELECT @retour")->fetchColumn();
    if ($retour !== 0) {
        retourErreur($cleErreur, "Erreur procédure (code : $retour)");
    }
} catch (PDOException $e) {
    retourErreur($cleErreur, "Erreur SQL : " . $e->getMessage());
}

header('Location: Commande.php');
exit();