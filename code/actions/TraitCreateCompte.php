<?php
session_start();
require __DIR__ . '/../config/Connect.inc.php'; 


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $erreur = "";
    /* Données du POST */
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $repassword = $_POST['repassword'] ?? '';
    $tel        = str_replace(' ', '', $_POST['tel'] ?? '');
    $civilite   = trim($_POST['civilite'] ?? '');
    $nom        = strtolower(trim($_POST['nom'] ?? ''));
    $prenom     = strtolower(trim($_POST['prenom'] ?? ''));

    /* Adresse */
    $pays       = trim($_POST['pays'] ?? '');
    $ville      = trim($_POST['ville'] ?? '');
    $cp         = trim($_POST['cp'] ?? '');
    $rue        = trim($_POST['rue'] ?? '');
    $numero     = trim($_POST['numero'] ?? '');
    $complement = trim($_POST['complement'] ?? '');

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
    $R_numero   = "#^[0-9]{1,}$#";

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
        $erreur = "Numéro de rue invalide doit uniquement contenir 4 chiffres";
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
    }else {
        try {
            $pdo->beginTransaction();

            $idAdresse = null;
            if ($nbRemplis !== 0) {
                $requete = $pdo->prepare("INSERT INTO Adresse (pays,ville,codePostal,rue,numero,cplt) VALUES (?,?,?,?,?,?);");
                $requete->execute([$pays, $ville, $cp, $rue, $numero, $complement]);
                $idAdresseLivraison = (int) $pdo->lastInsertId();
                $requete = $pdo->prepare("INSERT INTO Adresse (pays,ville,codePostal,rue,numero,cplt) VALUES (?,?,?,?,?,?);");
                $requete->execute([$pays, $ville, $cp, $rue, $numero, $complement]);
                $idAdresseFacturation = (int) $pdo->lastInsertId();
            }

            $password = md5($password);

            $requete = $pdo->prepare("CALL CreateUser(?, ?, ?, ?, ?, ?, ?, ?, ?, @idUser)");
            $requete->execute([$email, $password, $civilite, $nom, $prenom, $tel, 0, $idAdresseLivraison,$idAdresseFacturation]);
            $requete->closeCursor();

            $idUser = (int) $pdo->query("SELECT @idUser")->fetchColumn();

            $pdo->commit();
            } 
        catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            header('Location: ../pages/FormCreateCompte.php?msgErreur=' . urlencode("Erreur SQL : " . $e->getMessage()));
            exit();
        }
    }

    unset($_SESSION['ancien']);
    session_regenerate_id(true);
    $_SESSION['authentifie'] = true;
    $_SESSION['idUser'] = $idUser;
    header('Location: ../pages/Compte.php');
    exit();
}
