<?php


// Crée le panier dans la session s'il n'existe pas encore
function creationPanier()
{
    if (!isset($_SESSION['panier'])) {
        $_SESSION['panier'] = [];
    }
}

// Ajoute un article au panier. Retourne un message d'erreur, ou '' si tout va bien
function ajouterArticle($pdo, $idProduit, $qte)
{
    creationPanier();

    if ($qte < 1) {
        return 'La quantité doit être au moins 1.';
    }

    // nom, prix et stock lus dans la base (jamais dans l'adresse ou le formulaire)
    $requete = $pdo->prepare('SELECT nomP, prix, stock FROM Produit WHERE idProd = ?');
    $requete->execute([$idProduit]);
    $produit = $requete->fetch(PDO::FETCH_ASSOC);

    if ($produit === false) {
        return 'Produit introuvable.';
    }

    // si le produit est déjà dans le panier, on additionne les quantités
    $total = $qte;
    if (isset($_SESSION['panier'][$idProduit])) {
        $total = $_SESSION['panier'][$idProduit]['qte'] + $qte;
    }

    if ($total > $produit['stock']) {
        return 'Stock insuffisant : il reste ' . (int) $produit['stock'] . ' exemplaire(s).';
    }

    $_SESSION['panier'][$idProduit] = [
        'nom'  => $produit['nomP'],
        'prix' => $produit['prix'],
        'qte'  => $total,
    ];
    return '';
}

// Modifie la quantité d'un article. Retourne un message d'erreur, ou '' si tout va bien
function modifierQteArticle($pdo, $idProduit, $qte)
{
    creationPanier();

    // quantité 0 ou négative : on supprime l'article
    if ($qte < 1) {
        supprimerArticle($idProduit);
        return '';
    }

    // on ne modifie que les articles qui sont dans le panier
    if (!isset($_SESSION['panier'][$idProduit])) {
        return "Cet article n'est pas dans votre panier.";
    }

    $requete = $pdo->prepare('SELECT stock FROM Produit WHERE idProd = ?');
    $requete->execute([$idProduit]);
    $stock = (int) $requete->fetchColumn();

    if ($qte > $stock) {
        return 'Stock insuffisant : il reste ' . $stock . ' exemplaire(s).';
    }

    $_SESSION['panier'][$idProduit]['qte'] = $qte;
    return '';
}

// Supprime un article du panier
function supprimerArticle($idProduit)
{
    creationPanier();
    unset($_SESSION['panier'][$idProduit]);
}

// Montant total des articles (sans la livraison)
function montantGlobal()
{
    creationPanier();
    $total = 0;
    foreach ($_SESSION['panier'] as $ligne) {
        $total = $total + $ligne['prix'] * $ligne['qte'];
    }
    return $total;
}

// Nombre d'articles différents dans le panier
function compterArticles()
{
    creationPanier();
    return count($_SESSION['panier']);
}

// Vide le panier (utile après une commande)
function supprimePanier()
{
    unset($_SESSION['panier']);
}