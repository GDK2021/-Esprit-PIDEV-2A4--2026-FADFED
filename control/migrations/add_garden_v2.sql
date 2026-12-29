-- Jardin v2 : types d'arbres, maps administrables, journal des plantations (1 arbre / jour)
-- Application (une seule fois) : mysql -u root web_app < control/migrations/add_garden_v2.sql
-- Prérequis : add_garden_tables.sql déjà appliquée. Relançable sans erreur. MariaDB 10.4+ (XAMPP) uniquement.
USE web_app;
SET NAMES utf8mb4; -- indispensable pour les emojis et accents des données de départ

-- 1) Types d'arbres gérés par l'admin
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
    ('palmier',    'Palmier',    '🌴', 'Pour les journées pleines d''énergie.',       'commun', 'energie'),
    ('oranger',    'Oranger',    '🍊', 'Un petit rayon de soleil quotidien.',         'commun', 'humeur'),
    ('citronnier', 'Citronnier', '🍋', 'Frais et tonique, comme un verre d''eau.',    'commun', 'hydratation'),
    ('figuier',    'Figuier',    '🌿', 'Généreux, il récompense la régularité.',      'commun', 'serenite'),
    ('cypres',     'Cyprès',     '🌲', 'Droit et apaisant, pour les nuits calmes.',   'rare',   'sommeil'),
    ('amandier',   'Amandier',   '🌸', 'Il fleurit en premier : un nouveau départ.',  'rare',   'humeur'),
    ('grenadier',  'Grenadier',  '🌺', 'Rare et précieux, pour les grandes étapes.',  'epique', 'serenite');

-- 2) Maps (terrains) ; une seule peut être active (index unique sur colonne générée)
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
SELECT 'Jardin d''origine', 'prairie', 8, 8, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM garden_map);

-- 3) Arbres vivants (table map existante) : rattachés à une map et à un type
ALTER TABLE `map`
    ADD COLUMN IF NOT EXISTS id_map  INT NULL AFTER id_user,
    ADD COLUMN IF NOT EXISTS id_type INT NULL AFTER id_map;

UPDATE `map` SET id_map = (SELECT id_map FROM garden_map WHERE is_active = 1 LIMIT 1) WHERE id_map IS NULL;
UPDATE `map` m JOIN tree_type t ON t.code = m.arbre SET m.id_type = t.id_type;

ALTER TABLE `map`
    MODIFY id_map INT NOT NULL,
    DROP CONSTRAINT IF EXISTS chk_map_ligne,
    DROP CONSTRAINT IF EXISTS chk_map_colonne,
    DROP INDEX IF EXISTS uq_map_user_cell,
    ADD CONSTRAINT uq_map_user_cell UNIQUE (id_user, id_map, ligne, colonne);

SET @garden_fk_sql = IF(
    (SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'map' AND CONSTRAINT_NAME = 'fk_map_garden') = 0,
    'ALTER TABLE `map` ADD CONSTRAINT fk_map_garden FOREIGN KEY (id_map) REFERENCES garden_map (id_map) ON DELETE CASCADE',
    'SELECT 1'
);
PREPARE garden_fk_stmt FROM @garden_fk_sql;
EXECUTE garden_fk_stmt;
DEALLOCATE PREPARE garden_fk_stmt;

SET @garden_fk_sql = IF(
    (SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'map' AND CONSTRAINT_NAME = 'fk_map_type') = 0,
    'ALTER TABLE `map` ADD CONSTRAINT fk_map_type FOREIGN KEY (id_type) REFERENCES tree_type (id_type) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE garden_fk_stmt FROM @garden_fk_sql;
EXECUTE garden_fk_stmt;
DEALLOCATE PREPARE garden_fk_stmt;

-- 4) Journal des plantations : source de vérité de la limite « 1 arbre / jour ».
--    Une ligne n'est jamais supprimée quand l'arbre est retiré du jardin : retirer un arbre
--    ne permet donc pas d'en replanter un second le même jour.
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

-- Upgrade the journal table when it was created by the original garden migration.
ALTER TABLE plantation
    ADD COLUMN IF NOT EXISTS id_map INT NULL AFTER id_user,
    ADD COLUMN IF NOT EXISTS id_type INT NULL AFTER id_map,
    ADD COLUMN IF NOT EXISTS heure_plantation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

UPDATE plantation p
LEFT JOIN `map` m
    ON m.id_user = p.id_user
   AND m.ligne = p.ligne
   AND m.colonne = p.colonne
   AND m.date_plantation = p.date_plantation
   AND m.arbre = p.arbre
LEFT JOIN tree_type t ON t.code = p.arbre
SET p.id_map = COALESCE(p.id_map, m.id_map),
    p.id_type = COALESCE(p.id_type, t.id_type)
WHERE p.id_map IS NULL OR p.id_type IS NULL;

SET @garden_fk_sql = IF(
    (SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'plantation' AND CONSTRAINT_NAME = 'fk_plantation_map') = 0,
    'ALTER TABLE plantation ADD CONSTRAINT fk_plantation_map FOREIGN KEY (id_map) REFERENCES garden_map (id_map) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE garden_fk_stmt FROM @garden_fk_sql;
EXECUTE garden_fk_stmt;
DEALLOCATE PREPARE garden_fk_stmt;

SET @garden_fk_sql = IF(
    (SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'plantation' AND CONSTRAINT_NAME = 'fk_plantation_type') = 0,
    'ALTER TABLE plantation ADD CONSTRAINT fk_plantation_type FOREIGN KEY (id_type) REFERENCES tree_type (id_type) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE garden_fk_stmt FROM @garden_fk_sql;
EXECUTE garden_fk_stmt;
DEALLOCATE PREPARE garden_fk_stmt;

-- Reprise de l'existant : au plus un arbre par utilisateur et par jour (le premier planté)
INSERT IGNORE INTO plantation (id_user, id_map, id_type, arbre, ligne, colonne, date_plantation)
SELECT id_user, id_map, id_type, arbre, ligne, colonne, date_plantation FROM `map` ORDER BY id_case;
