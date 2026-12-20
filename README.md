# Ori Control Center (OCC)

Centre de supervision et de contrôle pour Raspberry Pi, basé sur Laravel. 100 % conteneurisé.

Docs agents IA : `.docs/` (point d'entrée `.docs/AGENTS.md`).

## Développement

Prérequis hôte : Docker + Docker Compose uniquement (rien d'autre à installer).

### Première installation
```bash
cp .env.example .env
# Dépendances PHP sans PHP sur l'hôte (conteneur éphémère)
docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/ch -v "$PWD":/app -w /app \
  composer:latest composer install
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm install
./vendor/bin/sail artisan occ:user   # crée le compte unique (connexion par e-mail)
```
App : http://localhost (port `APP_PORT`), tout est derrière `/login` (sauf `/up`). Ports déjà pris sur la machine → changer `APP_PORT`, `VITE_PORT`, `FORWARD_DB_PORT` (et `APP_URL`) dans `.env`.

`sail npm run dev` : rechargement à chaud (HMR) sur `VITE_PORT` ; sinon `sail npm run build` après chaque modif front.
Métriques : en dev, `node-exporter` mesure **cette machine** (x86), pas le Pi ; mêmes services et requêtes qu'en prod. Interface VictoriaMetrics : http://localhost:8428/vmui (`FORWARD_VM_PORT`). Le réseau `sail` a un subnet fixe `10.89.42.0/24` (l'exporter écoute sur sa passerelle) : en cas de conflit avec un réseau local ou d'erreur « network … needs to be recreated », faire `sail down && sail up -d`.

Nom d'hôte affiché dans le header : `OCC_HOSTNAME` (vide = hostname système ; en dev, l'id du conteneur).

Seuils visuels du tableau de bord (ambre / rouge) : `OCC_THRESHOLD_CPU`, `_CPU_TEMP`, `_MEMORY`, `_SWAP`, `_DISK` au format `warn,crit` (ex. `OCC_THRESHOLD_CPU_TEMP=70,80`) ; non définies = défauts de `config/occ.php`. Valable en dev et en prod (`.env`, puis `./install.sh` en prod).

Temps réel : services `reverb` (WebSocket, port `OCC_WS_CLIENT_PORT`, défaut 8080) et `live` (`occ:live`, pousse les métriques toutes les `OCC_LIVE_INTERVAL` s, défaut 15, **uniquement si un tableau de bord est ouvert**). Onglet caché → WebSocket fermé après `OCC_LIVE_HIDDEN_TIMEOUT` s (défaut 60, `0` = jamais). `.env` existant d'avant STEP-07 : reprendre de `.env.example` `BROADCAST_CONNECTION=reverb` et les lignes `REVERB_*`, `OCC_WS_CLIENT_PORT`, `OCC_LIVE_*`, puis `sail up -d`. Processus longs : après une modif de leur code PHP, `sail restart live reverb`.

