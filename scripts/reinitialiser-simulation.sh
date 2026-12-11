#!/bin/sh
# Recrée la base de simulation comme copie fraîche de la vraie base.
# Utilisation (sur le serveur) : sh scripts/reinitialiser-simulation.sh
# Les identifiants sont lus dans le .env ; la vraie base n'est que lue.
set -e
cd "$(dirname "$0")/.."
lire() { grep "^$1=" .env | head -1 | cut -d= -f2- | tr -d '"'; }
HOTE=$(lire DB_HOST); PORT=$(lire DB_PORT); UTIL=$(lire DB_USERNAME)
export PGPASSWORD="$(lire DB_PASSWORD)"
REELLE=$(lire DB_DATABASE)
SIMU=$(lire DB_SIMULATION_DATABASE); SIMU=${SIMU:-diamant_simulation}
[ "$SIMU" = "$REELLE" ] && { echo "Refus : la base de simulation ne peut pas être la vraie base."; exit 1; }
PG="-h ${HOTE:-127.0.0.1} -p ${PORT:-5432} -U $UTIL"
dropdb $PG --if-exists "$SIMU"
createdb $PG "$SIMU"
pg_dump $PG -Fc "$REELLE" | pg_restore $PG -d "$SIMU" --no-owner
echo "Base $SIMU recréée depuis $REELLE."
