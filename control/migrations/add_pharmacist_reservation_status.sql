USE web_app;

ALTER TABLE reservation_pharmacie
    MODIFY COLUMN statut ENUM(
        'reserved',
        'accepted',
        'refused',
        'expired_pending',
        'collected',
        'not_collected'
    ) NOT NULL DEFAULT 'reserved';
