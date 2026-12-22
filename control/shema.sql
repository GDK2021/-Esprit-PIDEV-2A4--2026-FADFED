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


-- Catégories d'exercices (categorie) + exercices guidés (exercice) + séances réalisées (seance_realisee)
-- Relation : une catégorie contient plusieurs exercices (exercice.id_categorie -> categorie.id_categorie).

-- Catégorie : gérée par l'administrateur (back-office).
-- Une catégorie qui contient encore des exercices ne peut pas être supprimée (ON DELETE RESTRICT).
CREATE TABLE IF NOT EXISTS categorie (
    id_categorie  INT AUTO_INCREMENT PRIMARY KEY,
    nom_categorie VARCHAR(50)  NOT NULL UNIQUE,
    description   VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Catégories de départ (uniquement si la table est vide).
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

-- Exercice : créé par un admin ou un professionnel (id_auteur), rangé dans une catégorie.
-- Si l'auteur est supprimé, l'exercice est conservé (id_auteur mis à NULL).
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

-- Séance réalisée : un utilisateur a terminé le minuteur d'un exercice.
-- (pas d'attribut kg_pates_offerts)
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

-- Exercices de départ (uniquement si la table est vide).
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
