<?php
require_once('config/Connect.inc.php');
require_once("include/head.php");
?>
<link rel="stylesheet" href="assets/css/accueil.css">
<?php require_once("include/header.php"); ?>

<?php
$imageHero = 'assets/images/hero.jpeg';

/* Récupération des vrais noms de catégories depuis la base de données */
$requeteCategories = $pdo->query("SELECT idCat, nomCat FROM Categorie WHERE idCat IN (3, 9, 36, 15, 31)");
$nomsCategories = $requeteCategories->fetchAll(PDO::FETCH_KEY_PAIR);

/* Les 4 univers liés aux vrais idCat de la table Categorie */
$listeUnivers = [
    [
        'idCategorie' => 3,
        'titre'       => $nomsCategories[3] ?? 'Baguettes',
        'description' => 'Bois rares et cœurs magiques : la baguette qui vous choisit.',
        'image'       => 'assets/images/baguette_icone.jpeg',
        'estVedette'  => true
    ],
    [
        'idCategorie' => 9,
        'titre'       => $nomsCategories[9] ?? 'Balais',
        'description' => 'Des balais volants, de l\'apprentissage à la course.',
        'image'       => 'assets/images/balai_icone.jpeg',
        'estVedette'  => false
    ],
    [
        'idCategorie' => 36,
        'titre'       => $nomsCategories[36] ?? 'Potions',
        'description' => 'Élixirs et philtres préparés par nos apothicaires.',
        'image'       => 'assets/images/potion_icone.jpeg',
        'estVedette'  => false
    ],
    [
        'idCategorie' => 15,
        'titre'       => $nomsCategories[15] ?? 'Livres de sort',
        'description' => 'Manuels et grimoires pour apprendre l\'art des sorts.',
        'image'       => 'assets/images/parchemin_icone.jpeg',
        'estVedette'  => false
    ],
    [
        'idCategorie' => 31,
        'titre'       => $nomsCategories[31] ?? 'Parchemins de sort',
        'description' => 'Des parchemins pour maîtriser les sortilèges.',
        'image'       => 'assets/images/parchemin_icone.jpeg',
        'estVedette'  => false
    ],
];

/* Requete des produitsSélection, Nouveautés, Soldes, Lots */
$sqlProduits = "
    SELECT
        p.idProd AS id,
        p.nomP   AS nom,
        p.prix,
        p.tag,
        r.taux   AS tauxReduction,
        l.idLot,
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
    LEFT JOIN Lot l
           ON l.idLot = p.idProd
    LEFT JOIN Avis a
           ON a.idProduit = p.idProd
    WHERE p.tag IN ('selection', 'nouveautes', 'soldes')
       OR l.idLot IS NOT NULL
    GROUP BY p.idProd, p.nomP, p.prix, p.tag, r.taux, l.idLot
    ORDER BY p.idProd ASC
";

$requeteProduits = $pdo->query($sqlProduits);
$lignesProduits = $requeteProduits->fetchAll(PDO::FETCH_ASSOC);

/* Composition des lots (table ComposerLot + Produit) */
$requeteLots = $pdo->query("
    SELECT cl.idLot, cl.qte, pr.nomP
    FROM ComposerLot cl
    JOIN Produit pr ON pr.idProd = cl.idProduit
    ORDER BY cl.idLot ASC
");
$contenusDesLots = [];
foreach ($requeteLots->fetchAll(PDO::FETCH_ASSOC) as $articleLot) {
    $quantiteTexte = ((int)$articleLot['qte'] > 1) ? ((int)$articleLot['qte'] . '× ') : '';
    $contenusDesLots[(int)$articleLot['idLot']][] = $quantiteTexte . $articleLot['nomP'];
}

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
        'note'       => $produitBrut['noteMoyenne'] !== null ? (float)$produitBrut['noteMoyenne'] : null,
        'nombreAvis' => (int)$produitBrut['nombreAvis'],
        'image'      => !empty($produitBrut['photoBinaire']) ? 'data:image/png;base64,' . base64_encode($produitBrut['photoBinaire']) : null,
        'typeBadge'  => $typeBadge,
        'onglets'    => $categoriesOnglets,
        'remise'     => $pourcentageRemise,
        'contenuLot' => $contenusDesLots[$idProduit] ?? [],
    ];
}

$ongletsDisponibles = [
    'meilleures-ventes' => 'Meilleures ventes',
    'nouveautes'        => 'Nouveautés',
    'soldes'            => 'Soldes',
    'lots'              => 'Lots'
];

$libellesBadges = [
    'selection' => 'Sélection',
    'nouveaute' => 'Nouveauté',
    'lot'       => 'Lot'
];

$formaterPrix = fn($montant) => number_format((float)$montant, 2, ',', ' ') . ' €';
?>

