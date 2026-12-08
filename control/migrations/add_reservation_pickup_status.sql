USE web_app;

CREATE TABLE IF NOT EXISTS reservation_pharmacie (
    id_reservation INT NOT NULL,
    id_pharmacie INT NOT NULL,
    statut ENUM('reserved', 'expired_pending', 'collected', 'not_collected') NOT NULL DEFAULT 'reserved',
    date_traitement DATETIME NULL,
    PRIMARY KEY (id_reservation, id_pharmacie),
    CONSTRAINT fk_reservation_pharmacie_reservation
        FOREIGN KEY (id_reservation) REFERENCES reservation(id_reservation) ON DELETE CASCADE,
    CONSTRAINT fk_reservation_pharmacie_pharmacie
        FOREIGN KEY (id_pharmacie) REFERENCES pharmacie(id_pharmacie),
    INDEX idx_reservation_pharmacie_status (statut, id_pharmacie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO reservation_pharmacie (id_reservation, id_pharmacie, statut)
SELECT DISTINCT
    rl.id_reservation,
    rl.id_pharmacie,
    CASE WHEN r.statut = 'reserved' THEN 'reserved' ELSE 'not_collected' END
FROM reservation_ligne rl
JOIN reservation r ON r.id_reservation = rl.id_reservation;
