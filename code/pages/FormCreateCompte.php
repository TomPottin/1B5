<?php
session_start();

$erreur = $_GET['msgErreur'] ?? '';
$titre  = 'Création du compte client';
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
            <h2 class="auth-title">Création du compte client</h2>

            <?php if ($erreur !== ''): ?>
                <div class="auth-error" role="alert">
                    <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form action="../actions/TraitConnextion.php" method="POST">
                <div class="form-group">
                    <label for="login">Login</label>
                    <input type="text" class="form-control" id="login" name="login"
                           value="<?= htmlspecialchars('Joe', ENT_QUOTES, 'UTF-8') ?>"
                           required autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" class="form-control" id="password" name="password"
                           value="<?= htmlspecialchars('Biden', ENT_QUOTES, 'UTF-8') ?>"
                           required autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary" name="envoie">Se connecter</button>
            </form>
        </main>

    </div>
</div>

<!-- Pied de page & fin html -->
<?php require_once '../include/footer.php'; ?>
