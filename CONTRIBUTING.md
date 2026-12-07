# Contribuer

Workflow simple basé sur deux branches protégées :

- `main` : version stable/rendue. **Personne n'y pousse ni n'y merge directement**, sauf via une PR `develop` → `main` (release).
- `develop` : branche d'intégration. Toutes les branches de travail partent de `develop` et y reviennent par PR.

```
feat/xxx ──PR──► develop ──PR (release)──► main
```

## Branches

Partir de `develop` à jour, une branche par tâche :

```bash
git switch develop && git pull
git switch -c feat/gestion-etudiants
```

Préfixes : `feat/…` (fonctionnalité), `fix/…` (correction), `refactor/…`, `docs/…`.

## Commits (Conventional Commits)

Format : `type: description courte à l'impératif`

```
feat: ajouter la page de gestion des ressources
fix: corriger la redirection vers le login
refactor: déplacer la logique des DS dans le modèle
docs: mettre à jour le manuel d'installation
```

## Pull Requests

1. Pousser la branche et ouvrir une PR **vers `develop`** (jamais vers `main`).
2. Remplir le template (quoi / pourquoi / comment tester).
3. Au moins **1 relecture** d'un autre membre avant de merger.
4. Merger (squash conseillé), la branche est supprimée.
5. La CI (syntaxe PHP + `composer install`) doit être verte pour merger.
6. Release : quand `develop` est stable, une seule PR `develop` → `main`, relue par un autre membre.
7. Ne jamais pousser directement sur `main` ni sur `develop`.

## Règles du projet

- Respecter MVC : pas de SQL dans les contrôleurs/vues, la logique va dans les modèles ou services.
- Ne jamais commiter de mot de passe, clé ou `.env` : tout passe par `.env`.
- Tester à la main le parcours modifié avant d'ouvrir la PR.
