<?php
//  données en dur filtres qui fonctionne pas  
$produits = [
    ['nom' => 'Baguette Sureau',      'prix' => '420 €',   'rupture' => false],
    ['nom' => 'Baguette Saule',       'prix' => '310 €',   'rupture' => false],
    ['nom' => 'Baguette Chêne blanc', 'prix' => '1 250 €', 'rupture' => true],
    ['nom' => 'Baguette Vigne',       'prix' => '280 €',   'rupture' => false],
    ['nom' => 'Baguette Houx',        'prix' => '650 €',   'rupture' => false],
    ['nom' => 'Baguette Noyer',       'prix' => '980 €',   'rupture' => false],
];
?>

<!-- gestion form -->
<?php
if ($_POST) {
}
?>

<!-- head et header -->
<?php
require_once('../config/Connect.inc.php');
require_once("../include/head.php");
require_once("../include/header.php");
?>

<!-- recup données souhaitées -->
<?php
// Requete des produits (partie 1)
$sqlProduits = "
    SELECT
        p.idProd AS id,
        p.nomP   AS nom,
        p.prix,
        p.stock,
        p.tag,
        r.taux   AS tauxReduction,
        ROUND(AVG(a.note), 1)           AS noteMoyenne,
        COUNT(DISTINCT a.idAvis)        AS nombreAvis,
        (SELECT pp.photo
         FROM PhotosProduit pp
         WHERE pp.idProduit = p.idProd
         ORDER BY pp.idPhoto ASC
         LIMIT 1) AS photoBinaire
    FROM Produit p
    LEFT JOIN Reduction r
           ON r.idProduit = p.idProd
          AND CURDATE() BETWEEN r.dateDebut AND r.dateFin
    LEFT JOIN Avis a
           ON a.idProduit = p.idProd";

$sqlWhereCondition = "";
$sqlOrder = "";

if ($_GET['nomCat']) {
    $sqlWhereCondition = ", Categorie c WHERE c.idCat = p.idCat AND idParent IN";
    switch ($_GET['nomCat']) {
        case "Baguettes":
            $sqlWhereCondition .= "(3, 6) ";
            break;
        case "Balais":
            $sqlWhereCondition .= "(9, 12) ";
            break;
        case "Potions":
            $sqlWhereCondition .= "(2, 36, 37) ";
            break;
        case "Livres":
            $sqlWhereCondition .= "(15) ";
            break;
        default:
            break;
    }
} else if ($_GET['tag']) {
    $sqlWhereCondition = " WHERE tag=";
    switch ($_GET['tag']) {
        case "Nouveautes":
            $sqlWhereCondition .= "\"nouveautes\" ";
            break;
        case "Soldes":
            $sqlWhereCondition .= "\"soldes\" ";
            break;
        default:
            $sqlWhereCondition .= "\"base\" ";
            break;
    }
}

if ($_GET['ordrePrix']) {

    if ($_GET['ordrePrix'] == 'ASC') {
        $sqlOrder = " ORDER BY p.prix ASC";
    } else if ($_GET['ordrePrix'] == 'DESC') {
        $sqlOrder = " ORDER BY p.prix DESC";
    }

    /**NB : Utiliser la technique 
     * $sqlOrder = " ORDER BY p.prix " . $_GET['ordrePrix']; 
     * aurait exposé la BD à un risque d'injection XSS
     */
}

// Requête des produits (partie 2)
$sqlProduits .= $sqlWhereCondition;
$sqlProduits .= " GROUP BY p.idProd, p.nomP, p.prix, p.stock, p.tag, r.taux";
$sqlProduits .= $sqlOrder;

$requeteProduits = $pdo->query($sqlProduits);
$lignesProduits = $requeteProduits->fetchAll(PDO::FETCH_ASSOC);

