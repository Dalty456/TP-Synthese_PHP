# Corrections apportées à la version reprise

Trace des problèmes relevés lors de l'analyse de l'application de l'an passé et
de la correction faite pour chacun (matière pour les parties « Analyse » et
« Réalisation » du rapport). Branche : `fix/audit-securite-mvc`.

## Sécurité

| Problème | Correction | Fichiers |
| --- | --- | --- |
| « Se souvenir de moi » : le cookie contenait l'identifiant en clair, il suffisait de le forger pour se connecter à la place de n'importe qui | Jeton aléatoire de 256 bits dans le cookie, seule son empreinte SHA-256 est en base, avec date d'expiration ; invalidé à la déconnexion et au changement de mot de passe | `app/Libraries/AuthService.php`, `app/Models/TeachersModel.php` |
| Mot de passe SMTP et identifiants de la base écrits dans le code | Valeurs vides dans `Config/`, tout vient de `.env` | `app/Config/Email.php`, `app/Config/Database.php` |
| Sessions, logs et debugbar commités (données personnelles) | Retirés du suivi git | `writable/` |
| Protection CSRF désactivée | Filtre `csrf` global, jeton en session ; tous les formulaires POST passent par `form_open()` qui insère le jeton | `app/Config/Filters.php`, `app/Config/Security.php`, vues |
| Actions destructrices en GET (`ds/refuser`, `rattrapage/refuser`, déconnexion) | Routes en POST, boutons dans des formulaires | `app/Config/Routes.php`, vues |
| Pages et points d'accès AJAX accessibles sans connexion (ressources du profil, liste des étudiants) | Toutes les routes non publiques sont dans le groupe `auth`, puis `role:DE` ou `role:ENS` | `app/Config/Routes.php`, `app/Filters/` |
| Un enseignant pouvait modifier ou annuler le rattrapage d'un collègue ; le code enseignant venait d'un champ caché | Contrôle « est l'enseignant du DS / du rattrapage » dans le contrôleur ; le code enseignant est lu en base | `app/Controllers/DS.php`, `app/Controllers/Rattrapage.php` |
| Mot de passe par défaut `changeme123`, affiché à l'écran | Mot de passe aléatoire inconnu de tous + mail avec lien pour choisir le sien (72 h) ; mot de passe provisoire affiché une fois seulement si le mail échoue | `app/Controllers/Profil.php`, `app/Views/emails/compte_cree.php` |
| Jeton de réinitialisation stocké en clair | Empreinte SHA-256 en base | `app/Models/TeachersModel.php` |
| Messages flash affichés sans échappement | Un seul gabarit, toujours `esc()` | `app/Views/layouts/_flash.php` |
| Données non échappées dans le HTML des mails | Mails rendus par des vues avec `esc()` | `app/Views/emails/` |
| Longueur minimale du mot de passe : 6 dans la règle, « 8 » dans le message | 8 partout | `Auth.php`, `Profil.php` |
| `generate_hash.php` à la racine | Supprimé | — |
| Aucune limite aux tentatives de connexion (force brute sur les mots de passe) | Filtre `throttle` (Throttler CI4) sur `POST connecter` et `POST mot-de-passe-oublie` : 5 essais par minute et par IP, puis message « Trop de tentatives » | `app/Filters/ThrottleFilter.php`, `app/Config/Filters.php`, `app/Config/Routes.php`, `tests/unit/ThrottleFilterTest.php` |

## Architecture et MVC

