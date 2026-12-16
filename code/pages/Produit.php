<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/Connect.inc.php';

const NOTE_MIN = 1;   
const NOTE_MAX = 5;

$id = (int)($_GET['id'] ?? 0);

// Stock en temps réel  appelé en JS 
if (isset($_GET['stock'])) {
    $s = $pdo->prepare('SELECT stock FROM Produit WHERE idProd = ?');
    $s->execute([$id]);
    header('Content-Type: application/json');
    echo json_encode(['stock' => (int)$s->fetchColumn()]);
    exit;
}

function etoiles(float $n): string { return str_repeat('★', (int)round($n)); }
function imgSrc(string $blob): string {
    $info = @getimagesizefromstring($blob);
    $mime = $info['mime'] ?? 'image/jpeg';
    return 'data:' . $mime . ';base64,' . base64_encode($blob);
}



// Produit
$stmt = $pdo->prepare('SELECT p.*, c.nomCat FROM Produit p JOIN Categorie c ON c.idCat = p.idCat WHERE p.idProd = ?');
$stmt->execute([$id]);
$produit = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$produit) { http_response_code(404); exit('Produit introuvable'); }

$infos = json_decode($produit['infos'] ?? '{}', true) ?: [];
$stock = (int)$produit['stock'];

// Photos
$stmt = $pdo->prepare('SELECT photo FROM PhotosProduit WHERE idProduit = ? ORDER BY idPhoto');
$stmt->execute([$id]);
$photos = $stmt->fetchAll(PDO::FETCH_COLUMN);


// Droit de déposer un avis  produit acheté et livré pas déjà noté
$peutDeposer = false;
$raison = 'Connectez-vous pour déposer un avis.';
if (!empty($_SESSION['idUser'])) {
    $uid = (int)$_SESSION['idUser'];

    $q = $pdo->prepare("SELECT 1 FROM Commande co
        JOIN Client cl ON cl.idCli = co.idClient
        JOIN ComposeCommande cc ON cc.idCommande = co.idCommande
        WHERE cl.idUser = ? AND co.statut = 'Livrée' AND cc.idProduit = ? LIMIT 1");
    $q->execute([$uid, $id]);
    $achete = (bool)$q->fetchColumn();

    $q = $pdo->prepare('SELECT 1 FROM Avis WHERE idUser = ? AND idProduit = ? LIMIT 1');
    $q->execute([$uid, $id]);
    $dejaAvis = (bool)$q->fetchColumn();

    $peutDeposer = $achete && !$dejaAvis;
    $raison = $dejaAvis ? 'Vous avez déjà donné votre avis sur ce produit.'
                        : 'Seuls les clients ayant reçu ce produit peuvent déposer un avis.';
}


// Dépôt d'un avis
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deposer_avis'])) {
    $note = (int)($_POST['note'] ?? 0);
    $commentaire = trim($_POST['commentaire'] ?? '');

    if (!$peutDeposer) $erreurs[] = $raison;
    if ($note < NOTE_MIN || $note > NOTE_MAX) $erreurs[] = 'Note invalide.';
    if (mb_strlen($commentaire) > 400) $erreurs[] = 'Commentaire limité à 400 caractères.';

    if (!$erreurs) {
        $pdo->prepare('INSERT INTO Avis (idUser, idProduit, note, commentaire) VALUES (?, ?, ?, ?)')
            ->execute([$uid, $id, $note, $commentaire ?: null]);
        header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . $id . '#avis');
        exit;
    }
}


