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

Base de données : créer une base vide, puis exécuter dans l'ordre :

```bash
psql -d <nom_base> -f BD/BD.sql
psql -d <nom_base> -f BD/initData.sql
```

Jeu d'essai facultatif (DS, absences et rattrapages d'exemple) : `BD/initTest.sql`.

Base déjà installée avec l'ancienne version : ne pas rejouer `BD.sql` (il
supprime les tables), exécuter une seule fois `psql -d <nom_base> -f BD/maj_v2.sql`.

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
