<?php
session_start();
require_once("../config/Connect.inc.php");
require_once("../include/fonctions-panier.php");
require_once("../include/auth.php");
require_once("../include/head.php");
require_once("../include/header.php"); ?>

<div class="container">
    <main role="main" class="commande">
        <h1 class="commande-titre">Valider ma commande</h1>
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
    </main>
</div>

<?php require_once("../include/footer.php"); ?>