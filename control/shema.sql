CREATE DATABASE IF NOT EXISTS web_app CHARACTER SET utf8mb4;
USE web_app;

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
    num_telephone    VARCHAR(8)  NOT NULL,
    date_inscription DATE         NOT NULL,
    photo_profil     VARCHAR(255) NULL,
    rappel_email     TINYINT(1)   NOT NULL DEFAULT 0,
    dernier_rappel   DATE         NULL
);

CREATE TABLE IF NOT EXISTS publication (
    id_publication    INT AUTO_INCREMENT PRIMARY KEY,
    id_user           INT          NOT NULL,
    titre             VARCHAR(150) NOT NULL,
    contenu           TEXT         NOT NULL,
    categorie         VARCHAR(30)  NOT NULL DEFAULT 'autre',
    date_publication  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME     NULL,
    epingle           TINYINT(1)   NOT NULL DEFAULT 0,
    signale           TINYINT(1)   NOT NULL DEFAULT 0,
    CONSTRAINT fk_publication_user
        FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS commentaire (
    id_commentaire   INT AUTO_INCREMENT PRIMARY KEY,
    id_publication   INT      NOT NULL,
    id_user          INT      NOT NULL,
    contenu          TEXT     NOT NULL,
    date_commentaire DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    epingle          TINYINT(1) NOT NULL DEFAULT 0,
    signale          TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_commentaire_publication
        FOREIGN KEY (id_publication) REFERENCES publication(id_publication) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_commentaire_user
        FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mot_interdit (
    id_mot INT AUTO_INCREMENT PRIMARY KEY,
    mot    VARCHAR(50) NOT NULL,
    CONSTRAINT uq_mot_interdit UNIQUE (mot)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS aime (
    id_user        INT      NOT NULL,
    id_publication INT      NOT NULL,
    date_aime      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_user, id_publication),
    CONSTRAINT fk_aime_user
        FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_aime_publication
        FOREIGN KEY (id_publication) REFERENCES publication(id_publication) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS categorie (
    id_categorie  INT AUTO_INCREMENT PRIMARY KEY,
    nom_categorie VARCHAR(50)  NOT NULL UNIQUE,
    description   VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO categorie (nom_categorie, description)
SELECT t.nom, t.descr
FROM (
    SELECT 'Respiration' AS nom, 'Exercices de souffle pour calmer le corps et l’esprit.' AS descr
    UNION ALL
    SELECT 'Relaxation', 'Relâcher les tensions du corps, muscle après muscle.'
    UNION ALL
    SELECT 'Méditation', 'Poser son attention sur le moment présent, sans jugement.'
    UNION ALL
    SELECT 'Étirement', 'Mouvements doux pour détendre la nuque, les épaules et le dos.'
    UNION ALL
    SELECT 'Ancrage', 'Revenir au présent grâce aux sens en cas d’angoisse.'
) AS t
WHERE NOT EXISTS (SELECT 1 FROM categorie);


CREATE TABLE IF NOT EXISTS exercice (
    id_exercice    INT AUTO_INCREMENT PRIMARY KEY,
    titre_exercice VARCHAR(100) NOT NULL,
    id_categorie   INT          NOT NULL,
    niveau         ENUM('debutant','intermediaire','avance') NOT NULL DEFAULT 'debutant',
    duree_minutes  SMALLINT UNSIGNED NOT NULL,
    description    TEXT         NOT NULL,
    etapes         TEXT         NULL,
    url_audio      VARCHAR(255) NULL,
    est_actif      TINYINT(1)   NOT NULL DEFAULT 1,
    id_auteur      INT          NULL,
    CONSTRAINT chk_exercice_duree CHECK (duree_minutes BETWEEN 1 AND 60),
    CONSTRAINT fk_exercice_categorie FOREIGN KEY (id_categorie)
        REFERENCES categorie (id_categorie) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_exercice_auteur FOREIGN KEY (id_auteur)
        REFERENCES user (id_user) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS seance_realisee (
    id_seance            INT AUTO_INCREMENT PRIMARY KEY,
    date_seance          DATE         NOT NULL,
    duree_reelle_minutes SMALLINT UNSIGNED NOT NULL,
    stress_avant         TINYINT UNSIGNED NOT NULL,
    stress_apres         TINYINT UNSIGNED NOT NULL,
    ressenti             ENUM('tres_bien','bien','neutre','pas_bien') NOT NULL,
    commentaire          TEXT         NULL,
    id_exercice          INT          NOT NULL,
    id_user              INT          NOT NULL,
    CONSTRAINT chk_seance_stress_avant CHECK (stress_avant BETWEEN 1 AND 10),
    CONSTRAINT chk_seance_stress_apres CHECK (stress_apres BETWEEN 1 AND 10),
    CONSTRAINT fk_seance_exercice FOREIGN KEY (id_exercice)
        REFERENCES exercice (id_exercice) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_seance_user FOREIGN KEY (id_user)
        REFERENCES user (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_seance_user_date (id_user, date_seance)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO exercice (titre_exercice, id_categorie, niveau, duree_minutes, description, etapes, id_auteur)
SELECT t.titre,
       (SELECT c.id_categorie FROM categorie c WHERE c.nom_categorie = t.cat LIMIT 1),
       t.niveau, t.duree, t.descr, t.etapes,
       (SELECT id_user FROM user WHERE role = 'admin' ORDER BY id_user LIMIT 1)
FROM (
    SELECT 'Respiration carrée' AS titre, 'Respiration' AS cat, 'debutant' AS niveau, 3 AS duree,
           'Une respiration rythmée en quatre temps égaux pour calmer le système nerveux.' AS descr,
           'Installe-toi confortablement, le dos droit.\nInspire par le nez pendant 4 secondes.\nRetiens ton souffle 4 secondes.\nExpire doucement par la bouche pendant 4 secondes.\nReste poumons vides 4 secondes, puis recommence.' AS etapes
    UNION ALL
    SELECT 'Relaxation musculaire progressive', 'Relaxation', 'debutant', 5,
           'Contracte puis relâche chaque groupe de muscles pour relâcher les tensions du corps.',
           'Allonge-toi ou assieds-toi, ferme les yeux.\nSerre les poings 5 secondes, puis relâche.\nRemonte aux bras, aux épaules, au visage.\nDescends vers le ventre, les jambes, les pieds.\nTermine par trois grandes respirations.'
    UNION ALL
    SELECT 'Scan corporel', 'Méditation', 'intermediaire', 10,
           'Promène ton attention sur tout le corps, de la tête aux pieds, sans rien chercher à changer.',
           'Ferme les yeux et respire naturellement.\nPorte ton attention sur le sommet de la tête.\nDescends lentement : visage, nuque, épaules, bras.\nContinue vers le dos, le ventre, les jambes, les pieds.\nRemarque ce que tu ressens, sans jugement.'
    UNION ALL
    SELECT 'Ancrage 5-4-3-2-1', 'Ancrage', 'debutant', 4,
           'Reviens au moment présent grâce à tes cinq sens, utile en cas d’angoisse ou de pensées qui s’emballent.',
           'Nomme 5 choses que tu vois.\nNomme 4 choses que tu peux toucher.\nNomme 3 choses que tu entends.\nNomme 2 choses que tu sens.\nNomme 1 chose que tu goûtes, puis respire profondément.'
    UNION ALL
    SELECT 'Étirements doux de la nuque', 'Étirement', 'debutant', 3,
           'Quelques mouvements lents pour relâcher la nuque et les épaules après une longue journée.',
           'Assieds-toi, les épaules relâchées.\nIncline lentement la tête vers l’épaule droite, 20 secondes.\nRepète à gauche.\nFais de petits cercles avec les épaules vers l’arrière.\nTermine en baissant le menton vers la poitrine, 20 secondes.'
) AS t
WHERE NOT EXISTS (SELECT 1 FROM exercice);

-- ===== Module questionnaire / réponse =====

ALTER TABLE user ADD COLUMN IF NOT EXISTS specialty VARCHAR(100) NULL;

CREATE TABLE IF NOT EXISTS questionnaire (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    question_id      INT          NOT NULL,
    question_text    VARCHAR(255) NOT NULL,
    option_text      VARCHAR(255) NOT NULL,
    specialty        VARCHAR(100) NULL,
    weight           INT          NOT NULL DEFAULT 0,
    next_question_id INT          NULL,
    generated_by     VARCHAR(10)  NOT NULL DEFAULT 'manual',
    owner_user_id    INT          NULL
);

CREATE TABLE IF NOT EXISTS response (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT          NOT NULL,
    question_id      INT          NOT NULL,
    answer_text      VARCHAR(255) NOT NULL,
    questionnaire_id INT          NULL,
    FOREIGN KEY (user_id) REFERENCES user(id_user) ON DELETE CASCADE,
    FOREIGN KEY (questionnaire_id) REFERENCES questionnaire(id) ON DELETE SET NULL,
    UNIQUE (user_id, question_id)
);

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
    ('olivier', 'Olivier', '🌳', 'Symbole de paix et de patience.', 'commun', 'serenite'),
    ('palmier', 'Palmier', '🌴', 'Pour les journées pleines d''energie.', 'commun', 'energie'),
    ('oranger', 'Oranger', '🍊', 'Un petit rayon de soleil quotidien.', 'commun', 'humeur'),
    ('citronnier', 'Citronnier', '🍋', 'Frais et tonique, comme un verre d''eau.', 'commun', 'hydratation'),
    ('figuier', 'Figuier', '🌿', 'Genereux, il recompense la regularite.', 'commun', 'serenite'),
    ('cypres', 'Cyprès', '🌲', 'Droit et apaisant, pour les nuits calmes.', 'rare', 'sommeil'),
    ('amandier', 'Amandier', '🌸', 'Il fleurit en premier : un nouveau depart.', 'rare', 'humeur'),
    ('grenadier', 'Grenadier', '🌺', 'Rare et precieux, pour les grandes etapes.', 'epique', 'serenite');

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
    CONSTRAINT fk_map_user   FOREIGN KEY (id_user) REFERENCES user (id_user) ON DELETE CASCADE,
    CONSTRAINT fk_map_garden FOREIGN KEY (id_map) REFERENCES garden_map (id_map) ON DELETE CASCADE,
    CONSTRAINT fk_map_type   FOREIGN KEY (id_type) REFERENCES tree_type (id_type) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS suivi_perso (
    id_suivi       INT AUTO_INCREMENT PRIMARY KEY,
    id_user        INT          NOT NULL,
    date_suivi     DATE         NOT NULL,
    humeur         TINYINT UNSIGNED NOT NULL,
    heures_sommeil DECIMAL(3,1) NULL,
    eau_verres     TINYINT UNSIGNED NULL,
    note           TEXT         NULL,
    id_case        INT          NULL,
    temperature    DECIMAL(4,1) NULL,
    meteo_code     SMALLINT     NULL,
    CONSTRAINT chk_suivi_humeur  CHECK (humeur BETWEEN 1 AND 5),
    CONSTRAINT chk_suivi_sommeil CHECK (heures_sommeil IS NULL OR heures_sommeil BETWEEN 0 AND 24),
    CONSTRAINT chk_suivi_eau     CHECK (eau_verres IS NULL OR eau_verres <= 30),
    CONSTRAINT uq_suivi_user_day UNIQUE (id_user, date_suivi),
    CONSTRAINT fk_suivi_user FOREIGN KEY (id_user) REFERENCES user (id_user) ON DELETE CASCADE,
    CONSTRAINT fk_suivi_case FOREIGN KEY (id_case) REFERENCES `map` (id_case) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
    CONSTRAINT fk_plantation_user FOREIGN KEY (id_user) REFERENCES user (id_user) ON DELETE CASCADE,
    CONSTRAINT fk_plantation_map  FOREIGN KEY (id_map) REFERENCES garden_map (id_map) ON DELETE SET NULL,
    CONSTRAINT fk_plantation_type FOREIGN KEY (id_type) REFERENCES tree_type (id_type) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;-- Liens de réinitialisation de mot de passe (un seul actif par compte, seule l'empreinte est conservée)
CREATE TABLE IF NOT EXISTS password_reset (
    id_user INT NOT NULL PRIMARY KEY,
    token_hash CHAR(64) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
