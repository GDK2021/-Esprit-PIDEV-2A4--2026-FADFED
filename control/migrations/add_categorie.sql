-- Catégorie d'une publication, utilisée pour filtrer l'affichage
-- (stress, sommeil, motivation, relation, estime_soi, autre)
USE web_app;

ALTER TABLE publication ADD COLUMN categorie VARCHAR(30) NOT NULL DEFAULT 'autre';
