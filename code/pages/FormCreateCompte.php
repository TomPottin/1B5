<?php
session_start();

$erreur = $_GET['msgErreur'] ?? '';
$ancien = $_SESSION['ancien'] ?? [];
$titre  = 'Création du compte client';

// Petite fonction pour afficher les valeurs sauvegarder
function ancien(array $ancien, string $champ): string {
    return htmlspecialchars($ancien[$champ] ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!-- partie html & head -->
<?php require_once '../include/head.php'; ?>

<!-- partie body -->
<?php require_once '../include/header.php'; ?>

<!-- Conteneur principal -->
<div class="container flex-grow-1">
        <!-- partie contenu principal -->
        <main role="main" class="inscription">
            <?php include_once __DIR__ . '/../include/ariane.php';
                afficherFilAriane([
                    'Accueil'   => '../index.php',
                    'Connextion' => 'FormConnexion.php',
                    'Création du compte' => ''
                ]);
            ?>
            <h2 class="inscription-titre">Création du compte client</h2>

            <?php if ($erreur !== ''): ?>
                <div class="auth-error" role="alert">
                    <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
        
            <form action="../actions/TraitCreateCompte.php" method="POST">
                <div class="bloc">
                    <div class="sous-blocs">
                        <div class="sous-bloc">
                                <div class="form-group">
                                    <label for="email">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email"
                                        value="<?= ancien($ancien, 'email') ?>"
                                        placeholder="exemple@mail.fr"
                                        required autocomplete="email">
                                </div>

                                <div class="form-group">
                                    <label for="password">Mot de passe *</label>
                                    <input type="password" class="form-control" id="password" name="password"
                                        placeholder="Votre mot de passe"
                                        required autocomplete="current-password">
                                </div>
                                <div class="form-group">
                                    <input type="password" class="form-control" id="repassword" name="repassword"
                                        placeholder="Mot de passe identique"
                                        required autocomplete="current-password">
                                </div>
                                <div class="form-group">
                                    <label for="tel">Numéro de téléphone *</label>
                                    <input type="tel" class="form-control" id="tel" name="tel"
                                        value="<?= ancien($ancien, 'tel') ?>"
                                        placeholder="06 00 00 00 00"
                                        required autocomplete="tel">
                                </div>
                        </div>
                        <div class="sous-bloc">
                                <div class="form-group">
                                    <label for="nom">Nom *</label>
                                    <input type="text" class="form-control" id="nom" name="nom"
                                        value="<?= ancien($ancien, 'nom') ?>"
                                        placeholder="Votre nom"
                                        required autocomplete="nom">
                                </div>

                                <div class="form-group">
                                    <label for="prenom">Prénom *</label>
                                    <input type="text" class="form-control" id="prenom" name="prenom"
                                        value="<?= ancien($ancien, 'prenom') ?>"
                                        placeholder="Votre prénom"
                                        required autocomplete="prenom">
                                </div>

                                <div class="form-group">
                                    <label for="civilite">Civilité *</label>
                                    <select id="civilite" name="civilite" required>
                                        <option value="" disabled <?= ($ancien['civilite'] ?? '') === '' ? 'selected' : '' ?>>Choisir</option>
                                        <option value="H" <?= ($ancien['civilite'] ?? '') === 'H' ? 'selected' : '' ?>>Monsieur</option>
                                        <option value="F" <?= ($ancien['civilite'] ?? '') === 'F' ? 'selected' : '' ?>>Madame</option>
                                        <option value="X" <?= ($ancien['civilite'] ?? '') === 'X' ? 'selected' : '' ?>>Autre</option>
                                    </select>
                                </div>
                        </div>
                    </div> 
                    <p class="aide">* signifie obligatoire</p> 
                </div>
                <div class="bloc">
                    <div class="sous-blocs">
                        <div class="sous-bloc">
                            <h2 class="sous-bloc-titre">Adresse (optionnel)</h2>
                            <div class="form-group">
                                <label for="pays">Pays</label>
                                <select name="pays" id="pays">
                                    <?php require_once '../include/pays.php'; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="ville">Ville</label>
                                <input type="text" class="form-control" id="ville" name="ville"
                                        value="<?= ancien($ancien, 'ville') ?>"
                                        placeholder="Votre ville"
                                         autocomplete="ville">
                            </div>
                            <div class="form-group">
                                <label for="cp">Code Postal</label>
                                <input type="text" class="form-control" id="cp" name="cp"
                                        value="<?= ancien($ancien, 'cp') ?>"
                                        placeholder="Votre code postal"
                                         autocomplete="cp">
                            </div>
                        </div>
                        <div class="sous-bloc">
                            <div class="form-group">
                                <label for="rue">Rue</label>
                                <input type="text" class="form-control" id="rue" name="rue"
                                        value="<?= ancien($ancien, 'rue') ?>"
                                        placeholder="Votre rue"
                                         autocomplete="rue">
                            </div>
                            <div class="form-group">
                                <label for="numero">Numéro</label>
                                <input type="text" class="form-control" id="numero" name="numero"
                                        value="<?= ancien($ancien, 'numero') ?>"
                                        placeholder="Numéro de l'habitation"
                                         autocomplete="numero">
                            </div>
                            <div class="form-group">
                                <label for="complement">Complément d'adresse</label>
                                <input type="text" class="form-control" id="complement" name="complement"
                                        value="<?= ancien($ancien, 'complement') ?>"
                                        placeholder="Ex : Bâtiment B, 2éme étage"
                                         autocomplete="complement">
                            </div>
                        </div>                        
                    </div>
                    <div class="inscription-actions">
                        <button type="submit" class="btn btn-primary" name="envoie">S'inscrire</button>
                    </div>
                </div>
            </form>

        </main>

</div>

<!-- Pied de page & fin html -->
<?php require_once '../include/footer.php'; ?>
