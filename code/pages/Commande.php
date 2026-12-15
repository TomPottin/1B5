<?php
require_once("../config/Connect.inc.php");
require_once("../include/fonctions-panier.php");
require_once("../include/auth.php");

// Récupération unique de l'adresse du client connecté
$adresse = [];
if (isset($_SESSION['idUser'])) {
    //Récupération idAdresseLivraison
    $Radresse = $pdo->prepare('SELECT idAdresseLivraison FROM Client WHERE idUser = ?');
    $Radresse->execute([$_SESSION['idUser']]);
    $idAdresse = $Radresse->fetch(PDO::FETCH_ASSOC) ?: [];
    //Récupération des infos de l'adresse
    $Radresse = $pdo->prepare('SELECT * FROM Adresse WHERE idAdresseLivraison = ?');
    $Radresse->execute([$idAdresse["idAdresseLivraison"]]);
    $adresse = $Radresse->fetch(PDO::FETCH_ASSOC) ?: [];
}

// Fonction helper propre (sans requête SQL répétée)
function ancien(string $champ): string {
    global $adresse;
    return htmlspecialchars((string)($adresse[$champ] ?? ''), ENT_QUOTES, 'UTF-8');
}

// Panier vide : retour au panier (avant tout affichage HTML)
if (count($_SESSION['panier'] ?? []) === 0) {
    header('Location: panier.php');
    exit();
}

// Calcul des totaux
$sousTotal = montantGlobal();

$livraison = 0;
if (compterArticles() > 0) {
    $livraison = 5;   // frais de livraison (à confirmer avec le MOA)
}

$totalTTC = $sousTotal + $livraison;


require_once("../include/head.php");
require_once("../include/header.php");
?>

<div class="container">
    <main role="main">

        <!-- 1. Récapitulatif + totaux -->
        <div class="commande">
            <h1 class="commande-titre">Valider ma commande</h1>
            <div class="bloc">
                <h2 class="bloc-titre">Récapitulatif</h2>
                <div class="sous-blocs">
                    <div class="sous-bloc">
                        <table>
                            <tr>
                                <th>Produit</th>
                                <th>Prix Unitaire</th>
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
        </div>

        <!-- 2. Adresse : même structure que la page d'inscription -->
        <div class="inscription">
            <form action="#" method="POST" id="form-adresse">
                <div class="bloc">
                    <div class="sous-blocs">
                        <div class="sous-bloc">
                            <h2 class="sous-bloc-titre">Adresse de livraison</h2>
                            <div class="form-group">
                                <label for="pays">Pays</label>
                                <select name="pays" id="pays">
                                    <?php require_once '../include/pays.php'; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="ville">Ville</label>
                                <input type="text" id="ville" name="ville"
                                       value="<?= ancien('ville') ?>"
                                       placeholder="Votre ville"
                                       autocomplete="address-level2">
                            </div>
                            <div class="form-group">
                                <label for="cp">Code Postal</label>
                                <input type="text" id="cp" name="cp"
                                       value="<?= ancien( 'codePostal') ?>"
                                       placeholder="Votre code postal"
                                       autocomplete="postal-code">
                            </div>
                        </div>
                        <div class="sous-bloc">
                            <div class="form-group">
                                <label for="rue">Rue</label>
                                <input type="text" id="rue" name="rue"
                                       value="<?= ancien( 'rue') ?>"
                                       placeholder="Votre rue"
                                       autocomplete="address-line1">
                            </div>
                            <div class="form-group">
                                <label for="numero">Numéro</label>
                                <input type="text" id="numero" name="numero"
                                       value="<?= ancien( 'numero') ?>"
                                       placeholder="Numéro de l'habitation">
                            </div>
                            <div class="form-group">
                                <label for="complement">Complément d'adresse</label>
                                <input type="text" id="complement" name="complement"
                                       value="<?= ancien( 'cplt') ?>"
                                       placeholder="Ex : Bâtiment B, 2ème étage"
                                       autocomplete="address-line2">
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- 3. Boutons -->
        <div class="commande">
            <div class="commande-actions" style="justify-content: space-between;">
                <a href="panier.php" class="btn-retour">Retour au panier</a>
                <button type="submit" form="form-adresse" class="btn-retour">Paiement</button>
            </div>
        </div>

    </main>
</div>

<?php require_once("../include/footer.php"); ?>