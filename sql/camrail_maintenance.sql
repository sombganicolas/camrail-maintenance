-- ============================================================================
-- CAMRAIL - SYSTEME DE GESTION DE MAINTENANCE DES BOGIES
-- Script de création de la base de données
-- Compatible MySQL 5.7+ / MariaDB 10.3+ (XAMPP)
-- ============================================================================

DROP DATABASE IF EXISTS camrail_maintenance;
CREATE DATABASE camrail_maintenance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE camrail_maintenance;

-- ----------------------------------------------------------------------------
-- Table : utilisateurs
-- Gère les comptes et les rôles (Administrateur, Chef d'atelier, Technicien)
-- ----------------------------------------------------------------------------
CREATE TABLE utilisateurs (
    id_utilisateur      INT AUTO_INCREMENT PRIMARY KEY,
    nom_complet         VARCHAR(100)    NOT NULL,
    identifiant         VARCHAR(50)     NOT NULL UNIQUE,
    mot_de_passe        VARCHAR(255)    NOT NULL,          -- haché avec password_hash()
    role                ENUM('Administrateur','Chef section','mécanicien','AHQ','Technicien senior', 'Stagiaire professionnel') NOT NULL DEFAULT 'mécanicien',
    atelier             VARCHAR(100)    DEFAULT NULL,
    actif               TINYINT(1)      NOT NULL DEFAULT 1,
    date_creation       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    derniere_connexion  DATETIME        DEFAULT NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- Table : ateliers (référentiel)
-- ----------------------------------------------------------------------------
CREATE TABLE ateliers (
    id_atelier      INT AUTO_INCREMENT PRIMARY KEY,
    nom_atelier     VARCHAR(100) NOT NULL UNIQUE,
    localisation    VARCHAR(150) DEFAULT NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- Table : locomotives (référentiel du parc suivi)
-- Chaque locomotive possède exactement 2 bogies (cf. table `bogies`)
-- ----------------------------------------------------------------------------
CREATE TABLE locomotives (
    id_locomotive            INT AUTO_INCREMENT PRIMARY KEY,
    numero_locomotive        VARCHAR(50)  NOT NULL UNIQUE,
    type_locomotive           ENUM('BB 1100','CC 2200','CC 2500','CC 2600','CC 3000','CC 3300','CC 3300 AC','Autre') DEFAULT 'Autre',
    date_mise_service    DATE DEFAULT NULL,
    actif                TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- Table : bogies
-- 2 bogies par locomotive (Bogie 1 / Bogie 2). Chaque bogie porte 2 ou 3
-- moteurs et autant d'essieux (cf. tables `moteurs` et `essieux`).
-- ----------------------------------------------------------------------------
CREATE TABLE bogies (
    id_bogie            INT AUTO_INCREMENT PRIMARY KEY,
    id_locomotive        INT NOT NULL,
    position_bogie       ENUM('Bogie 1','Bogie 2') NOT NULL,
    numero_bogie          VARCHAR(50) DEFAULT NULL,
    nombre_moteurs       ENUM('2','3') NOT NULL DEFAULT '2',
    CONSTRAINT fk_bogie_locomotive
        FOREIGN KEY (id_locomotive) REFERENCES locomotives(id_locomotive)
        ON DELETE CASCADE,
    UNIQUE KEY uniq_locomotive_position (id_locomotive, position_bogie)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- Table : moteurs
-- 2 ou 3 moteurs par bogie, avec suivi du numéro entré / sorti lors des échanges
-- ----------------------------------------------------------------------------
CREATE TABLE moteurs (
    id_moteur             INT AUTO_INCREMENT PRIMARY KEY,
    id_bogie               INT NOT NULL,
    position_moteur        TINYINT NOT NULL,                -- 1, 2 ou 3
    numero_moteur_entree   VARCHAR(50) DEFAULT NULL,
    numero_moteur_sortie   VARCHAR(50) DEFAULT NULL,
    CONSTRAINT fk_moteur_bogie
        FOREIGN KEY (id_bogie) REFERENCES bogies(id_bogie)
        ON DELETE CASCADE,
    UNIQUE KEY uniq_bogie_position_moteur (id_bogie, position_moteur)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- Table : essieux
-- 2 ou 3 essieux par bogie (autant que de moteurs), avec suivi entrée / sortie
-- ----------------------------------------------------------------------------
CREATE TABLE essieux (
    id_essieu             INT AUTO_INCREMENT PRIMARY KEY,
    id_bogie               INT NOT NULL,
    position_essieu        TINYINT NOT NULL,                -- 1, 2 ou 3
    numero_essieu_entree   VARCHAR(50) DEFAULT NULL,
    numero_essieu_sortie   VARCHAR(50) DEFAULT NULL,
    CONSTRAINT fk_essieu_bogie
        FOREIGN KEY (id_bogie) REFERENCES bogies(id_bogie)
        ON DELETE CASCADE,
    UNIQUE KEY uniq_bogie_position_essieu (id_bogie, position_essieu)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- Table : interventions
-- Table centrale : chaque ligne = une visite d'atelier d'une locomotive.
-- Une locomotive a 2 bogies, et 4 (Bo-Bo, bogies à 2 moteurs) ou 6 (Co-Co,
-- bogies à 3 moteurs) moteurs / essieux au total. On trace le numéro de
-- chaque pièce à l'ENTRÉE dans l'atelier, puis à la SORTIE une fois
-- l'intervention terminée (la pièce ressortie n'est pas forcément la même
-- que celle entrée, en cas d'échange standard).
-- ----------------------------------------------------------------------------
CREATE TABLE interventions (
    id_intervention        INT AUTO_INCREMENT PRIMARY KEY,
    date_intervention      DATE NOT NULL,                     -- date d'entrée de la locomotive à l'atelier
    date_sortie_locomotive DATE DEFAULT NULL,                 -- date de sortie de la locomotive de l'atelier
    numero_locomotive      VARCHAR(50)  NOT NULL,
    nombre_moteurs_bogie   ENUM('2','3') NOT NULL DEFAULT '2', -- bogies à 2 moteurs (Bo-Bo, 4 au total) ou 3 (Co-Co, 6 au total)
    type_maintenance       ENUM('Préventive','Corrective','Curative','Inspection') NOT NULL,
    atelier                VARCHAR(100) NOT NULL,
    element_concerne       ENUM('Bogie','Essieu','Roue','Boîte d''essieu','Mèche lubrifiante','Moteur','Radiateur','Suspension','Frein','semelle','Autre') NOT NULL,

    -- Bogies : 2 par locomotive, entrée et sortie
    numero_bogie_entree_1  VARCHAR(50) DEFAULT NULL,
    numero_bogie_entree_2  VARCHAR(50) DEFAULT NULL,
    numero_bogie_sortie_1  VARCHAR(50) DEFAULT NULL,
    numero_bogie_sortie_2  VARCHAR(50) DEFAULT NULL,

    -- Moteurs : 4 ou 6 par locomotive, entrée et sortie
    numero_moteur_entree_1 VARCHAR(50) DEFAULT NULL,
    numero_moteur_entree_2 VARCHAR(50) DEFAULT NULL,
    numero_moteur_entree_3 VARCHAR(50) DEFAULT NULL,
    numero_moteur_entree_4 VARCHAR(50) DEFAULT NULL,
    numero_moteur_entree_5 VARCHAR(50) DEFAULT NULL,
    numero_moteur_entree_6 VARCHAR(50) DEFAULT NULL,
    numero_moteur_sortie_1 VARCHAR(50) DEFAULT NULL,
    numero_moteur_sortie_2 VARCHAR(50) DEFAULT NULL,
    numero_moteur_sortie_3 VARCHAR(50) DEFAULT NULL,
    numero_moteur_sortie_4 VARCHAR(50) DEFAULT NULL,
    numero_moteur_sortie_5 VARCHAR(50) DEFAULT NULL,
    numero_moteur_sortie_6 VARCHAR(50) DEFAULT NULL,

    -- Essieux : 4 ou 6 par locomotive, entrée et sortie
    numero_essieu_entree_1 VARCHAR(50) DEFAULT NULL,
    numero_essieu_entree_2 VARCHAR(50) DEFAULT NULL,
    numero_essieu_entree_3 VARCHAR(50) DEFAULT NULL,
    numero_essieu_entree_4 VARCHAR(50) DEFAULT NULL,
    numero_essieu_entree_5 VARCHAR(50) DEFAULT NULL,
    numero_essieu_entree_6 VARCHAR(50) DEFAULT NULL,
    numero_essieu_sortie_1 VARCHAR(50) DEFAULT NULL,
    numero_essieu_sortie_2 VARCHAR(50) DEFAULT NULL,
    numero_essieu_sortie_3 VARCHAR(50) DEFAULT NULL,
    numero_essieu_sortie_4 VARCHAR(50) DEFAULT NULL,
    numero_essieu_sortie_5 VARCHAR(50) DEFAULT NULL,
    numero_essieu_sortie_6 VARCHAR(50) DEFAULT NULL,

    nature_anomalie        TEXT NOT NULL,
    intervention_realisee  TEXT NOT NULL,
    technicien_responsable VARCHAR(100) NOT NULL,
    statut                 ENUM('Terminé','En cours','En attente') NOT NULL DEFAULT 'En attente',
    observations            TEXT DEFAULT NULL,
    id_utilisateur_saisie   INT DEFAULT NULL,                  -- utilisateur ayant saisi l'enregistrement
    date_creation           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_intervention_utilisateur
        FOREIGN KEY (id_utilisateur_saisie) REFERENCES utilisateurs(id_utilisateur)
        ON DELETE SET NULL,
    INDEX idx_date (date_intervention),
    INDEX idx_locomotive (numero_locomotive),
    INDEX idx_element (element_concerne),
    INDEX idx_type (type_maintenance),
    INDEX idx_technicien (technicien_responsable),
    INDEX idx_statut (statut)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- Table : journal_activite (traçabilité des actions)
-- ----------------------------------------------------------------------------
CREATE TABLE journal_activite (
    id_log          INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur  INT DEFAULT NULL,
    action          VARCHAR(50) NOT NULL,       -- CONNEXION, CREATION, MODIFICATION, SUPPRESSION, EXPORT
    detail          VARCHAR(255) DEFAULT NULL,
    date_action     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id_utilisateur)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- DONNEES D'EXEMPLE
-- ============================================================================

-- Ateliers
INSERT INTO ateliers (nom_atelier, localisation) VALUES
('Atelier Mécanique', 'Douala - Bassa');

-- Utilisateurs (comptes de démonstration)
-- Le mot de passe est inséré ici avec une valeur temporaire NON UTILISABLE.
-- >>> IMPORTANT : exécutez UNE FOIS le script "config/init_demo_users.php"
--     dans votre navigateur après l'import de ce fichier. Il calcule de vrais
--     hachages bcrypt (password_hash) et les enregistre pour les 3 comptes.
--     Mot de passe de démo pour les 3 comptes : camrail2026
INSERT INTO utilisateurs (nom_complet, identifiant, mot_de_passe, role, atelier) VALUES
('NDJIOH Ferdinand',    'admin',        'A_HACHER', 'Administrateur', 'Atelier Mécanique'),
('BEHALAL Dominique',      'chef.section1', 'A_HACHER', 'Chef section',    'Atelier Mécanique'),
('NDONGO Philippe',  'chef.section2',  'A_HACHER', 'Chef section',      'Atelier Mécanique');

-- Bogies suivis
INSERT INTO locomotives (numero_locomotive, type_locomotive, date_mise_service) VALUES
('CC 2503', 'CC 2500', '2026-08-04'),
('CC 2605', 'CC 2600', '2026-08-05'),
('BB 1117', 'BB 1100', '2026-08-07');

-- Bogies (2 par locomotive) --------------------------------------------------
INSERT INTO bogies (id_locomotive, position_bogie, numero_bogie, nombre_moteurs) VALUES
(1, 'Bogie 1', 'ORBO 000067', '3'),
(1, 'Bogie 2', 'ORBO 000068', '3'),
(2, 'Bogie 1', 'ORBO 000060', '3'),
(2, 'Bogie 2', 'ORBO 000061', '3'),
(3, 'Bogie 1', 'ORBO 001640', '2'),
(3, 'Bogie 2', 'ORBO 001641', '2');

-- Moteurs (2 ou 3 par bogie, selon `nombre_moteurs`) -------------------------
INSERT INTO moteurs (id_bogie, position_moteur, numero_moteur_entree, numero_moteur_sortie) VALUES
(1, 1, 'ORMT 000133', NULL), (1, 2, 'ORMT 000134', NULL), (1, 3, 'ORMT 000135', NULL),
(2, 1, 'ORMT 000136', NULL), (2, 2, 'ORMT 000137', NULL), (2, 3, 'ORMT 000138', NULL),
(3, 1, 'ORMT 000083', NULL), (3, 2, 'ORMT 000084', NULL), (3, 3, 'ORMT 000085', NULL),
(4, 1, 'ORMT 000086', NULL), (4, 2, 'ORMT 000087', NULL), (4, 3, 'ORMT 000088', NULL),
(5, 1, 'MTC 20083', NULL), (5, 2, 'MTC 20084', NULL),
(6, 1, 'MTC 20085', NULL), (6, 2, 'MTC 20086', NULL);

-- Essieux (autant que de moteurs par bogie) ----------------------------------
INSERT INTO essieux (id_bogie, position_essieu, numero_essieu_entree, numero_essieu_sortie) VALUES
(1, 1, 'ORES 002378', NULL), (1, 2, 'ORES 002379', NULL), (1, 3, 'ORES 002380', NULL),
(2, 1, 'ORES 002381', NULL), (2, 2, 'ORES 002382', NULL), (2, 3, 'ORES 002383', NULL),
(3, 1, 'ORES 002598', NULL), (3, 2, 'ORES 002599', NULL), (3, 3, 'ORES 002600', NULL),
(4, 1, 'ORES 002601', NULL), (4, 2, 'ORES 002602', NULL), (4, 3, 'ORES 002603', NULL),
(5, 1, 'ORES 001769', NULL), (5, 2, 'ORES 001770', NULL),
(6, 1, 'ORES 001771', NULL), (6, 2, 'ORES 001772', NULL);

-- Interventions d'exemple (historique sur plusieurs mois pour permettre l'analyse)
INSERT INTO interventions
(date_intervention, numero_locomotive, nombre_moteurs_bogie, type_maintenance, atelier, element_concerne, nature_anomalie, intervention_realisee, technicien_responsable, statut, observations, id_utilisateur_saisie)
VALUES
('2026-02-04','CC 2503','3','Préventive','Atelier Mécanique Douala','Roue','Usure normale de la bande de roulement','Reprofilage de la roue','BEHALAL Dominique','Terminé','RAS',3),
('2026-02-18','CC 3304 AC','3','Corrective','Atelier Mécanique Douala','Boîte d''essieu','Surchauffe détectée au contrôle thermique','Remplacement du roulement','NYANTCHOU Blaise','Terminé','Contrôle vibratoire OK après intervention',2),
('2026-03-02','CC 3002','3','Inspection','Atelier Mécanique Douala','Frein','Contrôle périodique','Vérification garnitures de frein','KAMGA Chilot','Terminé','Garnitures à 60% - à surveiller',3),
('2026-03-15','CC 2605','3','Curative','Atelier Mécanique Douala','Suspension','Rupture d''un ressort de suspension','Remplacement du ressort','NDONGO Philippe','Terminé','Cause probable : fatigue matériau',2),
('2026-03-28','CC 3001','3','Préventive','Atelier Mécanique Douala','Mèche lubrifiante','Contrôle de routine','Remplacement de la mèche lubrifiante','KAMGA Chilot','Terminé','RAS',3),
('2026-04-06','BB 1117','2','Corrective','Atelier Mécanique Douala','Boîte d''essieu','Bruit anormal au roulement','Remplacement complet de la boîte d''essieu','NYANTCHOU Blaise','Terminé','Pièce défaillante envoyée au labo',3),
('2026-04-19','CC 2502','3','Inspection','Atelier Mécanique Douala','Essieu','Contrôle par ultrasons','Contrôle non destructif réalisé','SALI','Terminé','Aucune fissure détectée',2),
('2026-05-03','CC 3308 AC','3','Préventive','Atelier Mécanique Douala','Roue','Usure normale','Reprofilage de la roue','SALI','Terminé','RAS',3),
('2026-05-21','BB 1116','2','Corrective','Atelier Mécanique Douala','Frein','Perte d''efficacité au freinage','Purge et remplacement des garnitures','KAMGA Chilot','Terminé','Essai de freinage concluant',2),
('2026-06-02','CC 3004','3','Curative','Atelier Mécanique Douala','Moteur','Vibration anormale à haute vitesse','Diagnostic et équilibrage','NDONGO Philippe','Terminé','Equilibrage dynamique effectué',3),
('2026-06-14','CC 2501','3','Inspection','Atelier Mécanique Douala','Bogie','Contrôle général périodique','Inspection visuelle et mesures géométriques','NYANTCHOU Blaise','Terminé','Conforme',3),
('2026-06-30','CC 3302 AC','3','Préventive','Atelier Mécanique Douala','Boîte d''essieu','Contrôle de routine','Graissage et contrôle jeu','KAMGA Chilot','Terminé','RAS',2),
('2026-07-08','CC 3009','3','Corrective','Atelier Mécanique Douala','Suspension','Amortisseur défaillant','Remplacement de l''amortisseur','SALI','En cours','Pièce de rechange en commande',2),
('2026-07-19','BB 1118','2','Curative','Atelier Mécanique Douala','Radiateur','Fuite de liquide de refroidissement','Réparation du circuit de refroidissement','NYANTCHOU Blaise','Terminé','Test d''étanchéité OK',3),
('2026-08-01','BB 1119','2','Préventive','Atelier Mécanique Douala','Essieu','Contrôle géométrique périodique','Alignement de l''essieu','NYANTCHOU Blaise','Terminé','RAS',3),
('2026-08-12','CC 2504','3','Corrective','Atelier Mécanique Douala','Roue','Méplat détecté sur la roue','Reprofilage d''urgence','NDONGO Philippe','Terminé','Surveillance renforcée recommandée',3),
('2026-08-20','CC 3005','3','Inspection','Atelier Mécanique Douala','Frein','Contrôle périodique','Vérification garnitures et disques','BEHALAL Dominique','En cours',NULL,2),
('2026-08-25','CC 3305','3','Corrective','Atelier Mécanique Douala','Boîte d''essieu','Surchauffe récurrente','Remplacement du roulement + contrôle lubrification','BEHALAL Dominique','En attente','Pièce en attente de livraison',2);
