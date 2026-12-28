-- À exécuter une seule fois : météo du suivi + rappels par e-mail.
USE web_app;
ALTER TABLE suivi_perso
    ADD COLUMN IF NOT EXISTS temperature DECIMAL(4,1) NULL,
    ADD COLUMN IF NOT EXISTS meteo_code  SMALLINT NULL;
ALTER TABLE user
    ADD COLUMN IF NOT EXISTS rappel_email   TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS dernier_rappel DATE NULL;