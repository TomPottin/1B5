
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
    idUser     CHAR(8)      NOT NULL,
    email      VARCHAR(30)  NOT NULL,
    mdpHashed  VARCHAR(255) NOT NULL,
    typeUser   CHAR(6)      NOT NULL DEFAULT 'normal',
    CONSTRAINT pk_utilisateur PRIMARY KEY (idUser),
    CONSTRAINT uq_user_email UNIQUE (email),
    CONSTRAINT ck_user_email CHECK (email LIKE '%_@_%._%'),
    CONSTRAINT ck_user_type CHECK (typeUser IN ('admin', 'normal'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Adresse
-- ---------------------------------------------------------------------
CREATE TABLE Adresse (
    idAdresse  CHAR(8)      NOT NULL,
    pays       VARCHAR(45)  NOT NULL,
    ville      VARCHAR(163) NOT NULL,
    codePostal CHAR(5)      NOT NULL,
    rue        VARCHAR(50)  NOT NULL,
    numero     VARCHAR(4)   NOT NULL,
    cplt       VARCHAR(100),
    CONSTRAINT pk_adresse PRIMARY KEY (idAdresse),
    CONSTRAINT ck_adresse_cp CHECK (codePostal REGEXP '^[0-9]{5}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Client
-- ---------------------------------------------------------------------
CREATE TABLE Client (
    idCli                CHAR(8)      NOT NULL,
    civilite             CHAR(1)      NOT NULL,
    nom                  VARCHAR(30)  NOT NULL,
    prenom               VARCHAR(30)  NOT NULL,
    telephone            CHAR(10),
    pointsFidelite       DECIMAL(8,0) NOT NULL DEFAULT 0,
    idAdresseFacturation CHAR(8),
    idAdresseLivraison   CHAR(8),
    idUser               CHAR(8)      NOT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Categorie
-- ---------------------------------------------------------------------
CREATE TABLE Categorie (
    idCat    CHAR(8)     NOT NULL,
    nomCat   VARCHAR(30) NOT NULL,
    idParent CHAR(8),
    CONSTRAINT pk_categorie PRIMARY KEY (idCat),
    CONSTRAINT uq_categorie_nom UNIQUE (nomCat),
    CONSTRAINT ck_cat_parent CHECK (idParent IS NULL OR idParent <> idCat),
    CONSTRAINT fk_cat_parent FOREIGN KEY (idParent)
        REFERENCES Categorie (idCat) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Produit
-- ---------------------------------------------------------------------
CREATE TABLE Produit (
    idProd  CHAR(8)       NOT NULL,
    nomP    VARCHAR(30)   NOT NULL,
    marque  VARCHAR(10)   NOT NULL,
    prix    DECIMAL(8,2)  NOT NULL,
    tag     VARCHAR(10)   NOT NULL DEFAULT 'base',
    stock   DECIMAL(4,0)  NOT NULL DEFAULT 0,
    infos   JSON,
    idCat   CHAR(8)       NOT NULL,
    CONSTRAINT pk_produit PRIMARY KEY (idProd),
    CONSTRAINT ck_prod_marque CHECK (marque IN ('Héritage', 'Prestige', 'Apprenti')),
    CONSTRAINT ck_prod_prix CHECK (prix > 0),
    CONSTRAINT ck_prod_tag CHECK (tag IN ('soldes', 'nouveautes', 'selection', 'base')),
    CONSTRAINT ck_prod_stock CHECK (stock >= 0),
    CONSTRAINT ck_prod_infos CHECK (infos IS NULL OR JSON_VALID(infos)),
    CONSTRAINT fk_prod_cat FOREIGN KEY (idCat)
        REFERENCES Categorie (idCat) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Panier
-- ---------------------------------------------------------------------
CREATE TABLE Panier (
    idPanier CHAR(8) NOT NULL,
    idCli    CHAR(8) NOT NULL,
    CONSTRAINT pk_panier PRIMARY KEY (idPanier),
    CONSTRAINT uq_panier_cli UNIQUE (idCli),
    CONSTRAINT fk_panier_cli FOREIGN KEY (idCli)
        REFERENCES Client (idCli) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ComposePanier (
    idPanier  CHAR(8)      NOT NULL,
    idProduit CHAR(8)      NOT NULL,
    qtePa     DECIMAL(2,0) NOT NULL,
    CONSTRAINT pk_composepanier PRIMARY KEY (idPanier, idProduit),
    CONSTRAINT ck_cp_qte CHECK (qtePa > 0),
    CONSTRAINT fk_cp_panier FOREIGN KEY (idPanier)
        REFERENCES Panier (idPanier) ON DELETE CASCADE,
    CONSTRAINT fk_cp_produit FOREIGN KEY (idProduit)
        REFERENCES Produit (idProd) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Commande
-- ---------------------------------------------------------------------
CREATE TABLE Commande (
    idCommande           CHAR(8)      NOT NULL,
    idClient             CHAR(8)      NOT NULL,
    idAdresseFacturation CHAR(8)      NOT NULL,
    idAdresseLivraison   CHAR(8)      NOT NULL,
    statut               VARCHAR(30)  NOT NULL DEFAULT 'En attente',
    date                 DATE         NOT NULL DEFAULT (CURRENT_DATE),
    total                DECIMAL(8,2) NOT NULL DEFAULT 0,

    CONSTRAINT pk_commande PRIMARY KEY (idCommande),

    CONSTRAINT ck_cmd_statut CHECK (statut IN (
        'En attente', 'Confirmée', 'Expédiée', 'Livrée', 'Annulée'
    )),

    CONSTRAINT ck_cmd_total CHECK (total >= 0),

    CONSTRAINT fk_cmd_client FOREIGN KEY (idClient)
        REFERENCES Client (idCli) ON DELETE RESTRICT,

    CONSTRAINT fk_cmd_adrfac FOREIGN KEY (idAdresseFacturation)
        REFERENCES Adresse (idAdresse) ON DELETE RESTRICT,

    CONSTRAINT fk_cmd_adrliv FOREIGN KEY (idAdresseLivraison)
        REFERENCES Adresse (idAdresse) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ComposeCommande (
    idCommande   CHAR(8)      NOT NULL,
    idProduit    CHAR(8)      NOT NULL,
    qteCo        DECIMAL(2,0) NOT NULL,
    prixUnitaire DECIMAL(8,2) NOT NULL,
    CONSTRAINT pk_composecommande PRIMARY KEY (idCommande, idProduit),
    CONSTRAINT ck_cc_qte CHECK (qteCo > 0),
    CONSTRAINT ck_cc_prix CHECK (prixUnitaire > 0),
    CONSTRAINT fk_cc_commande FOREIGN KEY (idCommande)
        REFERENCES Commande (idCommande) ON DELETE CASCADE,
    CONSTRAINT fk_cc_produit FOREIGN KEY (idProduit)
        REFERENCES Produit (idProd) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Reglement
-- ---------------------------------------------------------------------
CREATE TABLE Reglement (
    idReglement   CHAR(8)      NOT NULL,
    reference     VARCHAR(30)  NOT NULL,
    modePaiement  VARCHAR(30)  NOT NULL,
    montant       DECIMAL(8,2) NOT NULL,
    dateReglement DATE         NOT NULL DEFAULT (CURRENT_DATE),
    statut        VARCHAR(30)  NOT NULL DEFAULT 'En attente',
    idCommande    CHAR(8)      NOT NULL,
    CONSTRAINT pk_reglement PRIMARY KEY (idReglement),
    CONSTRAINT uq_reg_reference UNIQUE (reference),
    CONSTRAINT ck_reg_mode CHECK (modePaiement IN (
        'Carte Bancaire', 'PayPal', 'Virement Bancaire'
    )),
    CONSTRAINT ck_reg_montant CHECK (montant > 0),
    CONSTRAINT ck_reg_statut CHECK (statut IN ('En attente', 'En cours', 'Validé', 'Refusé')),
    CONSTRAINT fk_reg_commande FOREIGN KEY (idCommande)
        REFERENCES Commande (idCommande) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Carte_Bancaire
-- ---------------------------------------------------------------------
CREATE TABLE Carte_Bancaire (
    idCarte      CHAR(8)     NOT NULL,
    idCli        CHAR(8)     NOT NULL,
    nomTitulaire VARCHAR(30) NOT NULL,
    chiffres     CHAR(4)     NOT NULL,
    dateExp      DATE        NOT NULL,
    type         VARCHAR(30) NOT NULL,
    CONSTRAINT pk_carte PRIMARY KEY (idCarte),
    CONSTRAINT ck_carte_chif CHECK (chiffres REGEXP '^[0-9]{4}$'),
    CONSTRAINT ck_carte_type CHECK (type IN ('Carte Bleue', 'Visa', 'Mastercard')),
    CONSTRAINT fk_carte_cli FOREIGN KEY (idCli)
        REFERENCES Client (idCli) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Reduction
-- ---------------------------------------------------------------------
CREATE TABLE Reduction (
    idReduc   CHAR(8)      NOT NULL,
    idProduit CHAR(8)      NOT NULL,
    taux      DECIMAL(3,2) NOT NULL,
    dateDebut DATE         NOT NULL,
    dateFin   DATE         NOT NULL,
    CONSTRAINT pk_reduction PRIMARY KEY (idReduc),
    CONSTRAINT ck_red_taux CHECK (taux BETWEEN 0 AND 1),
    CONSTRAINT ck_red_dates CHECK (dateFin >= dateDebut),
    CONSTRAINT fk_red_produit FOREIGN KEY (idProduit)
        REFERENCES Produit (idProd) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Lot / ComposerLot
-- ---------------------------------------------------------------------
CREATE TABLE Lot (
    idLot                CHAR(8)      NOT NULL,
    nomLot               VARCHAR(30)  NOT NULL,
    descriptionLot       VARCHAR(255),
    pourcentageReduction DECIMAL(3,2) NOT NULL DEFAULT 0,
    CONSTRAINT pk_lot PRIMARY KEY (idLot),
    CONSTRAINT ck_lot_taux CHECK (pourcentageReduction BETWEEN 0 AND 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ComposerLot (
    idLot     CHAR(8)      NOT NULL,
    idProduit CHAR(8)      NOT NULL,
    qte       DECIMAL(2,0) NOT NULL,
    CONSTRAINT pk_composerlot PRIMARY KEY (idLot, idProduit),
    CONSTRAINT ck_cl_qte CHECK (qte > 0),
    CONSTRAINT fk_cl_lot FOREIGN KEY (idLot)
        REFERENCES Lot (idLot) ON DELETE CASCADE,
    CONSTRAINT fk_cl_produit FOREIGN KEY (idProduit)
        REFERENCES Produit (idProd) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Avis
-- ---------------------------------------------------------------------
CREATE TABLE Avis (
    idAvis      CHAR(8)      NOT NULL,
    idUser      CHAR(8)      NOT NULL,
    idProduit   CHAR(8)      NOT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- ReponseAvis
-- ---------------------------------------------------------------------
CREATE TABLE ReponseAvis (
    idReponse  CHAR(8)      NOT NULL,
    idAvis     CHAR(8)      NOT NULL,
    idUserOG   CHAR(8)      NOT NULL,
    idProduit  CHAR(8)      NOT NULL,
    idUserRep  CHAR(8)      NOT NULL,
    texte      VARCHAR(400) NOT NULL,
    dateRep    DATE         NOT NULL DEFAULT (CURRENT_DATE),
    CONSTRAINT pk_reponseavis PRIMARY KEY (idReponse),
    CONSTRAINT fk_rep_avis FOREIGN KEY (idAvis, idUserOG, idProduit)
        REFERENCES Avis (idAvis, idUser, idProduit) ON DELETE CASCADE,
    CONSTRAINT fk_rep_userrep FOREIGN KEY (idUserRep)
        REFERENCES Utilisateur (idUser) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- PhotosProduit
-- ---------------------------------------------------------------------
CREATE TABLE PhotosProduit (
    idPhoto   CHAR(8)     NOT NULL,
    photo     MEDIUMBLOB NOT NULL,
    idProduit CHAR(8)     NOT NULL,
    CONSTRAINT pk_photosproduit PRIMARY KEY (idPhoto),
    CONSTRAINT fk_photo_produit FOREIGN KEY (idProduit)
        REFERENCES Produit (idProd) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