host-agent (pont privilégié vers l'hôte : infos Raspberry Pi, throttling) : service `host-agent`, sans réseau, joint par socket Unix (volume `occ-agent`) avec le jeton `OCC_AGENT_TOKEN`. En dev (x86), la carte « Raspberry Pi » affiche OS/noyau réels et « Non disponible » pour le reste (pas de `vcgencmd`). `.env` existant d'avant STEP-08 : ajouter `OCC_AGENT_TOKEN=occ-dev-agent-token` (sinon `sail up` refuse de démarrer), puis `sail up -d`. Après modif de `.docker/host-agent/agent.php` : `sail restart host-agent`.

Services systemd (page Services, live) : unités listées dans `OCC_SYSTEMD_UNITS` (virgules, ex. `nginx,mysql`), lues **et contrôlées sur la machine de dev elle-même** (start/stop/restart réels). `.env` existant d'avant STEP-09 : ajouter `OCC_SYSTEMD_UNITS=…`, puis `sail up -d host-agent && sail restart live`. Le bouton d'alimentation du header (redémarrer/éteindre) agit aussi sur la machine de dev.

Docker (page Docker, live) : service `docker-proxy` (filtre HAProxy `.docker/docker-proxy/haproxy.cfg`, socket Unix dans le volume `occ-docker`, aucun réseau) → liste **les conteneurs de la machine de dev** ; start/stop/restart réels, sauf sur les conteneurs du projet `occ-dev` (affichés sans actions). Après modif de `haproxy.cfg` : `sail restart docker-proxy`.

Alias conseillé (`~/.bashrc`) : `alias sail='./vendor/bin/sail'`.

### Commandes
| Action | Commande |
|---|---|
| Démarrer / arrêter | `sail up -d` / `sail down` |
| Artisan | `sail artisan <cmd>` |
| Composer | `sail composer <cmd>` |
| npm (Vite dev / build) | `sail npm run dev` / `sail npm run build` |
| Tests + lint + build | `sail composer check` |
| Corriger le style | `sail pint` |
| Shell / MySQL | `sail shell` / `sail mysql` |
| Compte unique : créer / changer e-mail ou mot de passe | `sail artisan occ:user` (réinitialiser = déconnexion de tous les appareils) |
| Propositions de design (public) | http://localhost/designs |
| Logs temps réel | `sail logs -f live reverb` |
| Test du docker-proxy | `sail exec laravel.test curl -s --unix-socket /run/occ-docker/docker.sock http://docker/containers/json` (autorisé) ; `…/containers/<id>/json` → 403 |
| Logs / test du host-agent | `sail logs -f host-agent` ; `sail exec laravel.test curl -s --unix-socket /run/occ-agent/agent.sock -H 'Authorization: Bearer occ-dev-agent-token' http://agent/status` (ou `/units`) |
| Historique JSON d'une métrique (connecté) | http://localhost/metrics/cpu?period=24h (`1h` `6h` `24h` `7d` `30d` `1y`) |

Le compose de dev est `.docker/dev/compose.yml` (chargé via `SAIL_FILES` dans `.env` ; `.docker/dev/.env` est un lien vers `.env` pour l'interpolation des variables).

## Production

Cible : Raspberry Pi OS 64 bits (arm64). NGINX et MySQL tournent **sur l'hôte** ; OCC (conteneurs) n'écoute que sur `127.0.0.1`.

### 1. Prérequis sur le Pi
- Docker + plugin Compose, git ; utilisateur (non root) membre du groupe `docker` (`sudo usermod -aG docker $USER`, puis se reconnecter).
- MySQL de l'hôte (8.x ou MariaDB) : les conteneurs OCC sont en `network_mode: host` et se connectent en **TCP sur `127.0.0.1:3306`** → aucun changement de `bind-address` (le défaut `127.0.0.1` suffit, ne pas l'ouvrir sur le réseau). Créer l'utilisateur pour l'hôte `127.0.0.1` (`'occ'@'localhost'` ne vaut que pour le socket Unix) :
  ```sql
  CREATE DATABASE occ CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'occ'@'127.0.0.1' IDENTIFIED BY '<mot-de-passe>';
  GRANT ALL PRIVILEGES ON occ.* TO 'occ'@'127.0.0.1';
  ```
- NGINX de l'hôte : reverse proxy (TLS) vers `127.0.0.1:${OCC_HTTP_PORT}` + WebSocket `location /app/` vers `127.0.0.1:${OCC_WS_PORT}` (temps réel) → exemple commenté `.docker/nginx/occ.conf.example` (en-têtes `X-Forwarded-*` requis, acceptés seulement depuis `127.0.0.1`). **Mise à jour depuis une version sans temps réel : ajouter la `location /app/`** (sinon le tableau de bord reste « Hors ligne », sans autre impact).

### 2. Installation / mise à jour
```bash
git clone git@github.com:AdamRse/ori-control-center.git && cd ori-control-center
./install.sh          # 1re fois : questions (URL, ports HTTP/WebSocket, DB_*), puis build, migration, démarrage, création du compte
# Mises à jour :
git pull && ./install.sh
```
`install.sh` (idempotent) : vérifie docker/compose/arch → crée le `.env` de prod s'il manque (mode 600, `APP_KEY` générée, `APP_DEBUG=false`, logs sur stderr) → demande aussi les services systemd pilotables (`OCC_SYSTEMD_UNITS`) → identifiants Reverb et jeton `OCC_AGENT_TOKEN` (host-agent) aléatoires si absents, `BROADCAST_CONNECTION=reverb` → build de l'image sur le Pi → `migrate --force` → `up -d` + attente du healthcheck `/up` → `occ:user` si aucun compte → suppression des anciennes images OCC.

Le `.env` de prod est le `.env` racine (monté en lecture seule dans le conteneur) ; après modification : `./install.sh` (les caches Laravel sont reconstruits à chaque démarrage).

### 3. Exploitation
| Action | Commande |
|---|---|
| État / logs | `docker compose -f .docker/prod/compose.yml ps` / `… logs -f app` (`reverb`, `live` : temps réel ; `host-agent` : pont hôte ; `docker-proxy` : API Docker filtrée) |
| Artisan | `docker compose -f .docker/prod/compose.yml exec app php artisan <cmd>` |
| Compte unique (créer / changer e-mail ou mot de passe) | `… exec app php artisan occ:user` |
| Redémarrer / arrêter | `… restart app` / `… down` (`… restart reverb live` après modif des réglages temps réel) |

Variables de prod (`.env`) : `OCC_HTTP_PORT` (port local, défaut 8080), `OCC_WS_PORT` (WebSocket Reverb sur 127.0.0.1, défaut 8081), `OCC_LIVE_INTERVAL` / `OCC_LIVE_HIDDEN_TIMEOUT` (voir §Développement), `OCC_VM_PORT` / `OCC_NODE_EXPORTER_PORT` (VictoriaMetrics 8428 / node_exporter 9100 sur 127.0.0.1, à changer s'ils sont déjà pris sur le Pi), `OCC_VM_RETENTION` (historique, défaut `1y`, ~300-600 Mo/an ; données dans le volume Docker `occ_occ-vm`), `OCC_UID` (UID de l'utilisateur hôte, écrit par `install.sh`), `OCC_AGENT_TOKEN` (jeton du host-agent, généré), `OCC_SYSTEMD_UNITS` (services systemd de la page Services, virgules ; après modif : `docker compose -f .docker/prod/compose.yml up -d host-agent && … restart app live`), `APP_URL` (URL publique), `SESSION_SECURE_COOKIE=true` si HTTPS.

host-agent : conteneur **privilégié** (`pid: host`, aucun réseau) qui exécute une liste blanche de commandes dans l'hôte via `nsenter` (`vcgencmd get_throttled` / `measure_temp`, `cat` du modèle et d'`/etc/os-release`) ; seul accès : socket Unix `0600` (volume `occ_occ-agent`, propriétaire `OCC_UID`) + jeton. `vcgencmd` est fourni par Raspberry Pi OS (paquet `libraspberrypi-bin` / `raspi-utils`). systemd : `systemctl show` et `start/stop/restart --no-block` sur les seules unités de `OCC_SYSTEMD_UNITS` (vérifiées par l'agent), `reboot` / `poweroff` (bouton du header, case de confirmation obligatoire). Ne pas y mettre `docker` (couperait OCC).

docker-proxy : image `tecnativa/docker-socket-proxy` avec **notre** config HAProxy (`.docker/docker-proxy/haproxy.cfg`) : seuls la liste des conteneurs, leurs stats et `start/stop/restart` passent (pas d'`inspect`, logs, exec, création…). Accès par socket Unix `0600` (volume `occ_occ-docker`, propriétaire `OCC_UID`), conteneur sans réseau. Les conteneurs du projet compose `occ` sont affichés sans actions (refus aussi côté serveur).

Compte : pas d'inscription ; `occ:user` crée le compte unique ou change son e-mail / mot de passe (relançable, oubli de mot de passe compris).
