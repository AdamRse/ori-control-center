#!/usr/bin/env bash
# Ori Control Center — install or update (idempotent): git pull && ./install.sh
# Builds the image on the Pi, migrates the host MySQL, (re)starts the stack, creates the account if needed.
set -euo pipefail
cd "$(dirname "$0")"

COMPOSE=(docker compose --progress quiet -f .docker/prod/compose.yml)

say() { printf '\033[1;32m▸\033[0m %s\n' "$*"; }
warn() { printf '\033[1;33m!\033[0m %s\n' "$*"; }
die() { printf '\033[1;31m✗\033[0m %s\n' "$*" >&2; exit 1; }

# Sets KEY='value' in .env (single quotes: literal for Laravel and Compose).
set_env() {
    local key=$1 value=$2 tmp
    tmp=$(mktemp)
    K="$key" L="$key='$value'" awk '
        index($0, ENVIRON["K"] "=") == 1 { print ENVIRON["L"]; done = 1; next } { print }
        END { if (!done) print ENVIRON["L"] }
    ' .env >"$tmp"
    cat "$tmp" >.env && rm -f "$tmp"
}

get_env() { sed -n "s/^$1=//p" .env | tail -n1 | sed "s/^['\"]//; s/['\"]$//"; }

ask() { # ask VAR "Question" default
    local answer
    read -rp "  $2 [$3] : " answer
    printf -v "$1" '%s' "${answer:-$3}"
}

# --- 1. Checks ---
[ "$(id -u)" -ne 0 ] || die "Ne pas lancer en root : utiliser un compte membre du groupe docker."
command -v docker >/dev/null || die "Docker est introuvable (https://docs.docker.com/engine/install/debian/)."
docker info >/dev/null 2>&1 || die "Docker inaccessible : démon arrêté ou utilisateur hors du groupe docker."
docker compose version >/dev/null 2>&1 || die "Le plugin Docker Compose est introuvable."
case "$(uname -m)" in
    aarch64 | arm64) ;;
    x86_64) warn "Architecture x86_64 : accepté (test), la cible est un Raspberry Pi arm64." ;;
    *) die "Architecture $(uname -m) non supportée (Raspberry Pi OS 64 bits requis)." ;;
esac

# --- 2. Production .env (first run only) ---
if [ ! -f .env ]; then
    say "Configuration initiale (.env de production)"
    ask app_url "URL publique d'OCC (servie par NGINX)" "https://$(hostname)"
    ask http_port "Port HTTP local (127.0.0.1)" "8080"
    ask ws_port "Port WebSocket local (127.0.0.1)" "8081"
    ask db_name "Base MySQL" "occ"
    ask db_user "Utilisateur MySQL" "occ"
    ask systemd_units "Services systemd pilotables (séparés par des virgules)" "nginx,mysql"
    while :; do
        read -rsp "  Mot de passe MySQL : " db_pass && echo
        [ -n "$db_pass" ] || { warn "Mot de passe requis."; continue; }
        [[ "$db_pass" != *"'"* ]] || { warn "L'apostrophe (') n'est pas acceptée."; continue; }
        break
    done

    install -m 600 .env.example .env
    set_env APP_ENV production
    set_env APP_DEBUG false
    set_env APP_URL "$app_url"
    set_env LOG_CHANNEL stderr
    set_env LOG_LEVEL warning
    set_env DB_HOST 127.0.0.1
    set_env DB_DATABASE "$db_name"
    set_env DB_USERNAME "$db_user"
    set_env DB_PASSWORD "$db_pass"
    set_env OCC_HTTP_PORT "$http_port"
    set_env OCC_WS_PORT "$ws_port"
    set_env OCC_SYSTEMD_UNITS "$systemd_units"
    set_env OCC_VM_URL ''
    # Reverb: live loop → 127.0.0.1:OCC_WS_PORT, browser → same origin (NGINX /app).
    set_env REVERB_HOST ''
    set_env REVERB_PORT ''
    set_env OCC_WS_CLIENT_PORT ''
    [[ "$app_url" != https://* ]] || set_env SESSION_SECURE_COOKIE true
fi

chmod 600 .env
[ -n "$(get_env APP_KEY)" ] || set_env APP_KEY "base64:$(head -c 32 /dev/urandom | base64)"
set_env OCC_UID "$(id -u)"
set_env BROADCAST_CONNECTION reverb
# Reverb credentials + host-agent token: random, generated once (also replaces the dev values of .env.example).
for key in REVERB_APP_KEY REVERB_APP_SECRET OCC_AGENT_TOKEN; do
    case "$(get_env $key)" in '' | occ-dev-*) set_env "$key" "$(head -c 24 /dev/urandom | base64 | tr -dc 'A-Za-z0-9')" ;; esac
done
[ -n "$(get_env REVERB_APP_ID)" ] || set_env REVERB_APP_ID occ

# --- 3. Build (pulls the latest FrankenPHP base for security fixes) ---
say "Construction de l'image (quelques minutes au premier lancement)…"
"${COMPOSE[@]}" build --pull app >/dev/null

# --- 4. Migrate before switching to the new code ---
say "Migration de la base…"
"${COMPOSE[@]}" run --rm --no-deps -T app php artisan migrate --force --no-interaction \
    || die "Migration impossible : vérifier MySQL et DB_* dans .env (README §Production)."

# --- 5. Start / restart ---
say "Démarrage…"
"${COMPOSE[@]}" up -d --remove-orphans

container=$("${COMPOSE[@]}" ps -q app)
for _ in $(seq 1 30); do
    status=$(docker inspect -f '{{.State.Health.Status}}' "$container")
    [ "$status" = healthy ] && break
    sleep 2
done
[ "$status" = healthy ] || die "L'application ne répond pas (logs : docker compose -f .docker/prod/compose.yml logs app)."

# --- 6. Single account ---
if [ -t 0 ]; then
    "${COMPOSE[@]}" exec app php artisan occ:user --if-missing
else
    warn "Pas de terminal : créer le compte avec « docker compose -f .docker/prod/compose.yml exec app php artisan occ:user »."
fi

# --- 7. Cleanup: OCC images left dangling by the rebuild ---
docker image prune -f --filter label=occ.app=occ >/dev/null

say "OCC prêt sur http://127.0.0.1:$(get_env OCC_HTTP_PORT) → $(get_env APP_URL) (NGINX : .docker/nginx/occ.conf.example)."
