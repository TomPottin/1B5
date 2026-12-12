----------------------------------------------------------------
--Procédures
----------------------------------------------------------------

--Create user

DELIMITER //

CREATE OR REPLACE PROCEDURE CreateUser
(
    -- Utilisateur
    IN p_email                VARCHAR(255),
    IN p_mdpHashed            VARCHAR(255),

    -- Client
    IN p_civilite             VARCHAR(10),
    IN p_nom                  VARCHAR(100),
    IN p_prenom               VARCHAR(100),
    IN p_telephone            VARCHAR(20),
    IN p_pointsFidelite       INT,
    IN p_idAdresseLivraison   INT
)
BEGIN
    DECLARE v_idUser INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    INSERT INTO Utilisateur (email, mdpHashed, typeUser)
    VALUES (p_email, p_mdpHashed, 'normal');

    SET v_idUser = LAST_INSERT_ID();

    INSERT INTO Client (civilite, nom, prenom, telephone, pointsFidelite, idAdresseLivraison, idUser)
    VALUES (p_civilite, p_nom, p_prenom, p_telephone, p_pointsFidelite, p_idAdresseLivraison, v_idUser);

    COMMIT;
END //

DELIMITER ;




--Modif adresse 

----------------------------------------------------------------
--Triggers
----------------------------------------------------------------

--Stock

--Statut devis