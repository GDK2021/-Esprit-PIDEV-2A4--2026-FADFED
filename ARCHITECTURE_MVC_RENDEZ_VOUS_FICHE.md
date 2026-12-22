# Architecture MVC — Rendez-vous et fiche de consultation

## Répartition des responsabilités

| Couche | Fichiers | Responsabilité |
|---|---|---|
| Model | `model/rendez_vous.php`, `model/fiche.php` | Accès PDO, SELECT, INSERT, UPDATE et récupération des données. |
| Controller | `control/rendezVousControl.php`, `control/ficheControl.php` | Réception des actions HTTP, vérification session/rôle/CSRF, validation, appels aux modèles et réponses JSON. |
| View | `view/frontOffice/rendezVous.php`, `rendezVousPro.php`, `fiche.php` | Affichage des formulaires et des informations. |
| Assets | `view/assets/js/`, `view/assets/css/` | Interactions navigateur et présentation. |
| Migration | `control/migrations/add_rendez_vous_fiche.sql` | Création des tables `rendez_vous` et `fiche`. |

## Flux d'une demande de rendez-vous

1. Le patient ouvre `view/frontOffice/rendezVous.php`.
2. La vue charge les professionnels depuis le modèle `RendezVous`.
3. `rendez-vous-patient.js` envoie l'action au contrôleur `rendezVousControl.php`.
4. Le contrôleur vérifie la session, le rôle patient, le jeton CSRF et les données reçues.
5. Le modèle `RendezVous` enregistre ou lit les rendez-vous dans MySQL.
6. Le contrôleur renvoie une réponse JSON au JavaScript.

## Flux de la fiche

1. Le professionnel ouvre `rendezVousPro.php` et choisit une fiche.
2. La vue `fiche.php` transmet l'identifiant du rendez-vous au script `fiche-consultation.js`.
3. Le script appelle `ficheControl.php?action=get` pour charger les données.
4. Le contrôleur vérifie que le rendez-vous appartient au professionnel ou au patient connecté.
5. Seul le professionnel peut envoyer `action=save`; le contrôleur vérifie aussi le jeton CSRF.
6. Le modèle `Fiche` enregistre la fiche. Le patient associé peut ensuite la consulter en lecture seule.

## Chemins

Les vues calculent la racine web de l'application à partir de `$_SERVER['SCRIPT_NAME']`. Elles injectent les URL des contrôleurs dans `data-api` et génèrent les URL CSS/JS depuis cette même racine. Les scripts ne supposent donc pas que l'application est installée directement à la racine du serveur.

## Base de données

Importer `control/migrations/add_rendez_vous_fiche.sql` dans la base `web_app`. La table `rendez_vous` relie un patient et un professionnel à une demande. La table `fiche` est reliée au rendez-vous avec une contrainte `UNIQUE`, donc un rendez-vous possède au maximum une fiche de consultation.