| Problème | Correction | Fichiers |
| --- | --- | --- |
| Test « connecté ? / bon rôle ? » recopié dans une vingtaine de méthodes, `app/Filters` vide | `AuthFilter` et `RoleFilter`, appliqués par groupes de routes | `app/Filters/`, `app/Config/Routes.php` |
| Contrôleurs instanciés par d'autres contrôleurs (`new Auth()`, `new MailController()`), `echo` dans `MailController` | Services `auth` et `notifier` dans `app/Libraries`, déclarés dans `Config/Services.php` ; `MailController` supprimé | `app/Libraries/`, `app/Config/Services.php` |
| `isConnected()`, `isDE()`, `isENS()` renvoyaient l'inverse de leur nom | Supprimées (remplacées par les filtres) | `app/Controllers/Auth.php` |
| Le layout instanciait un modèle et interrogeait la base à chaque page | Nom, prénom et photo lus dans la session | `app/Views/layouts/default.php` |
| HTML des mails concaténé dans les contrôleurs | Vues `emails/*` | `app/Views/emails/` |
| Conversion de durée, types d'examen et libellés d'état dupliqués (contrôleurs et vues) | Helper `sgrds` | `app/Helpers/sgrds_helper.php` |
| Écritures multi-tables sans transaction | Transactions dans les modèles (`saveWithAbsences`, `createWithStudents`, `updateWithStudents`, `annuler`, `setResources`) | `app/Models/` |
| SQL dans un contrôleur (`db_connect()` dans `Profil`) | Déplacé dans `TeachersModel::setResources()` | `app/Controllers/Profil.php` |
| Code mort : méthodes jamais appelées, `use AuthController` inexistant, route `ds/valider` restée en TODO, `session('role')` en double | Supprimé | contrôleurs, modèles |
| Scripts et styles en ligne dans les vues | Déplacés dans `public/assets` (`data-base-url` sur `<body>`, `data-href`, `data-confirm`) | vues, `public/assets/` |
| `index.php` dans les URL | `indexPage = ''` | `app/Config/App.php` |

## Bugs

| Problème | Correction | Fichiers |
| --- | --- | --- |
| Colonne `photo` absente du schéma alors que le profil l'écrit | Colonne ajoutée | `BD/BD.sql`, `BD/maj_v2.sql` |
| Création de rattrapage : seuls les 10 premiers absents (liste paginée) étaient traités | Listes complètes dans les formulaires, recherche côté client | `app/Models/StudentsModel.php`, vues |
| Même défaut sur la modification d'un DS : enregistrer supprimait les absences des étudiants des autres pages | Idem, et synchronisation par différence au lieu de « tout supprimer puis recréer » | `app/Models/AbsentModel.php` |
| Mails de convocation envoyés avant l'enregistrement du rattrapage ; `mail_envoye` jamais mis à jour | Envoi après la transaction, `mail_envoye` = 1 si tous les envois ont réussi | `app/Controllers/Rattrapage.php` |
| Modification d'un rattrapage : état remis à `PREVU` avant la validation, mail envoyé à tous les absents | État modifié seulement si la saisie est valide ; mail aux seuls convoqués, annulation à ceux retirés | `app/Controllers/Rattrapage.php` |
| États recalculés à chaque liste avec une requête par ligne ; un DS refusé ou un rattrapage annulé repassait `PREVU`/`TERMINE` | 5 requêtes `UPDATE` ensemblistes ; refus et annulations jamais écrasés | `app/Models/DsModel.php` (`recalculerEtats`) |
| Plusieurs rattrapages pour un DS impossibles : table `rattrapants` inutilisée, indicateur `absence.rattrape` porté par le DS | Convocations par rattrapage dans `rattrapants` ; un absent n'est proposé que s'il n'est pas déjà convoqué à un rattrapage non annulé ; l'annulation ne touche que ses convoqués | `app/Models/RattrapageModel.php`, `app/Models/StudentsModel.php` |
| Filtre « enseignant » par nom de famille (homonymes) | Filtre par code enseignant | modèles, vues `index` |
| Ressources de l'enseignant : enregistrer un semestre effaçait celles des autres semestres | Seules les ressources du semestre affiché sont remplacées | `app/Controllers/Profil.php` |
| `UNIQUE(email)` non hérité par `enseignant` et `etudiant` (`INHERITS`) | Contraintes ajoutées sur les tables filles | `BD/BD.sql`, `BD/maj_v2.sql` |
| Modifier un enseignant (gestion DE) provoquait une erreur 500 : le champ `code_actuel`, utilisé comme `{placeholder}` dans la règle d'unicité de l'email, n'avait pas de règles (exigé par CI4) | Règles déclarées pour `code_actuel` ; test ajusté | `app/Models/TeachersModel.php`, `tests/unit/ModelValidationTest.php` |
| Installation dans une base partagée impossible : les tables `enseignant`/`etudiant` d'un autre projet étaient lues à la place de celles de l'application (« la colonne code n'existe pas »), et `BD.sql` les aurait supprimées | Schéma PostgreSQL configurable (`database.default.schema`), installation dans un schéma dédié documentée | `app/Config/Database.php`, `.env.example`, `env`, `README.md` |
| Modifier un étudiant provoquait une erreur 500 : le champ `code_actuel`, utilisé comme `{placeholder}` dans la règle d'unicité de l'email, n'avait pas de règles (exigé par CI4) | Règles déclarées pour `code_actuel` | `app/Models/StudentsModel.php` |
| Filtres de date non contrôlés (erreur SQL sur une date invalide) | Dates et état vérifiés avant la requête | `app/Controllers/BaseController.php` |
| États des DS incohérents : les règles passaient d'un état à l'autre selon l'état précédent, donc un DS « EN ATTENTE » dont les rattrapages étaient terminés le restait (cas des 6 DS du jeu d'essai) ; un DS passait « TERMINE » dès son premier rattrapage passé alors que d'autres absents n'avaient jamais été convoqués | État du DS **déduit des données** à chaque recalcul : aucun absent → REFUSE ; un rattrapage prévu → PREVU ; un absent convoqué à aucun rattrapage (hors annulés) → EN ATTENTE ; sinon TERMINE. Le refus de l'enseignant n'est jamais écrasé | `app/Models/DsModel.php` (`recalculerEtats`) |
| Un rattrapage ne passait « TERMINE » que le lendemain, et la page de détail (lien des mails) ou la feuille d'émargement affichait un état périmé | Fin calculée avec la date, l'heure de début et la durée ; recalcul à l'ouverture du détail et de la feuille d'émargement | `app/Models/DsModel.php`, `app/Controllers/Rattrapage.php` (`chargerAJour`) |
| Application en UTC : une heure de décalage avec la France (état et date du jour faux entre minuit et 1 h) | `appTimezone = 'Europe/Paris'` | `app/Config/App.php` |
| Modifier un DS refusé par l'enseignant sans commentaire le rouvrait (« EN ATTENTE ») : le refus était perdu | Le DS n'est rouvert que s'il était REFUSE faute d'absents | `app/Models/DsModel.php` (`saveWithAbsences`) |

