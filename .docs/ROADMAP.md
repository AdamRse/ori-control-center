# ROADMAP — OCC

1 étape = 1 agent = 1 branche `step-XX-<slug>`. Lots (`L1`, `L2`…) et sous-lots (`L1.1`…) = 1 commit chacun.
État : ⬜ à faire · 🔄 en cours · ✅ fait · ⛔ bloqué (raison en 1 ligne).
L'agent met à jour les marqueurs à chaque commit, et peut ajouter des sous-lots lors de sa planification.
Règle transverse : tout service ajouté → compose dev **et** prod + `install.sh` + `mem_limit`.

---

## ✅ STEP-01 — Bootstrap dev (Laravel + Sail)
Objectif : projet Laravel fonctionnel en dev, sans rien installer sur l'hôte.
- ✅ L1 Créer Laravel (dernière stable) via conteneur `composer`/`php` éphémère ; `.gitignore`, `.editorconfig`.
- ✅ L2 Sail + MySQL : compose dans `.docker/dev/compose.yml`, `SAIL_FILES` dans `.env(.example)` ; corriger les chemins de build relatifs (`../../vendor/laravel/sail/runtimes/...`). Aucun `docker-compose.yml` à la racine.
- ✅ L3 Locale `fr` (APP_LOCALE, timezone Europe/Paris), `lang/fr/` (validation, auth, pagination, passwords) traduits à la main.
- ✅ L4 Script `composer check` (pint --test, phpunit --no-progress, npm run build) ; `config/occ.php` vide prêt ; variables `OCC_*` dans `.env.example`.
- ✅ L5 README : commandes dev (up, down, artisan, npm, check). Alias `sail` conseillé. + ARCHITECTURE/LOG.
Plan : `.docs/plans/STEP-01.md` (PHP 8.4 ; MySQL prod via `network_mode: host`).
Test : `sail up -d` → page d'accueil sur `http://localhost`.

