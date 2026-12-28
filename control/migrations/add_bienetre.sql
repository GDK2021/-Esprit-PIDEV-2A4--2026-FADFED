-- À exécuter une seule fois : météo du suivi + rappels par e-mail.
USE web_app;
ALTER TABLE suivi_perso
    ADD COLUMN temperature DECIMAL(4,1) NULL,
    ADD COLUMN meteo_code  SMALLINT NULL;
ALTER TABLE user
    ADD COLUMN rappel_email   TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN dernier_rappel DATE NULL;
