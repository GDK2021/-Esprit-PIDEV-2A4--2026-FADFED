-- Donnees fictives FADFED pour une base locale/de developpement.
-- Les comptes utilisent example.test et des numeros non joignables.
USE web_app;
SET NAMES utf8mb4;
START TRANSACTION;

-- Tous les comptes de demonstration utilisent le mot de passe documente dans control/README.md.
INSERT IGNORE INTO `user`
    (nom, prenom, age, genre, bloodtype, role, email, pseudo, login, mdp,
     num_telephone, date_inscription, photo_profil, rappel_email, dernier_rappel, specialty)
VALUES
    ('Demo', 'Admin', 32, 'Autre', 'O+', 'admin', 'admin@example.test', 'demo-admin', 'demo_admin',
     '$2y$10$MkPsClgQBLFOTXCzaWFj8uDi/dFwQyHZ2.AUoJdpLSPl9hmHWweju', '00000001', CURDATE(), NULL, 0, NULL, NULL),
    ('Demo', 'Psychologue', 38, 'Autre', 'A+', 'pro', 'pro@example.test', 'demo-pro', 'demo_pro',
     '$2y$10$MkPsClgQBLFOTXCzaWFj8uDi/dFwQyHZ2.AUoJdpLSPl9hmHWweju', '00000002', CURDATE(), NULL, 0, NULL, 'Psychologue'),
    ('Ben Salem', 'Nour', 29, 'Femme', 'O+', 'patient', 'patient01@example.test', 'nour-demo', 'demo_patient_01',
     '$2y$10$MkPsClgQBLFOTXCzaWFj8uDi/dFwQyHZ2.AUoJdpLSPl9hmHWweju', '00000003', CURDATE(), NULL, 0, NULL, NULL),
    ('Gharbi', 'Amine', 35, 'Homme', 'A+', 'patient', 'patient02@example.test', 'amine-demo', 'demo_patient_02',
     '$2y$10$MkPsClgQBLFOTXCzaWFj8uDi/dFwQyHZ2.AUoJdpLSPl9hmHWweju', '00000004', CURDATE(), NULL, 0, NULL, NULL),
    ('Trabelsi', 'Yasmine', 24, 'Femme', 'B+', 'patient', 'patient03@example.test', 'yasmine-demo', 'demo_patient_03',
     '$2y$10$MkPsClgQBLFOTXCzaWFj8uDi/dFwQyHZ2.AUoJdpLSPl9hmHWweju', '00000005', CURDATE(), NULL, 0, NULL, NULL),
    ('Demo', 'Pharmacien', 41, 'Homme', 'O+', 'pharmacien', 'pharmacien01@example.test', 'pharmacie-demo-1', 'demo_pharmacien_01',
     '$2y$10$MkPsClgQBLFOTXCzaWFj8uDi/dFwQyHZ2.AUoJdpLSPl9hmHWweju', '00000006', CURDATE(), NULL, 0, NULL, NULL),
    ('Demo', 'Pharmacienne', 36, 'Femme', 'A+', 'pharmacien', 'pharmacien02@example.test', 'pharmacie-demo-2', 'demo_pharmacien_02',
     '$2y$10$MkPsClgQBLFOTXCzaWFj8uDi/dFwQyHZ2.AUoJdpLSPl9hmHWweju', '00000007', CURDATE(), NULL, 0, NULL, NULL);

INSERT IGNORE INTO pharmacie (proprietaire_id, nom, adresse, telephone, statut)
SELECT id_user, 'Pharmacie Demo Centre', 'Adresse fictive de demonstration, Tunis', '00000006', 'approved'
FROM `user` WHERE login = 'demo_pharmacien_01';

INSERT IGNORE INTO pharmacie (proprietaire_id, nom, adresse, telephone, statut)
SELECT id_user, 'Pharmacie Demo Jardin', 'Adresse fictive de demonstration, Sfax', '00000007', 'pending'
FROM `user` WHERE login = 'demo_pharmacien_02';

