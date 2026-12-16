<?php
require_once("../include/auth.php"); 

$stmtUser = $pdo->prepare('SELECT * FROM Utilisateur WHERE idUser = ?');
$stmtUser->execute([$_SESSION['idUser']]);
$infoUser = $stmtUser->fetch(PDO::FETCH_ASSOC) ?: [];

$stmtCli = $pdo->prepare('SELECT * FROM Client WHERE idUser = ?');
$stmtCli->execute([$_SESSION['idUser']]);
$infoCli = $stmtCli->fetch(PDO::FETCH_ASSOC) ?: [];

$infoAdd = [];
if (!empty($infoCli['idAdresseLivraison'])) {
    $stmtAdd = $pdo->prepare('SELECT * FROM Adresse WHERE idAdresse = ?');
    $stmtAdd->execute([$infoCli['idAdresseLivraison']]);
    $infoAdd = $stmtAdd->fetch(PDO::FETCH_ASSOC) ?: [];
}

$infoComm = [];
$detailsCommandes = [];
if (!empty($infoCli['idCli'])) {
    $stmtCom = $pdo->prepare('SELECT * FROM Commande WHERE idClient = ? ORDER BY date DESC');
    $stmtCom->execute([$infoCli['idCli']]);
    $infoComm = $stmtCom->fetchAll(PDO::FETCH_ASSOC);

    $stmtDetails = $pdo->prepare('
        SELECT cc.idCommande, p.idProd, p.nomP, cc.qteCo, cc.prixUnitaire
        FROM ComposeCommande cc
        JOIN Produit p ON p.idProd = cc.idProduit
        JOIN Commande co ON co.idCommande = cc.idCommande
        WHERE co.idClient = ?
        ORDER BY cc.idCommande, p.nomP
    ');
    $stmtDetails->execute([$infoCli['idCli']]);
    foreach ($stmtDetails->fetchAll(PDO::FETCH_ASSOC) as $article) {
        $detailsCommandes[$article['idCommande']][] = $article;
    }
}

$formaterPrix = fn($prix) => number_format((float)$prix, 2, ',', ' ') . ' €';

$erreur      = $_GET['msgErreur'] ?? '';
$erreur_info = $_GET['msgErreur_info'] ?? '';
$erreur_cmd  = $_GET['msgErreur_cmd'] ?? '';

function ancien(string $champ, array $source): string {
    return htmlspecialchars((string)($source[$champ] ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<?php require_once("../include/head.php"); ?>
<?php require_once("../include/header.php"); ?>

<div class="container">
    <main role="main">
        <h1>Gestion de compte</h1>        


        <div class="inscription">
            <form action="../actions/TraitCompte.php" method="POST" id="form-infos-client">
                <div class="bloc">
                    <h2 class="bloc-titre">Informations personnelles</h2>
                    <?php if ($erreur_info !== ''): ?>
                        <div class="auth-error" role="alert">
                            <?= htmlspecialchars($erreur_info, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>
                    <div class="sous-blocs">
                        <div class="sous-bloc">
                            <h2 class="sous-bloc-titre">Identité</h2>
                            <div class="form-group">
                                <label for="civilite">Civilité</label>
                                <select name="civilite" id="civilite">
                                    <?php $civ = ancien('civilite', $infoCli); ?>
                                    <option value="H" <?= $civ === 'H' ? 'selected' : '' ?>>Monsieur</option>
                                    <option value="F" <?= $civ === 'F' ? 'selected' : '' ?>>Madame</option>
                                    <option value="X" <?= $civ === 'X' ? 'selected' : '' ?>>Autre</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="nom">Nom</label>
                                <input type="text" id="nom" name="nom"
                                       value="<?= ancien('nom', $infoCli) ?>"
                                       placeholder="Votre nom"
                                       autocomplete="family-name">
                            </div>
                            <div class="form-group">
                                <label for="prenom">Prénom</label>
                                <input type="text" id="prenom" name="prenom"
                                       value="<?= ancien('prenom', $infoCli) ?>"
                                       placeholder="Votre prénom"
                                       autocomplete="given-name">
                            </div>
                        </div>
                        <div class="sous-bloc">
                            <h2 class="sous-bloc-titre">Contact & Fidélité</h2>
                            <div class="form-group">
                                <label for="email">Adresse e-mail</label>
                                <input type="email" id="email" name="email"
                                       value="<?= ancien('email', $infoUser) ?>"
                                       placeholder="Votre e-mail"
                                       autocomplete="email">
                            </div>
                            <div class="form-group">
                                <label for="telephone">Téléphone</label>
                                <input type="tel" id="telephone" name="telephone"
                                       value="<?= ancien('telephone', $infoCli) ?>"
                                       placeholder="Ex : 0612345678"
                                       maxlength="10"
                                       autocomplete="tel">
                            </div>
                            <div class="form-group">
                                <label for="points">Points de fidélité</label>
                                <input type="text" id="points"
                                       value="<?= ancien('pointsFidelite', $infoCli) ?> pts"
                                       readonly disabled>
                            </div>
                        </div>
                    </div>
                    <div class="inscription-actions" style="padding: 20px; justify-content: center;">
                        <button type="submit" class="btn btn-primary" name="action" value="infos">Modifier mes informations</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="inscription">
            <form action="../actions/TraitCompte.php" method="POST" id="form-adresse-livraison">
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

                                        $paysClient = ancien('pays', $infoAdd);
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
                                       value="<?= ancien('ville', $infoAdd) ?>"
                                       placeholder="Votre ville"
                                       autocomplete="address-level2">
                            </div>
                            <div class="form-group">
                                <label for="cp">Code Postal</label>
                                <input type="text" id="cp" name="cp"
                                       value="<?= ancien('codePostal', $infoAdd) ?>"
                                       placeholder="Votre code postal"
                                       autocomplete="postal-code">
                            </div>
                        </div>
                        <div class="sous-bloc">
                            <div class="form-group">
                                <label for="rue">Rue</label>
                                <input type="text" id="rue" name="rue"
                                       value="<?= ancien('rue', $infoAdd) ?>"
                                       placeholder="Votre rue"
                                       autocomplete="address-line1">
                            </div>
                            <div class="form-group">
                                <label for="numero">Numéro</label>
                                <input type="text" id="numero" name="numero"
                                       value="<?= ancien('numero', $infoAdd) ?>"
                                       placeholder="Numéro de l'habitation">
                            </div>
                            <div class="form-group">
                                <label for="complement">Complément d'adresse</label>
                                <input type="text" id="complement" name="complement"
                                       value="<?= ancien('cplt', $infoAdd) ?>"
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

        <div class="commande">
            <div class="bloc">
                <h2 class="bloc-titre">Mes commandes</h2>
                <?php if ($erreur_cmd !== ''): ?>
                    <div class="auth-error" role="alert">
                        <?= htmlspecialchars($erreur_cmd, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
                <div class="sous-blocs">
                    <div class="sous-bloc">
                        <?php if (empty($infoComm)): ?>
                            <p>Vous n'avez passé aucune commande pour le moment.</p>
                        <?php else: ?>
                            <table>
                                <tr>
                                    <th>N° Commande</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                                <?php foreach ($infoComm as $cmd): ?>
                                    <tr>
                                        <td>
                                            <a href="RecapCommande.php?idCommande=<?= (int)$cmd['idCommande'] ?>">
                                                #<?= (int)$cmd['idCommande'] ?>
                                            </a>
                                        </td>
                                        <td><?= htmlspecialchars($cmd['date'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= number_format((float)$cmd['total'], 2, ',', ' ') ?> €</td>
                                        <td><?= htmlspecialchars($cmd['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <button type="button" class="btn-modifier" onclick="const d = document.getElementById('detail-cmd-<?= (int)$cmd['idCommande'] ?>'); d.style.display = d.style.display === 'none' ? 'table-row' : 'none';">Consulter</button>
                                            <?php if ($cmd['statut'] === 'En attente'): ?>
                                                <a href="RecapCommande.php?idCommande=<?= (int)$cmd['idCommande'] ?>" class="btn-modifier">Régler</a>
                                                <form action="../actions/TraitCompte.php" method="POST" style="display: inline;">
                                                    <input type="hidden" name="idCommande" value="<?= (int)$cmd['idCommande'] ?>">
                                                    <button type="submit" name="action" value="supprimer_commande" class="btn-supprimer">Supprimer</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr id="detail-cmd-<?= (int)$cmd['idCommande'] ?>" style="display: none;">
                                        <td colspan="5">
                                            <?php foreach ($detailsCommandes[$cmd['idCommande']] ?? [] as $article): ?>
                                                <div class="historique-article">
                                                    <a href="Produit.php?id=<?= (int)$article['idProd'] ?>"><?= htmlspecialchars($article['nomP'], ENT_QUOTES, 'UTF-8') ?></a>
                                                    <span><?= (int)$article['qteCo'] ?> × <?= $formaterPrix($article['prixUnitaire']) ?></span>
                                                    <strong><?= $formaterPrix($article['qteCo'] * $article['prixUnitaire']) ?></strong>
                                                </div>
                                            <?php endforeach; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="inscription-actions">
            <a class="btn btn-primary" href="../actions/Deconnexion.php">Déconnexion</a>
        </div>
    </main>
</div>

<?php require_once("../include/footer.php"); ?>
