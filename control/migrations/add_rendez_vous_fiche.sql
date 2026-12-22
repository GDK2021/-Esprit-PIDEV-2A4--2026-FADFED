-- FADFED : rendez-vous pris par un patient auprès d'un professionnel + fiche de consultation.
-- Utilise la table user existante (roles patient / pro) et ne modifie aucune table existante.
USE web_app;

CREATE TABLE IF NOT EXISTS rendez_vous (
    id_rendez_vous INT AUTO_INCREMENT PRIMARY KEY,
    id_patient INT NOT NULL,
    id_pro INT NOT NULL,
    motif VARCHAR(180) NOT NULL,
    date_rendez_vous DATETIME NOT NULL,
    message_patient TEXT NULL,
    statut ENUM('en_attente','confirme','termine','annule') NOT NULL DEFAULT 'en_attente',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rv_patient_date (id_patient,date_rendez_vous),
    INDEX idx_rv_pro_date (id_pro,date_rendez_vous),
    CONSTRAINT fk_rv_patient FOREIGN KEY (id_patient) REFERENCES user(id_user) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rv_pro FOREIGN KEY (id_pro) REFERENCES user(id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fiche (
    id_fiche INT AUTO_INCREMENT PRIMARY KEY,
    id_rendez_vous INT NOT NULL UNIQUE,
    id_pro INT NOT NULL,
    medicaments TEXT NULL,
    conseils TEXT NULL,
    compte_rendu TEXT NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_fiche_rv FOREIGN KEY (id_rendez_vous) REFERENCES rendez_vous(id_rendez_vous) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_fiche_pro FOREIGN KEY (id_pro) REFERENCES user(id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