// emprunt de code à anthony
/* Mise en forme des produits pour les 4 onglets */
$listeProduits = [];
foreach ($lignesProduits as $produitBrut) {
    $idProduit   = (int)$produitBrut['id'];
    $estUnLot    = !empty($produitBrut['idLot']);
    $estEnSolde  = ($produitBrut['tag'] === 'soldes' || !empty($produitBrut['tauxReduction']));

    $categoriesOnglets = [];
    if ($produitBrut['tag'] === 'selection') $categoriesOnglets[] = 'meilleures-ventes';
    if ($produitBrut['tag'] === 'nouveautes') $categoriesOnglets[] = 'nouveautes';
    if ($estEnSolde)                         $categoriesOnglets[] = 'soldes';
    if ($estUnLot)                           $categoriesOnglets[] = 'lots';

    if (empty($categoriesOnglets)) continue;

    if ($estEnSolde) {
        $typeBadge = 'solde';
    } elseif ($estUnLot) {
        $typeBadge = 'lot';
    } elseif ($produitBrut['tag'] === 'nouveautes') {
        $typeBadge = 'nouveaute';
    } else {
        $typeBadge = 'selection';
    }

    $tauxPromotion     = !empty($produitBrut['tauxReduction']) ? (float)$produitBrut['tauxReduction'] : ($estEnSolde ? 0.20 : 0);
    $pourcentageRemise = $tauxPromotion > 0 ? (int)round($tauxPromotion * 100) : null;

    $listeProduits[] = [
        'id'         => $idProduit,
        'nom'        => $produitBrut['nom'],
        'prix'       => (float)$produitBrut['prix'],
        'stock'   => (int)$produitBrut['stock'],
        'rupture' => (int)$produitBrut['stock'] <= 0,
        'note'       => $produitBrut['noteMoyenne'] !== null ? (float)$produitBrut['noteMoyenne'] : null,
        'nombreAvis' => (int)$produitBrut['nombreAvis'],
        'image'      => !empty($produitBrut['photoBinaire']) ? 'data:image/png;base64,' . base64_encode($produitBrut['photoBinaire']) : null,
        'typeBadge'  => $typeBadge,
        'onglets'    => $categoriesOnglets,
        'remise'     => $pourcentageRemise,
        'contenuLot' => $contenusDesLots[$idProduit] ?? [],
    ];
}

// une fonction en php ? anthony est un scientifique fou
$formaterPrix = fn($montant) => number_format((float)$montant, 2, ',', ' ') . ' €';

?>

