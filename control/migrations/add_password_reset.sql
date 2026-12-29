-- Liens de réinitialisation de mot de passe (un seul actif par compte, seule l'empreinte est conservée)
CREATE TABLE IF NOT EXISTS password_reset (
    id_user INT NOT NULL PRIMARY KEY,
    token_hash CHAR(64) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
