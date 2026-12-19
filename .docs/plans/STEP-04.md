# STEP-04 — Conteneurisation prod + install.sh

Branche : `step-04-prod`.

## Réponses du formulaire
- Build : **stages basés sur `dunglas/frankenphp:1-php8.4-alpine` seul** (Composer via `install-php-extensions @composer`, Node via `apk`) → aucune nouvelle image.
- `.env` prod : **questions interactives** dans `install.sh` (APP_URL, port, DB_*), APP_KEY générée, valeurs prod forcées.

## Décisions
- FrankenPHP en mode classique (le mode worker exige `laravel/octane`, non approuvé).
- Pas de volume pour `storage/` : sessions/cache en BDD, logs sur `stderr` (rotation Docker) → rien à persister.
- Caches (`optimize`) lancés par l'entrypoint au démarrage : `bootstrap/cache` vit dans le conteneur (perdu à chaque recréation) et `config:cache` dépend du `.env` (monté en lecture seule, absent au build).
- Utilisateur non-root `occ` avec l'UID de l'hôte (`OCC_UID`, passé par `install.sh`) → lit le `.env` (mode 600) monté.
- `trustProxies` limité à `127.0.0.1` (NGINX de l'hôte) → URL/cookies HTTPS corrects.

## Lots
- L1 `.docker/prod/Dockerfile` (+ `Dockerfile.dockerignore`, `Caddyfile`, `php.ini`, `entrypoint.sh`) : stages `base` (pdo_mysql) → `vendor` (composer --no-dev) → `assets` (npm ci + build) → `runtime` (OPcache prod, user non-root, écoute `127.0.0.1:${OCC_HTTP_PORT}`).
- L2 `.docker/prod/compose.yml` (projet `occ`) : `app`, `network_mode: host`, healthcheck `/up`, logs json-file rotatifs, `mem_limit` ; `.docker/prod/.env` → lien vers `../../.env` ; `trustProxies`.
- L3 MySQL hôte : `DB_HOST=127.0.0.1` ; doc des prérequis (base, user, bind-address) dans README.
- L4 `install.sh` idempotent : vérifs (docker, compose, arch), `.env` interactif, build, `migrate --force` (avant bascule), `up -d`, attente healthy, `occ:user --if-missing`, `image prune` des images OCC orphelines. Option `--if-missing` ajoutée à `occ:user`.
- L5 `.docker/nginx/occ.conf.example` (proxy HTTP + location WebSocket prévue) ; README Production ; docs.

## Fichiers touchés
`.docker/prod/*`, `.docker/nginx/occ.conf.example`, `install.sh`, `bootstrap/app.php`, `app/Console/Commands/OccUser.php`, `.env.example`, `config/occ.php`, `.gitignore`, `tests/Feature/*`, `README.md`, `.docs/*`.

## Tests
- `TrustProxiesTest` : `X-Forwarded-Proto: https` depuis 127.0.0.1 → URL https ; ignoré depuis une autre IP.
- `OccUserTest` : `--if-missing` ne fait rien si un compte existe.
- Infra : `docker compose config -q`, build de l'image (amd64 local ; arm64 natif sur le Pi), démarrage + `/up`, `bash -n install.sh` (+ shellcheck via conteneur si dispo… non : pas de nouvelle image → `bash -n`).
