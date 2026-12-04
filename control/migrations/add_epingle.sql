-- Épinglage : une publication (admin) ou un commentaire (admin / auteur de la publication)
-- épinglé s'affiche en premier.
USE web_app;

ALTER TABLE publication ADD COLUMN epingle TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE commentaire ADD COLUMN epingle TINYINT(1) NOT NULL DEFAULT 0;
