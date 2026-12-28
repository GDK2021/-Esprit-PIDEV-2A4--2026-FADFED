-- Run once: mysql -u root web_app < control/migrations/add_shop.sql
USE web_app;
SET NAMES utf8mb4;

CREATE TABLE wallet (
  id_user INT PRIMARY KEY,
  solde INT UNSIGNED NOT NULL DEFAULT 0,
  id_map_choisie INT NULL,
  FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE,
  FOREIGN KEY (id_map_choisie) REFERENCES garden_map(id_map) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE shop_item (
  id_item INT AUTO_INCREMENT PRIMARY KEY,
  kind ENUM('arbre','map') NOT NULL,
  id_type INT NULL UNIQUE,
  id_map INT NULL UNIQUE,
  prix INT UNSIGNED NOT NULL,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (id_type) REFERENCES tree_type(id_type),
  FOREIGN KEY (id_map) REFERENCES garden_map(id_map)
) ENGINE=InnoDB;

CREATE TABLE user_inventory (
  id_user INT NOT NULL,
  id_item INT NOT NULL,
  quantite INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id_user, id_item),
  FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE,
  FOREIGN KEY (id_item) REFERENCES shop_item(id_item)
) ENGINE=InnoDB;

-- Ledger. UNIQUE (id_user, ref) is the anti-duplicate rule.
CREATE TABLE coin_transaction (
  id_tx INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL,
  montant INT NOT NULL,
  type ENUM('checkin','achat') NOT NULL,
  ref VARCHAR(50) NOT NULL,
  date_ref DATE NOT NULL,
  id_item INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (id_user, ref),
  FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- `map` already is the planted-trees table
ALTER TABLE `map` ADD origine ENUM('quotidien','boutique') NOT NULL DEFAULT 'quotidien';

INSERT INTO shop_item (kind, id_type, prix)
SELECT 'arbre', id_type, CASE code WHEN 'cypres' THEN 125 WHEN 'amandier' THEN 150 ELSE 175 END
FROM tree_type WHERE code IN ('cypres','amandier','grenadier');

INSERT INTO garden_map (nom, theme, lignes, colonnes) VALUES
 ('Forêt des murmures','foret',8,8), ('Oasis dorée','oasis',9,9), ('Jardin zen','jardin_zen',10,10);
INSERT INTO shop_item (kind, id_map, prix)
SELECT 'map', id_map, CASE theme WHEN 'foret' THEN 500 WHEN 'oasis' THEN 750 ELSE 900 END
FROM garden_map WHERE nom IN ('Forêt des murmures','Oasis dorée','Jardin zen') AND is_active = 0;
