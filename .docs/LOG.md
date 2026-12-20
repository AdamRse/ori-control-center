# LOG — journal des étapes

Une entrée par étape, ajoutée en bas. Max ~10 lignes. Uniquement ce qui sert aux agents suivants (pas de redite d'ARCHITECTURE).

Format :
```
## STEP-XX — <titre> (AAAA-MM-JJ, branche step-XX-<slug>)
- Fait : <résumé 1-2 lignes>
- Fichiers clés : <chemin> → <rôle>
- Choix : <décision + raison courte>
- Pièges / TODO suivants : <…>
```

<!-- entrées ci-dessous -->

## STEP-01 — Bootstrap dev (2026-12-18, branche step-01-bootstrap)
- Fait : Laravel 13 (PHP 8.4) + Sail/MySQL dans `.docker/dev/`, locale fr, `composer check`, `config/occ.php` vide, `.env.example` complet (OCC_* prévus en commentaire).
- Fichiers clés : `.docker/dev/compose.yml` → stack dev ; `.docker/dev/.env` → symlink vers `.env` (indispensable à l'interpolation compose) ; `lang/fr/` ; `tests/Feature/LocaleTest.php`.
- Choix : PHP 8.4 (dev + prod FrankenPHP `php8.4`) ; prod MySQL via `network_mode: host` (choix utilisateur) ; tests en SQLite mémoire ; queue `sync`.
- Pièges / TODO suivants : skeleton `AGENTS.md`/`CLAUDE.md`/README Laravel volontairement non copiés. Le `.env` local peut changer les ports (`APP_PORT`, `VITE_PORT`, `FORWARD_DB_PORT`) si conflit ; STEP-02 : `vite.config.js` doit lire `VITE_PORT` et nettoyer les deps npm du skeleton. STEP-04 : avec `network_mode: host`, FrankenPHP doit écouter `127.0.0.1:${OCC_HTTP_PORT}` lui-même.

## STEP-02 — Shell UI (2026-12-19, branche step-02-shell-ui)
- Fait : Alpine + JS modulaire, thème clair/sombre/système, `/designs` (2 propositions), layout « Néon » (V5 de `2026-12-19-shell-glass`), composants Blade, pages vides des menus.
- Fichiers clés : `resources/views/components/layouts/app.blade.php`, `resources/views/components/*`, `resources/js/{core,components,pages}/`, `app/Services/Designs/DesignCatalog.php`.
- Choix : police système et icônes SVG inline (aucune dépendance, aucun appel externe) ; sidebar repliable (desktop) + tiroir (mobile/tablette) ; déconnexion affichée seulement si la route `logout` existe (STEP-03) ; `/designs` public pour l'instant (sera derrière l'auth en STEP-03).
- Pièges / TODO suivants : `stat` n'a pas encore de hook live (STEP-07 : ajouter un attribut d'identification). Modales et éléments fixes : `x-teleport="body"` à cause des `backdrop-blur`. Blade inline : un texte collé à `</x-slot>` casse `@endslot` (laisser un espace/saut de ligne).

