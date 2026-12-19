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
Nom d'hôte affiché dans le header : `OCC_HOSTNAME` (vide = hostname système ; en dev, l'id du conteneur).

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
| Propositions de design (connecté) | http://localhost/designs |

Le compose de dev est `.docker/dev/compose.yml` (chargé via `SAIL_FILES` dans `.env` ; `.docker/dev/.env` est un lien vers `.env` pour l'interpolation des variables).

## Production

Cible : Raspberry Pi OS 64 bits (arm64). NGINX et MySQL tournent **sur l'hôte** ; OCC (conteneurs) n'écoute que sur `127.0.0.1`.

> L'image de prod, `.docker/prod/compose.yml` et `install.sh` arrivent à l'étape 4 de la roadmap. La procédure ci-dessous est la cible.

### 1. Prérequis sur le Pi
- Docker + plugin Compose, git.
- MySQL de l'hôte (8.x ou MariaDB) : les conteneurs OCC sont en `network_mode: host` et se connectent en **TCP sur `127.0.0.1:3306`** → aucun changement de `bind-address` (le défaut `127.0.0.1` suffit, ne pas l'ouvrir sur le réseau). Créer l'utilisateur pour l'hôte `127.0.0.1` (`'occ'@'localhost'` ne vaut que pour le socket Unix) :
  ```sql
  CREATE DATABASE occ CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'occ'@'127.0.0.1' IDENTIFIED BY '<mot-de-passe>';
  GRANT ALL PRIVILEGES ON occ.* TO 'occ'@'127.0.0.1';
  ```
- NGINX de l'hôte : reverse proxy (TLS) vers `127.0.0.1:${OCC_HTTP_PORT}` (exemple fourni à l'étape 4).

### 2. Installation / mise à jour
```bash
git clone git@github.com:AdamRse/ori-control-center.git && cd ori-control-center
./install.sh          # 1re fois : crée le .env de prod (APP_KEY, DB_*), build, démarre, migre
# Mises à jour :
git pull && ./install.sh
```
Compte : pas d'inscription ; `occ:user` crée le compte unique ou change son e-mail / mot de passe (relançable, oubli de mot de passe compris).
