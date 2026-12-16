<?php
require_once("../include/auth.php");

// Vérifie que l'ID de commande est présent et valide dans l'URL
$idCommande = filter_input(INPUT_GET, 'idCommande', FILTER_VALIDATE_INT);

if (!$idCommande || $idCommande <= 0 || empty($_SESSION['idUser'])) {
    header('Location: Commande.php');
    exit();
}

// Vérifie en BDD que cette commande appartient bien au client connecté
$stmt = $pdo->prepare('
    SELECT cmd.idCommande, cmd.total, cmd.statut
    FROM Commande cmd
    INNER JOIN Client c ON cmd.idClient = c.idCli
    WHERE cmd.idCommande = ? AND c.idUser = ?
');
$stmt->execute([$idCommande, $_SESSION['idUser']]);
$commande = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$commande) {
    header('Location: Commande.php?msgErreur_cmd=' . urlencode("Accès refusé à cette commande."));
    exit();
}

// Si la commande n'est plus "En attente", on cherche le règlement validé pour afficher sa référence
$reglement = false;
if ($commande['statut'] !== 'En attente') {
    $stmt = $pdo->prepare("
        SELECT reference, modePaiement
        FROM Reglement
        WHERE idCommande = ? AND statut = 'Validé'
        ORDER BY idReglement DESC
        LIMIT 1
    ");
    $stmt->execute([$idCommande]);
    $reglement = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Message d'erreur renvoyé par TraitPaiement.php
$erreur = $_GET['msgErreur'] ?? '';

require_once("../include/head.php");
require_once("../include/header.php");
?>

<div class="container">
    <main role="main">
        <h1>Paiement de la commande n°<?= (int) $commande['idCommande'] ?></h1>

        <?php if ($commande['statut'] === 'En attente') { ?>

            <p>Montant à payer : <strong><?= number_format((float) $commande['total'], 2, ',', ' ') ?> €</strong></p>

            <?php if ($erreur !== '') { ?>
                <div class="auth-error" role="alert">
                    <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php } ?>

            <form action="../actions/TraitPaiement.php" method="POST">
                <input type="hidden" name="idCommande" value="<?= (int) $commande['idCommande'] ?>">

                <fieldset>
                    <legend>Mode de paiement</legend>
                    <label>
                        <input type="radio" name="modePaiement" value="Carte Bancaire" required>
                        Carte bancaire
                    </label>
                    <label>
                        <input type="radio" name="modePaiement" value="PayPal">
                        PayPal
                    </label>
                </fieldset>

                <fieldset>
                    <legend>Carte bancaire (uniquement si vous payez par carte)</legend>
                    <div class="form-group">
                        <label for="numeroCarte">Numéro de carte (16 chiffres)</label>
                        <input type="text" id="numeroCarte" name="numeroCarte"
                               maxlength="19" placeholder="1234 5678 9012 3456"
                               autocomplete="cc-number">
                    </div>
                </fieldset>

                <div class="commande-actions" style="justify-content: space-between;">
                    <a href="../index.php" class="btn-retour">Payer ultérieurement</a>
                    <button type="submit" class="btn btn-primary">Payer</button>
                </div>
            </form>

        <?php } elseif ($reglement) { ?>

            <p>Paiement accepté, merci ! Votre commande est <strong><?= htmlspecialchars($commande['statut'], ENT_QUOTES, 'UTF-8') ?></strong>.</p>
            <p>Référence du règlement : <strong><?= htmlspecialchars($reglement['reference'], ENT_QUOTES, 'UTF-8') ?></strong>
               (<?= htmlspecialchars($reglement['modePaiement'], ENT_QUOTES, 'UTF-8') ?>)</p>
            <a href="../index.php" class="btn-retour">Retour à l'accueil</a>

        <?php } else { ?>

            <p>Cette commande ne peut pas être payée (statut : <?= htmlspecialchars($commande['statut'], ENT_QUOTES, 'UTF-8') ?>).</p>
            <a href="../index.php" class="btn-retour">Retour à l'accueil</a>

        <?php } ?>
    </main>
</div>

<?php require_once("../include/footer.php"); ?>