## ✅ STEP-02 — Shell UI
Objectif : layout de l'app, design system minimal.
- ✅ L1 Tailwind + Alpine via Vite (supprimer le superflu du skeleton) ; arborescence JS `resources/js/{core,components,pages}` + chargement paresseux par `data-module`.
- ✅ L2 Thème clair/sombre/système (défaut système, persisté `localStorage`, anti-flash, composant sélecteur) + composant `icon` (SVG inline).
- ✅ L3 Route `/designs` : index auto des propositions + visionneuse 3 cadres (large/tablette/mobile).
  - ✅ L3.1 Route + index + visionneuse.
  - ✅ L3.2 Proposition `2026-12-19-shell` (≥ 6 variantes, demandée par l'utilisateur) → choix du design.
  - ✅ L3.3 Proposition `2026-12-19-shell-glass` (V1 + jauges circulaires, verre, fond dégradé ; 6 variantes).
- ✅ L4 Layout Blade (design V5 « Néon » de `2026-12-19-shell-glass`) : routes des menus, sidebar repliable (Tableau de bord, Docker, Services, Alertes, Réglages), header (hostname, déconnexion, thème), responsive mobile/tablette.
- ✅ L5 Composants Blade : `card`, `stat` (valeur + unité + niveau ok/warn/crit), `badge`, `button`, `modal-confirm` (Alpine).
- ✅ L6 Page `/` tableau de bord vide (placeholders) + pages vides des menus ; docs.
Plan : `.docs/plans/STEP-02.md` (police système, icônes SVG inline, design V5 « Néon » de `2026-12-19-shell-glass`).
Dépend : 01.

## ✅ STEP-03 — Authentification mono-utilisateur
Objectif : tout l'app derrière login ; pas d'inscription.
- ✅ L1 Commande `occ:user` (création / modification e-mail + mot de passe, interactive, idempotente, 1 seul user ; reset → déconnexion partout).
- ✅ L2 Login/logout : contrôleur + `LoginRequest` (rate limiting), « se souvenir de moi », vue FR (layout `guest` Néon, composant `loginForm`).
- ✅ L3 Middleware `auth` sur toutes les routes sauf login et `/up` (dont `/designs`) ; tests Feature ; docs.
Plan : `.docs/plans/STEP-03.md` (identifiant e-mail ; style Néon ; POST classique + Alpine).
Dépend : 02.

## ✅ STEP-04 — Conteneurisation prod + install.sh
Objectif : déployer sur le Pi dès maintenant ; `git pull && ./install.sh` = install ou mise à jour.
- ✅ L1 `.docker/prod/Dockerfile` multi-stage (composer --no-dev, npm build, runtime FrankenPHP arm64, OPcache, user non-root).
- ✅ L2 `.docker/prod/compose.yml` (projet `occ`) : `app` sur `127.0.0.1:${OCC_HTTP_PORT}`, healthcheck `/up`, logs rotatifs, `mem_limit`.
- ✅ L3 Accès MySQL hôte : **décidé `network_mode: host`** (STEP-01, `DB_HOST=127.0.0.1`, services écoutent eux-mêmes sur 127.0.0.1) ; doc des prérequis MySQL (base, user, bind-address).
- ✅ L4 `install.sh` idempotent : vérifs (docker, compose, arch), `.env` prod depuis `.env.example` si absent (APP_KEY, demande des valeurs), build, `up -d`, `migrate --force`, caches `optimize`, proposer `occ:user` si aucun user, nettoyage images orphelines. Sortie concise.
- ✅ L5 `.docker/nginx/occ.conf.example` (proxy HTTP + emplacement WebSocket prévu) ; README section Production.
Plan : `.docs/plans/STEP-04.md` (build sans nouvelle image : FrankenPHP alpine + Composer/Node ; `.env` interactif ; mode classique ; pas de volume storage).
Dépend : 03.

## ✅ STEP-05 — Collecte des métriques (VictoriaMetrics + node_exporter)
Objectif : métriques hôte stockées et lisibles depuis Laravel.
- ✅ L1 Services `victoriametrics` (rétention `OCC_VM_RETENTION`, `-promscrape.config`) et `node-exporter` (`pid: host`, rootfs RO, collecteurs limités : cpu, meminfo, loadavg, netdev, filesystem, diskstats, hwmon, thermal_zone, stat, time) dans dev + prod ; `.docker/victoriametrics/scrape.yml` (15 s, relabel pour filtrer interfaces/fs virtuels).
- ✅ L2 `app/Services/Metrics/VictoriaMetricsClient` (query, query_range, timeout court, erreurs gérées).
- ✅ L3 Catalogue des métriques (PromQL centralisées) : CPU %, temp CPU, RAM, swap, réseau rx/tx, disques usage + I/O, load, uptime ; méthode `snapshot()` (1 requête groupée si possible) et `range(metric, period)` avec `step` auto.
- ✅ L4 Tests unitaires (`Http::fake`).
Plan : `.docs/plans/STEP-05.md` (dev = PC x86, prod = Pi : mêmes services, PromQL compatibles ; rétention 1 an).
Dépend : 04.

## ✅ STEP-06 — Tableau de bord & historique
Objectif : valeurs actuelles + graphes historiques.
- ✅ L1 Proposition de design `2026-12-19-dashboard` (≥ 6 variantes) → choix utilisateur.
- ✅ L2 Dashboard : tuiles valeurs actuelles (rendu serveur via `snapshot()`), seuils visuels ok/warn/crit (config `OCC_THRESHOLD_*`), carte Stockage.
- ✅ L3 Endpoints JSON `GET /metrics/{metric}?period=` (FormRequest, cache = 1 step) + `GET /metrics/sparklines` (1 requête VM), périodes 1h/6h/24h/7j/30j/1an.
- ✅ L4 Graphes uPlot (carte unique à onglets par domaine, design V6 ; chargement paresseux, format FR des dates/unités) + sparklines des tuiles.
- ✅ L5 Docs (tests Feature livrés avec chaque lot).
Plan : `.docs/plans/STEP-06.md` (design V6 « Sparklines » : graphe unique à onglets ; tuile « / » + carte Stockage ; seuils config + env ; proposition de design d'abord).
Dépend : 05.

## ✅ STEP-07 — Temps réel (Reverb)
Objectif : tuiles et graphes mis à jour en live, coût nul sans client connecté.
- ✅ L1 Reverb : service `reverb` dev + prod (même image), canal privé `metrics` (auth), Echo côté front, location WebSocket dans l'exemple nginx.
- ✅ L2 Commande longue `occ:live` : boucle à l'intervalle `OCC_LIVE_INTERVAL` (défaut = scrape), n'interroge VM et ne diffuse (`ShouldBroadcastNow`) que si le canal est occupé ; reconnexion/robustesse, faible empreinte mémoire ; service `live` dev + prod.
- ✅ L3 Front : mise à jour des tuiles + ajout de points aux graphes « 1h » ; indicateur de connexion ; repli silencieux si WS coupé ; pause onglet caché (`OCC_LIVE_HIDDEN_TIMEOUT`).
- ✅ L4 Décision : `occ:live` en **conteneur dédié** (choix utilisateur) ; docs.
Plan : `.docs/plans/STEP-07.md` (conteneur dédié ; intervalle et délai de pause paramétrables ; pause onglet caché).
Dépend : 06.

## ✅ STEP-08 — host-agent + infos Raspberry Pi
Objectif : pont sécurisé vers l'hôte ; afficher throttling/sous-tension.
- ✅ L1 Conteneur `host-agent` (script PHP autonome, image `occ/app`, ~15-25 Mo) : privilégié, `pid: host`, **sans réseau** (socket Unix dans le volume `occ-agent`), token partagé, **whitelist** de routes/commandes, timeouts, logs ; dev + prod + `install.sh`.
- ✅ L2 Commandes : `vcgencmd get_throttled`, `measure_temp` (via `nsenter`), modèle du Pi, version OS/kernel.
- ✅ L3 `app/Services/Host/HostAgentClient` + `RaspberryPi` + carte « Raspberry Pi » au dashboard (décodage des bits throttling en FR), throttling dans le payload live.
- ✅ L4 Dev sur x86 : indisponible géré proprement (agent injoignable, vcgencmd absent) ; tests ; docs.
Plan : `.docs/plans/STEP-08.md` (PHP autonome ; socket Unix + token ; dev = réel + « indisponible » ; live via `occ:live`).
Dépend : 07.

## ✅ STEP-09 — Services systemd & alimentation
Objectif : statut et actions sur services whitelistés ; reboot/arrêt.
- ✅ L1 host-agent : `systemctl show/start/stop/restart` limités à `OCC_SYSTEMD_UNITS` (whitelist dans l'agent, `--no-block`) ; `reboot`, `poweroff` ; env dev + prod, question `install.sh`.
- ✅ L2 Page Services : liste + état + actions (POST, FormRequest, confirmation modale, Gate).
  - ✅ L2.1 Backend + page (rendu serveur, actions `fetch`).
  - ✅ L2.2 Live : canal `services` via `occ:live`.
- ✅ L3 Actions reboot/arrêt dans le header (modale + case à cocher) ; tests ; docs.
Plan : `.docs/plans/STEP-09.md` (état + détails ; modale + case ; live ; whitelist demandée par install.sh).
Dépend : 08.

## ✅ STEP-10 — Conteneurs Docker
Objectif : supervision et contrôle des conteneurs de l'hôte.
- ✅ L1 Service `docker-proxy` (lecture containers + POST start/stop/restart uniquement : config HAProxy maison, socket Unix, sans réseau), dev + prod.
- ✅ L2 `app/Services/Docker/` : `DockerClient` (liste, stats one-shot en parallèle limité, actions) + `Docker` (formatage FR, protection OCC).
- ✅ L3 Page Docker : liste (nom, image, état, uptime, CPU, RAM) + actions avec confirmation ; conteneurs OCC sans actions.
  - ✅ L3.1 Backend + page (rendu serveur, stats et actions `fetch`).
  - ✅ L3.2 Live : canal `docker` via `occ:live`.
- ✅ L4 Tests complémentaires (`Http::fake`, filtre du proxy) ; docs.
Plan : `.docs/plans/STEP-10.md` (HAProxy maison sur socket Unix ; live ; OCC visibles sans actions).
Dépend : 07.

## ⬜ STEP-11 — Alertes & notifications
Objectif : seuils configurables, notification à l'entrée/sortie d'alerte.
- ⬜ L1 Modèle `AlertRule` (métrique, opérateur, seuil, durée, actif) + migration ; CRUD (FormRequests, Policy), page Alertes.
- ⬜ L2 Évaluation périodique (scheduler, PromQL) avec états `ok/firing` persistés (pas de spam, notif de résolution) ; inclure throttling Pi et conteneurs arrêtés.
- ⬜ L3 Canaux de notification (choix à valider : mail SMTP, webhook ntfy/Gotify…) via Notifications Laravel ; bouton « tester ».
- ⬜ L4 Exécution du scheduler sans process en plus si possible (mutualiser avec `occ:live`) ; historique des alertes (purge auto) ; tests.
Dépend : 09, 10.

## ⬜ STEP-12 — Réglages, audit & finitions
Objectif : app complète, sobre et sûre.
- ⬜ L1 Page Réglages : changer mot de passe, intervalle live, seuils visuels, infos rétention (lecture), version OCC.
- ⬜ L2 Audit perf sur Pi : RAM/CPU par conteneur (`docker stats`), ajuster `mem_limit`, séries VM, caches ; consigner chiffres dans ARCHITECTURE.
- ⬜ L3 Audit sécurité : headers, CSRF, rate limits, surfaces host-agent/docker-proxy, secrets `.env`.
- ⬜ L4 README final (install, mise à jour, sauvegarde/restauration MySQL + VM, désinstallation).
Dépend : 11.
