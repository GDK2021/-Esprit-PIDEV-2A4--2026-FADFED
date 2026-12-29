# Contrôleur PHP

`userControl.php` centralise les actions HTTP et les fonctions de session et de base de données. Les endpoints sont sélectionnés avec le paramètre `action` :

- `login`, `logout`, `register`
- `list`, `add`, `delete` (réservés à l’administration)
- `profile` (GET pour consulter, POST pour modifier)

Les pages peuvent inclure `userControl.php` pour utiliser les fonctions de session :

- `start_app_session()` démarre ou reprend la session avec des paramètres de cookie sécurisés.
- `set_authenticated_user($userId, $role)` enregistre uniquement l’identifiant et le rôle de l’utilisateur après une authentification réussie, puis renouvelle l’identifiant de session.
- `current_authenticated_user()` retourne ces deux informations ou `null`.
- `is_authenticated()` indique si un utilisateur est connecté.
- `logout_user()` efface les données et le cookie de session.

Le mot de passe n’est jamais enregistré dans la session.

## Compte administrateur de test

Les actions du contrôleur sont centralisées dans `userControl.php` et sélectionnées avec le paramètre `action`. La page de connexion du back-office est `view/BackOffice/login.php`. Démarrez MySQL dans XAMPP, puis créez le compte de test depuis la racine du projet :

```powershell
C:\xampp\php\php.exe .\control\userControl.php create_admin admin
```

Saisissez `admin1234` à l’invite du mot de passe. Le mot de passe est haché avant d’être enregistré. Le script est exécutable uniquement en ligne de commande et refuse de modifier un compte existant. Après les tests, supprimez le compte de test dans la table `user` (`DELETE FROM user WHERE login = 'admin' AND role = 'admin';`).

## Profils

La page `view/frontOffice/profile.php` permet à tout utilisateur connecté de modifier ses informations et sa photo. Pour une base créée avant cette fonctionnalité, appliquez une fois la migration :

```powershell
C:\xampp\mysql\bin\mysql.exe -u root web_app < .\control\migrations\add_photo_profil.sql
```

Les photos acceptées sont JPEG, PNG et WebP, jusqu’à 2 Mo.

## Donnees de demonstration

Pre-requis : le schema principal et les migrations des modules doivent deja etre appliques.
Pour remplir les principaux ecrans avec des profils et activites fictifs, executez depuis la racine du projet :

```powershell
C:\xampp\mysql\bin\mysql.exe -u root web_app < .\control\seed_demo_data.sql
```

Le seed est relancable sans modifier les donnees existantes. Il ajoute des comptes `demo_*`, des rendez-vous,
publications, stocks de pharmacie et historiques de bien-etre/jardin/boutique. Les adresses e-mail utilisent le domaine
reserve `.test`; les numeros sont non joignables. Ces comptes et donnees sont destines uniquement aux bases locales
ou de demonstration, jamais a une base de production.

Identifiants de connexion des comptes de demonstration :

- Admin : `demo_admin`
- Professionnel : `demo_pro`
- Patients : `demo_patient_01`, `demo_patient_02`, `demo_patient_03`
- Pharmaciens : `demo_pharmacien_01`, `demo_pharmacien_02`
- Mot de passe commun : `Demo-FADFED-2026!`

## Conseiller IA pour les pharmaciens

Le conseiller utilise l’API Gemini `generateContent`. Configurez `GEMINI_API_KEY` dans l’environnement du serveur Apache (par exemple dans la configuration Apache locale, jamais dans le dépôt ni dans le navigateur). `GEMINI_MODEL` est facultatif ; le modèle par défaut est `gemini-3.6-flash`. Après modification de la configuration Apache, redémarrez Apache. L’extension PHP cURL doit être activée.

À chaque question, le texte de l’échange et les données opérationnelles suivantes sont envoyés à Google Gemini : le stock et les dates de péremption de la pharmacie, les totaux de réservations par statut, ainsi que les dix médicaments les plus réservés et leurs volumes de réservation. Le serveur n’ajoute pas les noms, coordonnées ou identifiants des pharmaciens ou clients au contexte ; évitez également de les saisir dans vos messages. Consultez les conditions et paramètres de traitement des données de votre compte Google AI Studio.

