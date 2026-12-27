-- Run once, after add_shop.sql
USE web_app;
ALTER TABLE coin_transaction MODIFY type ENUM('checkin','achat','serie') NOT NULL;
CREATE TABLE login_streak (
  id_user INT PRIMARY KEY,
  jours INT UNSIGNED NOT NULL,
  dernier_jour DATE NOT NULL,
  FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE reward_setting (
  id TINYINT PRIMARY KEY,
  depart INT UNSIGNED NOT NULL,
  palier INT UNSIGNED NOT NULL,
  maximum INT UNSIGNED NOT NULL
) ENGINE=InnoDB;
INSERT INTO reward_setting VALUES (1, 2, 2, 14);
