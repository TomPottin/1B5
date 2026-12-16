<?php
require_once("../include/auth.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['idUser'])) {
    header('Location: ../pages/Compte.php');
    exit();
}

function retourErreur(string $cle, string $message): void {
    header('Location: ../pages/Compte.php?' . $cle . '=' . urlencode($message));
    exit();
}

$action = $_POST['action'] ?? '';

// Modification des informations personnelles
if ($action === 'infos') {
    $civilite  = trim($_POST['civilite'] ?? '');
    $nom       = trim($_POST['nom'] ?? '');
    $prenom    = trim($_POST['prenom'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');

    $R_nom = "#(?=.{1,200}$)\p{L}+(?:[ '’-]\p{L}+)*$#uD";
    $R_tel = "#^[0-9]{10}$#";

    if (!in_array($civilite, ['H', 'F', 'X'], true)) {
        retourErreur('msgErreur_info', "Civilité invalide.");
    } elseif ($nom === '' || !preg_match($R_nom, $nom)) {
        retourErreur('msgErreur_info', "Nom invalide, vérifiez l'orthographe.");
    } elseif ($prenom === '' || !preg_match($R_nom, $prenom)) {
        retourErreur('msgErreur_info', "Prénom invalide, vérifiez l'orthographe.");
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        retourErreur('msgErreur_info', "Adresse e-mail invalide.");
    } elseif ($telephone !== '' && !preg_match($R_tel, $telephone)) {
        retourErreur('msgErreur_info', "Le téléphone doit contenir exactement 10 chiffres.");
    }

    try {
        // On vérifie que l'email n'est pas déjà pris par un autre utilisateur
        $stmtCheckEmail = $pdo->prepare('SELECT idUser FROM Utilisateur WHERE email = ? AND idUser <> ?');
        $stmtCheckEmail->execute([$email, $_SESSION['idUser']]);
        if ($stmtCheckEmail->fetchColumn() !== false) {
            retourErreur('msgErreur_info', "Cette adresse e-mail est déjà utilisée par un autre compte.");
        }

        $pdo->beginTransaction();

        $stmtUser = $pdo->prepare('UPDATE Utilisateur SET email = ? WHERE idUser = ?');
        $stmtUser->execute([$email, $_SESSION['idUser']]);

        $stmtCli = $pdo->prepare('
            UPDATE Client 
            SET civilite = ?, nom = ?, prenom = ?, telephone = ? 
            WHERE idUser = ?
        ');
        $stmtCli->execute([
            $civilite,
            $nom,
            $prenom,
            $telephone !== '' ? $telephone : null,
            $_SESSION['idUser']
        ]);

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        retourErreur('msgErreur_info', "Erreur SQL : " . $e->getMessage());
    }

    header('Location: ../pages/Compte.php');
    exit();
}

// Modification de l'adresse de livraison
if ($action === 'livraison') {
    $pays       = trim($_POST['pays'] ?? '');
    $ville      = trim($_POST['ville'] ?? '');
    $cp         = trim($_POST['cp'] ?? '');
    $rue        = trim($_POST['rue'] ?? '');
    $numero     = trim($_POST['numero'] ?? '');
    $complement = trim($_POST['complement'] ?? '');

    $R_nom    = "#(?=.{1,200}$)\p{L}+(?:[ '’-]\p{L}+)*$#uD";
    $R_cp     = "#^[0-9]{5}$#";
    $R_numero = "#^[0-9]{1,}$#";

    $champsAdresse = [$pays, $ville, $cp, $rue, $numero];
    $nbRemplis = count(array_filter($champsAdresse, fn($v) => $v !== ''));

    if ($ville !== '' && !preg_match($R_nom, $ville)) {
        retourErreur('msgErreur', "Nom de ville invalide vérifier l'orthographe");
    } elseif ($rue !== '' && !preg_match($R_nom, $rue)) {
        retourErreur('msgErreur', "Nom de rue invalide vérifier l'orthographe");
    } elseif ($cp !== '' && !preg_match($R_cp, $cp)) {
        retourErreur('msgErreur', "Code postal invalide doit uniquement contenir 5 chiffres");
    } elseif ($numero !== '' && !preg_match($R_numero, $numero)) {
        retourErreur('msgErreur', "Numéro de rue invalide doit uniquement contenir des chiffres");
    } elseif ($nbRemplis > 0 && $nbRemplis < count($champsAdresse)) {
        retourErreur('msgErreur', "Pour enregistrer une adresse, vous devez remplir tous les champs (le complément est facultatif).");
    }

    if ($nbRemplis === 0) {
        header('Location: ../pages/Compte.php');
        exit();
    }

    try {
        $stmt = $pdo->prepare('SELECT idCli FROM Client WHERE idUser = ?');
        $stmt->execute([$_SESSION['idUser']]);
        $idCli = $stmt->fetchColumn();
        if ($idCli === false) {
            retourErreur('msgErreur', "Client introuvable");
        }

        $requete = $pdo->prepare("CALL modif_adresse(?, 'livraison', ?, ?, ?, ?, ?, ?, @retour)");
        $requete->execute([
            $idCli,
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
            retourErreur('msgErreur', "Erreur procédure (code : $retour)");
        }
    } catch (PDOException $e) {
        retourErreur('msgErreur', "Erreur SQL : " . $e->getMessage());
    }

    header('Location: ../pages/Compte.php');
    exit();
}

// Suppression d'une commande non réglée
if ($action === 'supprimer_commande') {
    $idCommande = filter_input(INPUT_POST, 'idCommande', FILTER_VALIDATE_INT);

    if (!$idCommande || $idCommande <= 0) {
        retourErreur('msgErreur_cmd', "Commande invalide.");
    }

    try {
        // On s'assure que la commande appartient bien au client et est toujours en attente
        $stmt = $pdo->prepare('
            SELECT cmd.statut
            FROM Commande cmd
            INNER JOIN Client c ON cmd.idClient = c.idCli
            WHERE cmd.idCommande = ? AND c.idUser = ?
        ');
        $stmt->execute([$idCommande, $_SESSION['idUser']]);
        $statut = $stmt->fetchColumn();

        if ($statut === false) {
            retourErreur('msgErreur_cmd', "Commande introuvable ou accès refusé.");
        }

        if ($statut !== 'En attente') {
            retourErreur('msgErreur_cmd', "Impossible de supprimer une commande déjà réglée.");
        }

        $pdo->beginTransaction();

        // Remise en stock des produits avant suppression
        $stmtLignes = $pdo->prepare('SELECT idProduit, qteCo FROM ComposeCommande WHERE idCommande = ?');
        $stmtLignes->execute([$idCommande]);
        $lignes = $stmtLignes->fetchAll(PDO::FETCH_ASSOC);

        $stmtRestock = $pdo->prepare('UPDATE Produit SET stock = stock + ? WHERE idProd = ?');
        foreach ($lignes as $ligne) {
            $stmtRestock->execute([$ligne['qteCo'], $ligne['idProduit']]);
        }

        $stmtDel = $pdo->prepare('DELETE FROM Commande WHERE idCommande = ?');
        $stmtDel->execute([$idCommande]);

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        retourErreur('msgErreur_cmd', "Erreur SQL : " . $e->getMessage());
    }

    header('Location: ../pages/Compte.php');
    exit();
}

header('Location: ../pages/Compte.php');
exit();