L’assistant fournit des indications de gestion de stock uniquement ; il ne doit pas être utilisé pour un avis médical. Les réservations ne sont pas des ventes.
## Jardin v2 (suivi → 1 arbre / jour, maps et arbres administrables)

**Installation d'une base existante** : `mysql -u root web_app < control/migrations/add_garden_v2.sql` après
`add_garden_tables.sql`. Cette migration peut aussi être relancée pour mettre à niveau l'ancien journal `plantation`.
Nouvelle base : `control/shema.sql` contient déjà tout.

| Table | Rôle |
|---|---|
| `tree_type` | types d'arbres (nom, icône/emoji, image, description, rareté, tag bien-être, actif) |
| `garden_map` | maps (thème, lignes × colonnes, cases bloquées JSON, **une seule active** : index unique sur colonne générée) |
| `map` | arbres vivants par patient et par map (existante, + `id_map`, `id_type`) |
| `plantation` | journal des plantations ; `UNIQUE (id_user, date_plantation)` = la règle **1 arbre / jour** |

**Règle métier (serveur, `gardenControl.php`)** — plantation autorisée si, à la date du jour (fuseau `APP_TIMEZONE`,
Africa/Tunis) : le suivi est complet (humeur + sommeil + eau) ET aucune ligne `plantation` n'existe. Vérifiée dans une
transaction avec verrou sur l'utilisateur ; la contrainte UNIQUE couvre les requêtes simultanées. Retirer un arbre ne
rend pas l'arbre du jour.

Endpoints patient (`gardenControl.php?action=`) : `garden_state`, `map_plant`, `map_remove`, `suivi_list`,
`suivi_save`, `suivi_delete`. Back-office (`adminGardenControl.php?action=`, admin + CSRF) : `admin_tree_list|save|toggle|delete`,
`admin_map_list|save|activate|delete`. Pages : `BackOffice/trees.php`, `BackOffice/maps.php`.

Front : `ui-feedback.js` (`Ui.toast / Ui.confirm / Ui.popover`, aucun alert()/confirm() natif), `terrain.js` (carte
organique), `daily.js` (barre de progression).


## Architecture et sécurité (conformité workshop « Sessions et Sécurité PHP »)

- **MVC strict** : `model/*` = attributs privés + getters/setters + `fromArray()` (aucun SQL, aucune logique) ;
  `control/*` = toute la logique (classes `GardenController`, `AdminGardenController`, requêtes PDO préparées) ;
  `view/*` = affichage uniquement (`htmlspecialchars` côté PHP, `textContent` côté JS).
- **POO** : `GardenController` (jardin, suivi, règle 1 arbre/jour), `AdminGardenController extends GardenController`
  (CRUD arbres + maps). Modèles : `tree_type`, `garden_map`, `map`, `plantation`, `suivi_perso`.
- **CRUD à jointures** : `tree_type` ⟕ `map` ⟕ `plantation` et `garden_map` ⟕ `map` (compteurs d'usage en back-office) ;
  côté patient `map` ⟕ `tree_type`, `plantation` ⟕ `tree_type` ⟕ `garden_map`.
- **Sessions** (`userControl.php`) : cookie HttpOnly + SameSite=Lax, `use_strict_mode`, `session_regenerate_id(true)`
  à la connexion, expiration après 30 min d'inactivité (`SESSION_LIFETIME`), déconnexion complète.
- **Rôle revérifié en base à chaque requête** (`verified_authenticated_user()`) : un admin rétrogradé ou un compte supprimé
  perd immédiatement l'accès, même avec une session encore valide.
- **En-têtes HTTP** (`send_security_headers()`) : X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Content-Security-Policy.
- **CSRF** sur toutes les écritures (`hash_equals`), **requêtes préparées** partout (`ATTR_EMULATE_PREPARES = false`),
  upload d'images validé (type MIME réel, taille, dimensions) et dossier sans exécution de scripts.
