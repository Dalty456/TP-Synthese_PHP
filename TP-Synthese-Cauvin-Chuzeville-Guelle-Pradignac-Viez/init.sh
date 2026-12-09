#!/usr/bin/env bash
# Initialise la base PostgreSQL décrite dans .env (tables + données de départ)
# puis lance l'application avec « php spark serve ».
#
# Usage : ./init.sh [--charge] [--sans-exemples] [--sans-serveur] [--oui]
#   --charge         ajoute aussi le jeu de données de charge (BD/initCharge.sql)
#   --sans-exemples  n'insère pas les DS, absences et rattrapages d'exemple (BD/initTest.sql)
#   --sans-serveur   prépare la base mais ne lance pas le serveur
#   --oui            ne demande pas confirmation avant de recréer les tables
#
# ATTENTION : BD/BD.sql supprime et recrée les tables de l'application
# (absence, ds, enseignant, etudiant, personne, ressource, semestre...).
# Sur une base partagée, indiquer un schéma dédié dans .env :
#   database.default.schema = sgrds   (créé automatiquement s'il n'existe pas)

set -euo pipefail
cd "$(dirname "$0")"

ENV_FILE="${ENV_FILE:-.env}"
CHARGE=0; EXEMPLES=1; SERVEUR=1; OUI=0
for arg in "$@"; do
    case "$arg" in
        --charge) CHARGE=1 ;;
        --sans-exemples) EXEMPLES=0 ;;
        --sans-serveur) SERVEUR=0 ;;
        --oui) OUI=1 ;;
        -h|--help) sed -n '2,15p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
        *) echo "Option inconnue : $arg (voir --help)" >&2; exit 1 ;;
    esac
done

for cmd in psql php; do
    command -v "$cmd" >/dev/null || { echo "Erreur : « $cmd » est introuvable." >&2; exit 1; }
done

if [ ! -f "$ENV_FILE" ]; then
    if [ -f .env.example ] && [ "$ENV_FILE" = ".env" ]; then
        cp .env.example .env
        echo "Le fichier .env n'existait pas : copié depuis .env.example."
        echo "Renseignez-y les accès à votre base (database.default.*) puis relancez ./init.sh"
    else
        echo "Erreur : fichier $ENV_FILE introuvable." >&2
    fi
    exit 1
fi

# Lit « database.default.<clé> = valeur » sans jamais exécuter le contenu du fichier
lire() {
    sed -n "s/^[[:space:]]*database\.default\.$1[[:space:]]*=[[:space:]]*//p" "$ENV_FILE" \
        | tail -n 1 | sed "s/[[:space:]]*\$//; s/^['\"]//; s/['\"]\$//" | tr -d '\r'
}

DB_HOST="$(lire hostname)"; DB_NAME="$(lire database)"; DB_USER="$(lire username)"
DB_PASS="$(lire password)"; DB_PORT="$(lire port)"; DB_SCHEMA="$(lire schema)"
DB_HOST="${DB_HOST:-localhost}"; DB_PORT="${DB_PORT:-5432}"; DB_SCHEMA="${DB_SCHEMA:-public}"

if [ -z "$DB_NAME" ] || [ -z "$DB_USER" ]; then
    echo "Erreur : database.default.database et .username doivent être renseignés dans $ENV_FILE" >&2
    exit 1
fi
if ! [[ "$DB_SCHEMA" =~ ^[A-Za-z_][A-Za-z0-9_]*$ ]]; then
    echo "Erreur : nom de schéma invalide : $DB_SCHEMA" >&2
    exit 1
fi

export PGPASSWORD="$DB_PASS"
PSQL=(psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$DB_NAME" -v ON_ERROR_STOP=1 -q)
# Toutes les commandes s'exécutent dans le schéma choisi
export PGOPTIONS="-c search_path=$DB_SCHEMA"

echo "Base : $DB_USER@$DB_HOST:$DB_PORT/$DB_NAME (schéma « $DB_SCHEMA »)"
"${PSQL[@]}" -Atc 'select 1' >/dev/null || { echo "Erreur : connexion à la base impossible." >&2; exit 1; }

[ "$DB_SCHEMA" = "public" ] || "${PSQL[@]}" -c "CREATE SCHEMA IF NOT EXISTS \"$DB_SCHEMA\""

EXISTANT="$("${PSQL[@]}" -Atc "select count(*) from information_schema.tables where table_schema = '$DB_SCHEMA' and table_name in ('personne','enseignant','etudiant','ds','absence','rattrapage','rattrapants','ressource','semestre','enseignant_ressource')")"
if [ "$EXISTANT" -gt 0 ] && [ "$OUI" -ne 1 ]; then
    echo "$EXISTANT table(s) de l'application existent déjà dans le schéma « $DB_SCHEMA » : elles seront SUPPRIMÉES avec leurs données."
    read -r -p "Continuer ? [o/N] " REP
    case "$REP" in o|O|oui|OUI) ;; *) echo "Abandon, rien n'a été modifié."; exit 1 ;; esac
fi

echo "Création des tables (BD/BD.sql)..."
"${PSQL[@]}" -f BD/BD.sql
echo "Insertion des données de départ (BD/initData.sql)..."
"${PSQL[@]}" -f BD/initData.sql
if [ "$EXEMPLES" -eq 1 ]; then
    echo "Insertion des DS, absences et rattrapages d'exemple (BD/initTest.sql)..."
    "${PSQL[@]}" -f BD/initTest.sql
fi
if [ "$CHARGE" -eq 1 ]; then
    echo "Insertion du jeu de données de charge (BD/initCharge.sql)..."
    "${PSQL[@]}" -f BD/initCharge.sql
fi
echo "Base prête. Compte DE initial : de000000 (mot de passe dans BD/initData.sql)."

if [ "$SERVEUR" -eq 1 ]; then
    echo "Lancement du serveur : http://localhost:8080 (Ctrl+C pour arrêter)"
    exec php spark serve
fi
