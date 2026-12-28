-- Passage de l'ancienne table exercice (colonne ENUM type_exercice) au modèle catégorie + exercice.
-- À appliquer UNE SEULE FOIS sur une base qui contient déjà l'ancienne table exercice :
--   mysql -u root web_app < control/migrations/add_categorie.sql
USE web_app;
SET NAMES utf8mb4;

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

-- 1) nouvelle colonne (NULL le temps de la recopie)
ALTER TABLE exercice ADD COLUMN IF NOT EXISTS id_categorie INT NULL AFTER titre_exercice;
-- base déjà à jour : colonne temporaire vide pour que la recopie ne plante pas
ALTER TABLE exercice ADD COLUMN IF NOT EXISTS type_exercice VARCHAR(20) NULL;

-- 2) chaque exercice reçoit la catégorie qui correspond à son ancien type
UPDATE exercice e
INNER JOIN categorie c ON c.nom_categorie = CASE e.type_exercice
        WHEN 'respiration' THEN 'Respiration'
        WHEN 'relaxation'  THEN 'Relaxation'
        WHEN 'meditation'  THEN 'Méditation'
        WHEN 'etirement'   THEN 'Étirement'
        ELSE 'Ancrage'
    END
SET e.id_categorie = c.id_categorie
WHERE e.id_categorie IS NULL;

-- 3) colonne obligatoire + clé étrangère, puis suppression de l'ancien type
ALTER TABLE exercice
    MODIFY id_categorie INT NOT NULL,
    ADD CONSTRAINT FOREIGN KEY IF NOT EXISTS fk_exercice_categorie (id_categorie)
        REFERENCES categorie (id_categorie) ON DELETE RESTRICT ON UPDATE CASCADE,
    DROP COLUMN IF EXISTS type_exercice;