INSERT IGNORE INTO pharmacien (id_user, id_pharmacie)
SELECT u.id_user, p.id_pharmacie
FROM `user` u
JOIN pharmacie p ON p.proprietaire_id = u.id_user
WHERE u.login IN ('demo_pharmacien_01', 'demo_pharmacien_02');

INSERT IGNORE INTO stock (id_pharmacie, id_medicament, quantite)
SELECT p.id_pharmacie, m.id_medicament, 12 + MOD(m.id_medicament, 19)
FROM pharmacie p
JOIN `user` u ON u.id_user = p.proprietaire_id
CROSS JOIN (SELECT id_medicament FROM medicament ORDER BY id_medicament LIMIT 5) m
WHERE u.login = 'demo_pharmacien_01' AND p.statut = 'approved';

INSERT IGNORE INTO reservation (id_user, statut, expire_le)
SELECT u.id_user, 'reserved', DATE_ADD(NOW(), INTERVAL 2 DAY)
FROM `user` u
WHERE u.login = 'demo_patient_01'
  AND NOT EXISTS (SELECT 1 FROM reservation r WHERE r.id_user = u.id_user);

INSERT IGNORE INTO reservation_pharmacie (id_reservation, id_pharmacie, statut)
SELECT r.id_reservation, p.id_pharmacie, 'reserved'
FROM reservation r
JOIN `user` u ON u.id_user = r.id_user AND u.login = 'demo_patient_01'
JOIN pharmacie p ON p.proprietaire_id = (SELECT id_user FROM `user` WHERE login = 'demo_pharmacien_01')
WHERE r.statut = 'reserved';

INSERT IGNORE INTO reservation_ligne (id_reservation, id_pharmacie, id_medicament, quantite)
SELECT r.id_reservation, p.id_pharmacie, m.id_medicament, 1
FROM reservation r
JOIN `user` u ON u.id_user = r.id_user AND u.login = 'demo_patient_01'
JOIN pharmacie p ON p.proprietaire_id = (SELECT id_user FROM `user` WHERE login = 'demo_pharmacien_01')
CROSS JOIN (SELECT MIN(id_medicament) AS id_medicament FROM medicament) m
WHERE r.statut = 'reserved' AND m.id_medicament IS NOT NULL;

INSERT INTO publication (id_user, titre, contenu, categorie)
SELECT u.id_user, 'Demo : une pause respiration', 'Publication fictive pour tester le fil communautaire : une courte pause aide a retrouver son calme.', 'bien-etre'
FROM `user` u
WHERE u.login = 'demo_patient_01'
  AND NOT EXISTS (SELECT 1 FROM publication p WHERE p.id_user = u.id_user AND p.titre = 'Demo : une pause respiration');

INSERT INTO publication (id_user, titre, contenu, categorie)
SELECT u.id_user, 'Demo : petit objectif de la semaine', 'Contenu de demonstration : je prends quelques minutes chaque jour pour noter mon humeur et mon sommeil.', 'bien-etre'
FROM `user` u
WHERE u.login = 'demo_patient_02'
  AND NOT EXISTS (SELECT 1 FROM publication p WHERE p.id_user = u.id_user AND p.titre = 'Demo : petit objectif de la semaine');

INSERT INTO commentaire (id_publication, id_user, contenu)
SELECT p.id_publication, u.id_user, 'Commentaire fictif de demonstration : merci pour ce partage.'
FROM publication p
JOIN `user` author ON author.id_user = p.id_user AND author.login = 'demo_patient_01'
JOIN `user` u ON u.login = 'demo_patient_02'
WHERE p.titre = 'Demo : une pause respiration'
  AND NOT EXISTS (
      SELECT 1 FROM commentaire c
      WHERE c.id_publication = p.id_publication AND c.id_user = u.id_user
        AND c.contenu = 'Commentaire fictif de demonstration : merci pour ce partage.'
  );

