# FADFED

FADFED est une application web dédiée à la santé mentale : un espace bienveillant où chacun peut trouver des repères et des ressources, à son rythme et sans jugement.

Projet réalisé dans le cadre du PIDEV 2A4 (Esprit, 2026).

## Fonctionnalités

**Front-office (utilisateurs)**
- Page d'accueil avec présentation et ressources
<<<<<<< HEAD
- Inscription d'un compte *patient* ou *professionnel*
- Connexion et déconnexion
- Page profil : modification des informations personnelles et de la photo de profil (JPEG, PNG ou WebP, 2 Mo maximum)
- Mon jardin : plateau 8×8 sur lequel planter des arbres
- Mon suivi : humeur, sommeil et hydratation au quotidien
- Exercices (lien « Exercices » dans la barre de navigation, à côté de « Mon suivi ») : catalogue filtrable par catégorie d'exercices guidés, séance avec minuteur (la série ne se termine que lorsque le temps est écoulé), historique des séances réalisées ; les administrateurs et professionnels créent et gèrent les exercices
=======
- Inscription d'un compte *patient*, *professionnel* ou *pharmacien*
- Connexion et déconnexion
- Page profil : modification des informations personnelles et de la photo de profil (JPEG, PNG ou WebP, 2 Mo maximum)
- Espace pharmacien : création de la pharmacie, gestion du stock par arrivages datés après approbation, alertes de péremption, acceptation ou refus des réservations en cours et traitement des réservations expirées
- Recherche de médicaments, optimisation du nombre de pharmacies, réservation de 30 minutes et itinéraire Google Maps
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967

**Back-office (administrateurs)**
- Connexion réservée aux comptes `admin`
- Liste des utilisateurs
- Ajout et suppression d'utilisateurs (un admin ne peut pas supprimer son propre compte)
<<<<<<< HEAD
- Gestion exercices (menu latéral, sous « Gestion des publications ») : CRUD des exercices et des catégories ; une catégorie qui contient des exercices ne peut pas être supprimée
=======
- Modification/suppression des réservations et des arrivages (quantité et péremption) depuis la fiche de chaque pharmacie
- Suivi admin des récupérations après expiration des réservations, avec restitution du stock si le client n’est pas venu
- Approbation ou refus des nouvelles pharmacies
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967

## Technologies

- PHP 8.1 ou plus récent (testé avec PHP 8.2 fourni par XAMPP)
- MySQL / MariaDB via PDO
- HTML, CSS et JavaScript (appels AJAX vers les contrôleurs, réponses JSON)

## Architecture (MVC)

```
FADFED/
├── control/                 Contrôleur et logique serveur
│   ├── userControl.php      Contrôleur unique : session, connexion PDO, actions HTTP
<<<<<<< HEAD
│   ├── gardenControl.php    Jardin (table map) et suivi personnel (table suivi_perso)
│   ├── categorieControl.php Catégories (table categorie) : CRUD admin, nom unique
│   ├── exerciceControl.php  Exercices (table exercice) et séances (table seance_realisee), minuteur côté serveur
=======
│   ├── pharmacyControl.php  Pharmacies, stock, recherche et réservations
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
│   ├── shema.sql            Schéma de la base de données
│   ├── migrations/          Migrations SQL
│   └── README.md            Détail du contrôleur et des sessions
├── model/
<<<<<<< HEAD
│   └── user.php             Classes user et admin
└── view/
    ├── layout.php           Gabarit commun des pages
    ├── includes/            En-tête, barre de navigation, pied de page
    ├── frontOffice/         Accueil, connexion, inscription, profil
    ├── BackOffice/          Connexion admin et gestion des utilisateurs
=======
│   └── user.php             Classes user, admin et Pharmacien
└── view/
    ├── layout.php           Gabarit commun des pages
    ├── includes/            En-tête, barre de navigation, pied de page
    ├── frontOffice/         Accueil, connexion, inscription, profil, stock et recherche
    ├── BackOffice/          Connexion admin, gestion des utilisateurs et validation des pharmacies
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
    └── assets/              CSS, JavaScript, images et photos de profil
```

### Actions du contrôleur

Les pages appellent `control/userControl.php` en AJAX, avec le paramètre `action` :

| Action | Méthode | Rôle |
|--------|---------|------|
| `login` | POST | Connexion (front-office ou back-office) |
| `logout` | GET | Déconnexion |
| `register` | POST | Création de compte |
| `profile` | GET / POST | Consulter / modifier son profil |
| `list` | GET | Liste des utilisateurs (admin) |
| `add` | POST | Ajout d'un utilisateur (admin) |
| `delete` | POST | Suppression d'un utilisateur (admin) |

Les vues incluent aussi `userControl.php` pour utiliser les fonctions de session (`start_app_session()`, `current_authenticated_user()`…).

## Installation

