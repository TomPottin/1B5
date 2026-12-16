<?php
require_once("../include/auth.php");
require_once("../include/fonctions-panier.php");

// Récupération unique de l'adresse du client connecté
$adresse     = [];
$adresse_fac = [];
$idCli = null;
if (!empty($_SESSION['idUser'])) {
    $stmt = $pdo->prepare('
        SELECT c.idCli, a.* 
        FROM Client c
        LEFT JOIN Adresse a ON c.idAdresseLivraison = a.idAdresse
        WHERE c.idUser = ?
    ');
    $stmt->execute([$_SESSION['idUser']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $idCli = $row['idCli'];
        $adresse = $row;
    }

    $stmt = $pdo->prepare('
        SELECT a.* 
        FROM Client c
        LEFT JOIN Adresse a ON c.idAdresseFacturation = a.idAdresse
        WHERE c.idUser = ?
    ');
    $stmt->execute([$_SESSION['idUser']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $adresse_fac = $row;
    }
}

// Fonction helper propre (sans requête SQL répétée)
function ancien(string $champ, string $type ): string {
    if($type === 'livraison'){
        global $adresse;
        return htmlspecialchars((string)($adresse[$champ] ?? ''), ENT_QUOTES, 'UTF-8');
    }elseif($type === 'facturation'){
        global $adresse_fac;
        return htmlspecialchars((string)($adresse_fac[$champ] ?? ''), ENT_QUOTES, 'UTF-8');
    }
    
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

// Messages d'erreur renvoyés par TraitCommande.php
$erreur     = $_GET['msgErreur'] ?? '';
$erreur_fac = $_GET['msgErreur_fac'] ?? '';

require_once("../include/head.php");
require_once("../include/header.php");
?>

<div class="container">
    <main role="main">

        <!-- 1. Récapitulatif + totaux -->
        <div class="commande">
            <h1 class="commande-titre">Valider ma commande</h1>
            <div class="bloc">
                <h2 class="bloc-titre">Récapitulatif du panier</h2>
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
        </div>

        <!-- Adresse Livraison : même structure que la page d'inscription -->
        <div class="inscription">
            <form action="../actions/TraitCommande.php" method="POST" id="form-adresse-livraison">
                <div class="bloc">
                    <h2 class="bloc-titre">Adresse de livraison</h2>
                    <?php if ($erreur !== ''): ?>
                        <div class="auth-error" role="alert">
                            <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>
                    <div class="sous-blocs">
                        <div class="sous-bloc">
                            <h2 class="sous-bloc-titre">Adresse de livraison</h2>
                            <div class="form-group">
                                <label for="pays">Pays</label>
                                <select name="pays" id="pays">
                                    <?php
                                        ob_start();
                                        require '../include/pays.php';
                                        $optionsPays = ob_get_clean();

                                        $paysClient = ancien('pays','livraison'); // Fonctionne avec "FR" OU "France"
                                        if ($paysClient !== '') {
                                            $optionsPays = preg_replace(
                                                '/<option value="(' . preg_quote($paysClient, '/') . ')"([^>]*)>|<option value="([^"]+)"([^>]*)>(' . preg_quote($paysClient, '/') . ')<\/option>/i',
                                                '<option value="$1$3"$2$4 selected>$5',
                                                $optionsPays
                                            );
                                        }
                                        echo $optionsPays;
                                    ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="ville">Ville</label>
                                <input type="text" id="ville" name="ville"
                                       value="<?= ancien('ville','livraison') ?>"
                                       placeholder="Votre ville"
                                       autocomplete="address-level2">
                            </div>
                            <div class="form-group">
                                <label for="cp">Code Postal</label>
                                <input type="text" id="cp" name="cp"
                                       value="<?= ancien( 'codePostal', 'livraison') ?>"
                                       placeholder="Votre code postal"
                                       autocomplete="postal-code">
                            </div>
                        </div>
                        <div class="sous-bloc">
                            <div class="form-group">
                                <label for="rue">Rue</label>
                                <input type="text" id="rue" name="rue"
                                       value="<?= ancien( 'rue', 'livraison') ?>"
                                       placeholder="Votre rue"
                                       autocomplete="address-line1">
                            </div>
                            <div class="form-group">
                                <label for="numero">Numéro</label>
                                <input type="text" id="numero" name="numero"
                                       value="<?= ancien( 'numero', 'livraison') ?>"
                                       placeholder="Numéro de l'habitation">
                            </div>
                            <div class="form-group">
                                <label for="complement">Complément d'adresse</label>
                                <input type="text" id="complement" name="complement"
                                       value="<?= ancien( 'cplt', 'livraison') ?>"
                                       placeholder="Ex : Bâtiment B, 2ème étage"
                                       autocomplete="address-line2">
                            </div>
                        </div>
                    </div>
                    <div class="inscription-actions" style="padding: 20px; justify-content: center;">
                        <button type="submit" class="btn btn-primary" name="action" value="livraison">Modifier l'adresse</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Adresse facturation : même structure que la page d'inscription -->
        <div class="inscription">
            <form action="../actions/TraitCommande.php" method="POST" id="form-adresse-facturation">
                <div class="bloc">
                    <h2 class="bloc-titre">Adresse de facturation</h2>
                    <?php if ($erreur_fac !== ''): ?>
                        <div class="auth-error" role="alert">
                            <?= htmlspecialchars($erreur_fac, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>
                    <div class="sous-blocs">
                        <div class="sous-bloc">
                            <h2 class="sous-bloc-titre">Adresse de facturation</h2>
                            <div class="form-group">
                                <label for="pays_fac">Pays</label>
                                <select name="pays_fac" id="pays_fac">
                                    <?php
                                        ob_start();
                                        require '../include/pays.php';
                                        $optionsPays = ob_get_clean();

                                        $paysClient = ancien('pays', 'facturation'); // Fonctionne avec "FR" OU "France"
                                        if ($paysClient !== '') {
                                            $optionsPays = preg_replace(
                                                '/<option value="(' . preg_quote($paysClient, '/') . ')"([^>]*)>|<option value="([^"]+)"([^>]*)>(' . preg_quote($paysClient, '/') . ')<\/option>/i',
                                                '<option value="$1$3"$2$4 selected>$5',
                                                $optionsPays
                                            );
                                        }
                                        echo $optionsPays;
                                    ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="ville_fac">Ville</label>
                                <input type="text" id="ville_fac" name="ville_fac"
                                       value="<?= ancien('ville', 'facturation') ?>"
                                       placeholder="Votre ville"
                                       autocomplete="address-level2">
                            </div>
                            <div class="form-group">
                                <label for="cp_fac">Code Postal</label>
                                <input type="text" id="cp_fac" name="cp_fac"
                                       value="<?= ancien( 'codePostal', 'facturation') ?>"
                                       placeholder="Votre code postal"
                                       autocomplete="postal-code">
                            </div>
                        </div>
                        <div class="sous-bloc">
                            <div class="form-group">
                                <label for="rue_fac">Rue</label>
                                <input type="text" id="rue_fac" name="rue_fac"
                                       value="<?= ancien( 'rue', 'facturation') ?>"
                                       placeholder="Votre rue"
                                       autocomplete="address-line1">
                            </div>
                            <div class="form-group">
                                <label for="numero_fac">Numéro</label>
                                <input type="text" id="numero_fac" name="numero_fac"
                                       value="<?= ancien( 'numero', 'facturation') ?>"
                                       placeholder="Numéro de l'habitation">
                            </div>
                            <div class="form-group">
                                <label for="complement_fac">Complément d'adresse</label>
                                <input type="text" id="complement_fac" name="complement_fac"
                                       value="<?= ancien( 'cplt', 'facturation') ?>"
                                       placeholder="Ex : Bâtiment B, 2ème étage"
                                       autocomplete="address-line2">
                            </div>
                        </div>
                    </div>
                    <div class="inscription-actions" style="padding: 20px; justify-content: center;">
                        <button type="submit" class="btn btn-primary" name="action" value="facturation">Modifier l'adresse</button>
                    </div>
                </div>
            </form>
        </div>
        <div class="commande">
            <div class="commande-totaux">
                <p>Sous-total : <?= $sousTotal ?> €</p>
                <p>Livraison : <?= $livraison ?> €</p>
                <p><strong>Total TTC : <?= $totalTTC ?> €</strong></p>
            </div>
        </div>

        <!-- 3. Boutons -->
        <div class="commande">
            <div class="commande-actions" style="justify-content: space-between;">
                <a href="panier.php" class="btn-retour">Retour au panier</a>
                <form action="../actions/TraitCommande.php" method="POST" style="margin: 0;">
                    <button type="submit" name="action" value="valider_commande" class="btn btn-primary">
                        Valider la commande
                    </button>
                </form>
            </div>
        </div>

    </main>
</div>

<?php require_once("../include/footer.php"); ?>