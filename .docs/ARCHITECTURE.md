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
| Runtime prod | ✅ FrankenPHP `1-php8.4-alpine`, mode classique (`num_threads` 4) | 1 process PHP+statiques, ARM ; worker mode = `laravel/octane` non approuvé |
| Dev | ✅ Laravel Sail (runtime 8.4) + MySQL 8.4 | demandé |
| Front | ✅ Blade + Alpine.js 3 + Tailwind 4 (Vite), police système, icônes SVG inline | Blade = structure ; UI dynamique en JS modulaire séparé (voir AGENTS §Front/UI) ; 0 appel externe |
| Graphes | ✅ uPlot 1.6 (chunk chargé à la demande) + sparklines SVG maison | ~50 Ko, rapide pour time series |
| Temps réel | ✅ Laravel Reverb 1.x (WebSocket) + laravel-echo 2 / pusher-js 8 (chunk `dashboard` seulement) | push live ; coût nul sans client (voir §Flux) |
| BDD app | MySQL | users, réglages, alertes |
| Time series | ✅ VictoriaMetrics single-node v1.158.0 | ~20-50 Mo RAM, PromQL, compression forte |
| Collecte | ✅ node_exporter v1.13.1 (scrapé par VM via `-promscrape.config`) | aucun PHP dans la collecte |
| Docker | ✅ docker-socket-proxy v0.5.0 (HAProxy) avec config maison, socket Unix, sans réseau | OCC jamais root sur l'hôte ; les variables de l'image ouvriraient create/exec |
| Actions hôte | ✅ conteneur `host-agent` : script PHP autonome (image `occ/app`), privilégié, socket Unix + jeton, whitelist | aucune image/dépendance en plus, ~15-25 Mo, aucune surface réseau |
| Tests | ✅ PHPUnit, SQLite `:memory:` (phpunit.xml) | rapide, ne dépend pas du conteneur MySQL |
| Cache/session/queue | ✅ cache/session `database`, queue `sync` | pas de Redis (RAM) sauf besoin prouvé |