1. Installer [XAMPP](https://www.apachefriends.org/) et démarrer **Apache** et **MySQL**.
2. Placer le projet dans `C:\xampp\htdocs\FADFED`.
3. Créer la base de données et la table `user` :

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root < .\control\shema.sql
   ```

4. Si besoin, adapter les identifiants de connexion dans `control/userControl.php` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`). Par défaut : base `web_app`, utilisateur `root`, sans mot de passe.
5. Si la base a été créée avant l'ajout des photos de profil, appliquer une fois la migration :

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root web_app < .\control\migrations\add_photo_profil.sql
   ```

<<<<<<< HEAD
6. Base déjà créée avec l'ancienne table `exercice` (colonne `type_exercice`) : appliquer une fois la migration catégories :

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root web_app < .\control\migrations\add_categorie.sql
   ```

7. Créer un compte administrateur (le mot de passe est demandé puis haché) :
=======
6. Installer les tables de pharmacies, médicaments, stocks et réservations :

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root web_app < .\control\migrations\add_pharmacy_reservation.sql
   ```

7. Ajouter le suivi des arrivages et des dates de péremption. Le stock déjà présent sera marqué « date inconnue » et devra être reclassé depuis l’espace pharmacien avant de pouvoir être réservé :

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root web_app < .\control\migrations\add_stock_arrivals.sql
   ```

8. Ajouter le suivi de récupération par pharmacie. Les anciennes réservations expirées seront marquées « non récupérées », car leur stock a déjà été restitué par l’ancien fonctionnement :

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root web_app < .\control\migrations\add_reservation_pickup_status.sql
   ```

9. Ajouter les états d’acceptation et de refus des réservations par les pharmaciens :

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root web_app < .\control\migrations\add_pharmacist_reservation_status.sql
   ```

10. Créer un compte administrateur (le mot de passe est demandé puis haché) :
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967

   ```powershell
   C:\xampp\php\php.exe .\control\userControl.php create_admin admin
   ```

## Utilisation

| Page | Adresse |
|------|---------|
| Accueil | http://localhost/FADFED/view/frontOffice/index.php |
| Inscription | http://localhost/FADFED/view/frontOffice/register.php |
| Connexion | http://localhost/FADFED/view/frontOffice/login.php |
| Profil | http://localhost/FADFED/view/frontOffice/profile.php |
<<<<<<< HEAD
| Mon jardin | http://localhost/FADFED/view/frontOffice/garden.php |
| Mon suivi | http://localhost/FADFED/view/frontOffice/suivi.php |
| Connexion admin | http://localhost/FADFED/view/BackOffice/login.php |
| Gestion des utilisateurs | http://localhost/FADFED/view/BackOffice/liste.php |
| Gestion exercices (catégories + exercices) | http://localhost/FADFED/view/BackOffice/exercices.php |

Les administrateurs se connectent uniquement par le back-office, les autres utilisateurs par le front-office.

## Jardin et suivi personnel

Deux pages pour les utilisateurs connectés (liens « Mon jardin » et « Mon suivi » dans la barre de navigation) :

- **Mon jardin** (`view/frontOffice/garden.php`) : plateau 8×8 façon échiquier (colonnes A–H, lignes 1–8). On choisit une case libre pour y planter un arbre, ou on retire un arbre existant. Chaque utilisateur a son propre jardin. Table `map`.
- **Mon suivi** (`view/frontOffice/suivi.php`) : une entrée par jour avec humeur (1 à 5), heures de sommeil, verres d'eau, note et arbre lié (facultatifs). Table `suivi_perso`.

Contrôleur : `control/gardenControl.php` (actions `map_list`, `map_plant`, `map_remove`, `suivi_list`, `suivi_save`, `suivi_delete`). Les écritures sont protégées par le jeton CSRF et limitées aux données de l'utilisateur connecté.

Pour une base existante, appliquer une fois la migration :

```powershell
C:\xampp\mysql\bin\mysql.exe -u root web_app < .\control\migrations\add_garden_tables.sql
```
=======
| Recherche et réservation de médicaments | http://localhost/FADFED/view/frontOffice/commande.php |
| Gestion du stock pharmacien | http://localhost/FADFED/view/frontOffice/pharmacien.php |
| Gestion des utilisateurs | http://localhost/FADFED/view/BackOffice/liste.php |
| Validation des pharmacies | http://localhost/FADFED/view/BackOffice/pharmacies.php |

Tous les utilisateurs se connectent depuis la même page. Après connexion, les comptes administrateur sont dirigés vers le back-office et les autres comptes vers le front-office.
Les pharmacies nouvellement inscrites ne sont visibles dans les recherches qu'après approbation par un administrateur. Le pharmacien peut accepter une réservation en cours ou la refuser; un refus restitue immédiatement les quantités de sa pharmacie. Une réservation acceptée bloque le stock pendant 30 minutes. À son expiration, le stock reste bloqué jusqu’à la décision du pharmacien ou de l’administrateur sur la récupération, prise séparément pour chaque pharmacie : « récupérée » conserve le stock déduit, « non récupérée » le restitue.

