----------------------------------------------------------------
-- Procédures
----------------------------------------------------------------

-- Create user
DELIMITER //

CREATE OR REPLACE PROCEDURE CreateUser
(
    -- Utilisateur
    IN  p_email                VARCHAR(255),
    IN  p_mdpHashed            VARCHAR(255),

    -- Client
    IN  p_civilite             VARCHAR(10),
    IN  p_nom                  VARCHAR(100),
    IN  p_prenom               VARCHAR(100),
    IN  p_telephone            VARCHAR(20),
    IN  p_pointsFidelite       INT,
    IN  p_idAdresseLivraison   INT,
    IN  p_idAdresseFacturation INT,
    OUT p_idUser               INT
)
BEGIN
    INSERT INTO Utilisateur (email, mdpHashed, typeUser)
    VALUES (p_email, p_mdpHashed, 'normal');

    SET p_idUser = LAST_INSERT_ID();

    INSERT INTO Client (civilite, nom, prenom, telephone, pointsFidelite, idAdresseLivraison, idAdresseFacturation, idUser)
    VALUES (p_civilite, p_nom, p_prenom, p_telephone, p_pointsFidelite, p_idAdresseLivraison, p_idAdresseFacturation, p_idUser);
END //

DELIMITER ;

-- Création commande 

DELIMITER $$

