<?php
require_once("../include/auth.php");

// On n'accepte que l'envoi du formulaire par un utilisateur connecté
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['idUser'])) {
    header('Location: ../pages/Commande.php');
    exit();
}

// Récupération des données du formulaire
$idCommande = (int) ($_POST['idCommande'] ?? 0);
$mode       = $_POST['modePaiement'] ?? '';
$numero     = str_replace(' ', '', $_POST['numeroCarte'] ?? '');

// Page de retour (avec l'id de la commande)
$urlRetour = '../pages/Paiment.php?idCommande=' . $idCommande;

try {
    // La commande doit exister, appartenir au client connecté et être "En attente"
    $stmt = $pdo->prepare('
        SELECT cmd.total, cmd.statut
        FROM Commande cmd
        INNER JOIN Client c ON cmd.idClient = c.idCli
        WHERE cmd.idCommande = ? AND c.idUser = ?
    ');
    $stmt->execute([$idCommande, $_SESSION['idUser']]);
    $commande = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$commande || $commande['statut'] !== 'En attente') {
        header('Location: ../pages/Commande.php?msgErreur_cmd=' . urlencode("Cette commande ne peut pas être payée."));
        exit();
    }

    // Critère 1 : un des trois modes de paiement
    if (!in_array($mode, ['Carte Bancaire', 'PayPal'], true)) {
        header('Location: ' . $urlRetour . '&msgErreur=' . urlencode("Veuillez choisir un mode de paiement."));
        exit();
    }

    // Simulation de la banque : par défaut le paiement est accepté
    $accepte = true;

    if ($mode === 'Carte Bancaire') {
        // Refusé si le numéro n'a pas 16 chiffres ou s'il finit par 0000 (carte de test)
        if (!preg_match('#^[0-9]{16}$#', $numero) || substr($numero, -4) === '0000') {
            $accepte = false;
        }
    }

    // Référence unique pour chaque tentative, par exemple PAY-20261216-A1B2C3
    $reference = 'PAY-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));

    // Critère 3 : paiement refusé -> on l'enregistre "Refusé", la commande reste "En attente"
    if (!$accepte) {
        $stmt = $pdo->prepare("
            INSERT INTO Reglement (reference, modePaiement, montant, statut, idCommande)
            VALUES (?, ?, ?, 'Refusé', ?)
        ");
        $stmt->execute([$reference, $mode, $commande['total'], $idCommande]);

        header('Location: ' . $urlRetour . '&msgErreur=' . urlencode("Paiement refusé. Vérifiez votre carte ou choisissez un autre mode de paiement."));
        exit();
    }

    // Critères 2 et 4 : on enregistre le règlement "En cours", puis on le passe à "Validé".
    // Le trigger t_statut_reglement passe alors la commande à "Confirmée".
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO Reglement (reference, modePaiement, montant, statut, idCommande)
        VALUES (?, ?, ?, 'En cours', ?)
    ");
    $stmt->execute([$reference, $mode, $commande['total'], $idCommande]);
    $idReglement = $pdo->lastInsertId();

    $stmt = $pdo->prepare("UPDATE Reglement SET statut = 'Validé' WHERE idReglement = ?");
    $stmt->execute([$idReglement]);

    $pdo->commit();

    header('Location: ' . $urlRetour);
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: ' . $urlRetour . '&msgErreur=' . urlencode("Erreur SQL : " . $e->getMessage()));
    exit();
}