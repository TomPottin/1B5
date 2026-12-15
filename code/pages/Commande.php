<?php
require_once("../config/Connect.inc.php");
require_once("../include/fonctions-panier.php");
require_once("../include/auth.php");

// Récupération unique de l'adresse du client connecté
$adresse = [];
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
$erreur = $_GET['msgErreur'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $erreur = '';
    /* Adresse */
    $pays       = trim($_POST['pays'] ?? '');
    $ville      = trim($_POST['ville'] ?? '');
    $cp         = trim($_POST['cp'] ?? '');
    $rue        = trim($_POST['rue'] ?? '');
    $numero     = trim($_POST['numero'] ?? '');
    $complement = trim($_POST['complement'] ?? '');

    $R_nom      = "#(?=.{1,200}$)\p{L}+(?:[ '’-]\p{L}+)*$#uD"; // BD peut-être a modifier le u correspond UTF-8 pour é à ç par exemple

    $R_cp       = "#^[0-9]{5}$#";
    $R_numero   = "#^[0-9]{1,}$#";

    /*Vérifie qu'il ne manque rien pour l'adresse*/
    $champsAdresse = [$pays, $ville, $cp, $rue, $numero];
    $nbRemplis = count(array_filter($champsAdresse, fn($v) => $v !== ''));

    if(!preg_match($R_nom,$ville) && $ville!==''){
        $erreur = "Nom de ville invalide vérifier l'orthographe";
    }elseif(!preg_match($R_nom,$rue) && $rue!==''){
        $erreur = "Nom de rue invalide vérifier l'orthographe";
    }elseif(!preg_match($R_cp,$cp) && $cp!==''){
        $erreur = "Code postal invalide doit uniquement contenir 5 chiffres";
    }
    elseif(!preg_match($R_numero,$numero) && $numero!==''){
        $erreur = "Numéro de rue invalide doit uniquement contenir 4 chiffres";
    }elseif ($nbRemplis > 0 && $nbRemplis < count($champsAdresse)) {
        $erreur = "Pour enregistrer une adresse, vous devez remplir tous les champs (le complément est facultatif).";
    }
    
    if($erreur !== ""){
        header('Location: Commande.php?msgErreur=' . urlencode($erreur));
        exit();
    }else {
        try {
            $requete = $pdo->prepare("CALL modif_adresse(?, ?, ?, ?, ?, ?, ?, ?, @retour)");
            $requete->execute([
                $idCli,
                'livraison',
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
                header('Location: Commande.php?msgErreur=' . urlencode("Erreur procédure (code : $retour)"));
                exit();
            }

            // Si clic sur "Modifier l'adresse" -> rechargement pour afficher l'adresse mise à jour
            header('Location: Commande.php');
            exit();
        } catch (PDOException $e) {
            header('Location: Commande.php?msgErreur=' . urlencode("Erreur SQL : " . $e->getMessage()));
            exit();
        }
    }
}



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

        <!-- 2. Adresse : même structure que la page d'inscription -->
        <div class="inscription">
            <form action="#" method="POST" id="form-adresse">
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
                                        require_once '../include/pays.php';
                                        $optionsPays = ob_get_clean();

                                        $paysClient = ancien('pays'); // Fonctionne avec "FR" OU "France"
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
                    <div class="inscription-actions" style="padding: 20px; justify-content: center;">
                        <button type="submit" class="btn btn-primary" name="envoie">Modifier l'adresse</button>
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
                <button type="submit" form="form-adresse" class="btn-retour">Paiement</button>
            </div>
        </div>

    </main>
</div>

<?php require_once("../include/footer.php"); ?>