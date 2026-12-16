<?php
require_once("../config/Connect.inc.php");
require_once("../include/auth.php");

//Vérifie que l'ID de commande est présent et valide dans l'URL
$idCommande = filter_input(INPUT_GET, 'idCommande', FILTER_VALIDATE_INT);

if (!$idCommande || $idCommande <= 0 || empty($_SESSION['idUser'])) {
    header('Location: Commande.php');
    exit();
}

// Vérifie en BDD que cette commande appartient bien au client connecté
$stmt = $pdo->prepare('
    SELECT cmd.*
    FROM Commande cmd
    INNER JOIN Client c ON cmd.idClient = c.idCli
    WHERE cmd.idCommande = ? AND c.idUser = ?
');
$stmt->execute([$idCommande, $_SESSION['idUser']]);
$commande = $stmt->fetch(PDO::FETCH_ASSOC);

// Si la commande n'existe pas ou appartient à un autre client : redirection
if (!$commande) {
    header('Location: Commande.php?msgErreur_cmd=' . urlencode("Accès refusé à cette commande."));
    exit();
}

// Récupérer les lignes de produits de la commande pour les afficher
$stmtLignes = $pdo->prepare('
    SELECT cc.qteCo, cc.prixUnitaire, p.nomP, p.idProd, p.marque, ph.photo
    FROM ComposeCommande cc
    INNER JOIN Produit p ON cc.idProduit = p.idProd
    LEFT JOIN PhotosProduit ph ON ph.idPhoto = (
        SELECT MIN(idPhoto) FROM PhotosProduit WHERE idProduit = p.idProd
    )
    WHERE cc.idCommande = ?
');
$stmtLignes->execute([$idCommande]);
$lignesCommande = $stmtLignes->fetchAll(PDO::FETCH_ASSOC);

// Sert à détecter le format de chaque image (JPEG, PNG...)
$finfo = new finfo(FILEINFO_MIME_TYPE);

require_once("../include/head.php");
require_once("../include/header.php");
?>

<div class="container">
    <main role="main">
        <h1>Récapitulatif de la commande n°<?= (int) $commande['idCommande'] ?></h1>
        <p>Date : <?= htmlspecialchars($commande['date'], ENT_QUOTES, 'UTF-8') ?></p>
        <p>Statut : <strong><?= htmlspecialchars($commande['statut'], ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p>Note : Cette commande est disponible sur votre espace Compte</p>


        <div class="commande">
            <div class="bloc">
                <h2 class="bloc-titre">Produits commandés</h2>
                <div class="sous-blocs">
                    <div class="sous-bloc">
                        <table>
                            <tr>
                                <th>Image</th>
                                <th>Produit</th>
                                <th>Marque</th>
                                <th>Prix Unitaire</th>
                                <th>Quantité</th>
                                <th>Total</th>
                            </tr>
                            <?php foreach ($lignesCommande as $ligne) { ?>
                                <tr>
                                    <td>
                                        <?php if ($ligne['photo'] !== null) { ?>
                                            <img src="data:<?= $finfo->buffer($ligne['photo']) ?>;base64,<?= base64_encode($ligne['photo']) ?>"
                                                 alt="<?= htmlspecialchars($ligne['nomP'], ENT_QUOTES, 'UTF-8') ?>"
                                                 width="60" height="60"
                                                 style="object-fit: cover;">
                                        <?php } else { ?>
                                            Aucune image
                                        <?php } ?>
                                    </td>
                                    <td><?= htmlspecialchars($ligne['nomP'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($ligne['marque'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= number_format((float) $ligne['prixUnitaire'], 2, ',', ' ') ?> €</td>
                                    <td><?= (int) $ligne['qteCo'] ?></td>
                                    <td><?= number_format($ligne['prixUnitaire'] * $ligne['qteCo'], 2, ',', ' ') ?> €</td>
                                </tr>
                            <?php } ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <p>Total de la commande : <strong><?= number_format((float) $commande['total'], 2, ',', ' ') ?> €</strong></p>
        <div class="commande">
            <div class="commande-actions" style="justify-content: space-between;">
                <a href="../index.php" class="btn-retour">Payer ultérieurement</a>
                <a href="Paiement.php?idCommande=<?= (int) $commande['idCommande'] ?>" class="btn-retour">Payer maintenant</a>
            </div>
        </div>
    </main>
</div>

<?php require_once("../include/footer.php"); ?>