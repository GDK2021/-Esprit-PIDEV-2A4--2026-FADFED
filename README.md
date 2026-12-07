# FADFED

FADFED est une application web dédiée à la santé mentale : un espace bienveillant où chacun peut trouver des repères et des ressources, à son rythme et sans jugement.

Projet réalisé dans le cadre du PIDEV 2A4 (Esprit, 2026).

## Fonctionnalités

**Front-office (utilisateurs)**
- Page d'accueil avec présentation et ressources
- Inscription d'un compte *patient* ou *professionnel*
- Connexion et déconnexion
- Page profil : modification des informations personnelles et de la photo de profil (JPEG, PNG ou WebP, 2 Mo maximum)
- Mon jardin : plateau 8×8 sur lequel planter **1 arbre par jour**, débloqué par le suivi du jour
- Mon suivi : humeur, sommeil et hydratation au quotidien

**Back-office (administrateurs)**
- Connexion réservée aux comptes `admin`
- Liste des utilisateurs
- Ajout et suppression d'utilisateurs (un admin ne peut pas supprimer son propre compte)
- **Gestion du jardin** : ajouter, modifier, désactiver ou supprimer les arbres ; modifier le texte des questions du suivi

## Technologies

- PHP 8.1 ou plus récent (testé avec PHP 8.2 fourni par XAMPP)
- MySQL / MariaDB via PDO
- HTML, CSS et JavaScript (appels AJAX vers les contrôleurs, réponses JSON)

## Architecture (MVC)

```
FADFED/
├── control/                 Contrôleur et logique serveur
│   ├── userControl.php      Contrôleur unique : session, connexion PDO, actions HTTP
│   ├── gardenControl.php    Jardin (map), journal (plantation), suivi (suivi_perso) + actions admin (arbres, questions)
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

6. Créer un compte administrateur (le mot de passe est demandé puis haché) :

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
| Gestion du jardin (admin) | http://localhost/FADFED/view/BackOffice/jardin.php |
| Gestion des utilisateurs | http://localhost/FADFED/view/BackOffice/liste.php |

Les administrateurs se connectent uniquement par le back-office, les autres utilisateurs par le front-office.

## Jardin et suivi personnel

Deux pages pour les utilisateurs connectés (liens « Mon jardin » et « Mon suivi » dans la barre de navigation) :

- **Mon suivi** (`view/frontOffice/suivi.php`) : une entrée par jour avec humeur (1 à 5), heures de sommeil, verres d'eau, note et arbre lié. Table `suivi_perso`.
- **Mon jardin** (`view/frontOffice/garden.php`) : plateau de 8×8 cercles (sans lettres ni numéros). Chaque utilisateur a son propre jardin. Table `map`.

### Règle métier : « un suivi complet = un arbre par jour »

1. Étape 1 : l'utilisateur remplit son suivi **d'aujourd'hui** avec humeur, sommeil **et** eau.
2. Étape 2 : l'arbre du jour est débloqué ; il peut le planter sur une case libre.
3. Un seul arbre par jour. **Retirer un arbre ne rend pas l'arbre du jour** : la table `plantation` (journal) n'est jamais effacée.

Cette règle est vérifiée **côté serveur** (`gardenDaily()` dans `control/gardenControl.php`) ; le navigateur affiche seulement l'état renvoyé (carte « progression du jour », cases verrouillées, messages). La date du jour est celle du serveur (fuseau `Africa/Tunis`), pas celle du navigateur.

| Table | Rôle |
|---|---|
| `map` | arbres actuellement dans le jardin (une ligne par case occupée) |
| `plantation` | journal des plantations ; `UNIQUE (id_user, date_plantation)` garantit 1 arbre/jour, même avec deux requêtes simultanées |
| `suivi_perso` | suivi quotidien ; `UNIQUE (id_user, date_suivi)` |
| `tree_type` | types d'arbres gérés par l'admin (nom, icône, description, actif) |
| `suivi_question` | texte des 4 questions du suivi (libellé + aide), modifiable par l'admin |

La plantation écrit `plantation` et `map` dans une **transaction** : les deux réussissent ou aucun.

Contrôleur : `control/gardenControl.php` (actions `map_list`, `map_plant`, `map_remove`, `suivi_list`, `suivi_save`, `suivi_delete`). Les écritures sont protégées par le jeton CSRF et limitées aux données de l'utilisateur connecté.

### Back-office : gestion du jardin (`view/BackOffice/jardin.php`)

Réservée aux comptes `admin` (vérifié côté serveur à chaque action, écritures protégées par CSRF) :

| Action admin | Effet |
|---|---|
| `admin_list` | liste de tous les arbres (avec le nombre d'utilisations) et des questions |
| `admin_tree_save` | **ajoute** un arbre (sans `id_type`) ou le **modifie** (nom, icône, description, actif) |
| `admin_tree_delete` | **supprime** un arbre ; refusé s'il a déjà été planté (on le désactive à la place) |
| `admin_question_save` | modifie le **libellé** et l'**aide** d'une question du suivi |

- Un arbre **désactivé** n'est plus proposé pour une nouvelle plantation, mais reste visible dans les jardins où il est déjà planté.
- Le `code` d'un arbre (valeur stockée dans `map.arbre` et `plantation.arbre`) est fixé à la création : renommer un arbre ne casse donc aucun jardin.
- Les questions sont au nombre de 4 (humeur, sommeil, eau, note) : l'admin change leur texte, pas la règle « suivi complet = humeur + sommeil + eau ».

Pour une base existante, appliquer une fois la migration (elle crée `plantation`, `tree_type` et `suivi_question`, reprend les arbres déjà plantés ; elle peut être relancée sans risque) :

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