INSERT IGNORE INTO aime (id_user, id_publication)
SELECT u.id_user, p.id_publication
FROM `user` u
JOIN publication p ON p.id_user = (SELECT id_user FROM `user` WHERE login = 'demo_patient_01')
WHERE u.login = 'demo_patient_02' AND p.titre = 'Demo : une pause respiration';

INSERT IGNORE INTO aime (id_user, id_publication)
SELECT u.id_user, p.id_publication
FROM `user` u
JOIN publication p ON p.id_user = (SELECT id_user FROM `user` WHERE login = 'demo_patient_02')
WHERE u.login = 'demo_patient_03' AND p.titre = 'Demo : petit objectif de la semaine';

INSERT INTO rendez_vous (id_patient, id_pro, motif, date_rendez_vous, message_patient, statut)
SELECT patient.id_user, pro.id_user, slots.motif, DATE_ADD(CURDATE(), INTERVAL slots.jours DAY),
       slots.message_patient, slots.statut
FROM (
    SELECT 'demo_patient_01' AS login, 'Suivi bien-etre (demonstration)' AS motif, 3 AS jours,
           'Rendez-vous fictif de demonstration.' AS message_patient, 'en_attente' AS statut
    UNION ALL
    SELECT 'demo_patient_02', 'Echange sommeil (demonstration)', 5,
           'Rendez-vous fictif de demonstration.', 'confirme'
    UNION ALL
    SELECT 'demo_patient_03', 'Bilan de suivi (demonstration)', -3,
           'Rendez-vous fictif termine de demonstration.', 'termine'
) slots
JOIN `user` patient ON patient.login = slots.login
JOIN `user` pro ON pro.login = 'demo_pro'
WHERE NOT EXISTS (
    SELECT 1 FROM rendez_vous rv
    WHERE rv.id_patient = patient.id_user AND rv.id_pro = pro.id_user
      AND rv.message_patient = slots.message_patient AND rv.motif = slots.motif
);

INSERT INTO fiche (id_rendez_vous, id_pro, medicaments, conseils, compte_rendu)
SELECT rv.id_rendez_vous, rv.id_pro, NULL,
       'Note fictive : poursuivre le suivi personnel et echanger avec un professionnel si besoin.',
       'Consultation de demonstration terminee. Aucun conseil medical reel.'
FROM rendez_vous rv
JOIN `user` patient ON patient.id_user = rv.id_patient AND patient.login = 'demo_patient_03'
WHERE rv.motif = 'Bilan de suivi (demonstration)' AND rv.statut = 'termine'
  AND NOT EXISTS (SELECT 1 FROM fiche f WHERE f.id_rendez_vous = rv.id_rendez_vous);

INSERT IGNORE INTO suivi_perso
    (id_user, date_suivi, humeur, heures_sommeil, eau_verres, note, id_case, temperature, meteo_code)
SELECT u.id_user, DATE_SUB(CURDATE(), INTERVAL days_back.n DAY),
       CASE MOD(u.id_user + days_back.n, 5)
           WHEN 0 THEN 3 WHEN 1 THEN 4 WHEN 2 THEN 5 WHEN 3 THEN 2 ELSE 4
       END,
       CASE MOD(u.id_user + days_back.n, 3) WHEN 0 THEN 6.5 WHEN 1 THEN 7.0 ELSE 8.0 END,
       4 + MOD(u.id_user + days_back.n, 5),
       'Entree fictive de demonstration.', NULL, NULL, NULL
FROM `user` u
CROSS JOIN (
    SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3
    UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
) days_back
WHERE u.login IN ('demo_patient_01', 'demo_patient_02', 'demo_patient_03')
  AND NOT EXISTS (
      SELECT 1 FROM suivi_perso s
      WHERE s.id_user = u.id_user AND s.note = 'Entree fictive de demonstration.'
  );

