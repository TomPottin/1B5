<?php
require_once __DIR__ . '/../include/auth.php';

// Une ancienne session peut ne pas contenir l'identifiant utilisateur.
if (empty($_SESSION['idUser'])) {
    unset($_SESSION['authentifie']);
    $_SESSION['redirection'] = $_SERVER['REQUEST_URI'];
    header('Location: FormConnexion.php');
    exit;
}

// Récupération des commandes
$sqlCommandes = "
    SELECT
        co.idCommande,
        co.date,
        co.statut,
        co.total,
        COUNT(cc.idProduit) AS nombreProduits,
        COALESCE(SUM(cc.qteCo), 0) AS quantiteTotale
    FROM Commande co
    JOIN Client cl ON cl.idCli = co.idClient
    LEFT JOIN ComposeCommande cc ON cc.idCommande = co.idCommande
    WHERE cl.idUser = :idUser
    GROUP BY co.idCommande, co.date, co.statut, co.total
    ORDER BY co.date DESC, co.idCommande DESC
";

$requeteCommandes = $pdo->prepare($sqlCommandes);

$requeteCommandes->execute([
    'idUser' => (int)$_SESSION['idUser']
]);

$listeCommandes = $requeteCommandes->fetchAll(PDO::FETCH_ASSOC);

// Récupération des articles de toutes les commandes du client
$sqlDetails = "SELECT cc.idCommande, p.idProd, p.nomP, cc.qteCo, cc.prixUnitaire
    FROM ComposeCommande cc
    JOIN Produit p ON p.idProd = cc.idProduit
    JOIN Commande co ON co.idCommande = cc.idCommande
    JOIN Client cl ON cl.idCli = co.idClient
    WHERE cl.idUser = :idUser
    ORDER BY cc.idCommande, p.nomP";
$requeteDetails = $pdo->prepare($sqlDetails);
$requeteDetails->execute(['idUser' => (int)$_SESSION['idUser']]);
$detailsCommandes = [];
foreach ($requeteDetails->fetchAll(PDO::FETCH_ASSOC) as $article) {
    $detailsCommandes[$article['idCommande']][] = $article;
}
$classesStatut = [
    'En attente' => 'attente',
    'Confirmée' => 'confirmee',
    'Expédiée' => 'expediee',
    'Livrée' => 'livree',
    'Annulée' => 'annulee'
];
$formaterPrix = fn($prix) => number_format((float)$prix, 2, ',', ' ') . ' €';

?>

<?php require_once __DIR__ . '/../include/head.php'; ?>
<?php require_once __DIR__ . '/../include/header.php'; ?>

<div class="container">
    <main role="main">
        <h1>Gestion de compte</h1>

        <div class="commandes">
            <h2>Historique des commandes</h2>
            <p><?= count($listeCommandes) ?> commande(s) enregistrée(s)</p>
            <?php if (!$listeCommandes): ?>
                <p>Vous n'avez encore passé aucune commande.</p>
                <a href="../index.php">Découvrir les produits</a>
            <?php endif; ?>
            <?php foreach ($listeCommandes as $commande): ?>
                <article class="historique-carte">
                    <div class="historique-entete">
                        <div>
                            <h3>Commande n°<?= (int)$commande['idCommande'] ?></h3>
                            <time datetime="<?= htmlspecialchars($commande['date']) ?>"><?= date('d/m/Y', strtotime($commande['date'])) ?></time>
                        </div>
                        <span class="historique-statut <?= $classesStatut[$commande['statut']] ?? '' ?>"><?= htmlspecialchars($commande['statut']) ?></span>
                    </div>
                    <div class="historique-total">
                        <span><?= (int)$commande['quantiteTotale'] ?> article(s)</span>
                        <strong><?= $formaterPrix($commande['total']) ?></strong>
                    </div>
                    <details class="historique-details">
                        <summary>Voir le détail</summary>
                        <?php foreach ($detailsCommandes[$commande['idCommande']] ?? [] as $article): ?>
                            <div class="historique-article">
                                <a href="Produit.php?id=<?= (int)$article['idProd'] ?>"><?= htmlspecialchars($article['nomP']) ?></a>
                                <span><?= (int)$article['qteCo'] ?> × <?= $formaterPrix($article['prixUnitaire']) ?></span>
                                <strong><?= $formaterPrix($article['qteCo'] * $article['prixUnitaire']) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </details>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="inscription-actions">
            <a class="btn btn-primary" href="../actions/Deconnexion.php">Déconnexion</a>
        </div>
    </main>
</div>


<?php require_once("../include/footer.php"); ?>