## Fonctionnalités demandées par le sujet et absentes

| Manque | Ajout |
| --- | --- |
| Consultation par **état** et par **étudiant** | Deux filtres supplémentaires sur les listes de DS et de rattrapages |
| **Commentaire** quand l'enseignant n'organise pas de rattrapage | Colonne `ds.commentaire`, saisie dans le formulaire de refus, affichage sur la page du DS |
| Lien DS → rattrapage (cité page 12 du rapport) | Liste des rattrapages sur la page du DS, lien retour depuis le rattrapage |
| Mail à la création d'un compte enseignant (page 12) | Fait avec le lien de choix du mot de passe |
| Gestion des **enseignants, ressources et étudiants** par le DE (page 12) | Menu « Gestion » (rôle `role:DE`) : liste paginée avec recherche, création, modification, suppression ; ressources enseignées cochées dans le formulaire enseignant ; filtre par semestre sur ressources et étudiants. Contrôleurs `GestionEnseignants`, `GestionRessources`, `GestionEtudiants`, vues `app/Views/gestion/` |
| Listes limitées à ce qui concerne l'enseignant connecté (page 12) | Pour un enseignant, les listes de DS et de rattrapages n'affichent par défaut que ses DS, ses rattrapages et ceux des ressources associées à son compte ; un sélecteur « Me concernant / Tout afficher » permet de tout revoir. Le DE voit toujours tout. `BaseController::listFilters()`, filtre `owner` de `DsModel` et `RattrapageModel` |
| Photo des étudiants (page 12) | Envoi, remplacement et suppression de la photo dans le formulaire de gestion des étudiants, vignette dans la liste. Les fichiers sont rangés hors de `public/` (`writable/uploads/etudiants`) et servis par la route `etudiants/photo/(:alphanum)` du groupe `auth` : une photo d'étudiant est une donnée personnelle, elle n'est pas accessible sans connexion. Colonne `etudiant.photo` (`BD/BD.sql`, `BD/maj_v2.sql`, migration `AddPhotoToEtudiant`), `App\Libraries\PhotoStorage` (service `studentPhotos`), contrôleur `Photo`, helper `photo_etudiant_url()` |
| Redirection vers le login sur toutes les pages (page 12) | `AuthFilter`, avec retour sur la page demandée après connexion |

