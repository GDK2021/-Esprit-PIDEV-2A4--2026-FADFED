-- Run once, after add_streak.sql
USE web_app;
ALTER TABLE reward_setting ADD jour_arbre TINYINT UNSIGNED NOT NULL DEFAULT 5;
UPDATE reward_setting SET depart = 20, palier = 10, maximum = 50 WHERE id = 1;
