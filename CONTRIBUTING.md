# Contribuer

Workflow simple (GitHub Flow) : `main` est toujours fonctionnel, on travaille sur des branches courtes.

## Branches

Partir de `main` à jour, une branche par tâche :

```bash
git switch main && git pull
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

1. Pousser la branche et ouvrir une PR vers `main`.
2. Remplir le template (quoi / pourquoi / comment tester).
3. Au moins **1 relecture** d'un autre membre avant de merger.
4. Merger (squash conseillé), la branche est supprimée.
5. Ne jamais pousser directement sur `main`.

## Règles du projet

- Respecter MVC : pas de SQL dans les contrôleurs/vues, la logique va dans les modèles ou services.
- Ne jamais commiter de mot de passe, clé ou `.env` : tout passe par `.env`.
- Tester à la main le parcours modifié avant d'ouvrir la PR.
