# MySGRDS — Système de Gestion du Rattrapage de Devoirs Surveillés

Application web CodeIgniter 4 qui permet au département informatique de planifier, organiser et suivre les rattrapages de devoirs surveillés (DS), avec notifications par mail.

TP de synthèse R5.05 – Programmation avancée (BUT 3, IUT du Havre) : reprise, analyse, amélioration et évolution d'une application existante.

## Stack

- PHP 8.1+ / CodeIgniter 4
- PostgreSQL
- HTML, CSS, JavaScript

## Prérequis

- PHP 8.1 ou plus, avec les extensions `intl`, `mbstring`, `pgsql`
- [Composer](https://getcomposer.org/)
- Un serveur PostgreSQL accessible

## Installation en local

```bash
git clone <url-du-depot>
cd TP-Synthese_PHP/TP-Synthese-Cauvin-Chuzeville-Guelle-Pradignac-Viez

composer install
cp .env.example .env        # puis renseigner vos valeurs (BDD, mail)
```

Raccourci : `./init.sh` lit les accès du `.env`, (re)crée les tables, insère les données de départ,
les DS, absences et rattrapages d'exemple (`BD/initTest.sql`) puis lance `php spark serve`. Options : `--sans-exemples` (sans ces exemples), `--charge` (jeu de données de charge `BD/initCharge.sql`),
`--sans-serveur`, `--oui` (pas de confirmation). Il supprime les tables de l'application déjà présentes
dans le schéma visé : sur une base partagée, renseigner `database.default.schema` (voir plus bas).

Base de données : créer une base vide, puis exécuter dans l'ordre :

```bash
psql -d <nom_base> -f BD/BD.sql
psql -d <nom_base> -f BD/initData.sql
```

Jeu d'essai facultatif (DS, absences et rattrapages d'exemple, chargé par défaut par `init.sh`) : `BD/initTest.sql`.

Base déjà installée avec l'ancienne version : ne pas rejouer `BD.sql` (il
supprime les tables), exécuter une seule fois `psql -d <nom_base> -f BD/maj_v2.sql`.

> **Attention — base partagée avec d'autres projets** (par exemple la base
> personnelle de l'IUT) : `BD.sql` commence par des `DROP TABLE ... CASCADE` sur
> des noms courants (`etudiant`, `enseignant`, `personne`, `ds`...). Exécuté tel
> quel, il supprime les tables du même nom qui existent déjà dans le schéma
> `public`. Dans ce cas, installer l'application dans un schéma dédié :
>
> ```bash
> psql -d <nom_base> -c 'CREATE SCHEMA IF NOT EXISTS sgrds'
> export PGOPTIONS='-c search_path=sgrds'   # les scripts ne voient plus que ce schéma
> psql -d <nom_base> -f BD/BD.sql
> psql -d <nom_base> -f BD/initData.sql
> unset PGOPTIONS
> ```
>
> puis indiquer ce schéma dans `.env` : `database.default.schema = sgrds`.

## Lancement

```bash
php spark serve
```

Puis ouvrir <http://localhost:8080>.

Compte Directeur des études créé par `initData.sql` : `de000000` / `pass123` (à changer dès la première connexion).

## Structure

```
.github/            CI et template de PR
TP-Synthese-…/
  app/              Controllers, Models, Views, Config
  BD/               Scripts SQL (schéma + données)
  public/           Point d'entrée web, CSS, JS
  tests/            Tests PHPUnit
```

## Équipe

- Pierre Cauvin
- Jules Chuzeville
- Clément Guelle
- Alexandre Pradignac
- Rémi Viez

Voir [CONTRIBUTING.md](CONTRIBUTING.md) pour la façon de travailler ensemble.
