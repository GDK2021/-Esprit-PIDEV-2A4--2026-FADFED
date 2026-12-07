CREATE DATABASE IF NOT EXISTS web_app CHARACTER SET utf8mb4;
USE web_app;
SET NAMES utf8mb4; -- indispensable pour les emojis et accents

CREATE TABLE IF NOT EXISTS user (
    id_user          INT AUTO_INCREMENT PRIMARY KEY,
    nom              VARCHAR(50)  NOT NULL,
    prenom           VARCHAR(50)  NOT NULL,
    age              INT          NOT NULL,
    genre            VARCHAR(10)  NOT NULL,
    bloodtype        VARCHAR(3)   NOT NULL,
    role             VARCHAR(20)  NOT NULL,
    email            VARCHAR(100) NOT NULL UNIQUE,
    pseudo           VARCHAR(50)  NOT NULL UNIQUE,
    login            VARCHAR(50)  NOT NULL UNIQUE,
    mdp              VARCHAR(255) NOT NULL,
    num_telephone    INT          NOT NULL,
    date_inscription DATE         NOT NULL,
    photo_profil     VARCHAR(255) NULL
);

-- Jardin (map) + suivi personnel (suivi_perso)

-- Jardin : plateau 8x8, une ligne par case OCCUPEE (une case vide n'a pas de ligne).
CREATE TABLE IF NOT EXISTS `map` (
    id_case         INT AUTO_INCREMENT PRIMARY KEY,
    id_user         INT              NOT NULL,
    ligne           TINYINT UNSIGNED NOT NULL,
    colonne         TINYINT UNSIGNED NOT NULL,
    arbre           VARCHAR(30)      NOT NULL,
    date_plantation DATE             NOT NULL,
    CONSTRAINT chk_map_ligne   CHECK (ligne   BETWEEN 1 AND 8),
    CONSTRAINT chk_map_colonne CHECK (colonne BETWEEN 1 AND 8),
    -- chaque utilisateur a son jardin : (1,1) peut exister pour plusieurs users,
    -- mais une seule fois par utilisateur
    CONSTRAINT uq_map_user_cell UNIQUE (id_user, ligne, colonne),
    CONSTRAINT fk_map_user FOREIGN KEY (id_user)
        REFERENCES user (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Suivi personnel : une entrée par utilisateur et par jour.
CREATE TABLE IF NOT EXISTS suivi_perso (
    id_suivi       INT AUTO_INCREMENT PRIMARY KEY,
    id_user        INT          NOT NULL,
    date_suivi     DATE         NOT NULL,
    humeur         TINYINT UNSIGNED NOT NULL,
    heures_sommeil DECIMAL(3,1) NULL,
    eau_verres     TINYINT UNSIGNED NULL,
    note           TEXT         NULL,
    id_case        INT          NULL,
    CONSTRAINT chk_suivi_humeur  CHECK (humeur BETWEEN 1 AND 5),
    CONSTRAINT chk_suivi_sommeil CHECK (heures_sommeil IS NULL OR heures_sommeil BETWEEN 0 AND 24),
    CONSTRAINT chk_suivi_eau     CHECK (eau_verres IS NULL OR eau_verres <= 30),
    CONSTRAINT uq_suivi_user_day UNIQUE (id_user, date_suivi),
    CONSTRAINT fk_suivi_user FOREIGN KEY (id_user)
        REFERENCES user (id_user) ON DELETE CASCADE,
    -- si l'arbre est retiré, l'entrée du suivi est conservée (lien mis à NULL)
    CONSTRAINT fk_suivi_case FOREIGN KEY (id_case)
        REFERENCES `map` (id_case) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Journal des plantations : une ligne par arbre planté, jamais supprimée quand l'arbre est retiré.
-- UNIQUE (id_user, date_plantation) = règle métier « 1 arbre par jour et par utilisateur » :
-- même deux requêtes simultanées ne peuvent pas planter deux arbres le même jour.
CREATE TABLE IF NOT EXISTS plantation (
    id_plantation   INT AUTO_INCREMENT PRIMARY KEY,
    id_user         INT              NOT NULL,
    ligne           TINYINT UNSIGNED NOT NULL,
    colonne         TINYINT UNSIGNED NOT NULL,
    arbre           VARCHAR(30)      NOT NULL,
    date_plantation DATE             NOT NULL,
    CONSTRAINT uq_plantation_user_day UNIQUE (id_user, date_plantation),
    CONSTRAINT fk_plantation_user FOREIGN KEY (id_user)
        REFERENCES user (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Types d'arbres gérés par l'administrateur (back-office). `code` est fixé à la création : c'est la valeur
-- stockée dans map.arbre et plantation.arbre, donc renommer un arbre ne casse pas les jardins existants.
CREATE TABLE IF NOT EXISTS tree_type (
    id_type     INT AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(30)  NOT NULL,
    nom         VARCHAR(40)  NOT NULL,
    icone       VARCHAR(16)  NOT NULL DEFAULT '🌳',
    description VARCHAR(200) NULL,
    actif       TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT uq_tree_type_code UNIQUE (code),
    CONSTRAINT uq_tree_type_nom  UNIQUE (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO tree_type (code, nom, icone, description) VALUES
    ('olivier',    'Olivier',    '🌳', 'Symbole de paix et de patience.'),
    ('palmier',    'Palmier',    '🌴', 'Pour les journées pleines d''énergie.'),
    ('oranger',    'Oranger',    '🍊', 'Un petit rayon de soleil quotidien.'),
    ('citronnier', 'Citronnier', '🍋', 'Frais et tonique, comme un verre d''eau.'),
    ('figuier',    'Figuier',    '🌿', 'Généreux, il récompense la régularité.'),
    ('cypres',     'Cyprès',     '🌲', 'Droit et apaisant, pour les nuits calmes.'),
    ('amandier',   'Amandier',   '🌸', 'Il fleurit en premier : un nouveau départ.'),
    ('grenadier',  'Grenadier',  '🌺', 'Rare et précieux, pour les grandes étapes.');

-- Questions du suivi personnel : l'administrateur modifie leur texte (libellé + aide), pas leur nombre.
CREATE TABLE IF NOT EXISTS suivi_question (
    code    VARCHAR(20)  PRIMARY KEY,
    libelle VARCHAR(80)  NOT NULL,
    aide    VARCHAR(120) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO suivi_question (code, libelle, aide) VALUES
    ('humeur',  'Humeur',            'Comment vous sentez-vous aujourd’hui ?'),
    ('sommeil', 'Heures de sommeil', 'ex. 7.5'),
    ('eau',     'Verres d’eau',      'ex. 6'),
    ('note',    'Note (facultatif)', 'Comment s’est passée votre journée ?');