CREATE OR REPLACE PROCEDURE creerCommandeDepuisPanier(
    IN  p_idCli      INT,
    IN  p_idAdrFac   INT,
    IN  p_idAdrLiv   INT,
    OUT p_idCommande INT
)
BEGIN
    DECLARE v_idPanier INT DEFAULT NULL;
    DECLARE v_nbLignes INT DEFAULT 0;
    
    -- Variables pour le curseur
    DECLARE v_done     INT DEFAULT 0;
    DECLARE v_idProd   INT;
    DECLARE v_qte      DECIMAL(2,0);
    DECLARE v_prix     DECIMAL(8,2);

    -- Curseur qui lit les lignes du panier et le prix actuel
    DECLARE cur_panier CURSOR FOR
        SELECT cp.idProduit, cp.qtePa, p.prix
        FROM ComposePanier cp
        JOIN Produit p ON p.idProd = cp.idProduit
        WHERE cp.idPanier = v_idPanier;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

    -- En cas d'erreur (ex: 'pas assez de stock' levé par le trigger) : on annule tout
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Récupérer le panier du client (et le verrouiller)
    SELECT idPanier INTO v_idPanier
    FROM Panier
    WHERE idCli = p_idCli
    FOR UPDATE;

    IF v_idPanier IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Aucun panier pour ce client';
    END IF;

    -- Vérifier que le panier n'est pas vide
    SELECT COUNT(*) INTO v_nbLignes
    FROM ComposePanier
    WHERE idPanier = v_idPanier
    FOR UPDATE;

    IF v_nbLignes = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Le panier est vide';
    END IF;

    -- Créer la commande (statut, date et total par défaut)
    INSERT INTO Commande (idClient, idAdresseFacturation, idAdresseLivraison)
    VALUES (p_idCli, p_idAdrFac, p_idAdrLiv);

    SET p_idCommande = LAST_INSERT_ID();

    -- Parcours des lignes via le curseur (dissocie la lecture de Produit et l'INSERT)
    OPEN cur_panier;

    boucle_lignes: LOOP
        FETCH cur_panier INTO v_idProd, v_qte, v_prix;
        IF v_done = 1 THEN
            LEAVE boucle_lignes;
        END IF;

        INSERT INTO ComposeCommande (idCommande, idProduit, qteCo, prixUnitaire)
        VALUES (p_idCommande, v_idProd, v_qte, v_prix);
    END LOOP;

    CLOSE cur_panier;

    -- Calculer le total
    UPDATE Commande
    SET total = (SELECT SUM(qteCo * prixUnitaire)
                 FROM ComposeCommande
                 WHERE idCommande = p_idCommande)
    WHERE idCommande = p_idCommande;

    -- Vider le panier (le panier lui-même est conservé)
    DELETE FROM ComposePanier
    WHERE idPanier = v_idPanier;

    COMMIT;
END$$

DELIMITER ;



-- Modif adresse
DELIMITER //

CREATE OR REPLACE PROCEDURE modif_adresse (
    IN  pIdCli      INT,
    IN  pType       VARCHAR(12),          -- 'facturation' ou 'livraison'
    IN  pPays       VARCHAR(45),
    IN  pVille      VARCHAR(200),
    IN  pCodePostal CHAR(5),
    IN  pRue        VARCHAR(200),
    IN  pNumero     VARCHAR(4),
    IN  pCplt       VARCHAR(500),
    OUT retour      INT
)
BEGIN
    -- Déclaration des exception
    DECLARE vIdAdr INT;
    DECLARE typeInvalide  CONDITION FOR SQLSTATE '45001';
    DECLARE clientInconnu CONDITION FOR SQLSTATE '45002';

   
    DECLARE EXIT HANDLER FOR typeInvalide
    BEGIN
        SELECT 'Type invalide : facturation ou livraison attendu' AS message;
        SET retour = 1;
    END;

    DECLARE EXIT HANDLER FOR clientInconnu
    BEGIN
        ROLLBACK;
        SELECT 'Client inexistant' AS message;
        SET retour = 2;
    END;

    DECLARE EXIT HANDLER FOR 4025, 3819      -- code des checks 
    BEGIN
        ROLLBACK;
        SELECT 'Code postal invalide' AS message;
        SET retour = 3;
    END;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SELECT 'Erreur lors de la modification de l''adresse' AS message;
        SET retour = -1;
    END;

    IF pType NOT IN ('facturation', 'livraison') THEN
        SIGNAL typeInvalide;
    END IF;

    START TRANSACTION;

    -- Nouvelle adresseles anciennes commandes gardent leur adresse d'origine
    INSERT INTO Adresse (pays, ville, codePostal, rue, numero, cplt)
    VALUES (pPays, pVille, pCodePostal, pRue, pNumero, pCplt);
    SET vIdAdr = LAST_INSERT_ID();

    -- Rattachement au client
    IF pType = 'facturation' THEN
        UPDATE Client SET idAdresseFacturation = vIdAdr WHERE idCli = pIdCli;
    ELSE
        UPDATE Client SET idAdresseLivraison = vIdAdr WHERE idCli = pIdCli;
    END IF;

    IF ROW_COUNT() = 0 THEN
        SIGNAL clientInconnu;
    END IF;

    COMMIT;
    SELECT CONCAT('Adresse ', pType, ' modifiée pour le client ', pIdCli) AS message;
    SET retour = 0;
END//

DELIMITER ;

----------------------------------------------------------------
-- Triggers
----------------------------------------------------------------

-- Stock

DELIMITER /

CREATE OR REPLACE TRIGGER t_maj_stock
BEFORE INSERT ON ComposeCommande
FOR EACH ROW
BEGIN
    DECLARE v_stock DECIMAL(4,0);


    SELECT stock INTO v_stock
    FROM Produit
    WHERE idProd = NEW.idProduit;


    IF v_stock < NEW.qteCo THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'pas assez de stock';
    END IF;

    UPDATE Produit
    SET stock = stock - NEW.qteCo
    WHERE idProd = NEW.idProduit;
END /

DELIMITER /

CREATE OR REPLACE TRIGGER t_statut_reglement
AFTER UPDATE ON Reglement
FOR EACH ROW
BEGIN
    IF NEW.statut = 'Validé' AND OLD.statut <> NEW.statut THEN
        UPDATE Commande
        SET statut = 'Confirmée'
        WHERE idCommande = NEW.idCommande;
    END IF;
END /

DELIMITER ;

