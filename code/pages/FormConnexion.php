<?php
session_start();

$erreur = $_GET['msgErreur'] ?? '';
$titre  = 'Connexion';
?>

<!-- partie html & head -->
<?php require_once '../include/head.php'; ?>

<!-- partie body -->
<?php require_once '../include/header.php'; ?>

<!-- Conteneur principal -->
<div class="container flex-grow-1">
    <div class="row">

        <!-- partie contenu principal -->
        <main role="main" class="col-md-6 mx-auto px-4">
            <?php include_once __DIR__ . '/../include/ariane.php';
                afficherFilAriane([
                    'Accueil'   => '../index.php',
                    'Connexion' => '',
                ]);
            ?>
            <h2 class="auth-title">Connexion</h2>

            <?php if ($erreur !== ''): ?>
                <div class="auth-error" role="alert">
                    <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form action="../actions/TraitConnexion.php" method="POST">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email"
                           placeholder="exemple@mail.fr"
                           required autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Votre mot de passe""
                           required autocomplete="current-password">
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="remember" value="1">
                        Se souvenir de moi
                    </label>
                </div>


                <div class="create-compte">
                    <a href="FormCreateCompte.php">Aucun compte ?</a>
                </div>

                <button type="submit" class="btn btn-primary" name="envoie">Se connecter</button>
            </form>
        </main>

    </div>
</div>

<!-- Pied de page & fin html -->
<?php require_once '../include/footer.php'; ?>
