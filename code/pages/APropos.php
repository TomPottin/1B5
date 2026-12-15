<!-- head et header -->
<?php
require_once("../include/head.php");
require_once("../include/header.php");
?>

<main class="container">

    <?php include_once __DIR__ . '/../include/ariane.php';
    afficherFilAriane([
        'Accueil'   => '../index.php',
        'À propos' => '',
    ]);
    ?>

    <h1>À Propos</h1>

    <section id="CGV">
        <h2>Conditions Générales de Vente</h2>
        <div id="filler"></div>
    </section>

    <section id="MentionsLegales">
        <h2>Mentions légales</h2>
        <div id="filler"></div>
    </section>

    <section id="Contact">
        <h2>Nous contacter</h2>
        <div id="filler"></div>
    </section>

</main>



<!-- footer -->
<?php
require_once("../include/footer.php");
?>