<?php require_once("../include/head.php"); ?>
<?php require_once("../include/header.php"); ?>

<div class="container">
    <main role="main">
        <?php include_once __DIR__ . '/../include/ariane.php';
        afficherFilAriane([
            'Accueil' => '../index.php',
            'Cookies' => '',
        ]);
        ?>

        <h1>Gestion des cookies</h1>

        <form action="/actions/cookies.php" method="POST" class="cookies-form">
            <input type="hidden" name="retour" value="/index.php">

            <fieldset>
                <legend>Cookies essentiels</legend>
                <label>
                    <input type="checkbox" checked disabled>
                    Session et connexion (toujours actifs)
                </label>
            </fieldset>

            <fieldset>
                <legend>Cookies de suivi</legend>
                <label>
                    <input type="checkbox" name="suivi" value="1" <?= consentementSuivi() ? 'checked' : '' ?>>
                    Mémoriser les derniers produits consultés
                </label>
            </fieldset>

            <button type="submit" name="choix" value="enregistrer">Enregistrer mon choix</button>
        </form>
    </main>
</div>

<?php require_once("../include/footer.php"); ?>