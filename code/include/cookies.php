<?php
// Retourne true si le visiteur a accepté les cookies de suivi
function consentementSuivi()
{
    return isset($_COOKIE['consentement_cookies']) && $_COOKIE['consentement_cookies'] == 'tout';
}

// Affiche le bandeau seulement si le visiteur n'a pas encore choisi
function afficherBandeauCookies()
{
    if (!isset($_COOKIE['consentement_cookies'])) {
?>
        <div class="bandeau-cookies">
            <p>Ce site utilise des cookies. Les cookies essentiels sont toujours actifs, 
                les cookies de suivi nécessitent votre accord.</p>
            <form action="/actions/cookies.php" method="POST">
                <input type="hidden" name="retour" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                <button type="submit" name="choix" value="accepter">Accepter</button>
                <button type="submit" name="choix" value="refuser">Refuser</button>
                <a href="/pages/Cookies.php">Paramétrer</a>
            </form>
        </div>
<?php
    }
}
