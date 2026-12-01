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