## Nouvelles fonctionnalités (évolutions)

| Besoin | Réalisation |
| --- | --- |
| Saisir les étudiants un par un est trop long à la rentrée (une promotion entière par semestre) | **Import CSV** dans Gestion > Étudiants (rôle DE) : colonnes `code;nom;prenom;email;semestre[;classe]`, séparateur `;` ou `,`, fichiers Excel acceptés (BOM, Windows-1252). Un identifiant existant est mis à jour (changement de semestre), sinon l'étudiant est créé. Import « tout ou rien » dans une transaction : à la moindre erreur rien n'est enregistré et chaque erreur est listée avec son numéro de ligne (semestre inconnu, doublon dans le fichier, règles de `StudentsModel`). Fichier modèle téléchargeable. `App\Libraries\StudentCsvImporter`, `GestionEtudiants::importForm/import/modeleCsv`, vue `gestion/etudiants/import`, `tests/unit/StudentCsvImporterTest.php` |
| Le jour du rattrapage, l'enseignant doit vérifier l'identité des étudiants et garder une trace de leur présence | **Feuille d'émargement** imprimable (bouton sur la page d'un rattrapage, hors rattrapage annulé) : ressource, date, horaire de début et de fin, salle, type, enseignant, puis les convoqués par ordre alphabétique avec leur **photo** et une case de signature ; nombre de convoqués, de présents et signature de l'enseignant. Mise en page A4 en CSS d'impression (en-tête de tableau répété, lignes jamais coupées, boutons masqués), sans bibliothèque PDF. Page réservée aux utilisateurs connectés, comme les photos. `Rattrapage::emargement`, vue `rattrapage/emargement`, `public/assets/css/emargement.css` |

## Conformité au cours (audit de reprise)

| Problème | Correction | Fichiers |
| --- | --- | --- |
| Règles de validation recopiées dans les contrôleurs `Gestion*` (TP6/TP8 : le modèle porte les règles liées aux données) | `$validationRules` dans `StudentsModel`, `RessourceModel`, `TeachersModel` ; les contrôleurs appellent `insert()`/`update()` et affichent `errors()` via le gabarit flash. L'unicité de l'email à la modification passe par un champ non enregistré `code_actuel` (CI4 interdit `{code}` sur la règle du champ `code`) | `app/Models/`, `app/Controllers/Gestion*.php`, `Profil.php` |
| SQL (`select()->join()`) dans `GestionEtudiants::modifier()` | `StudentsModel::findWithSemester()` | `app/Models/StudentsModel.php` |
| Aucun test hormis le helper ; exemples SQLite du framework inutilisables ; CI sans PHPUnit | Tests du filtre de rôle et de la validation des modèles (sans base), exemples retirés, `vendor/bin/phpunit` dans la CI | `tests/unit/`, `.github/workflows/ci.yml` |
| Pas de migration ni de seeder (TP7) | Migration `CreateSgrdsSchema` (SQL PostgreSQL : ENUM et `INHERITS` ne sont pas exprimables par le Forge) et `DonneesInitialesSeeder` qui rejoue `BD/initData.sql`. `BD/BD.sql` reste utilisé par `init.sh` : les deux doivent évoluer ensemble | `app/Database/` |
| Routes AJAX en camelCase anglais, méthodes `snake_case` | `ds/ressources-par-semestre`, `ds/enseignants-par-ressource`, `ds/etudiants-par-semestre`, `profil/ressources-par-semestre`, `profil/mettre-a-jour-ressources` ; `Profil::changePassword/savePassword` | `Routes.php`, `public/assets/js/`, vues |
| Logique métier dans les contrôleurs `DS` et `Rattrapage` : choix des convoqués, règles de refus, enchaînement écriture puis mails | Services `devoirs` (`DsService`) et `rattrapages` (`RattrapageService`) déclarés dans `Config/Services.php`. Les contrôleurs ne gardent que la lecture et la validation de la requête, le contrôle « est l'enseignant du DS » (`BaseController::estResponsable`) et les redirections ; une règle non respectée lève une `RegleMetierException` dont le message est affiché. Règles testées avec des modèles simulés | `app/Libraries/`, `app/Controllers/DS.php`, `app/Controllers/Rattrapage.php`, `tests/unit/DsServiceTest.php`, `tests/unit/RattrapageServiceTest.php` |
| Photo de profil des enseignants dans `public/assets/images/profil`, accessible sans connexion, avec son propre code d'envoi | Même rangement que les étudiants : `App\Libraries\PhotoStorage` (ex-`StudentPhotoStorage`), service `teacherPhotos` (`writable/uploads/enseignants`), route `enseignants/photo/(:alphanum)` du groupe `auth`, helper `photo_enseignant_url()`. Une photo enregistrée par l'ancienne version est déplacée hors de `public/` à sa première consultation (`PhotoStorage::reprendre`) | `app/Libraries/PhotoStorage.php`, `app/Controllers/Photo.php`, `app/Controllers/Profil.php`, vues `profil/`, `layouts/default.php` |
| Photo des étudiants visible seulement dans la gestion et l'émargement | Colonne Photo dans toutes les listes d'étudiants des DS et des rattrapages (ajout, détail, modification), y compris la liste rechargée en AJAX au changement de semestre | `app/Models/StudentsModel.php`, vues `ds/` et `rattrapage/`, `public/assets/js/ds-ajout-dynamic.js`, `public/assets/css/default.css` |

