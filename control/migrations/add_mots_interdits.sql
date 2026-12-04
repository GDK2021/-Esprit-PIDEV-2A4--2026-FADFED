-- Mots interdits : une publication qui en contient est publiée avec les mots masqués (*)
-- et marquée « à vérifier » (signale = 1) jusqu'à la décision de l'admin.
USE web_app;

CREATE TABLE IF NOT EXISTS mot_interdit (
    id_mot INT AUTO_INCREMENT PRIMARY KEY,
    mot    VARCHAR(50) NOT NULL,
    CONSTRAINT uq_mot_interdit UNIQUE (mot)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE publication ADD COLUMN signale TINYINT(1) NOT NULL DEFAULT 0;

INSERT IGNORE INTO mot_interdit (mot) VALUES ('idiot'), ('imbécile'), ('arnaque'), ('merde');

-- même chose pour les commentaires
ALTER TABLE commentaire ADD COLUMN signale TINYINT(1) NOT NULL DEFAULT 0;
