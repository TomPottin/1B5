<?php
require_once("../include/auth.php");

// On n'accepte que l'envoi d'un formulaire par un utilisateur connecté
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['idUser'])) {
    header('Location: ../pages/Commande.php');
    exit();
}

// Quel formulaire ? (le bouton "Paiement" n'envoie pas d'action : livraison)
$type = ($_POST['action'] ?? '') === 'facturation' ? 'facturation' : 'livraison';
$suffixe = $type === 'facturation' ? '_fac' : '';
$cleErreur = 'msgErreur' . $suffixe;

function retourErreur(string $cle, string $message): void {
    header('Location: ../pages/Commande.php?' . $cle . '=' . urlencode($message));
    exit();
}

// Partie de validation : 
if (($_POST['action'] ?? '') === 'valider_commande') {
    try {
        //Récupération sécurisée des IDs directement depuis la BDD
        $stmt = $pdo->prepare('
            SELECT idCli, idAdresseFacturation, idAdresseLivraison 
            FROM Client 
            WHERE idUser = ?
        ');
        $stmt->execute([$_SESSION['idUser']]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);


        if (!$client) {
            retourErreur('msgErreur_cmd', "Client introuvable.");
        }

        if (empty($client['idAdresseFacturation']) || empty($client['idAdresseLivraison'])) {
            retourErreur('msgErreur_cmd', "Veuillez renseigner vos adresses de livraison et de facturation.");
        }

        //Appel de la procédure stockée creerCommandeDepuisPanier
        $stmtCmd = $pdo->prepare("CALL creerCommandeDepuisPanier(?, ?, ?, @idCommande)");
        $stmtCmd->execute([
            $client['idCli'],
            $client['idAdresseFacturation'],
            $client['idAdresseLivraison']
        ]);
        $stmtCmd->closeCursor();

        //Récupération du paramètre OUT p_idCommande
        $idCommande = (int) $pdo->query("SELECT @idCommande")->fetchColumn();

        if ($idCommande <= 0) {
            retourErreur('msgErreur_cmd', "Erreur lors de la création de la commande.");
        }

        //Vidage du panier en session 
        unset($_SESSION['panier']);

        //Redirection vers la page de confirmation / paiement
        header('Location: ../pages/RecapCommande.php?idCommande=' . $idCommande);
        exit();

    } catch (PDOException $e) {
        retourErreur('msgErreur_cmd', "Erreur SQL : " . $e->getMessage());
    }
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
    header('Location: ../pages/Commande.php');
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



header('Location: ../pages/Commande.php');
exit();