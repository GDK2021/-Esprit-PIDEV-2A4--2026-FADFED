-- Module Publications + Commentaires (+ messagerie : aucune table, les
-- messages sont stockés chez TalkJS).
-- Regroupe : add_publication_commentaire, add_epingle,
--            add_mots_interdits, add_categorie.
-- À exécuter une seule fois, dans cet ordre, sur la base web_app.

USE web_app;

-- 1. Tables publication et commentaire --------------------------------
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

-- 2. Épinglage : une publication (admin) ou un commentaire (admin / auteur
--    de la publication) épinglé s'affiche en premier.
ALTER TABLE publication ADD COLUMN epingle TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE commentaire ADD COLUMN epingle TINYINT(1) NOT NULL DEFAULT 0;

-- 3. Mots interdits : une publication / un commentaire qui en contient est
--    publié avec les mots masqués (*) et marqué « à vérifier » (signale = 1)
--    jusqu'à la décision de l'admin.
CREATE TABLE IF NOT EXISTS mot_interdit (
    id_mot INT AUTO_INCREMENT PRIMARY KEY,
    mot    VARCHAR(50) NOT NULL,
    CONSTRAINT uq_mot_interdit UNIQUE (mot)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE publication ADD COLUMN signale TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE commentaire ADD COLUMN signale TINYINT(1) NOT NULL DEFAULT 0;

INSERT IGNORE INTO mot_interdit (mot) VALUES ('idiot'), ('imbécile'), ('arnaque'), ('merde');

-- 4. Catégorie d'une publication, utilisée pour filtrer l'affichage
--    (stress, sommeil, motivation, relation, estime_soi, autre)
ALTER TABLE publication ADD COLUMN categorie VARCHAR(30) NOT NULL DEFAULT 'autre';

-- 5. J'aime : un utilisateur (patient ou médecin) aime une publication une
--    seule fois (clé primaire composée) et retrouve ses « publications aimées ».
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