## Conteneurs (prod : `.docker/prod/compose.yml`, projet `occ`)
- ✅ `app` : FrankenPHP + Laravel (HTTP sur 127.0.0.1:${OCC_HTTP_PORT}), image `occ/app` construite sur le Pi, ~45 Mo RAM au repos (`mem_limit` 256m).
- ✅ `reverb` : même image, `reverb:start` sur 127.0.0.1:${OCC_WS_PORT} (8081), healthcheck `/up`, `CACHE_STORE=array` (Reverb lit le cache toutes les 5 s pour `reverb:restart` → pas de requête MySQL ; redémarrer = `docker restart`), ~45 Mo (`mem_limit` 96m). NGINX hôte : `location /app/` → ce port.
- ✅ `live` : même image, `occ:live` (boucle, voir §Flux), ~40 Mo (`mem_limit` 64m), sort d'elle-même au-delà de 48 Mo (Docker redémarre). Conteneur dédié (choix STEP-07, vs timer dans Reverb : API internes + WS bloqué pendant la requête VM) ; le scheduler (STEP-11) pourra s'y greffer.
- ✅ `victoriametrics` : 127.0.0.1:${OCC_VM_PORT} (8428), rétention `OCC_VM_RETENTION` (1y), volume `occ-vm`, `read_only`, ~45 Mo (`mem_limit` 128m).
- ✅ `node-exporter` : 127.0.0.1:${OCC_NODE_EXPORTER_PORT} (9100), réseau + `pid` hôte, rootfs RO, collecteurs `cpu meminfo loadavg stat netdev filesystem diskstats hwmon thermal_zone` (filtres fs/interfaces/disques virtuels), ~8 Mo (`mem_limit` 32m).
- ✅ `docker-proxy` : image `tecnativa/docker-socket-proxy:v0.5.0`, `entrypoint` = `haproxy -db -f` sur `.docker/docker-proxy/haproxy.cfg` (monté ro, **pas** les variables de l'image : `POST=1` ouvrirait create/exec). Autorisé seul : `GET /containers/json`, `GET /containers/{id}/stats`, `POST /containers/{id}/{start|stop|restart}`. `network_mode: none`, écoute `/run/occ-docker/docker.sock` (volume `occ-docker`, monté dans `app` et `live`), `0600` à `OCC_UID` ; `read_only`, `cap_drop ALL` + `CHOWN`/`FOWNER` (chown du socket), `nbthread 1`, ~12 Mo (`mem_limit` 32m).
- ✅ `host-agent` : même image, `entrypoint` = `php /opt/occ/agent.php` (fichier monté depuis `.docker/host-agent/`, pas d'`artisan optimize`), `user: root`, `privileged`, `pid: host`, **`network_mode: none`** ; écoute `/run/occ-agent/agent.sock` (volume `occ-agent`, monté aussi dans `app` et `live`), `0600` au propriétaire `OCC_UID` ; jeton `OCC_AGENT_TOKEN` ; ~15-25 Mo (`mem_limit` 48m).
- Tous : `mem_limit` explicite, `restart: unless-stopped`, logs avec rotation.

Image ✅ (`.docker/prod/Dockerfile`, contexte = racine, ignore = `Dockerfile.dockerignore`) : stages `base` (pdo_mysql, pcntl) → `vendor` (Composer via `install-php-extensions @composer`, `--no-dev`) → `assets` (Node via `apk`, `npm ci && build`) → `runtime` (OPcache sans `validate_timestamps`, user `occ` à l'UID hôte `OCC_UID`, label `occ.app=occ` pour le prune). Aucune image autre que `dunglas/frankenphp`.
- `.env` racine monté en `ro` sur `/app/.env` ; l'entrypoint lance `artisan optimize` à chaque démarrage (`bootstrap/cache` vit dans le conteneur). Pas de volume : sessions/cache en BDD, logs `stderr` (json-file 5m×3).
- Sécurité : `cap_drop: ALL` + `cap_add: NET_BIND_SERVICE` (le binaire frankenphp porte cette file-capability ; la retirer doublerait 60 Mo) + `no-new-privileges`.
- Caddy (`.docker/prod/Caddyfile`) : `default_bind 127.0.0.1`, HTTP/1.1 seul, `admin off`, cache long sur `/build/*`.
- `trustProxies(127.0.0.1, ::1)` (`bootstrap/app.php`) : schéma/hôte/IP client issus de NGINX.

Métriques dev ✅ : mêmes services ; node-exporter (réseau hôte) mesure **la machine de dev (x86)** et écoute sur la passerelle du réseau `sail` (subnet fixe `10.89.42.0/24` → `10.89.42.1`), VM dans `sail` (`OCC_VM_URL=http://victoriametrics:8428`, VMUI sur `FORWARD_VM_PORT`).

Dev ✅ : `.docker/dev/compose.yml` (Sail, projet `occ-dev`) via `SAIL_FILES` dans `.env` ; `.docker/dev/.env` → lien vers `../../.env` (compose lit le `.env` du dossier du fichier compose). Mêmes services + MySQL.

## Flux de données
- Métriques ✅ : node_exporter ← scrape 15 s ← VictoriaMetrics ← (PromQL HTTP API, POST) ← `app/Services/Metrics/` (Http client Laravel). `scrape.yml` : cible via `%{OCC_NODE_EXPORTER_TARGET}`, `instance="host"`, `metric_relabel_configs` = liste blanche des séries du catalogue (+ CPU mode `idle` seul) → ~60 séries sur le Pi.
- PromQL compatibles Pi et x86 (temp : `thermal_zone` `cpu-thermal`/`x86_pkg_temp`, repli `hwmon` coretemp/k10temp). Jauges en `avg_over_time` (moyennes sur longues périodes).
- Historique : requêtes `query_range` avec `step` adapté à la période (jamais de points bruts sur longues périodes).
- Dashboard ✅ : 1er rendu serveur (`Dashboard::data()` → `snapshot()`, formatage FR `MetricFormat`, niveaux `Metric::level()` selon `occ.thresholds`) ; VM KO → page rendue avec « — » + bandeau. Puis JS : `GET /metrics/sparklines` (1 requête VM `union` en `query_range`, 1 h / 60 s, cache 60 s) et `GET /metrics/{metric}?period=` (cache = 1 step, borné 15 s–1 h ; 503 JSON si VM KO, jamais mis en cache).
- Live ✅ : `occ:live` toutes les `occ.live.interval` s (`OCC_LIVE_INTERVAL`, 15) → `ReverbChannels::occupied('private-metrics')` (API HTTP Pusher de Reverb, locale) → si occupé seulement : `Dashboard::live()` (1 requête VM) → `MetricsUpdated` (`ShouldBroadcastNow`, pas de queue) sur le canal privé `metrics`. Payload ~1,5 Ko : valeurs brutes (`values`, `tiles[].raw`) + tuiles/système/stockage **déjà formatés** (pas de seuils en JS). Erreurs VM/Reverb : loguées au changement d'état seulement. SIGTERM propre (pcntl).
- Front live : config injectée à l'exécution (`<meta name="occ-live">` : clé, port client `OCC_WS_CLIENT_PORT` — vide = même origine via NGINX —, délai `OCC_LIVE_HIDDEN_TIMEOUT`), pas de `VITE_*` (assets buildés sans `.env`). Onglet caché → WS fermé après le délai → plus d'abonné → la boucle n'interroge plus VM.
- Hôte ✅ : `HostAgentClient` (HTTP/1.0 sur le socket via `CURLOPT_UNIX_SOCKET_PATH`, timeout 5 s, sans jeton = indisponible sans requête) → agent : jeton vérifié (`hash_equals`) **avant** le routage, routes en liste blanche (regex `Agent::ROUTES` : `GET /info`, `GET /status`, `GET /units`, `POST /units/{unit}/{start|stop|restart}`, `POST /power/{reboot|poweroff}`), commandes = argv fixes (`Agent::COMMANDS`) lancées sans shell via `nsenter -t 1 -m --` (binaires et fichiers **de l'hôte** ; PHP résout `/proc/1/root` vers le `/` du conteneur, d'où `cat` via nsenter), timeout 2 s, sortie ≤ 64 Ko ; 1 requête à la fois. Logs agent (stderr) : refus, échecs de commande au changement d'état.
- Carte « Raspberry Pi » ✅ : `RaspberryPi::card()` (info modèle/OS/noyau en cache 1 h, échecs non cachés) au 1er rendu ; `status()` (throttling décodé FR + temp SoC) ajouté au payload live (`pi`) → 1 appel agent par tick, seulement si un dashboard écoute.
- Services systemd ✅ : whitelist `OCC_SYSTEMD_UNITS` lue par l'app (`occ.systemd_units`, FormRequest) **et** par l'agent (env du conteneur, noms validés) ; `GET /units` = 1 `systemctl show --timestamp=unix` pour toutes les unités ; actions et alimentation en `systemctl --no-block` (réponse immédiate, l'état final arrive en live). `Systemd` formate (niveaux ok/warn/crit/neutral, libellés FR, `can.*` des boutons). Live : `occ:live` → `ServicesUpdated` sur le canal privé `services` si occupé (1 appel agent / tick). Gate `manage-host` sur toutes les actions hôte.
- Docker ✅ : `DockerClient` (HTTP sur le socket du proxy, timeout 5 s, actions 25 s) → liste (`all=1`) puis stats `stream=false` des conteneurs en marche en parallèle (`Http::pool`, 16 max ; ~2 s, CPU échantillonné par Docker). Pas d'`inspect` : uptime parsé depuis `Status` (FR), santé via `Health` sinon `Status`. CPU = % de l'hôte (0-100), RAM = usage − `inactive_file`. Pas de cache (1 utilisateur, live = seul appelant périodique). 1er rendu sans stats, puis `GET /docker/containers` ; live : `occ:live` → `DockerUpdated` sur le canal privé `docker` si occupé. Conteneurs du projet compose `occ.docker.project` (`OCC_DOCKER_PROJECT`, `occ` ; `occ-dev` fixé par le compose dev) : sans actions, refus 403 serveur. Actions synchrones (stop ≤ 10 s) → réponse = état final. Gate `manage-host`.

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
- npm : `tailwindcss`, `alpinejs`, `uplot`, `laravel-echo`, `pusher-js` (+ outillage du skeleton : `vite`, `laravel-vite-plugin`, `@tailwindcss/vite`). Toutes en `devDependencies` (assets buildés).
- Images : `dunglas/frankenphp`, `victoriametrics/victoria-metrics`, `prom/node-exporter`, `tecnativa/docker-socket-proxy` (v0.5.0), MySQL (dev).
Toute autre → demander.

## Front (✅ STEP-02)
- Design retenu : `/designs/2026-12-19-shell-glass` **V5 « Néon »** : fond dégradé fixe + halos émeraude flous, panneaux verre (`bg-white/45` / `dark:bg-emerald-950/20`, bordure `emerald-500/20`, lueur), accent émeraude, niveaux ok=émeraude / warn=ambre / crit=rose, jauges en anneau fin lumineux.
- Thème : classe `.dark` sur `<html>` (`@custom-variant dark`), clé `localStorage` `occ-theme` (absente = système). Anti-flash : `partials/theme-init` (doit rester aligné avec `core/theme.js`).
- JS : `app.js` (bootstrap) → `core/components.js` enregistre chaque `components/<nom>.js` comme `Alpine.data('<nom>')` ; `core/modules.js` importe `pages/<nom>.js` pour chaque `[data-module="<nom>"]` (export default reçoit l'élément).
- Éléments `position: fixed` (modales) dans un parent `backdrop-blur` : téléporter vers `<body>` (`x-teleport`), sinon positionnés par rapport au parent.

- Temps réel (✅ STEP-07) : `core/echo.js` (instance Echo) ; `core/live.js` (`listen(channel, event, cb)`, connexion partagée, pause onglet caché ; évènements document `live:status` → composant `liveStatus` du header, `live:resync` après une coupure → rechargement des sparklines/graphe) ; `pages/dashboard.js` met à jour les `data-*` et réémet `metrics:live` pour `historyChart` (point ajouté en période `1h`). Niveaux visuels pilotés par `data-level` + variantes `group-data-[level=…]`.
- Dashboard (✅ STEP-06) : design `/designs/2026-12-19-dashboard` **V6 « Sparklines »** : 6 tuiles valeur + mini-courbe 1 h, carte historique unique (onglets Processeur / Mémoire / Réseau / Disque I/O × périodes, choix persistés `occ-history-chart` / `occ-history-period`), carte Système + Stockage.
- `core/http.js` (`getJson`, 401/419 → rechargement = login) ; `core/format.js` (miroir JS de `MetricFormat`, à garder aligné) ; `resources/js/core/` = briques partagées.

## Auth (✅ STEP-03)
- Compte unique (`users`, identifiant e-mail), créé/modifié par `php artisan occ:user` (Laravel Prompts, idempotent ; changement de mot de passe → `remember_token` régénéré + sessions `database` supprimées). Aucune inscription ni reset par e-mail.
- `routes/web.php` : `login` (`guest`), `logout` + toutes les pages et `/metrics/*` dans un groupe `auth` ; `/designs` public (données fictives) ; `/up` hors `web.php` (public).
- Login : POST classique, `LoginRequest` (5 essais / e-mail|IP / 60 s), « se souvenir de moi », redirection `intended` → `dashboard`.
- Tests : `$this->signIn()` (`tests/TestCase.php`) = user non persisté, pas de BDD requise. `Http::preventStrayRequests()` global : toute page qui interroge VM doit `Http::fake()`.

## Locale
✅ `fr` par défaut (`config/app.php`, `APP_LOCALE`), fallback `en`, timezone `APP_TIMEZONE=Europe/Paris`, faker `fr_FR`. Traductions framework : `lang/fr/`.

## Carte du code
Chaque agent complète : chemin → rôle (1 ligne).
- `.docker/dev/compose.yml` → stack Sail (app + MySQL).
- `config/occ.php` → réglages OCC (`OCC_*`) ; variables à venir commentées dans `.env.example`.
- `lang/fr/` → traductions framework (auth, pagination, passwords, validation).
- `composer.json` script `check` → pint --test, config:clear, phpunit, npm run build.
- `routes/web.php` → pages (`dashboard` `/` → `DashboardController`, `metrics.range` / `metrics.sparklines` → `MetricController`, `docker`, `services`, `alerts` `/alertes`, `settings` `/reglages`) + `/designs`.
- `resources/views/components/layouts/base.blade.php` → document HTML (head, anti-flash, Vite) ; `layouts/app.blade.php` → shell (fond, sidebar, header) ; `partials/app/{sidebar,header}` → menu (liste des entrées) et header (hostname, thème, déconnexion).
- `resources/views/components/` → `card`, `stat` (jauge, `level` ok/warn/crit, `percent`), `badge`, `button` (`variant`, `href`), `modal-confirm` (évènement `confirmed`, `submit` = soumet le form parent), `icon` (liste des tracés dans le fichier), `theme-switcher`.
- `resources/views/pages/` → vues des pages.
- `resources/js/components/` → `appShell` (tiroir mobile + sidebar repliée, `occ-sidebar-collapsed`), `themeSwitcher`, `confirmModal` ; `resources/js/core/theme.js` ; `resources/js/pages/designs.js` (mise à l'échelle des iframes).
- `app/Services/Designs/DesignCatalog.php` + `DesignController` → découverte des propositions `resources/views/designs/<AAAA-MM-JJ>-<slug>/v<N>.blade.php` (1re ligne `{{-- libellé --}}` = libellé ; autres fichiers, ex. `_shell.blade.php`, ignorés) ; vues de la visionneuse : `resources/views/design-viewer/`.
- `app/Console/Commands/OccUser.php` → commande `occ:user` ; `app/Http/Controllers/Auth/LoginController.php` + `app/Http/Requests/Auth/LoginRequest.php` → login/logout.
- `layouts/guest.blade.php` → page de connexion (fond `partials/app/background`, partagé avec `layouts/app`) ; `pages/auth/login` ; `resources/js/components/loginForm.js`.
- `config/occ.php` → `hostname` (`OCC_HOSTNAME`, défaut `gethostname()`).
- `.docker/prod/` → `Dockerfile`, `compose.yml`, `Caddyfile`, `php.ini`, `entrypoint.sh`, `.env` (lien → `../../.env`) ; `.docker/nginx/occ.conf.example` → vhost NGINX hôte.
- `.docker/victoriametrics/scrape.yml` → scrape node-exporter + liste blanche des séries (à étendre avec toute nouvelle métrique).
- `app/Services/Metrics/` → `VictoriaMetricsClient` (`query`/`queryRange`, timeout 3 s, toute erreur → `MetricsUnavailableException`, NaN/Inf → null), `Metric` (enum catalogue : clé, libellé FR, unité brute, PromQL avec fenêtre, `groupBy`), `Period` (1h…1y → step), `MetricsService` (`snapshot()` = 1 requête `union(label_set…)`, `range(Metric, Period)`). Config `occ.metrics.*`.
- `app/Services/Metrics/Dashboard.php` → données de la page (tuiles, stockage, système, onglets des graphes et couleurs, `sparklines()`) ; `MetricFormat` → formatage FR serveur ; `MetricsService::recent()` → plusieurs métriques en 1 `query_range`.
- `app/Http/Controllers/{Dashboard,Metric}Controller.php`, `app/Http/Requests/MetricRangeRequest.php` ; `config/occ.php` `thresholds` (`[warn, crit]`, env `OCC_THRESHOLD_*` = `warn,crit`).
- `resources/views/components/metric-tile.blade.php` (tuile + SVG `data-sparkline`, `data-metric` pour le live) ; `resources/js/pages/dashboard.js` (`drawSparkline`) ; `resources/js/components/historyChart.js` (uPlot, état hors proxy Alpine).
- `app/Console/Commands/OccLive.php` → boucle live ; `app/Events/MetricsUpdated.php` → évènement diffusé (`CHANNEL`) ; `app/Services/Live/ReverbChannels.php` → occupation d'un canal ; `Dashboard::live()` → payload ; `routes/channels.php` → autorisation du canal `metrics`.
- `config/broadcasting.php` → connexion `reverb` (défauts prod : `127.0.0.1:OCC_WS_PORT` http, timeout 3 s ; dev : `REVERB_HOST=reverb`) ; serveur Reverb configuré par `config` du paquet (non publiée) + options CLI du compose ; `config/occ.php` `live` (interval, hidden_timeout, client_port).
- `.docker/host-agent/agent.php` → host-agent (classe `Occ\HostAgent\Agent` : routes `ROUTES`, commandes `COMMANDS` ; `run()` exécution avec timeout ; `serve()` boucle socket) ; testé par `tests/Unit/HostAgent/AgentTest.php` (fichier inclus).
- `app/Services/Host/` → `HostAgentClient` (`get(path)`, erreurs → `HostAgentUnavailableException`), `RaspberryPi` (carte, `power()` décodage des bits `get_throttled`) ; config `occ.host_agent`.
- `app/Services/Host/Systemd.php` → unités systemd (état formaté, actions, alimentation) ; `app/Http/Controllers/{Service,Power}Controller.php` + `app/Http/Requests/{UnitAction,Power}Request.php` ; `app/Events/ServicesUpdated.php`.
- `resources/views/pages/services.blade.php` + `resources/js/components/servicesList.js` (état Alpine, actions `postJson`, modale) + `resources/js/pages/services.js` (live → `services:live`) ; `resources/js/components/powerMenu.js` (dialogue alimentation du header) ; `core/http.js` `postJson` (CSRF, `HttpError.body`).
- `.docker/docker-proxy/haproxy.cfg` → filtre de l'API Docker (verrouillé par `tests/Unit/Docker/ProxyFilterTest.php`).
- `app/Services/Docker/` → `DockerClient` (liste, stats parallèles, actions ; erreurs → `DockerUnavailableException`), `Docker` (formatage FR, protection OCC) ; `DockerController` + `ContainerActionRequest` ; `app/Events/DockerUpdated.php` ; `resources/views/pages/docker.blade.php` + `resources/js/components/dockerList.js` + `resources/js/pages/docker.js`.
- `install.sh` → install/mise à jour prod (`.env` interactif, build, migrate, up, `occ:user --if-missing`, prune).
