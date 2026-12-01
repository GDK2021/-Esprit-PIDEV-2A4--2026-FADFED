USE web_app;

CREATE TABLE IF NOT EXISTS pharmacie (
    id_pharmacie INT AUTO_INCREMENT PRIMARY KEY,
    proprietaire_id INT NOT NULL UNIQUE,
    nom VARCHAR(120) NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    latitude DECIMAL(10, 7) NULL,
    longitude DECIMAL(10, 7) NULL,
    statut ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pharmacie_proprietaire
        FOREIGN KEY (proprietaire_id) REFERENCES user(id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pharmacien (
    id_user INT PRIMARY KEY,
    id_pharmacie INT NOT NULL,
    CONSTRAINT fk_pharmacien_user
        FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE,
    CONSTRAINT fk_pharmacien_pharmacie
        FOREIGN KEY (id_pharmacie) REFERENCES pharmacie(id_pharmacie) ON DELETE CASCADE,
    INDEX idx_pharmacien_pharmacie (id_pharmacie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS medicament (
    id_medicament INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(120) NOT NULL,
    dosage VARCHAR(60) NOT NULL DEFAULT '',
    forme VARCHAR(60) NOT NULL DEFAULT '',
    date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_medicament_catalogue (nom, dosage, forme)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock (
    id_pharmacie INT NOT NULL,
    id_medicament INT NOT NULL,
    quantite INT UNSIGNED NOT NULL DEFAULT 0,
    derniere_maj TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pharmacie, id_medicament),
    CONSTRAINT fk_stock_pharmacie
        FOREIGN KEY (id_pharmacie) REFERENCES pharmacie(id_pharmacie) ON DELETE CASCADE,
    CONSTRAINT fk_stock_medicament
        FOREIGN KEY (id_medicament) REFERENCES medicament(id_medicament) ON DELETE CASCADE,
    INDEX idx_stock_medicament (id_medicament, quantite)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reservation (
    id_reservation INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    statut ENUM('reserved', 'expired') NOT NULL DEFAULT 'reserved',
    date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expire_le DATETIME NOT NULL,
    CONSTRAINT fk_reservation_user
        FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE,
    INDEX idx_reservation_expiration (statut, expire_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reservation_ligne (
    id_reservation INT NOT NULL,
    id_pharmacie INT NOT NULL,
    id_medicament INT NOT NULL,
    quantite INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_reservation, id_pharmacie, id_medicament),
    CONSTRAINT fk_reservation_ligne_reservation
        FOREIGN KEY (id_reservation) REFERENCES reservation(id_reservation) ON DELETE CASCADE,
    CONSTRAINT fk_reservation_ligne_pharmacie
        FOREIGN KEY (id_pharmacie) REFERENCES pharmacie(id_pharmacie),
    CONSTRAINT fk_reservation_ligne_medicament
        FOREIGN KEY (id_medicament) REFERENCES medicament(id_medicament),
    INDEX idx_reservation_ligne_expiration (id_pharmacie, id_medicament)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
