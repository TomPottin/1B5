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
    OUT p_idUser               INT
)
BEGIN
    INSERT INTO Utilisateur (email, mdpHashed, typeUser)
    VALUES (p_email, p_mdpHashed, 'normal');

    SET p_idUser = LAST_INSERT_ID();

    INSERT INTO Client (civilite, nom, prenom, telephone, pointsFidelite, idAdresseLivraison, idUser)
    VALUES (p_civilite, p_nom, p_prenom, p_telephone, p_pointsFidelite, p_idAdresseLivraison, p_idUser);
END //

DELIMITER ;




-- Modif adresse 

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
            SET MESSAGE_TEXT = 'pas assez de stock;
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