INSERT IGNORE INTO `map` (id_user, id_map, id_type, ligne, colonne, arbre, date_plantation, origine)
SELECT u.id_user, g.id_map, t.id_type,
       CASE u.login WHEN 'demo_patient_01' THEN 2 WHEN 'demo_patient_02' THEN 3 ELSE 4 END,
       3, t.code, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'quotidien'
FROM `user` u
CROSS JOIN garden_map g
CROSS JOIN tree_type t
WHERE u.login IN ('demo_patient_01', 'demo_patient_02', 'demo_patient_03')
  AND g.is_active = 1 AND t.code = 'olivier' AND t.actif = 1;

INSERT IGNORE INTO plantation (id_user, id_map, id_type, arbre, ligne, colonne, date_plantation)
SELECT m.id_user, m.id_map, m.id_type, m.arbre, m.ligne, m.colonne, m.date_plantation
FROM `map` m
JOIN `user` u ON u.id_user = m.id_user
WHERE u.login IN ('demo_patient_01', 'demo_patient_02', 'demo_patient_03')
  AND m.date_plantation = DATE_SUB(CURDATE(), INTERVAL 1 DAY);

INSERT IGNORE INTO seance_realisee
    (date_seance, duree_reelle_minutes, stress_avant, stress_apres, ressenti, commentaire, id_exercice, id_user)
SELECT DATE_SUB(CURDATE(), INTERVAL sessions.days_back DAY), sessions.duree, sessions.stress_avant,
       sessions.stress_apres, sessions.ressenti, 'Seance fictive de demonstration.',
       (SELECT MIN(id_exercice) FROM exercice), u.id_user
FROM `user` u
CROSS JOIN (
    SELECT 2 AS days_back, 5 AS duree, 7 AS stress_avant, 4 AS stress_apres, 'bien' AS ressenti
    UNION ALL SELECT 5, 8, 6, 3, 'tres_bien'
    UNION ALL SELECT 9, 4, 8, 5, 'neutre'
) sessions
WHERE u.login IN ('demo_patient_01', 'demo_patient_02', 'demo_patient_03')
  AND EXISTS (SELECT 1 FROM exercice)
  AND NOT EXISTS (
      SELECT 1 FROM seance_realisee s
      WHERE s.id_user = u.id_user AND s.commentaire = 'Seance fictive de demonstration.'
  );

INSERT IGNORE INTO wallet (id_user, solde, id_map_choisie)
SELECT id_user, 140, NULL
FROM `user`
WHERE login IN ('demo_patient_01', 'demo_patient_02', 'demo_patient_03');

INSERT IGNORE INTO coin_transaction (id_user, montant, type, ref, date_ref, id_item)
SELECT u.id_user, rewards.montant, 'serie',
       CONCAT('serie:', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL rewards.days_back DAY), '%Y-%m-%d')),
       DATE_SUB(CURDATE(), INTERVAL rewards.days_back DAY), NULL
FROM `user` u
CROSS JOIN (
    SELECT 4 AS days_back, 20 AS montant
    UNION ALL SELECT 3, 30
    UNION ALL SELECT 2, 40
    UNION ALL SELECT 1, 50
) rewards
WHERE u.login IN ('demo_patient_01', 'demo_patient_02', 'demo_patient_03')
  AND NOT EXISTS (
      SELECT 1 FROM coin_transaction tx
      WHERE tx.id_user = u.id_user AND tx.type = 'serie' AND tx.ref LIKE 'serie:%'
  );

INSERT IGNORE INTO login_streak (id_user, jours, dernier_jour)
SELECT id_user, 4, DATE_SUB(CURDATE(), INTERVAL 1 DAY)
FROM `user`
WHERE login IN ('demo_patient_01', 'demo_patient_02', 'demo_patient_03');

COMMIT;
