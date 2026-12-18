# ARCHITECTURE — OCC

État courant (à maintenir à jour, pas d'historique ; l'historique est dans LOG.md).
Légende : ✅ en place · ⏳ prévu.

## Cible
- Prod : Raspberry Pi, Raspberry Pi OS 64 bits (**arm64**). Images multi-arch ou build natif sur le Pi (via `install.sh`).
- NGINX **de l'hôte** fait le routage/TLS (reverse proxy) → OCC n'expose que des ports sur `127.0.0.1`.
- MySQL **de l'hôte** en prod : conteneurs en `network_mode: host`, `DB_HOST=127.0.0.1` (MySQL garde `bind-address=127.0.0.1`). Conséquence : chaque service écoute lui-même sur `127.0.0.1:<port>` (pas de `ports:`), communication inter-services via `127.0.0.1`. En dev : conteneur MySQL Sail (réseau bridge).

## Stack
| Couche | Choix | Raison |
|---|---|---|
| Framework | ✅ Laravel 13, PHP 8.4 (`config.platform.php` = 8.4.0) | demandé ; 8.4 = images/extensions arm64 matures |
| Runtime prod | FrankenPHP (image officielle) | 1 process PHP+statiques, ARM, proxy simple |
| Dev | ✅ Laravel Sail (runtime 8.4) + MySQL 8.4 | demandé |
| Front | Blade + Alpine.js + Tailwind (Vite) | Blade = structure ; UI dynamique en JS modulaire séparé (voir AGENTS §Front/UI) |
| Graphes | uPlot | ~50 Ko, rapide pour time series |
| Temps réel | Laravel Reverb (WebSocket) + Echo | push live ; optimisé (voir §Temps réel) |
| BDD app | MySQL | users, réglages, alertes |
| Time series | VictoriaMetrics single-node | ~20-50 Mo RAM, PromQL, compression forte |
| Collecte | node_exporter (scrapé par VM via `-promscrape.config`) | aucun PHP dans la collecte |
| Docker | docker-socket-proxy (filtré) | OCC jamais root sur l'hôte |
| Actions hôte | conteneur `host-agent` privilégié, whitelist stricte | systemd, reboot, vcgencmd |
| Tests | ✅ PHPUnit, SQLite `:memory:` (phpunit.xml) | rapide, ne dépend pas du conteneur MySQL |
| Cache/session/queue | ✅ cache/session `database`, queue `sync` | pas de Redis (RAM) sauf besoin prouvé |

## Conteneurs (prod : `.docker/prod/compose.yml`, projet `occ`)
- `app` : FrankenPHP + Laravel (HTTP sur 127.0.0.1:${OCC_HTTP_PORT}).
- `reverb` : même image, `php artisan reverb:start` (127.0.0.1:${OCC_WS_PORT}).
- `victoriametrics` : rétention `OCC_VM_RETENTION`.
- `node-exporter` : `pid: host`, rootfs hôte monté RO, collecteurs limités au strict nécessaire.
- `docker-proxy` : expose l'API Docker filtrée (réseau interne uniquement).
- `host-agent` : privilégié, réseau interne uniquement, commandes en whitelist.
- Tous : `mem_limit` explicite, `restart: unless-stopped`, logs avec rotation.

Dev ✅ : `.docker/dev/compose.yml` (Sail, projet `occ-dev`) via `SAIL_FILES` dans `.env` ; `.docker/dev/.env` → lien vers `../../.env` (compose lit le `.env` du dossier du fichier compose). Mêmes services + MySQL.

## Flux de données
- Métriques : node_exporter ← scrape ← VictoriaMetrics ← (PromQL HTTP API) ← `app/Services/Metrics/` (Http client Laravel).
- Historique : requêtes `query_range` avec `step` adapté à la période (jamais de points bruts sur longues périodes).
- Live : une seule boucle serveur interroge VM et diffuse via Reverb **uniquement si un client est abonné** ; jamais de queue worker pour ça (`ShouldBroadcastNow`).
- Actions (Docker/systemd/reboot) : app → docker-proxy / host-agent, protégées par auth + confirmation UI.

## Budget ressources (règles)
- Pas de process PHP permanent supplémentaire sans justification ; regrouper (ex. boucle live + scheduler).
- Prod : `config:cache`, `route:cache`, `view:cache`, `event:cache`, OPcache activé, `APP_DEBUG=false`.
- VM : intervalle de scrape par défaut 15 s ; filtrer les séries inutiles (relabel/collecteurs).
- Downsampling VM = fonctionnalité Enterprise → rétention unique configurable + agrégation à la requête.
- Front : assets buildés au build d'image, pas de Node en prod.

## Fonctionnel (périmètre)
- Monitoring : temp CPU, CPU, RAM, réseau, disques (usage + I/O), uptime, load average.
- Pi : throttling / sous-tension (vcgencmd).
- Docker : liste, état, CPU/RAM, start/stop/restart.
- Services systemd : statut, actions (whitelist).
- Reboot/shutdown depuis l'UI (confirmation).
- Alertes sur seuils configurables + notifications.
- Auth mono-utilisateur (compte créé par commande artisan), pas d'inscription.
- Rétention de l'historique configurable.

## Dépendances approuvées
- Composer : `laravel/reverb`, `laravel/sail` (dev), `laravel/pint` (dev) + deps du skeleton (`laravel/tinker`, dev : faker, pail, pao, mockery, collision, phpunit).
- npm : `tailwindcss`, `alpinejs`, `uplot`, `laravel-echo`, `pusher-js` (+ outillage du skeleton : `vite`, `laravel-vite-plugin`, `@tailwindcss/vite` ; `concurrently`, `@laravel/multiplex` à retirer en STEP-02).
- Images : `dunglas/frankenphp`, `victoriametrics/victoria-metrics`, `prom/node-exporter`, `tecnativa/docker-socket-proxy`, MySQL (dev).
Toute autre → demander.

## Locale
✅ `fr` par défaut (`config/app.php`, `APP_LOCALE`), fallback `en`, timezone `APP_TIMEZONE=Europe/Paris`, faker `fr_FR`. Traductions framework : `lang/fr/`.

## Carte du code
Chaque agent complète : chemin → rôle (1 ligne).
- `.docker/dev/compose.yml` → stack Sail (app + MySQL).
- `config/occ.php` → réglages OCC (`OCC_*`), vide pour l'instant ; variables prévues commentées dans `.env.example`.
- `lang/fr/` → traductions framework (auth, pagination, passwords, validation).
- `composer.json` script `check` → pint --test, config:clear, phpunit, npm run build.
