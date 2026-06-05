CREATE DATABASE IF NOT EXISTS uber_cueillette
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE uber_cueillette;

-- ============================================================
-- Table : agriculteur
-- Stocke les informations des agriculteurs inscrits
-- ============================================================
CREATE TABLE agriculteur (
    id_agriculteur   INT AUTO_INCREMENT PRIMARY KEY,
    nom              VARCHAR(50)  NOT NULL,
    prenom           VARCHAR(50)  NOT NULL,
    cin              CHAR(8)      NOT NULL UNIQUE,
    email            VARCHAR(100) NOT NULL UNIQUE,
    adresse          VARCHAR(200) NOT NULL,
    pseudo           VARCHAR(50)  NOT NULL UNIQUE,
    mot_de_passe     VARCHAR(255) NOT NULL,
    date_inscription DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Table : ouvrier
-- Stocke les informations des ouvriers inscrits
-- ============================================================
CREATE TABLE ouvrier (
    id_ouvrier       INT AUTO_INCREMENT PRIMARY KEY,
    nom              VARCHAR(50)  NOT NULL,
    prenom           VARCHAR(50)  NOT NULL,
    cin              CHAR(8)      NOT NULL UNIQUE,
    email            VARCHAR(100) NOT NULL UNIQUE,
    photo            VARCHAR(200) NOT NULL,
    description      TEXT,
    pseudo           VARCHAR(50)  NOT NULL UNIQUE,
    mot_de_passe     VARCHAR(255) NOT NULL,
    date_inscription DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Table : offre
-- Stocke les offres de récolte publiées par les agriculteurs
-- ============================================================
CREATE TABLE offre (
    id_offre              INT AUTO_INCREMENT PRIMARY KEY,
    id_agriculteur        INT          NOT NULL,
    type_fruit            VARCHAR(50)  NOT NULL,
    gouvernorat           VARCHAR(50)  NOT NULL,
    adresse_recolte       VARCHAR(200) NOT NULL,
    date_debut            DATE         NOT NULL,
    date_fin              DATE         NOT NULL,
    nb_ouvriers_demandes  INT          NOT NULL,
    prix_journee          DECIMAL(8,2) NOT NULL,
    date_limite_postul    DATE         NOT NULL,
    statut                ENUM('ouverte', 'cloturee') NOT NULL DEFAULT 'ouverte',
    date_publication      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_offre_agriculteur
        FOREIGN KEY (id_agriculteur)
        REFERENCES agriculteur(id_agriculteur)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- Table : candidature
-- Stocke les candidatures des ouvriers aux offres
-- ============================================================
CREATE TABLE candidature (
    id_candidature   INT AUTO_INCREMENT PRIMARY KEY,
    id_offre         INT      NOT NULL,
    id_ouvrier       INT      NOT NULL,
    date_postulation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decision         ENUM('en_cours', 'acceptee', 'refusee') NOT NULL DEFAULT 'en_cours',

    -- Un ouvrier ne peut postuler qu'une seule fois par offre
    UNIQUE KEY uq_candidature (id_offre, id_ouvrier),

    CONSTRAINT fk_cand_offre
        FOREIGN KEY (id_offre)
        REFERENCES offre(id_offre)
        ON DELETE CASCADE,

    CONSTRAINT fk_cand_ouvrier
        FOREIGN KEY (id_ouvrier)
        REFERENCES ouvrier(id_ouvrier)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- Table : evaluation
-- Stocke les notes et commentaires donnés par l'agriculteur
-- après la fin du chantier
-- ============================================================
CREATE TABLE evaluation (
    id_evaluation  INT AUTO_INCREMENT PRIMARY KEY,
    id_offre       INT          NOT NULL,
    id_ouvrier     INT          NOT NULL,
    note           TINYINT      NOT NULL CHECK (note >= 0 AND note <= 10),
    commentaire    TEXT,
    remuneration   DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    date_eval      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- Une seule évaluation par ouvrier par chantier
    UNIQUE KEY uq_evaluation (id_offre, id_ouvrier),

    CONSTRAINT fk_eval_offre
        FOREIGN KEY (id_offre)
        REFERENCES offre(id_offre)
        ON DELETE CASCADE,

    CONSTRAINT fk_eval_ouvrier
        FOREIGN KEY (id_ouvrier)
        REFERENCES ouvrier(id_ouvrier)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- Données de test (optionnelles - pour tester rapidement)
-- ============================================================

-- Agriculteurs de test (mots de passe : Azerty123$)
INSERT INTO agriculteur (nom, prenom, cin, email, adresse, pseudo, mot_de_passe) VALUES
('Hammami',  'Moez',   '12345678', 'moez.hammami@gmail.com',  '12 Rue de la Paix, Tunis',    'MoezH',    '$2y$10$66k9fcAdahoLe.qEC7iyCupDtlNDXo/ReaJNMnrvMX94CzIDn30ly'),
('Trabelsi', 'Sami',   '87654321', 'sami.trabelsi@gmail.com', '5 Avenue Habib Bourguiba, Sfax', 'SamiT', '$2y$10$HHt.VD4QUosy7Oby1IblFOOjDoLSWpkRuLJvziuwZQrsO9o4mhWWS'),
('BenAli',   'Lamia',  '11223344', 'lamia.benali@gmail.com',  '8 Rue Ibn Khaldoun, Sousse',  'LamiaB',   '$2y$10$J2Fs6OGLqZ.IUjnjBKwTmu4F/n5r6S2ACq0w7awkgQWqGVG1SwfLK');

-- Ouvriers de test
INSERT INTO ouvrier (nom, prenom, cin, email, photo, description, pseudo, mot_de_passe) VALUES
('Bouali',   'Sarra',   '55667788', 'sarra.bouali@gmail.com',   'photos/sarra.jpg',   'Ouvrière expérimentée, 5 ans dans la récolte des olives.',  'SarraB',   '$2y$10$rPk1FXzjFULLvv3Qfs8bouVuw/5QPxBSRT2m1n3n5aN3PIKNFJRzG'),
('Dhieb',    'Faouzi',  '99887766', 'faouzi.dhieb@gmail.com',   'photos/faouzi.jpg',  'Disponible pour toute la saison, habitué aux agrumes.',      'FaouziD',  '$2y$10$NVNl0oilqnJhVDLeSLaf8ODuCH/Hp/Guo6KsF5yFj8xyaSGCAHLMS'),
('Jebali',   'Taoufik', '44556677', 'taoufik.jebali@gmail.com', 'photos/taoufik.jpg', 'Bonne condition physique, sérieux et ponctuel.',             'TaoufikJ',  '$2y$10$ANrSsdgSRrPsGqTd46jOO.zAILZuFr5hvvBFLRTwbK36ytArWjEty');

-- Offres de test
INSERT INTO offre (id_agriculteur, type_fruit, gouvernorat, adresse_recolte, date_debut, date_fin, nb_ouvriers_demandes, prix_journee, date_limite_postul, statut) VALUES
(1, 'Olives',  'Sfax',    'Route de Graiba Km 12, Sfax',      '2026-10-15', '2026-11-15', 5,  30.00, '2026-10-10', 'ouverte'),
(1, 'Agrumes', 'Nabeul',  'Cite Erriadh, Nabeul',             '2026-12-01', '2026-12-20', 3,  35.00, '2026-11-25', 'ouverte'),
(2, 'Tomates', 'Kairouan','Ferme Trabelsi, route de Haffouz', '2026-07-01', '2026-07-20', 8,  25.00, '2026-06-25', 'ouverte'),
(3, 'Olives',  'Sousse',  'Zone agricole Kalaa Kebira',       '2026-10-20', '2026-11-10', 4,  28.00, '2026-10-15', 'ouverte');

-- Candidatures de test
INSERT INTO candidature (id_offre, id_ouvrier, decision) VALUES
(1, 1, 'acceptee'),
(1, 2, 'en_cours'),
(2, 3, 'en_cours'),
(3, 1, 'refusee'),
(3, 2, 'acceptee');