## STEP-03 — Authentification mono-utilisateur (2026-12-19, branche step-03-auth)
- Fait : `occ:user` (création/modif du compte unique), login/logout (rate limit, remember me, page Néon `layouts/guest`), groupe `auth` sur toutes les routes (dont `/designs`).
- Fichiers clés : `app/Console/Commands/OccUser.php`, `app/Http/{Controllers,Requests}/Auth/`, `routes/web.php`, `resources/views/pages/auth/login.blade.php`, `tests/Feature/Auth/`.
- Choix : identifiant e-mail (schéma inchangé, servira aux alertes STEP-11) ; POST classique + Alpine léger (marche sans JS) ; `name` fixé à « Administrateur » (non demandé).
- Pièges / TODO suivants : nouvelle route de page → la mettre dans le groupe `auth` + l'ajouter à `AuthGuardTest` ; tests de pages : `$this->signIn()`. STEP-04 : `install.sh` doit lancer `occ:user` en interactif (`exec -it`) si aucun user. STEP-07 : canal privé `metrics` → simple `Broadcast::channel` retournant `true` pour l'utilisateur connecté. STEP-12 : changement de mot de passe dans Réglages (réutiliser la logique « déconnexion partout » d'`OccUser`).

## STEP-04 — Conteneurisation prod + install.sh (2026-12-19, branche step-04-prod)
- Fait : image FrankenPHP multi-stage, `.docker/prod/compose.yml` (`app`, host network, healthcheck, logs rotatifs), `install.sh` idempotent, exemple NGINX, `trustProxies`, `occ:user --if-missing`.
- Fichiers clés : `.docker/prod/*`, `install.sh`, `.docker/nginx/occ.conf.example`, `tests/Feature/Prod/TrustProxiesTest.php`.
- Choix : build sans nouvelle image (Composer/Node ajoutés dans les stages de build) ; mode classique ; pas de volume storage ; migration via `compose run` **avant** `up -d` ; `.env` écrit en valeurs entre apostrophes (littérales pour Laravel et Compose, apostrophe refusée dans le mot de passe).
- Pièges / TODO suivants : build testé en amd64 uniquement (pas d'émulation arm64 ici) → 1er `./install.sh` sur le Pi à valider. Tout service ajouté (STEP-05+) : `network_mode: host`, écoute sur 127.0.0.1, `logging: *logging`, `mem_limit`, mêmes options de sécurité. STEP-07 : `reverb` = même image `occ/app` (`command:` dédiée, entrypoint commun), décommenter la location `/app` de l'exemple NGINX, extension `pcntl` à ajouter dans le stage `base` si nécessaire. Nouvelle extension PHP → stage `base`.

## STEP-05 — Collecte des métriques (2026-12-19, branche step-05-metrics)
- Fait : services `victoriametrics` + `node-exporter` (dev + prod), `scrape.yml` filtré, `VictoriaMetricsClient`, catalogue `Metric`/`Period`, `MetricsService::snapshot()/range()`, tests unitaires.
- Fichiers clés : `.docker/victoriametrics/scrape.yml`, `.docker/{dev,prod}/compose.yml`, `app/Services/Metrics/*`, `tests/Unit/Metrics/*`.
- Choix : dev = PC x86 (mesuré tel quel), prod = Pi ; exporter en réseau hôte partout (sinon réseau du conteneur), en dev il écoute sur la passerelle fixe du réseau `sail` (pas d'exposition LAN) ; snapshot en 1 seule requête MetricsQL ; `snapshot()` renvoie `clé => float|null` (`disk_usage` : `mountpoint => float`) ; valeurs brutes (%, °C, B, B/s, s), formatage côté front.
- Pièges / TODO suivants : nouvelle métrique = cas dans `Metric` **et** nom de série dans la liste blanche de `scrape.yml`. Les longues périodes n'ont pas de point pour l'intervalle en cours (VM aligne `end` sur le `step`) : normal, ne pas « corriger » par des points bruts. STEP-06 : `Metric`/`Period` sont des enums string → binding de route + `Rule::enum` ; attraper `MetricsUnavailableException` (tuiles « indisponible »). STEP-07 : `config('occ.metrics.scrape_interval')` pour la boucle live. STEP-08 : le throttling vient du host-agent, pas de node_exporter. Après pull de cette étape en dev : `sail down && sail up -d` (subnet du réseau `sail` modifié).

## STEP-06 — Tableau de bord & historique (2026-12-19, branche step-06-dashboard)
- Fait : proposition `2026-12-19-dashboard` (6 variantes, **V6 retenue**), tuiles rendues serveur avec seuils, carte Système + Stockage, endpoints `/metrics/{metric}` et `/metrics/sparklines` (cache), graphe uPlot à onglets + sparklines ; `/designs` rendu public (demande utilisateur).
- Fichiers clés : `app/Services/Metrics/{Dashboard,MetricFormat}.php`, `app/Http/Controllers/MetricController.php`, `resources/views/pages/dashboard.blade.php`, `resources/js/{components/historyChart,pages/dashboard,core/format,core/http}.js`.
- Choix : V6 = 1 graphe à onglets (remplace la « grille par domaine » du formulaire) ; sparklines en SVG maison (uPlot réservé au grand graphe) ; endpoint groupé sparklines (1 requête PHP + 1 requête VM au lieu de 6) ; pas de polling (STEP-07) ; format FR dupliqué PHP/JS (1er rendu serveur).
- Pièges / TODO suivants : STEP-07 : tuiles ciblables via `[data-metric]` (+ `data-level`), `drawSparkline()` exportée, `historyChart` à étendre pour ajouter des points en période `1h` ; niveaux côté JS à calculer avec les mêmes seuils (les exposer en `data-*`). Tests : `Http::preventStrayRequests()` global. Pas de compte en BDD de dev au moment de l'étape (`sail artisan occ:user`). Graphes non vérifiés visuellement par l'agent (pas de navigateur) → à valider.

## STEP-07 — Temps réel (2026-12-19, branche step-07-realtime)
- Fait : Reverb (services `reverb` + `live` dev/prod, `pcntl` dans l'image), canal privé `metrics`, `occ:live` (diffuse seulement si le canal est occupé), tuiles/système/stockage/sparklines/graphe 1h en live, indicateur header, pause onglet caché, `location /app/` NGINX, clés Reverb générées par `install.sh`.
- Fichiers clés : `app/Console/Commands/OccLive.php`, `app/Events/MetricsUpdated.php`, `app/Services/Live/ReverbChannels.php`, `resources/js/core/{echo,live}.js`, `resources/js/components/liveStatus.js`, `tests/Feature/Live/`.
- Choix : conteneur dédié `live` (choix utilisateur) ; intervalle et délai de pause paramétrables (`OCC_LIVE_*`, demande utilisateur) ; payload pré-formaté serveur ; config WS via `<meta>` (pas de `VITE_*`) ; pas de polling de repli (valeurs figées + « Hors ligne », resynchro à la reconnexion).
- Pièges / TODO suivants : `occ:live` et `reverb:start` sont des process longs → `sail restart live reverb` après modif de leur code (et en prod, un `.env` modifié sans changement d'image ne recrée pas les conteneurs : `… restart`). Tests : broadcaster `null` ; pour tester une autorisation de canal, passer `broadcasting.default` à `reverb` puis `require routes/channels.php` (voir `BroadcastChannelTest`). Nouvelle page live : `listen()` de `core/live.js` + autoriser le canal dans `routes/channels.php`. STEP-11 : le scheduler peut tourner dans `occ:live` (attention, une notification lente retarde le tick). VictoriaMetrics en dev frôle son `mem_limit` (125/128 Mo) : à surveiller en STEP-12. Non vérifié dans un vrai navigateur (client pusher-js Node validé de bout en bout) → à valider visuellement.

## STEP-08 — host-agent + infos Raspberry Pi (2026-12-20, branche step-08-host-agent)
- Fait : conteneur `host-agent` (dev + prod) = script PHP autonome sur socket Unix + jeton, routes `/info` (modèle, OS, noyau) et `/status` (`vcgencmd get_throttled`/`measure_temp`) ; carte « Raspberry Pi » (throttling décodé en FR, mis à jour en live) ; `install.sh` génère `OCC_AGENT_TOKEN`.
- Fichiers clés : `.docker/host-agent/agent.php`, `app/Services/Host/{HostAgentClient,RaspberryPi}.php`, `resources/views/pages/dashboard.blade.php` (carte), `resources/js/pages/dashboard.js` (`updatePi`), `tests/Unit/{HostAgent,Host}/`.
- Choix : PHP autonome + image `occ/app` (choix utilisateur : 0 dépendance, testable) ; socket Unix + `network_mode: none` (aucune surface réseau) ; tout accès hôte via `nsenter -t 1 -m` (PHP ne traverse pas `/proc/1/root`) ; dev x86 = réel + « Non disponible » (pas de simulation) ; agent non suivi dans les logs d'`occ:live` (la carte affiche « Agent hôte injoignable »).
- Pièges / TODO suivants : STEP-09 : ajouter routes (`POST`, méthode lue par `handle()`) + entrées `COMMANDS` (systemctl via nsenter ; valider l'unité contre `OCC_SYSTEMD_UNITS` **dans l'agent**, jamais d'argument libre) ; l'agent traite 1 requête à la fois (`reboot` doit répondre avant d'exécuter). Tests : `OCC_AGENT_TOKEN` vide dans phpunit.xml → aucune requête ; pour tester l'agent, `config(['occ.host_agent.token' => …])` + `Http::fake(['host-agent/*' …])`. Non testé sur un vrai Pi (x86 seulement : vcgencmd, chemin devicetree, droits `/dev/vchiq`) ni visuellement dans un navigateur → à valider au 1er `./install.sh`. Process long : `sail restart host-agent` après modif.

## STEP-09 — Services systemd & alimentation (2026-12-20, branche step-09-systemd)
- Fait : agent `GET /units`, `POST /units/{unit}/{action}`, `POST /power/{action}` (whitelist `OCC_SYSTEMD_UNITS` dans l'agent, `--no-block`) ; page Services (cartes par unité : état, lancement, durée, mémoire, actions confirmées) mise à jour en live ; bouton alimentation du header (modale + case à cocher) ; question `OCC_SYSTEMD_UNITS` dans `install.sh`.
- Fichiers clés : `.docker/host-agent/agent.php`, `app/Services/Host/Systemd.php`, `app/Http/Controllers/{Service,Power}Controller.php`, `resources/views/pages/services.blade.php`, `resources/views/partials/app/header.blade.php`, `resources/js/components/{servicesList,powerMenu}.js`.
- Choix : état + détails en 1 `systemctl show` ; modale + case (choix utilisateur, `confirmed` validé serveur) ; live via `occ:live` (canal `services`) + 1 relecture 2,5 s après une action ; page en Alpine `x-for` (données initiales via `Js::from`) ; listener live dans `pages/services.js` pour garder pusher-js hors du bundle principal.
- Pièges / TODO suivants : `OCC_SYSTEMD_UNITS` modifié → recréer `host-agent` (env) + redémarrer `app`/`live`. Actions et reboot réels **même en dev** (machine de dev). `--timestamp=unix` exige systemd ≥ 251 (Bookworm OK). Non testé sur un vrai Pi ni visuellement dans un navigateur (seul `GET /units` réel validé en dev) → à valider. STEP-10 : réutiliser `postJson`, le motif modale de `services.blade.php` et la Gate `manage-host`. STEP-11 : unités en échec = candidates aux alertes (`Systemd::units()`).

## STEP-10 — Conteneurs Docker (2026-12-20, branche step-10-docker)
- Fait : service `docker-proxy` (HAProxy maison, socket Unix, sans réseau) dev + prod ; page Docker (liste responsive : nom, image, état, depuis, CPU, RAM ; start/stop/restart confirmés) mise à jour en live ; conteneurs OCC affichés sans actions.
- Fichiers clés : `.docker/docker-proxy/haproxy.cfg`, `app/Services/Docker/{DockerClient,Docker}.php`, `app/Http/Controllers/DockerController.php`, `resources/views/pages/docker.blade.php`, `resources/js/components/dockerList.js`.
- Choix : config HAProxy maison (variables de l'image : `POST=1` = create/exec) ; pas d'`inspect` (env = secrets) → uptime parsé depuis `Status` ; stats `stream=false` en parallèle (~2 s par vague, d'où 16 en parallèle) ; pas de cache ; live via `occ:live` (canal `docker`).
- Pièges / TODO suivants : `/docker` interroge le proxy → tout test qui l'affiche doit `Http::fake(['docker/*' …])`. `Health` absent des anciennes API Docker (repli sur `Status`). Actions réelles **même en dev** (machine de dev). Non testé sur un vrai Pi ni visuellement dans un navigateur → à valider. STEP-11 : conteneurs arrêtés/défaillants = `Docker::containers(stats: false)` (rapide, champs `level`/`running`).