<main role="main" class="page-accueil">

    <!-- Le hero  -->
    <section class="banniere-hero" id="hero">
        <div class="banniere-hero-halo" aria-hidden="true"></div>

        <div class="banniere-hero-contenu">
            <div class="banniere-hero-texte">
                <p class="banniere-hero-surtitre">Maison fondée en 382 av. J.-C.</p>
                <h1>La baguette <em>qui vous choisit</em>, livrée chez vous.</h1>
                <p class="banniere-hero-description">Plus de deux mille ans de savoir-faire artisanal, désormais disponibles partout dans le monde sorcier.</p>
                <div class="banniere-hero-actions">
                    <a href="pages/Catalogue.php?categorie=3" class="bouton-principal">Trouver ma baguette</a>
                    <a href="pages/Catalogue.php" class="lien-secondaire">Voir tout le catalogue</a>
                </div>
                <ul class="banniere-hero-chiffres">
                    <li><strong>2 000+</strong><span>ans de savoir-faire</span></li>
                    <li><strong>100 %</strong><span>artisanal</span></li>
                    <li><strong>Hibou</strong><span>livraison dans le monde sorcier</span></li>
                </ul>
            </div>

            <figure class="banniere-hero-visuel">
                <img src="<?= htmlspecialchars($imageHero) ?>" alt="Baguettes artisanales en vitrine">
                <figcaption>Baguettes artisanales en vitrine</figcaption>
            </figure>
        </div>

        <a href="#univers" class="indicateur-defilement" aria-label="Faire défiler vers le bas">
            <span>Défiler</span>
            <i></i>
        </a>
    </section>

    <!--les univers -->
    <section class="section-univers" id="univers" aria-labelledby="titre-univers">
        <div class="conteneur-page">
            <header class="entete-section">
                <p class="surtitre-section">Cinq univers, une seule boutique</p>
                <h2 id="titre-univers">Nos <em>univers</em></h2>
                <span class="separateur-dore"></span>
            </header>

            <ul class="grille-univers">
                <?php foreach ($listeUnivers as $index => $univers): ?>
                    <li class="element-univers<?= $univers['estVedette'] ? ' element-univers--vedette' : '' ?>">
                        <a class="carte-univers" href="pages/Catalogue.php?categorie=<?= (int)$univers['idCategorie'] ?>">
                            <span class="carte-univers-visuel">
                                <?= $univers['estVedette'] ? '<span class="etiquette-vedette">Notre vedette</span>' : '' ?>
                                <img src="<?= htmlspecialchars($univers['image']) ?>" alt="<?= htmlspecialchars($univers['titre']) ?>" loading="lazy">
                            </span>
                            <span class="carte-univers-corps">
                                <span class="carte-univers-numero"><?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?></span>
                                <h3><?= htmlspecialchars($univers['titre']) ?></h3>
                                <p><?= htmlspecialchars($univers['description']) ?></p>
                                <span class="carte-univers-lien">Découvrir <b aria-hidden="true">→</b></span>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p class="pied-section-univers">
                <a href="pages/Catalogue.php" class="lien-secondaire">Tout le catalogue ↗</a>
            </p>
        </div>
    </section>

    <!-- Sléctions de produit -->
    <section class="section-selection" id="selection">
        <div class="conteneur-page">
            <header class="entete-section">
                <p class="surtitre-section">Notre sélection</p>
                <h2>Meilleures ventes, nouveautés <em>&amp; soldes</em></h2>
                <span class="separateur-dore"></span>
            </header>

            <input type="radio" name="onglet-produit" id="onglet-meilleures-ventes" class="lecteur-ecran-seul" checked>
            <input type="radio" name="onglet-produit" id="onglet-nouveautes"        class="lecteur-ecran-seul">
            <input type="radio" name="onglet-produit" id="onglet-soldes"            class="lecteur-ecran-seul">
            <input type="radio" name="onglet-produit" id="onglet-lots"              class="lecteur-ecran-seul">

            <div class="barre-onglets" role="tablist" aria-label="Regroupements de produits">
                <?php foreach ($ongletsDisponibles as $cleOnglet => $libelleOnglet): ?>
                    <label for="onglet-<?= $cleOnglet ?>" class="bouton-onglet" data-tab="<?= $cleOnglet ?>"><?= $libelleOnglet ?></label>
                <?php endforeach; ?>
            </div>

            <ul class="grille-produits">
                <?php foreach ($listeProduits as $produit):
                    $estEnPromo    = !empty($produit['remise']);
                    $ancienPrix    = $estEnPromo ? ($produit['prix'] / (1 - $produit['remise'] / 100)) : null;
                    $texteBadge    = $produit['typeBadge'] === 'solde' ? '-' . $produit['remise'] . ' %' : $libellesBadges[$produit['typeBadge']];
                    $noteEtoiles   = $produit['note'] !== null ? max(1, min(5, (int)round($produit['note']))) : 0;
                    $classesGroupe = implode(' ', array_map(fn($groupe) => 'groupe-' . $groupe, $produit['onglets'])); ?>
                    <li class="element-produit <?= $classesGroupe ?>">
                        <article class="carte-produit">
                            <a class="carte-produit-lien" href="pages/Produit.php?id=<?= $produit['id'] ?>">
                                <div class="carte-produit-visuel">
                                    <?= $produit['image']
                                        ? '<img src="' . $produit['image'] . '" alt="' . htmlspecialchars($produit['nom']) . '" loading="lazy">'
                                        : '<span class="carte-produit-image-vide">Image</span>' ?>
                                </div>
                                <span class="badge-produit badge-produit--<?= $produit['typeBadge'] ?>"><?= htmlspecialchars($texteBadge) ?></span>
                                <h3><?= htmlspecialchars($produit['nom']) ?></h3>
                            </a>
                            <p class="evaluation-produit">
                                <?php if ($produit['note'] !== null): ?>
                                    <span class="etoiles" aria-label="Note <?= number_format($produit['note'], 1, ',', '') ?> sur 5"><?= str_repeat('★', $noteEtoiles) . str_repeat('☆', 5 - $noteEtoiles) ?></span>
                                    <span><?= number_format($produit['note'], 1, ',', '') ?>/5</span>
                                <?php else: ?>
                                    <span>Pas encore noté</span>
                                <?php endif; ?>
                                <span class="nombre-avis">(<?= $produit['nombreAvis'] ?> avis)</span>
                            </p>
                            <?= !empty($produit['contenuLot']) ? '<p class="composition-lot"><b>Lot de ' . count($produit['contenuLot']) . ' produits</b> · ' . htmlspecialchars(implode(' · ', $produit['contenuLot'])) . '</p>' : '' ?>
                            <p class="prix-produit"><?= $formaterPrix($produit['prix']) ?><?= $estEnPromo ? ' <s>' . $formaterPrix($ancienPrix) . '</s>' : '' ?></p>
                            <form class="formulaire-ajout-panier" action="/pages/panier.php" method="post">
                                <input type="hidden" name="produit" value="<?= $produit['id'] ?>">
                                <button type="submit" class="bouton-ajouter-panier">Ajouter au panier</button>
                            </form>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p class="pied-section-selection">
                <a href="pages/Catalogue.php" class="lien-secondaire">Voir le catalogue complet ↗</a>
            </p>
        </div>
    </section>

    <!--  trust pour les clients -->
    <section class="section-engagements" aria-label="Nos engagements">
        <div class="conteneur-page">
            <ul class="liste-engagements">
                <li class="element-engagement"><span class="icone-engagement"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12l18-9-6 18-3-8z"/></svg></span><div><h3>Livraison par hibou</h3><p>Partout dans le monde sorcier.</p></div></li>
                <li class="element-engagement"><span class="icone-engagement"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/></svg></span><div><h3>Paiement sécurisé</h3><p>CB, PayPal ou virement bancaire.</p></div></li>
                <li class="element-engagement"><span class="icone-engagement"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l2.9 6.3 6.9.8-5.1 4.7 1.4 6.8L12 17.3 5.9 20.6l1.4-6.8L2.2 9.1l6.9-.8z"/></svg></span><div><h3>Savoir-faire artisanal</h3><p>Façonné à la main depuis 382 av. J.-C.</p></div></li>
            </ul>
        </div>
    </section>

    <!-- Faq y'en a toujours dans un site e-commerce -->
    <section class="section-faq" id="faq">
        <div class="conteneur-page">
            <div class="carte-faq">
                <div class="introduction-faq">
                    <p class="surtitre-section">Besoin d'un coup de pouce ?</p>
                    <h2>Vos questions, <em>nos réponses</em></h2>
                    <span class="separateur-dore"></span>
                    <p class="description-faq">L'essentiel sur la livraison, le paiement et nos produits.</p>
                </div>
                <div class="liste-faq">
                    <details class="element-faq" name="faq" open>
                        <summary>Comment ma commande est-elle livrée ?</summary>
                        <p>Par hibou, partout dans le monde sorcier. Votre colis est emballé avec soin et acheminé jusqu'à votre porte.</p>
                    </details>
                    <details class="element-faq" name="faq">
                        <summary>Quels moyens de paiement acceptez-vous ?</summary>
                        <p>Carte bancaire, PayPal ou virement bancaire, directement lors de votre commande en ligne.</p>
                    </details>
                    <details class="element-faq" name="faq">
                        <summary>Comment choisir ma baguette ?</summary>
                        <p>On dit que c'est la baguette qui choisit le sorcier. Parcourez notre univers Baguettes ou cliquez sur « Trouver ma baguette » pour commencer.</p>
                    </details>
                    <details class="element-faq" name="faq">
                        <summary>Qu'est-ce qu'un lot ?</summary>
                        <p>Un lot regroupe plusieurs produits vendus ensemble à prix avantageux, comme le Lot Jeune Sorcier : baguette, chaudron, fioles, manuel et balance.</p>
                    </details>
                    <details class="element-faq" name="faq">
                        <summary>Où trouver les conditions de vente ?</summary>
                        <p>Les CGV et les mentions légales sont accessibles en bas de chaque page.</p>
                    </details>
                </div>
            </div>
        </div>
    </section>

</main>
<?php require_once("include/footer.php"); ?>