Non traité : fins de ligne mélangées (CRLF/LF) — la dernière convention de l'équipe est de
conserver CRLF sur les fichiers déjà en CRLF ; normaliser demande un accord de l'équipe
(gros diff, conflits sur les branches ouvertes).

## Choix à justifier dans le rapport

- **Refus d'un DS ayant un rattrapage prévu** : bloqué, il faut d'abord annuler le
  rattrapage (sinon des étudiants restent convoqués à un DS « non rattrapé »).
  Le scénario 3 du rapport de l'an passé faisait l'inverse.
- **Qui organise le rattrapage** : uniquement l'enseignant désigné sur le DS.
- **Schéma** : la reprise d'une base existante passe par `BD/maj_v2.sql` (script
  SQL rejouable) plutôt que par des migrations CI4, pour rester cohérent avec
  les scripts `BD/` existants.

- **Suppressions de la gestion DE** : la base supprime en cascade (`ON DELETE CASCADE`) les DS d'un
  enseignant ou d'une ressource et les absences d'un étudiant. Les suppressions sont donc refusées
  quand il existe un historique (DS, rattrapage, absence), ainsi que pour son propre compte ; on
  modifie ou on change l'étudiant de semestre plutôt que de le supprimer.
- **Code d'une ressource** : format `R1.01` imposé et non modifiable, car le semestre en est déduit
  (préfixe `R1.` → S1) par `RessourceModel::getAllResourcesBySemesters`.
- La création d'enseignant a quitté `Profil` (routes `profil/creer-enseignant`, vue `creer_enseignant`
  supprimées) pour `GestionEnseignants`, qui ajoute le choix du rôle et des ressources.

- **Outillage qualité** (`composer analyse`, `composer cs`, `composer cs:fix`) : PHPStan niveau 4 avec détecteur de code mort, dans la CI ; code mort supprimé (4 méthodes de modèles sans appelant). PHP-CS-Fixer est configuré mais **pas dans la CI** : 84 fichiers sur 94 échouent à cause du mélange CRLF/LF, à réactiver après normalisation des fins de ligne.

## Non traité (hors périmètre de cette branche)

- Tests : helper, filtre de rôle et validation des modèles sont couverts ; les requêtes des modèles restent à tester avec une base de test.

## À faire côté équipe

1. **Révoquer le mot de passe d'application Gmail et changer le mot de passe de la
   base** : ils restent lisibles dans l'historique git.
2. Exécuter `BD/maj_v2.sql` sur la base existante (ou réinstaller avec `BD/BD.sql`) ; à rejouer pour la colonne `etudiant.photo`.
3. Tester à la main les parcours DE et enseignant : les requêtes SQL de cette
   branche n'ont pas pu être exécutées (pas de PostgreSQL disponible sur le poste).
