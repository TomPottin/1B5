<?php require_once("../include/auth.php"); ?>
<?php require_once("../include/head.php"); ?>
<?php require_once("../include/header.php"); ?>

<div class="container">
    <main role="main">
        <h1>Récapitulatif de la commande n°<?= htmlspecialchars($_GET['idCommande'], ENT_QUOTES, 'UTF-8') ?></h1>      
        <div id="filler"><img src="../assets/images/sorcier.jpg" alt="photo"></div>
    </main>
</div>


<?php require_once("../include/footer.php"); ?>