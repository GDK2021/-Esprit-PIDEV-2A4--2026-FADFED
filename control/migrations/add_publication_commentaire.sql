

USE web_app;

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
