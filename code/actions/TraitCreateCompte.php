<?php
session_start();
require __DIR__ . '/../config/Connect.inc.php'; 


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /*Donnée du POST*/
    $email      = htmlspecialchars(trim($_POST['email'] ?? ''));
    $password   = htmlspecialchars(trim($_POST['password'] ?? ''));
    $repassword = htmlspecialchars(trim($_POST['repassword'] ?? ''));
    $tel        = htmlspecialchars(str_replace(' ','',$_POST['tel'] ?? ''));
    $civilite   = htmlspecialchars(trim($_POST['civilite'] ?? ''));
    $nom        = htmlspecialchars(strtolower(trim($_POST['nom'] ?? '')));
    $prenom     = htmlspecialchars(strtolower(trim($_POST['prenom'] ?? '')));

    /*Adresse*/
    $pays       = htmlspecialchars(trim($_POST['pays'] ?? ''));
    $ville      = htmlspecialchars(trim($_POST['ville'] ?? ''));
    $cp         = htmlspecialchars(trim($_POST['cp'] ?? ''));
    $rue        = htmlspecialchars(trim($_POST['rue'] ?? ''));
    $numero     = htmlspecialchars(trim($_POST['numero'] ?? ''));
    $complement = htmlspecialchars(trim($_POST['complement'] ?? ''));

    /*Sauvegarde les champs en cas d'erreur*/
    $_SESSION['ancien'] = [
        'email'      => $email,
        'civilite'   => $civilite,
        'nom'        => $nom,
        'prenom'     => $prenom,
        'tel'        => $tel,
        'pays'       => $pays,
        'ville'      => $ville,
        'cp'         => $cp,
        'rue'        => $rue,
        'numero'     => $numero,
        'complement' => $complement
    ];
    /*REGEX*/
    $R_email    = filter_var($email, FILTER_VALIDATE_EMAIL);
    $R_password = "#^\S{8,}$#D"; //D empeche le \n 
    $R_tel      = "#^[0-9]{10}$#";
    $R_nom      = "#(?=.{1,200}$)\p{L}+(?:[ '’-]\p{L}+)*$#uD"; // BD peut-être a modifier le u correspond UTF-8 pour é à ç par exemple

    $R_cp       = "#^[0-9]{5}$#";
    $R_numero   = "#^[0-9]{4}$#";

    /*Vérifie qu'il ne manque rien pour l'adresse*/
    $champsAdresse = [$pays, $ville, $cp, $rue, $numero];
    $nbRemplis = count(array_filter($champsAdresse, fn($v) => $v !== ''));

    if(!$R_email){
        $erreur = "Email invalide";
    }elseif(!preg_match($R_password,$password)){
        $erreur = "Mot de passe invalide (8 caractères minimum)";
    }elseif($password !== $repassword){
        $erreur = "Les mots de passe ne correspondent pas";
    }elseif(!preg_match($R_tel,$tel)){
        $erreur = "Le numéro de téléphone doit être au format XX XX XX XX XX";
    }elseif(!preg_match($R_nom,$nom)){
        $erreur = "Nom invalide vérifier l'orthographe";
    }elseif(!preg_match($R_nom,$prenom)){
        $erreur = "Prénom invalide vérifier l'orthographe";
    }elseif(!preg_match($R_nom,$ville) && $ville!==''){
        $erreur = "Nom de ville invalide vérifier l'orthographe";
    }elseif(!preg_match($R_nom,$rue) && $rue!==''){
        $erreur = "Nom de rue invalide vérifier l'orthographe";
    }elseif(!preg_match($R_cp,$cp) && $cp!==''){
        $erreur = "Code postal invalide doit uniquement contenir 5 chiffres";
    }
    elseif(!preg_match($R_numero,$numero) && $numero!==''){
        $erreur = "Numéro invalide doit doit uniquement contenir 4 chiffres";
    }elseif ($nbRemplis > 0 && $nbRemplis < count($champsAdresse)) {
        $erreur = "Pour enregistrer une adresse, vous devez remplir tous les champs (le complément est facultatif).";
    }

    $requete = $pdo->prepare('SELECT email FROM Utilisateur WHERE email = ?');
    $requete->execute([$email]);
    $ligne = $requete->fetch(PDO::FETCH_ASSOC);
    
    if ($ligne !== false) {
        $erreur = 'Cette adresse mail est déjà utilisée.';
    }
    $requete->closeCursor();
    

    if($erreur !== ""){
        header('Location: ../pages/FormCreateCompte.php?msgErreur=' . urlencode($erreur));
        exit();
    }else{
        if($nbRemplis !== 0){
            $max = (int) $pdo->query("SELECT MAX(idAdresse) FROM Adresse")->fetchColumn();
            $requete = $pdo->prepare("INSERT INTO utilisateurs (idAdresse,pays,ville,codePostal,rue,numero,cplt) VALUES ();");
            $requete->execute([]);
            $ligne = $requete->fetch(PDO::FETCH_ASSOC);
        }
        // ! A faire : requete pour ajouter l'adresse, l'utilisateur , et le client
    }

    
    
    
    
    
    
    
    unset($_SESSION['ancien']);
    session_regenerate_id(true);
    $_SESSION['authentifie'] = true;
    $_SESSION['idUser'] = $idUser;
    header('Location: ../index.php');
    exit();


}