Le planificateur cherche exactement la plus petite combinaison de pharmacies pour les médicaments sélectionnés; la distance sert à départager/prioriser les pharmacies lorsque la position est autorisée.
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967

## Sécurité

- Mots de passe hachés avec `password_hash()` et jamais renvoyés par l'API
- Requêtes préparées PDO contre les injections SQL
- Validation des données côté serveur (et pas seulement en JavaScript)
- Cookie de session `HttpOnly` et `SameSite=Lax`, identifiant de session renouvelé à la connexion
<<<<<<< HEAD
- Jeton CSRF pour la mise à jour du profil
- Opérations de gestion des utilisateurs réservées aux administrateurs

Plus de détails sur le contrôleur, les sessions et le compte de test : [control/README.md](control/README.md).

## Modules Rendez-vous et fiche de consultation (MVC)

Les deux tâches sont organisées selon les mêmes dossiers MVC que le reste du projet :

```text
yes/
├── control/
│   ├── rendezVousControl.php   # Contrôleur HTTP des rendez-vous
│   ├── ficheControl.php        # Contrôleur HTTP des fiches de consultation
│   └── migrations/
│       └── add_rendez_vous_fiche.sql
├── model/
│   ├── rendez_vous.php         # Requêtes SQL liées aux rendez-vous
│   └── fiche.php               # Requêtes SQL liées aux fiches
└── view/
    ├── frontOffice/
    │   ├── rendezVous.php      # Vue patient : demander un rendez-vous
    │   ├── rendezVousPro.php   # Vue professionnel : traiter les demandes
    │   └── fiche.php           # Vue : consulter ou remplir la fiche
    └── assets/
        ├── css/rendez-vous-fiche.css
        └── js/
            ├── rendez-vous-patient.js
            ├── rendez-vous-pro.js
            └── fiche-consultation.js
```

Les vues chargent les contrôleurs nécessaires à l'authentification et les modèles nécessaires à l'affichage initial. Les opérations AJAX sont envoyées aux contrôleurs dans `control/`. Les modèles dans `model/` exécutent les requêtes PDO. Les fichiers JavaScript et CSS restent dans `view/assets/`.

Les URL des contrôleurs et des ressources sont construites à partir du chemin réel de la page PHP puis transmises aux scripts par `data-api`. Cela évite de dépendre d'un nom fixe pour le dossier du projet sous `htdocs`.

### Pages

- Patient : `view/frontOffice/rendezVous.php`
- Professionnel : `view/frontOffice/rendezVousPro.php`
- Fiche de consultation : `view/frontOffice/fiche.php?id=IDENTIFIANT_RENDEZ_VOUS`

### Contrôleurs et actions

- `control/rendezVousControl.php?action=professionnels` : liste des professionnels (GET).
- `control/rendezVousControl.php?action=patient-list` : rendez-vous du patient connecté (GET).
- `control/rendezVousControl.php?action=pro-list` : rendez-vous du professionnel connecté (GET).
- `control/rendezVousControl.php?action=create` : création d'une demande (POST + CSRF).
- `control/rendezVousControl.php?action=cancel` : annulation par le patient (POST + CSRF).
- `control/rendezVousControl.php?action=status` : confirmation ou refus par le professionnel (POST + CSRF).
- `control/ficheControl.php?action=get&id=...` : consultation de la fiche (GET).
- `control/ficheControl.php?action=save&id=...` : enregistrement de la fiche par le professionnel (POST + CSRF).

Les contrôleurs vérifient le rôle et l'appartenance du rendez-vous à l'utilisateur connecté. Les modèles effectuent les requêtes SQL préparées.

### Installation de la base

Dans phpMyAdmin, sélectionnez la base `web_app`, puis importez une seule fois :

`control/migrations/add_rendez_vous_fiche.sql`

Cette migration crée les tables `rendez_vous` et `fiche`. Elle suppose que la table `user` existe déjà avec la clé primaire `id_user` et les rôles `patient` et `pro`.

### Vérification des chemins

Si le projet est placé dans `C:\\xampp\\htdocs\\FADFED_projet_corrige_rendez_vous\\yes`, les pages sont accessibles avec :

- `http://localhost/FADFED_projet_corrige_rendez_vous/yes/view/frontOffice/rendezVous.php`
- `http://localhost/FADFED_projet_corrige_rendez_vous/yes/view/frontOffice/rendezVousPro.php`

Le nom du dossier parent peut être différent : les chemins des scripts et des contrôleurs sont calculés automatiquement depuis la page ouverte.
=======
- Jeton CSRF pour l'inscription, le profil, le stock et les réservations
- Opérations de gestion des utilisateurs réservées aux administrateurs

Plus de détails sur le contrôleur, les sessions et le compte de test : [control/README.md](control/README.md).
>>>>>>> 33a1e1b5bc757bd801dd7bf66f228b891ec66967
