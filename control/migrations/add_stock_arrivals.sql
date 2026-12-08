USE web_app;

CREATE TABLE IF NOT EXISTS stock_arrivage (
    id_arrivage INT AUTO_INCREMENT PRIMARY KEY,
    id_pharmacie INT NOT NULL,
    id_medicament INT NOT NULL,
    date_peremption DATE NULL,
    quantite INT UNSIGNED NOT NULL DEFAULT 0,
    date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_stock_arrivage_reference (id_arrivage, id_pharmacie, id_medicament),
    CONSTRAINT fk_stock_arrivage_stock
        FOREIGN KEY (id_pharmacie, id_medicament)
        REFERENCES stock(id_pharmacie, id_medicament) ON DELETE CASCADE,
    INDEX idx_stock_arrivage_pharmacy_medicine_expiry
        (id_pharmacie, id_medicament, date_peremption)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO stock_arrivage (id_pharmacie, id_medicament, date_peremption, quantite)
SELECT s.id_pharmacie, s.id_medicament, NULL, s.quantite
FROM stock s
WHERE s.quantite > 0
  AND NOT EXISTS (
      SELECT 1
      FROM stock_arrivage a
      WHERE a.id_pharmacie = s.id_pharmacie
        AND a.id_medicament = s.id_medicament
        AND a.date_peremption IS NULL
  );

CREATE TABLE IF NOT EXISTS reservation_ligne_arrivage (
    id_reservation INT NOT NULL,
    id_pharmacie INT NOT NULL,
    id_medicament INT NOT NULL,
    id_arrivage INT NOT NULL,
    quantite INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_reservation, id_pharmacie, id_medicament, id_arrivage),
    CONSTRAINT fk_reservation_ligne_arrivage_ligne
        FOREIGN KEY (id_reservation, id_pharmacie, id_medicament)
        REFERENCES reservation_ligne(id_reservation, id_pharmacie, id_medicament) ON DELETE CASCADE,
    CONSTRAINT fk_reservation_ligne_arrivage_batch
        FOREIGN KEY (id_arrivage, id_pharmacie, id_medicament)
        REFERENCES stock_arrivage(id_arrivage, id_pharmacie, id_medicament),
    INDEX idx_reservation_ligne_arrivage_batch (id_arrivage)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
