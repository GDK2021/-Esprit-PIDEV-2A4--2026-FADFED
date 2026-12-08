# FADFED

FADFED est une application web dédiée à la santé mentale : un espace bienveillant où chacun peut trouver des repères et des ressources, à son rythme et sans jugement.

Projet réalisé dans le cadre du PIDEV 2A4 (Esprit, 2026).

## Fonctionnalités

**Front-office (utilisateurs)**
- Page d'accueil avec présentation et ressources
- Inscription d'un compte *patient*, *professionnel* ou *pharmacien*
- Connexion et déconnexion
- Page profil : modification des informations personnelles et de la photo de profil (JPEG, PNG ou WebP, 2 Mo maximum)
- Espace pharmacien : création de la pharmacie, gestion du stock par arrivages datés après approbation, alertes de péremption, acceptation ou refus des réservations en cours et traitement des réservations expirées
- Recherche de médicaments, optimisation du nombre de pharmacies, réservation de 30 minutes et itinéraire Google Maps

**Back-office (administrateurs)**
- Connexion réservée aux comptes `admin`
- Liste des utilisateurs
- Ajout et suppression d'utilisateurs (un admin ne peut pas supprimer son propre compte)
- Modification/suppression des réservations et des arrivages (quantité et péremption) depuis la fiche de chaque pharmacie
- Suivi admin des récupérations après expiration des réservations, avec restitution du stock si le client n’est pas venu
- Approbation ou refus des nouvelles pharmacies

## Technologies

- PHP 8.1 ou plus récent (testé avec PHP 8.2 fourni par XAMPP)
- MySQL / MariaDB via PDO
- HTML, CSS et JavaScript (appels AJAX vers les contrôleurs, réponses JSON)

## Architecture (MVC)

```
FADFED/
├── control/                 Contrôleur et logique serveur
│   ├── userControl.php      Contrôleur unique : session, connexion PDO, actions HTTP
│   ├── pharmacyControl.php  Pharmacies, stock, recherche et réservations
│   ├── shema.sql            Schéma de la base de données
│   ├── migrations/          Migrations SQL
│   └── README.md            Détail du contrôleur et des sessions
├── model/
│   └── user.php             Classes user, admin et Pharmacien
└── view/
    ├── layout.php           Gabarit commun des pages
    ├── includes/            En-tête, barre de navigation, pied de page
    ├── frontOffice/         Accueil, connexion, inscription, profil, stock et recherche
    ├── BackOffice/          Connexion admin, gestion des utilisateurs et validation des pharmacies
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
| Recherche et réservation de médicaments | http://localhost/FADFED/view/frontOffice/commande.php |
| Gestion du stock pharmacien | http://localhost/FADFED/view/frontOffice/pharmacien.php |
| Gestion des utilisateurs | http://localhost/FADFED/view/BackOffice/liste.php |
| Validation des pharmacies | http://localhost/FADFED/view/BackOffice/pharmacies.php |

Tous les utilisateurs se connectent depuis la même page. Après connexion, les comptes administrateur sont dirigés vers le back-office et les autres comptes vers le front-office.
Les pharmacies nouvellement inscrites ne sont visibles dans les recherches qu'après approbation par un administrateur. Le pharmacien peut accepter une réservation en cours ou la refuser; un refus restitue immédiatement les quantités de sa pharmacie. Une réservation acceptée bloque le stock pendant 30 minutes. À son expiration, le stock reste bloqué jusqu’à la décision du pharmacien ou de l’administrateur sur la récupération, prise séparément pour chaque pharmacie : « récupérée » conserve le stock déduit, « non récupérée » le restitue.

Le planificateur cherche exactement la plus petite combinaison de pharmacies pour les médicaments sélectionnés; la distance sert à départager/prioriser les pharmacies lorsque la position est autorisée.

## Sécurité

- Mots de passe hachés avec `password_hash()` et jamais renvoyés par l'API
- Requêtes préparées PDO contre les injections SQL
- Validation des données côté serveur (et pas seulement en JavaScript)
- Cookie de session `HttpOnly` et `SameSite=Lax`, identifiant de session renouvelé à la connexion
- Jeton CSRF pour l'inscription, le profil, le stock et les réservations
- Opérations de gestion des utilisateurs réservées aux administrateurs

Plus de détails sur le contrôleur, les sessions et le compte de test : [control/README.md](control/README.md).
