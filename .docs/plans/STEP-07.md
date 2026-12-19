# STEP-07 — Temps réel (Reverb)

Branche : `step-07-realtime`.

## Réponses du formulaire
- `occ:live` : **conteneur dédié** `live` (même image, `php artisan occ:live`), diffusion `ShouldBroadcastNow` → Reverb. Le scheduler de STEP-11 pourra s'y greffer.
- Options **paramétrables** : intervalle de la boucle `OCC_LIVE_INTERVAL` (défaut 15 s = scrape), délai de pause onglet caché `OCC_LIVE_HIDDEN_TIMEOUT` (défaut 60 s).
- Onglet caché : **pause** (WebSocket fermé après le délai, rouvert + données rafraîchies au retour).

## Décisions (agent)
- Occupation du canal : API HTTP Pusher de Reverb (`getChannelInfo('private-metrics')`), 1 requête locale par tick ; VM n'est interrogé que si `occupied`.
- Payload : valeurs brutes (`values`, pour sparklines/graphe) + tuiles/système/stockage **déjà formatés** par `Dashboard` (pas de duplication des seuils/sous-titres en JS).
- Config WS client injectée à l'exécution (meta), pas via `VITE_*` (assets buildés dans l'image sans `.env`) : clé + port public (`OCC_WS_CLIENT_PORT`, vide = même origine via NGINX `/app`).
- Echo + pusher-js chargés paresseusement (dashboard uniquement). Indicateur de connexion dans le header, visible seulement sur les pages live.
- Robustesse `occ:live` : SIGTERM propre (`pcntl` ajouté à l'image), erreurs VM/Reverb loguées sans quitter, sortie volontaire au-delà d'un seuil mémoire (Docker redémarre).

## Lots
- L1 Reverb : `laravel/reverb`, `laravel-echo` + `pusher-js` ; services `reverb` dev + prod (+ `mem_limit`), `install.sh` (clés Reverb, port), canal privé `metrics`, `core/echo.js`, location `/app` NGINX.
- L2 `occ:live` + évènement `MetricsUpdated` (`ShouldBroadcastNow`), `Dashboard::live()`, config `occ.live.*` ; service `live` dev + prod.
- L3 Front : tuiles / système / stockage mis à jour, points ajoutés aux sparklines et au graphe `1h`, indicateur, pause onglet caché, repli silencieux (resynchro à la reconnexion).
- L4 Docs (README, ARCHITECTURE, LOG, ROADMAP) ; décision L4 consignée.

## Fichiers touchés
`composer.*`, `package*.json`, `config/{broadcasting,reverb,occ}.php`, `routes/channels.php`, `bootstrap/app.php`, `.env.example`, `.docker/{dev,prod}/compose.yml`, `.docker/prod/Dockerfile`, `.docker/nginx/occ.conf.example`, `install.sh`, `app/Console/Commands/OccLive.php`, `app/Events/MetricsUpdated.php`, `app/Services/Live/ReverbChannels.php`, `app/Services/Metrics/Dashboard.php`, `resources/views/{components/layouts/base,partials/app/header,pages/dashboard,components/metric-tile}.blade.php`, `resources/js/{core/echo,core/live,pages/dashboard,components/historyChart,components/liveStatus}.js` (`--once` pour les tests de `occ:live`), `tests/…`, `.docs/*`, `README.md`.

## Tests
- Canal `metrics` : autorisé connecté, refusé invité (`/broadcasting/auth`).
- `MetricsUpdated` : canal privé, nom, payload.
- `occ:live --once` : canal vide → aucune requête VM ni diffusion ; occupé → diffusion (`Event::fake`) ; VM KO → diffusion `available: false` ; Reverb KO → pas d'exception.
- Dashboard : meta de config WS présente ; `data-*` nécessaires au live.
- Infra : `docker compose config -q` dev + prod, build image prod.
