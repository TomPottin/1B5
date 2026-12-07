<?php require_once("include/head.php"); ?>
<?php require_once("include/header.php"); ?>

<!-- Conteneur principal -->
<div class="container">
    <!-- partie contenu principal -->
    <main role="main">
        <?php 
            // include_once __DIR__ . '/include/ariane.php';
            // afficherFilAriane(['Accueil'   => '']);
        ?>
        <h1>Bienvenue sur le site d'Oli-Vendeur !</h1>
        <ul>
            <li><a href="pages/Produit.php">Lien vers page tom (item)</a></li>
            <li><a href="pages/Catalogue.php">Lien vers page anthony (catalogue)</a></li>
        </ul>
        <div id="filler">
            <p><b>CONTENU</b></p>
        </div>
    </main>
</div>

<?php require_once("include/footer.php"); ?>