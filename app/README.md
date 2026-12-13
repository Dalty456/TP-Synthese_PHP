# MySGRDS — code de l'application

Application CodeIgniter 4 de gestion du rattrapage des devoirs surveillés.
L'installation, le lancement et l'organisation du dépôt sont décrits dans le
[README à la racine](../README.md).

## Repères

| Dossier | Contenu |
| --- | --- |
| `app/Config/Routes.php` | Routes (en français) et contrôle d'accès par groupes : `auth`, `role:DE`, `role:ENS` |
| `app/Filters` | `AuthFilter` (utilisateur connecté) et `RoleFilter` (rôle exigé) |
| `app/Controllers` | Lecture et validation des requêtes, contrôle d'accès lié à la donnée, redirections : `Auth`, `DS`, `Rattrapage`, `Profil`, `Gestion*`, `Photo` |
| `app/Models` | Un modèle par table ; toutes les requêtes SQL sont ici |
| `app/Libraries` | `AuthService` (session, « se souvenir de moi »), `MailService` (envoi des mails), `DsService` et `RattrapageService` (règles métier), `PhotoStorage` (photos hors de `public/`), `StudentCsvImporter` |
| `app/Helpers/sgrds_helper.php` | Durées, types d'examen, libellés et badges d'état |
| `app/Views` | Pages (`layouts/default.php`) et gabarits de mail (`emails/`) |
| `BD/` | `BD.sql` (schéma), `initData.sql` (données), `initTest.sql` (jeu d'essai), `maj_v2.sql` (mise à niveau d'une base existante) |

## Configuration

Aucun identifiant n'est écrit dans le code : copier `.env.example` en `.env`
et y renseigner la base de données et le serveur SMTP.

## Vérifications

```bash
find app public -name '*.php' -print0 | xargs -0 -n1 php -l   # syntaxe (CI)
composer install && composer test                              # tests PHPUnit
```
