# FADFED

FADFED est une application web dédiée à la santé mentale : un espace bienveillant où chacun peut trouver des repères et des ressources, à son rythme et sans jugement.

Projet réalisé dans le cadre du PIDEV 2A4 (Esprit, 2026).

## Fonctionnalités

**Front-office (utilisateurs)**
- Page d'accueil avec présentation et ressources
- Inscription d'un compte *patient* ou *professionnel*
- Connexion et déconnexion
- Page profil : modification des informations personnelles et de la photo de profil (JPEG, PNG ou WebP, 2 Mo maximum)
- Mon jardin : plateau 8×8 sur lequel planter des arbres
- Mon suivi : humeur, sommeil et hydratation au quotidien
- Exercices (lien « Exercices » dans la barre de navigation, à côté de « Mon suivi ») : catalogue filtrable par catégorie d'exercices guidés, séance avec minuteur (la série ne se termine que lorsque le temps est écoulé), historique des séances réalisées ; les administrateurs et professionnels créent et gèrent les exercices

**Back-office (administrateurs)**
- Connexion réservée aux comptes `admin`
- Liste des utilisateurs
- Ajout et suppression d'utilisateurs (un admin ne peut pas supprimer son propre compte)
- Gestion exercices (menu latéral, sous « Gestion des publications ») : CRUD des exercices et des catégories ; une catégorie qui contient des exercices ne peut pas être supprimée

## Technologies

- PHP 8.1 ou plus récent (testé avec PHP 8.2 fourni par XAMPP)
- MySQL / MariaDB via PDO
- HTML, CSS et JavaScript (appels AJAX vers les contrôleurs, réponses JSON)

## Architecture (MVC)

```
FADFED/
├── control/                 Contrôleur et logique serveur
│   ├── userControl.php      Contrôleur unique : session, connexion PDO, actions HTTP
│   ├── gardenControl.php    Jardin (table map) et suivi personnel (table suivi_perso)
│   ├── categorieControl.php Catégories (table categorie) : CRUD admin, nom unique
│   ├── exerciceControl.php  Exercices (table exercice) et séances (table seance_realisee), minuteur côté serveur
│   ├── shema.sql            Schéma de la base de données
│   ├── migrations/          Migrations SQL
│   └── README.md            Détail du contrôleur et des sessions
├── model/
│   └── user.php             Classes user et admin
└── view/
    ├── layout.php           Gabarit commun des pages
    ├── includes/            En-tête, barre de navigation, pied de page
    ├── frontOffice/         Accueil, connexion, inscription, profil
    ├── BackOffice/          Connexion admin et gestion des utilisateurs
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

6. Base déjà créée avec l'ancienne table `exercice` (colonne `type_exercice`) : appliquer une fois la migration catégories :

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root web_app < .\control\migrations\add_categorie.sql
   ```

7. Créer un compte administrateur (le mot de passe est demandé puis haché) :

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

## Sécurité

- Mots de passe hachés avec `password_hash()` et jamais renvoyés par l'API
- Requêtes préparées PDO contre les injections SQL
- Validation des données côté serveur (et pas seulement en JavaScript)
- Cookie de session `HttpOnly` et `SameSite=Lax`, identifiant de session renouvelé à la connexion
- Jeton CSRF pour la mise à jour du profil
- Opérations de gestion des utilisateurs réservées aux administrateurs

Plus de détails sur le contrôleur, les sessions et le compte de test : [control/README.md](control/README.md).
