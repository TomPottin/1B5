
-- =====================================================================
-- SAE3 : Conception de la BD - Oli-vendeur (équipe 1B5)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS oli_vendeur
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE oli_vendeur;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS PhotosProduit;
DROP TABLE IF EXISTS ReponseAvis;
DROP TABLE IF EXISTS Avis;
DROP TABLE IF EXISTS ComposerLot;
DROP TABLE IF EXISTS Lot;
DROP TABLE IF EXISTS Reduction;
DROP TABLE IF EXISTS Reglement;
DROP TABLE IF EXISTS ComposeCommande;
DROP TABLE IF EXISTS Commande;
DROP TABLE IF EXISTS ComposePanier;
DROP TABLE IF EXISTS Panier;
DROP TABLE IF EXISTS Carte_Bancaire;
DROP TABLE IF EXISTS Produit;
DROP TABLE IF EXISTS Categorie;
DROP TABLE IF EXISTS Client;
DROP TABLE IF EXISTS Adresse;
DROP TABLE IF EXISTS Utilisateur;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Utilisateur
-- ---------------------------------------------------------------------
CREATE TABLE Utilisateur (
    idUser     INT AUTO_INCREMENT NOT NULL,
    email      VARCHAR(100)  NOT NULL,
    mdpHashed  VARCHAR(255) NOT NULL,
    typeUser   CHAR(6)      NOT NULL DEFAULT 'normal',
    CONSTRAINT pk_utilisateur PRIMARY KEY (idUser),
    CONSTRAINT uq_user_email UNIQUE (email),
    CONSTRAINT ck_user_email CHECK (email LIKE '%_@_%._%'),
    CONSTRAINT ck_user_type CHECK (typeUser IN ('admin', 'normal'))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Adresse
-- ---------------------------------------------------------------------
CREATE TABLE Adresse (
    idAdresse  INT AUTO_INCREMENT      NOT NULL,
    pays       VARCHAR(45)  NOT NULL,
    ville      VARCHAR(200) NOT NULL,
    codePostal CHAR(5)      NOT NULL,
    rue        VARCHAR(200)  NOT NULL,
    numero     VARCHAR(4)   NOT NULL,
    cplt       VARCHAR(500),
    CONSTRAINT pk_adresse PRIMARY KEY (idAdresse),
    CONSTRAINT ck_adresse_cp CHECK (codePostal REGEXP '^[0-9]{5}$')
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Client
-- ---------------------------------------------------------------------
CREATE TABLE Client (
    idCli                INT AUTO_INCREMENT      NOT NULL,
    civilite             CHAR(1)      NOT NULL,
    nom                  VARCHAR(200)  NOT NULL,
    prenom               VARCHAR(200)  NOT NULL,
    telephone            CHAR(10),
    pointsFidelite       DECIMAL(8,0) NOT NULL DEFAULT 0,
    idAdresseFacturation INT ,
    idAdresseLivraison   INT ,
    idUser               INT       NOT NULL,
    CONSTRAINT pk_client PRIMARY KEY (idCli),
    CONSTRAINT uq_client_user UNIQUE (idUser),
    CONSTRAINT ck_client_civ CHECK (civilite IN ('H', 'F', 'X')),
    CONSTRAINT ck_client_tel CHECK (telephone IS NULL OR telephone REGEXP '^[0-9]{10}$'),
    CONSTRAINT ck_client_pts CHECK (pointsFidelite >= 0),
    CONSTRAINT fk_client_user FOREIGN KEY (idUser)
        REFERENCES Utilisateur (idUser) ON DELETE CASCADE,
    CONSTRAINT fk_client_adrfac FOREIGN KEY (idAdresseFacturation)
        REFERENCES Adresse (idAdresse) ON DELETE SET NULL,
    CONSTRAINT fk_client_adrliv FOREIGN KEY (idAdresseLivraison)
        REFERENCES Adresse (idAdresse) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Categorie
-- ---------------------------------------------------------------------
CREATE TABLE Categorie (
    idCat    INT AUTO_INCREMENT     NOT NULL,
    nomCat   VARCHAR(50) NOT NULL,
    idParent INT ,
    CONSTRAINT pk_categorie PRIMARY KEY (idCat),
    CONSTRAINT uq_categorie_nom UNIQUE (nomCat),
    CONSTRAINT fk_cat_parent FOREIGN KEY (idParent)
        REFERENCES Categorie (idCat) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Produit
-- ---------------------------------------------------------------------
CREATE TABLE Produit (
    idProd  INT AUTO_INCREMENT      NOT NULL,
    nomP    VARCHAR(30)   NOT NULL,
    marque  VARCHAR(10)   NOT NULL,
    prix    DECIMAL(8,2)  NOT NULL,
    tag     VARCHAR(10)   NOT NULL DEFAULT 'base',
    stock   DECIMAL(4,0)  NOT NULL DEFAULT 0,
    infos   JSON,
    idCat   INT        NOT NULL,
    CONSTRAINT pk_produit PRIMARY KEY (idProd),
    CONSTRAINT ck_prod_marque CHECK (marque IN ('Héritage', 'Prestige', 'Apprenti','Mixte')),
    CONSTRAINT ck_prod_prix CHECK (prix > 0),
    CONSTRAINT ck_prod_tag CHECK (tag IN ('soldes', 'nouveautes', 'selection', 'base')),
    CONSTRAINT ck_prod_stock CHECK (stock >= 0),
    CONSTRAINT ck_prod_infos CHECK (infos IS NULL OR JSON_VALID(infos)),
    CONSTRAINT fk_prod_cat FOREIGN KEY (idCat)
        REFERENCES Categorie (idCat)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Panier
-- ---------------------------------------------------------------------
CREATE TABLE Panier (
    idPanier INT AUTO_INCREMENT NOT NULL,
    idCli    INT  NOT NULL,
    CONSTRAINT pk_panier PRIMARY KEY (idPanier),
    CONSTRAINT uq_panier_cli UNIQUE (idCli),
    CONSTRAINT fk_panier_cli FOREIGN KEY (idCli)
        REFERENCES Client (idCli) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ComposePanier (
    idPanier  INT       NOT NULL,
    idProduit INT       NOT NULL,
    qtePa     DECIMAL(2,0) NOT NULL,
    CONSTRAINT pk_composepanier PRIMARY KEY (idPanier, idProduit),
    CONSTRAINT ck_cp_qte CHECK (qtePa > 0),
    CONSTRAINT fk_cp_panier FOREIGN KEY (idPanier)
        REFERENCES Panier (idPanier) ON DELETE CASCADE,
    CONSTRAINT fk_cp_produit FOREIGN KEY (idProduit)
        REFERENCES Produit (idProd) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Commande
-- ---------------------------------------------------------------------
CREATE TABLE Commande (
    idCommande           INT AUTO_INCREMENT      NOT NULL,
    idClient             INT      NOT NULL,
    idAdresseFacturation INT      NOT NULL,
    idAdresseLivraison   INT      NOT NULL,
    statut               VARCHAR(30)  NOT NULL DEFAULT 'En attente',
    date                 DATE         NOT NULL DEFAULT (CURRENT_DATE),
    total                DECIMAL(8,2) NOT NULL DEFAULT 0,

    CONSTRAINT pk_commande PRIMARY KEY (idCommande),

    CONSTRAINT ck_cmd_statut CHECK (statut IN (
        'En attente', 'Confirmée', 'Expédiée', 'Livrée', 'Annulée'
    )),

    CONSTRAINT ck_cmd_total CHECK (total >= 0),

    CONSTRAINT fk_cmd_client FOREIGN KEY (idClient)
        REFERENCES Client (idCli),

    CONSTRAINT fk_cmd_adrfac FOREIGN KEY (idAdresseFacturation)
        REFERENCES Adresse (idAdresse),

    CONSTRAINT fk_cmd_adrliv FOREIGN KEY (idAdresseLivraison)
        REFERENCES Adresse (idAdresse)
) ENGINE=InnoDB;

CREATE TABLE ComposeCommande (
    idCommande   INT       NOT NULL,
    idProduit    INT       NOT NULL,
    qteCo        DECIMAL(2,0) NOT NULL,
    prixUnitaire DECIMAL(8,2) NOT NULL,
    CONSTRAINT pk_composecommande PRIMARY KEY (idCommande, idProduit),
    CONSTRAINT ck_cc_qte CHECK (qteCo > 0),
    CONSTRAINT ck_cc_prix CHECK (prixUnitaire > 0),
    CONSTRAINT fk_cc_commande FOREIGN KEY (idCommande)
        REFERENCES Commande (idCommande) ON DELETE CASCADE,
    CONSTRAINT fk_cc_produit FOREIGN KEY (idProduit)
        REFERENCES Produit (idProd)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Reglement
-- ---------------------------------------------------------------------
CREATE TABLE Reglement (
    idReglement   INT AUTO_INCREMENT      NOT NULL,
    reference     VARCHAR(30)  NOT NULL,
    modePaiement  VARCHAR(30)  NOT NULL,
    montant       DECIMAL(8,2) NOT NULL,
    dateReglement DATE         NOT NULL DEFAULT (CURRENT_DATE),
    statut        VARCHAR(30)  NOT NULL DEFAULT 'En attente',
    idCommande    INT      NOT NULL,
    CONSTRAINT pk_reglement PRIMARY KEY (idReglement),
    CONSTRAINT uq_reg_reference UNIQUE (reference),
    CONSTRAINT ck_reg_mode CHECK (modePaiement IN (
        'Carte Bancaire', 'PayPal', 'Virement Bancaire'
    )),
    CONSTRAINT ck_reg_montant CHECK (montant > 0),
    CONSTRAINT ck_reg_statut CHECK (statut IN ('En attente', 'En cours', 'Validé', 'Refusé')),
    CONSTRAINT fk_reg_commande FOREIGN KEY (idCommande)
        REFERENCES Commande (idCommande)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Carte_Bancaire
-- ---------------------------------------------------------------------
CREATE TABLE Carte_Bancaire (
    idCarte      INT AUTO_INCREMENT     NOT NULL,
    idCli        INT     NOT NULL,
    nomTitulaire VARCHAR(30) NOT NULL,
    chiffres     CHAR(4)     NOT NULL,
    dateExp      DATE        NOT NULL,
    type         VARCHAR(30) NOT NULL,
    CONSTRAINT pk_carte PRIMARY KEY (idCarte),
    CONSTRAINT ck_carte_chif CHECK (chiffres REGEXP '^[0-9]{4}$'),
    CONSTRAINT ck_carte_type CHECK (type IN ('Carte Bleue', 'Visa', 'Mastercard')),
    CONSTRAINT fk_carte_cli FOREIGN KEY (idCli)
        REFERENCES Client (idCli) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Reduction
-- ---------------------------------------------------------------------
CREATE TABLE Reduction (
    idReduc   INT AUTO_INCREMENT      NOT NULL,
    idProduit INT       NOT NULL,
    taux      DECIMAL(3,2) NOT NULL,
    dateDebut DATE         NOT NULL,
    dateFin   DATE         NOT NULL,
    CONSTRAINT pk_reduction PRIMARY KEY (idReduc),
    CONSTRAINT ck_red_taux CHECK (taux BETWEEN 0 AND 1),
    CONSTRAINT ck_red_dates CHECK (dateFin >= dateDebut),
    CONSTRAINT fk_red_produit FOREIGN KEY (idProduit)
        REFERENCES Produit (idProd) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Lot / ComposerLot
-- ---------------------------------------------------------------------
CREATE TABLE Lot (
    idLot                INT AUTO_INCREMENT      NOT NULL,
    nomLot               VARCHAR(30)  NOT NULL,
    descriptionLot       VARCHAR(255),
    tauxLot DECIMAL(3,2) NOT NULL DEFAULT 0,
    CONSTRAINT pk_lot PRIMARY KEY (idLot),
    CONSTRAINT ck_lot_tauxlot CHECK (tauxLot BETWEEN 0 AND 1)
) ENGINE=InnoDB;

CREATE TABLE ComposerLot (
    idLot     INT       NOT NULL,
    idProduit INT      NOT NULL,
    qte       DECIMAL(2,0) NOT NULL,
    CONSTRAINT pk_composerlot PRIMARY KEY (idLot, idProduit),
    CONSTRAINT ck_cl_qte CHECK (qte > 0),
    CONSTRAINT fk_cl_lot FOREIGN KEY (idLot)
        REFERENCES Lot (idLot) ON DELETE CASCADE,
    CONSTRAINT fk_cl_produit FOREIGN KEY (idProduit)
        REFERENCES Produit (idProd) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Avis
-- ---------------------------------------------------------------------
CREATE TABLE Avis (
    idAvis      INT AUTO_INCREMENT      NOT NULL,
    idUser      INT       NOT NULL,
    idProduit   INT       NOT NULL,
    note        DECIMAL(1,0) NOT NULL,
    commentaire VARCHAR(400),
    date        DATE         NOT NULL DEFAULT (CURRENT_DATE),
    CONSTRAINT pk_avis PRIMARY KEY (idAvis),
    CONSTRAINT uq_avis_triplet UNIQUE (idAvis, idUser, idProduit),
    CONSTRAINT uq_avis_user_prod UNIQUE (idUser, idProduit),
    CONSTRAINT ck_avis_note CHECK (note BETWEEN 1 AND 5),
    CONSTRAINT fk_avis_user FOREIGN KEY (idUser)
        REFERENCES Utilisateur (idUser) ON DELETE CASCADE,
    CONSTRAINT fk_avis_produit FOREIGN KEY (idProduit)
        REFERENCES Produit (idProd) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- ReponseAvis
-- ---------------------------------------------------------------------
CREATE TABLE ReponseAvis (
    idReponse  INT AUTO_INCREMENT      NOT NULL,
    idAvis     INT       NOT NULL,
    idUserOG   INT      NOT NULL,
    idProduit  INT       NOT NULL,
    idUserRep  INT      NOT NULL,
    texte      VARCHAR(400) NOT NULL,
    dateRep    DATE         NOT NULL DEFAULT (CURRENT_DATE),
    CONSTRAINT pk_reponseavis PRIMARY KEY (idReponse),
    CONSTRAINT fk_rep_avis FOREIGN KEY (idAvis, idUserOG, idProduit)
        REFERENCES Avis (idAvis, idUser, idProduit) ON DELETE CASCADE,
    CONSTRAINT fk_rep_userrep FOREIGN KEY (idUserRep)
        REFERENCES Utilisateur (idUser) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- PhotosProduit
-- ---------------------------------------------------------------------
CREATE TABLE PhotosProduit (
    idPhoto   INT AUTO_INCREMENT     NOT NULL,
    photo     MEDIUMBLOB NOT NULL,
    idProduit INT      NOT NULL,
    CONSTRAINT pk_photosproduit PRIMARY KEY (idPhoto),
    CONSTRAINT fk_photo_produit FOREIGN KEY (idProduit)
        REFERENCES Produit (idProd) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- ProduitApparente
-- ---------------------------------------------------------------------
CREATE TABLE ProduitApparente (
    idProd1  INT NOT NULL,
    idProd2  INT NOT NULL,
    CONSTRAINT pk_prodapparente PRIMARY KEY (idProd1, idProd2),
    CONSTRAINT fk_prodapp_1 FOREIGN KEY (idProd1) REFERENCES Produit (idProd) ON DELETE CASCADE,
    CONSTRAINT fk_prodapp_2 FOREIGN KEY (idProd2) REFERENCES Produit (idProd) ON DELETE CASCADE
) ENGINE=InnoDB;