<main class="container">
    <?php include_once __DIR__ . '/../include/ariane.php';
    afficherFilAriane([
        'Accueil'   => '../index.php',
        $_GET['nomCat'] . $_GET['tag'] => '',
    ]);
    ?>

    <h1><?= $_GET['nomCat'] . $_GET['tag'] ?></h1>

    <div class="catalogue">



        <!-- Filtres (maquette) -->
        <form class="filtres" method="POST" action="Catalogue.php">

            <h2>Trier par prix</h2>

            <?php $urlPrix = "Catalogue.php?nomCat=" . $_GET['nomCat'] . "&tag=" . $_GET['tag'] . "&ordrePrix=" ?>

            <div class="colonnes">
                <a href="<?= $urlPrix . "DESC" ?>" class="btn-filtrer">Décroissant</a>
                <a href="<?= $urlPrix . "ASC" ?>" class="btn-filtrer">Croissant</a>
            </div>

            <!-- TODO : faire ça en css please -->
            <div class="colonnes"><h2></h2></div>
            <div class="colonnes"><h2></h2></div>


            <h2>Filtres (EN COURS DE DÉVELOPPEMENT)</h2>

            <div class="colonnes">
                <div class="colonne">
                    <fieldset>
                        <legend>Prix</legend>
                        <input type="range" min="200" max="1600" value="200" aria-label="Prix">
                        <output class="intervalle">200 € — 1 600 €</output>
                    </fieldset>

                    <fieldset>
                        <legend>Marque</legend>
                        <label><input type="checkbox"> Oli-Vendeur Héritage</label>
                        <label><input type="checkbox"> Oli-Vendeur Prestige</label>
                        <label><input type="checkbox"> Oli-Vendeur Apprenti</label>
                    </fieldset>

                    <fieldset>
                        <legend>Regroupement</legend>
                        <label><input type="checkbox"> Nouveautés</label>
                        <label><input type="checkbox"> Meilleures ventes</label>
                        <label><input type="checkbox"> Soldes</label>
                    </fieldset>

                    <fieldset>
                        <legend>Disponibilité</legend>
                        <label><input type="checkbox"> En stock</label>
                        <label><input type="checkbox"> En rupture de stock</label>
                    </fieldset>
                </div>

                <div class="colonne">
                    <fieldset>
                        <legend>Bois</legend>
                        <label><input type="checkbox"> Sureau</label>
                        <label><input type="checkbox"> Saule</label>
                        <label><input type="checkbox"> Chêne blanc</label>
                    </fieldset>

                    <fieldset>
                        <legend>Cœur</legend>
                        <label><input type="checkbox"> Cœur de dragon</label>
                        <label><input type="checkbox"> Crin de licorne</label>
                        <label><input type="checkbox"> Plume de phénix</label>
                    </fieldset>

                    <fieldset>
                        <legend>Longueur</legend>
                        <input type="range" min="20" max="40" value="20" aria-label="Longueur">
                        <output class="intervalle">20 cm — 40 cm</output>
                    </fieldset>

                    <fieldset>
                        <legend>Souplesse</legend>
                        <label><input type="checkbox"> Rigide</label>
                        <label><input type="checkbox"> Relativement rigide</label>
                        <label><input type="checkbox"> Souple</label>
                        <label><input type="checkbox"> Élastique</label>
                    </fieldset>
                </div>
            </div>

            <button type="button" class="btn-filtrer">Filtrer</button>
        </form>

        <!-- Produits -->
        <section class="produits">

            <?php foreach ($listeProduits as $p):
                $rupture = $p['rupture'] ?? false;
                $estEnPromo = !empty($p['remise']);
                $ancienPrix = $estEnPromo ? $p['prix'] / (1 - $p['remise'] / 100) : null;
                $noteEtoiles = $p['note'] !== null ? max(0, min(5, (int)round($p['note']))) : 0;
            ?>

                <article class="carte<?= $rupture ? ' rupture' : '' ?>">

                    <!-- Photo du produit -->
                    <a class="photo" href="Produit.php?id=<?= $p['id'] ?>">
                        <?php if ($p['image']): ?>
                            <img src="<?= $p['image'] ?>" alt="<?= htmlspecialchars($p['nom']) ?>" loading="lazy">
                        <?php else: ?>
                            Photo
                        <?php endif; ?>
                    </a>

                    <!-- Nom du produit -->
                    <h3>
                        <a href="Produit.php?id=<?= $p['id'] ?>">
                            <?= htmlspecialchars($p['nom']) ?>
                        </a>
                    </h3>

                    <!-- Note et avis -->
                    <p class="note">
                        <?php if ($p['note'] !== null): ?>
                            <span class="etoiles">
                                <?= str_repeat('★', $noteEtoiles) . str_repeat('☆', 5 - $noteEtoiles) ?>
                            </span>
                        <?php else: ?>
                            <span>Pas encore noté</span>
                        <?php endif; ?>

                        <a href="Produit.php?id=<?= $p['id'] ?>#avis">
                            (<?= $p['nombreAvis'] ?> avis)
                        </a>
                    </p>

                    <!-- Prix et éventuelle réduction -->
                    <p class="prix">
                        <?= $formaterPrix($p['prix']) ?>

                        <?php if ($estEnPromo): ?>
                            <s><?= $formaterPrix($ancienPrix) ?></s>
                        <?php endif; ?>
                    </p>

                    <!-- Ajout au panier -->
                    <form action="panier.php" method="POST">
                        <input type="hidden" name="action" value="ajout">
                        <input type="hidden" name="idProduit" value="<?= $p['id'] ?>">
                        <input type="hidden" name="qte" value="1">

                        <button type="submit" class="btn-panier" <?= $rupture ? 'disabled' : '' ?>>
                            <?= $rupture ? 'Rupture de stock' : 'Ajouter au panier' ?>
                        </button>
                    </form>

                </article>
            <?php endforeach; ?>

        </section>
    </div>
</main>

<?php require_once("../include/footer.php"); ?>