//Avis affichés  moyenne recalculée à chaque affichage
$stmt = $pdo->prepare("SELECT a.idAvis, a.note, a.commentaire, a.date, cl.prenom, cl.nom,
        EXISTS (SELECT 1 FROM Commande co
                JOIN ComposeCommande cc ON cc.idCommande = co.idCommande
                WHERE co.idClient = cl.idCli AND co.statut = 'Livrée' AND cc.idProduit = ?) AS verifie
    FROM Avis a LEFT JOIN Client cl ON cl.idUser = a.idUser
    WHERE a.idProduit = ?
    ORDER BY a.date DESC, a.idAvis DESC");
$stmt->execute([$id, $id]);
$avis = $stmt->fetchAll(PDO::FETCH_ASSOC);
$nbAvis = count($avis);
$moyenne = $nbAvis ? array_sum(array_column($avis, 'note')) / $nbAvis : 0;

$stReponses = $pdo->prepare('SELECT texte, dateRep FROM ReponseAvis WHERE idAvis = ? ORDER BY dateRep');
?>

<?php require_once __DIR__ . '/../include/head.php'; ?>

<?php require_once __DIR__ . '/../include/header.php'; ?>
    <main class="container">
    <?php require_once __DIR__ . '/../include/ariane.php';
    afficherFilAriane([
        'Accueil' => '../index.php',
        $produit['nomCat'] => 'Catalogue.php?nomCat=' . urlencode($produit['nomCat']),
        $produit['nomP'] => '',
    ]);
    ?>
    <section class="product">

        <div class="product-photos">
            <?php if ($photos): foreach ($photos as $p): ?>
                <img src="<?= imgSrc($p) ?>" alt="<?= htmlspecialchars($produit['nomP']) ?>" class="product-photo">
            <?php endforeach; else: ?>
                <img src="../assets/images/cg_product_image.png" alt="<?= htmlspecialchars($produit['nomP']) ?>" class="product-photo">
            <?php endif; ?>
        </div>

        <div class="product-info">
            <h1><?= htmlspecialchars($produit['nomP']) ?></h1>
            <p class="brand">Marque : Oli-Vendeur <?= htmlspecialchars($produit['marque']) ?></p>
            <p class="rating">
                <span class="stars"><?= etoiles($moyenne) ?></span>
                <?= $nbAvis ? number_format($moyenne, 1, ',', '') . '/' . NOTE_MAX . ' · ' . $nbAvis . ' avis' : 'Aucun avis' ?>
            </p>
            <p class="price"><?= number_format($produit['prix'], 2, ',', ' ') ?> €</p>
            <p class="stock<?= $stock > 0 ? '' : ' out' ?>" id="stock"><span class="dot"></span><span id="stock-txt"><?=
                $stock > 0 ? "En stock ($stock disponible" . ($stock > 1 ? 's' : '') . ')' : 'Rupture de stock'
            ?></span></p>

            <?php if (!empty($infos['description'])): ?>
                <p class="description"><?= htmlspecialchars($infos['description']) ?></p>
            <?php endif; ?>

    <form action="panier.php" method="POST">
        <input type="hidden" name="action" value="ajout">
        <input type="hidden" name="idProduit" value="<?= $id ?>">

        <div class="qty-pill">
            <button type="button" onclick="this.nextElementSibling.stepDown()" <?= $stock > 0 ? '' : 'disabled' ?>>−</button>
            <input type="number" name="qte" value="1" min="1" max="<?= max(1, $stock) ?>" <?= $stock > 0 ? '' : 'disabled' ?>>
            <button type="button" onclick="this.previousElementSibling.stepUp()" <?= $stock > 0 ? '' : 'disabled' ?>>+</button>
        </div>

        <input class="btn-primary" id="btn-panier" type="submit" value="Ajouter au panier" <?= $stock > 0 ? '' : 'disabled' ?>>
    </form>


        </div>
    </section>

    <section class="cards">
        <article class="card">
            <h2>Caractéristiques</h2>
            <ul class="muted">
                <?php foreach ($infos['caracteristiques'] ?? [] as $k => $v): ?>
                    <li><?= htmlspecialchars($k) ?> : <?= htmlspecialchars($v) ?></li>
                <?php endforeach; ?>
            </ul>
        </article>

        <article class="card" id="avis">
            <h2>Avis clients</h2>

            <?php foreach ($avis as $a):
                $stReponses->execute([$a['idAvis']]);   $reponses = $stReponses->fetchAll(PDO::FETCH_ASSOC);
                $auteur = $a['prenom'] ? $a['prenom'] . ' ' . mb_substr($a['nom'], 0, 1) . '.' : 'Client';
            ?>
                <div class="review">
                    <p>
                        <span class="stars"><?= str_repeat('★', (int)$a['note']) ?></span>
                        <strong><?= htmlspecialchars($auteur) ?></strong>
                        <?php if ($a['verifie']): ?><span class="muted">achat vérifié</span><?php endif; ?>
                        <span class="muted"><?= date('d/m/Y', strtotime($a['date'])) ?></span>
                    </p>
                    <?php if ($a['commentaire']): ?><p><?= nl2br(htmlspecialchars($a['commentaire'])) ?></p><?php endif; ?>
                    <?php foreach ($reponses as $r): ?>
                        <p class="muted"><strong>Réponse de la boutique</strong> (<?= date('d/m/Y', strtotime($r['dateRep'])) ?>) : <?= htmlspecialchars($r['texte']) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            <?php if (!$avis): ?><p class="muted">Aucun avis pour le moment.</p><?php endif; ?>

            <h3>Donner mon avis</h3>
            <?php foreach ($erreurs as $e): ?><p class="error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>
            <?php if ($peutDeposer): ?>
                <form method="post" action="?id=<?= $id ?>#avis">
                    <label>Note
                        <select name="note" required>
                            <?php for ($n = NOTE_MAX; $n >= NOTE_MIN; $n--): ?>
                                <option value="<?= $n ?>"><?= $n ?>/<?= NOTE_MAX ?></option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <label>Commentaire (facultatif)
                        <textarea name="commentaire" maxlength="400"></textarea>
                    </label>
                    <button class="btn-primary" type="submit" name="deposer_avis">Publier</button>
                </form>
            <?php else: ?>
                <p class="muted"><?= htmlspecialchars($raison) ?></p>
            <?php endif; ?>
        </article>
    </section>
    </main>

    <script>
    // Rafraîchit le stock toutes les 15 s
    setInterval(async () => {
        try {
            const r = await fetch('?id=<?= $id ?>&stock=1');
            const { stock } = await r.json();
            document.getElementById('stock-txt').textContent =
                stock > 0 ? `En stock (${stock} disponible${stock > 1 ? 's' : ''})` : 'Rupture de stock';
            document.getElementById('btn-panier').disabled = stock <= 0;
            document.getElementById('stock').classList.toggle('out', stock <= 0);
        } catch (e) {}
    }, 15000);
    </script>

    <?php require_once __DIR__ . '/../include/footer.php'; ?>