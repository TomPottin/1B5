<?php
session_start();
require_once("../config/Connect.inc.php");
require_once("../include/fonctions-panier.php");

creationPanier();

// Traitement de l'action demandée
if (isset($_POST['action'])) {
    $action    = $_POST['action'];
    $idProduit = (int) ($_POST['idProduit'] ?? 0);
    $qte       = (int) ($_POST['qte'] ?? 0);
    $erreur    = '';

    if ($action == 'ajout') {
        $erreur = ajouterArticle($pdo, $idProduit, $qte);
    } elseif ($action == 'modifier') {
        $erreur = modifierQteArticle($pdo, $idProduit, $qte);
    } elseif ($action == 'suppression') {
        supprimerArticle($idProduit);
    }

    //
    if ($erreur == '') {
        header('Location: panier.php');
    } else {
        header('Location: panier.php?msgErreur=' . urlencode($erreur));
    }
    exit();
}

//Calcul du tout sans prix livraison
$sousTotal = montantGlobal();

$livraison = 0;
if (compterArticles() > 0) {
    $livraison = 5;   // frais de livraiso (à confirmer avec le MOA)
}

$totalTTC = $sousTotal + $livraison;

// Panier partie BD : synchronisation session -> base de données
if (isset($_SESSION['authentifie']) && $_SESSION['authentifie'] === true && !empty($_SESSION['idUser'])) {
    try {
        //Récupérer l'idCli à partir de l'idUser
        $stmtCli = $pdo->prepare('SELECT idCli FROM Client WHERE idUser = ?');
        $stmtCli->execute([$_SESSION['idUser']]);
        $idCli = $stmtCli->fetchColumn();

        if ($idCli !== false) {
            //Vérifie si le client possède déjà un panier en BDD
            $stmtPanier = $pdo->prepare('SELECT idPanier FROM Panier WHERE idCli = ?');
            $stmtPanier->execute([$idCli]);
            $idPanier = $stmtPanier->fetchColumn();

            //Si le client n'a pas de panier en BDD, on le crée
            if ($idPanier === false) {
                $stmtCreate = $pdo->prepare('INSERT INTO Panier (idCli) VALUES (?)');
                $stmtCreate->execute([$idCli]);
                $idPanier = $pdo->lastInsertId();
            }

            // Synchronise les articles de $_SESSION['panier'] vers la BDD
            // On vide d'abord les anciennes lignes du panier BDD pour refléter exactement la session
            $stmtClear = $pdo->prepare('DELETE FROM ComposePanier WHERE idPanier = ?');
            $stmtClear->execute([$idPanier]);

            // On insère chaque produit présent dans la session
            if (!empty($_SESSION['panier'])) {
                $stmtInsertLigne = $pdo->prepare('
                    INSERT INTO ComposePanier (idPanier, idProduit, qtePa) 
                    VALUES (?, ?, ?)
                ');

                foreach ($_SESSION['panier'] as $idProduit => $ligne) {
                    $stmtInsertLigne->execute([
                        $idPanier,
                        (int) $idProduit,
                        (int) $ligne['qte']
                    ]);
                }
            }
        }
    } catch (PDOException $e) {}
}

?>
<?php require_once("../include/head.php"); ?>
<?php require_once("../include/header.php"); ?>

<div class="container">
    <main role="main" class="commande">
        <h1 class="commande-titre">Mon panier</h1>

        <?php if (isset($_GET['msgErreur'])) { ?>
            <p class="auth-error"><strong><?= htmlspecialchars($_GET['msgErreur']) ?></strong></p>
        <?php } ?>

        <?php if (compterArticles() == 0) { ?>
            <p>Votre panier est vide.</p>
        <?php } else { ?>

            <div class="bloc">
                <h2 class="bloc-titre">Récapitulatif</h2>
                <div class="sous-blocs">
                    <div class="sous-bloc">
                        <table>
                            <tr>
                                <th>Produit</th>
                                <th>Prix</th>
                                <th>Quantité</th>
                                <th>Total</th>
                            </tr>
                            <?php foreach ($_SESSION['panier'] as $idProduit => $ligne) { ?>
                                <tr>
                                    <td><?= htmlspecialchars($ligne['nom']) ?></td>
                                    <td><?= $ligne['prix'] ?> €</td>
                                    <td>
                                        <form action="panier.php" method="POST">
                                            <input type="hidden" name="idProduit" value="<?= $idProduit ?>">
                                            <input type="number" name="qte" value="<?= $ligne['qte'] ?>" min="1">
                                            <button type="submit" name="action" value="modifier" class="btn-modifier">Modifier</button>
                                            <button type="submit" name="action" value="suppression" class="btn-supprimer">Supprimer</button>
                                        </form>
                                    </td>
                                    <td><?= $ligne['prix'] * $ligne['qte'] ?> €</td>
                                </tr>
                            <?php } ?>
                        </table>
                    </div>
                </div>
            </div>

            <div class="commande-totaux">
                <p>Sous-total : <?= $sousTotal ?> €</p>
                <p>Livraison : <?= $livraison ?> €</p>
                <p><strong>Total TTC : <?= $totalTTC ?> €</strong></p>
            </div>

        <?php } ?>
        
        <div class="commande-actions" style="justify-content: center;">
            <a href="javascript:history.back()" class="btn btn-primary">Retourner au catalogue</a>
        </div>
        <div class="commande-actions" style="justify-content: center;">
            <a href="Commande.php" class="btn btn-primary" name="validercommande">Valider la commande</a>
        </div>
    </main>

</div>

<?php require_once("../include/footer.php"); ?>