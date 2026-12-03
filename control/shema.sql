CREATE DATABASE IF NOT EXISTS web_app CHARACTER SET utf8mb4;
USE web_app;
SET NAMES utf8mb4;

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

CREATE TABLE IF NOT EXISTS publication (
    id_publication    INT AUTO_INCREMENT PRIMARY KEY,
    id_user           INT          NOT NULL,
    titre             VARCHAR(150) NOT NULL,
    contenu           TEXT         NOT NULL,
    date_publication  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME     NULL,
    CONSTRAINT fk_publication_user
        FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS commentaire (
    id_commentaire   INT AUTO_INCREMENT PRIMARY KEY,
    id_publication   INT      NOT NULL,
    id_user          INT      NOT NULL,
    contenu          TEXT     NOT NULL,
    date_commentaire DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_commentaire_publication
        FOREIGN KEY (id_publication) REFERENCES publication(id_publication) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_commentaire_user
        FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Jardin : types d'arbres, maps, arbres vivants, suivi personnel, journal des plantations

CREATE TABLE IF NOT EXISTS tree_type (
    id_type       INT AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(30)  NOT NULL,
    nom           VARCHAR(40)  NOT NULL,
    icone         VARCHAR(16)  NOT NULL DEFAULT '🌳',
    image         VARCHAR(255) NULL,
    description   VARCHAR(200) NULL,
    rarete        ENUM('commun','rare','epique') NOT NULL DEFAULT 'commun',
    tag_bienetre  VARCHAR(20)  NULL,
    actif         TINYINT(1)   NOT NULL DEFAULT 1,
    date_creation DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_tree_type_code UNIQUE (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO tree_type (code, nom, icone, description, rarete, tag_bienetre) VALUES
    ('olivier',    'Olivier',    '🌳', 'Symbole de paix et de patience.',            'commun', 'serenite'),
    ('palmier',    'Palmier',    '🌴', 'Pour les journées pleines d\'énergie.',      'commun', 'energie'),
    ('oranger',    'Oranger',    '🍊', 'Un petit rayon de soleil quotidien.',         'commun', 'humeur'),
    ('citronnier', 'Citronnier', '🍋', 'Frais et tonique, comme un verre d\'eau.',   'commun', 'hydratation'),
    ('figuier',    'Figuier',    '🌿', 'Généreux, il récompense la régularité.',      'commun', 'serenite'),
    ('cypres',     'Cyprès',     '🌲', 'Droit et apaisant, pour les nuits calmes.',   'rare',   'sommeil'),
    ('amandier',   'Amandier',   '🌸', 'Il fleurit en premier : un nouveau départ.',  'rare',   'humeur'),
    ('grenadier',  'Grenadier',  '🌺', 'Rare et précieux, pour les grandes étapes.',  'epique', 'serenite');

-- Une seule map active à la fois (index unique sur colonne générée : NULL n'est pas unique)
CREATE TABLE IF NOT EXISTS garden_map (
    id_map         INT AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(60)      NOT NULL,
    theme          VARCHAR(20)      NOT NULL DEFAULT 'prairie',
    lignes         TINYINT UNSIGNED NOT NULL DEFAULT 8,
    colonnes       TINYINT UNSIGNED NOT NULL DEFAULT 8,
    cases_bloquees TEXT             NULL,
    is_active      TINYINT(1)       NOT NULL DEFAULT 0,
    active_flag    TINYINT GENERATED ALWAYS AS (IF(is_active = 1, 1, NULL)) VIRTUAL,
    date_creation  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_garden_map_active UNIQUE (active_flag),
    CONSTRAINT chk_garden_map_lignes   CHECK (lignes   BETWEEN 3 AND 14),
    CONSTRAINT chk_garden_map_colonnes CHECK (colonnes BETWEEN 3 AND 14)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO garden_map (nom, theme, lignes, colonnes, is_active)
SELECT 'Jardin d\'origine', 'prairie', 8, 8, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM garden_map);

-- Arbres vivants : une ligne par case OCCUPEE, par utilisateur et par map.
CREATE TABLE IF NOT EXISTS `map` (
    id_case         INT AUTO_INCREMENT PRIMARY KEY,
    id_user         INT              NOT NULL,
    id_map          INT              NOT NULL,
    id_type         INT              NULL,
    ligne           TINYINT UNSIGNED NOT NULL,
    colonne         TINYINT UNSIGNED NOT NULL,
    arbre           VARCHAR(30)      NOT NULL,
    date_plantation DATE             NOT NULL,
    CONSTRAINT uq_map_user_cell UNIQUE (id_user, id_map, ligne, colonne),
    CONSTRAINT fk_map_user   FOREIGN KEY (id_user) REFERENCES user (id_user)       ON DELETE CASCADE,
    CONSTRAINT fk_map_garden FOREIGN KEY (id_map)  REFERENCES garden_map (id_map)  ON DELETE CASCADE,
    CONSTRAINT fk_map_type   FOREIGN KEY (id_type) REFERENCES tree_type (id_type)  ON DELETE SET NULL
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

-- Journal des plantations : source de vérité de la règle « 1 arbre par jour et par patient ».
-- Jamais supprimé quand un arbre est retiré : on ne peut pas replanter le même jour.
CREATE TABLE IF NOT EXISTS plantation (
    id_plantation    INT AUTO_INCREMENT PRIMARY KEY,
    id_user          INT          NOT NULL,
    id_map           INT          NULL,
    id_type          INT          NULL,
    arbre            VARCHAR(30)  NOT NULL,
    ligne            TINYINT UNSIGNED NOT NULL,
    colonne          TINYINT UNSIGNED NOT NULL,
    date_plantation  DATE         NOT NULL,
    heure_plantation DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_plantation_user_day UNIQUE (id_user, date_plantation),
    CONSTRAINT fk_plantation_user FOREIGN KEY (id_user) REFERENCES user (id_user)       ON DELETE CASCADE,
    CONSTRAINT fk_plantation_map  FOREIGN KEY (id_map)  REFERENCES garden_map (id_map)  ON DELETE SET NULL,
    CONSTRAINT fk_plantation_type FOREIGN KEY (id_type) REFERENCES tree_type (id_type)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
