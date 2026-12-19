# STEP-08 — host-agent + infos Raspberry Pi

Branche : `step-08-host-agent`.

## Réponses du formulaire
- Techno : **script PHP autonome** (sans Laravel) lancé avec l'image `occ/app` existante (aucune nouvelle image/dépendance, testable en PHPUnit).
- Transport : **socket Unix** dans un volume nommé (`occ-agent`), monté seulement dans `app`/`live` (+ `laravel.test` en dev) ; token partagé `OCC_AGENT_TOKEN` en plus.
- Dev x86 : agent réel, champs Pi « Non disponible » (pas de mode simulé).
- Fraîcheur : throttling + temp SoC dans le payload live (`occ:live`) ; modèle/OS/noyau en cache 1 h.

## Décisions (agent)
- Conteneur `host-agent` : `network_mode: none`, `pid: host`, `privileged` (accès `/dev/vchiq|vcio` de l'hôte, systemd en STEP-09), `user: root`, `mem_limit` 48m (~15-25 Mo mesurés).
- Commandes hôte via `nsenter -t 1 -m --` (binaire de l'hôte, ex. `vcgencmd`), argv sans shell, timeout 2 s, sortie bornée. Fichiers hôte lus aussi via `nsenter … cat` (PHP résout `/proc/1/root` vers le `/` du conteneur) ; noyau = `php_uname` (noyau partagé).
- Protocole : HTTP/1.0 minimal (compatible client Http Laravel via `CURLOPT_UNIX_SOCKET_PATH`), routes en liste blanche `GET /info`, `GET /status` ; token vérifié avant la route ; socket `0600` au propriétaire `OCC_AGENT_SOCKET_UID`.
- Logs (stderr) : démarrage, refus (401/404), échecs de commande au changement d'état seulement.
- App : sans token configuré → agent considéré indisponible sans requête (tests : `OCC_AGENT_TOKEN` vide dans phpunit.xml).

## Lots
- L1 Agent : `.docker/host-agent/agent.php` (serveur socket, auth, whitelist, exécution avec timeout, logs) ; services `host-agent` dev + prod, volume `occ-agent`, `OCC_AGENT_TOKEN` (`.env.example`, `install.sh`).
- L2 Commandes : `/info` (modèle, OS, noyau, arch) et `/status` (`vcgencmd get_throttled`, `measure_temp`).
- L3 App : `HostAgentClient`, `RaspberryPi` (décodage des bits throttling en FR, cache info), carte « Raspberry Pi » au dashboard, payload live + JS.
- L4 Dev x86 / indisponibilité (agent injoignable, vcgencmd absent) ; docs.

## Fichiers touchés
`.docker/host-agent/agent.php`, `.docker/{dev,prod}/compose.yml`, `install.sh`, `.env.example`, `phpunit.xml`, `config/occ.php`, `app/Services/Host/*`, `app/Services/Metrics/Dashboard.php`, `app/Console/Commands/OccLive.php`, `resources/views/pages/dashboard.blade.php`, `resources/js/pages/dashboard.js`, `tests/Unit/HostAgent/*`, `tests/Unit/Host/*`, `tests/Feature/{DashboardTest,Live/OccLiveTest}.php`, `.docs/*`, `README.md`.

## Tests
- Agent (unitaire, fichier inclus) : 401 sans/mauvais token, 404 route inconnue, `/info` sur un faux root hôte, `/status` parsé / `null` si commande KO, exécution réelle avec timeout.
- `HostAgentClient` : token + socket, erreurs → exception ; sans token → pas de requête.
- `RaspberryPi` : décodage des bits (ok / passé / en cours), indisponible.
- Dashboard : carte rendue (Pi, x86, agent KO) ; `occ:live` : `pi` dans le payload.
- Infra : `docker compose config -q` dev + prod, build image prod, agent lancé en dev (requête réelle via socket).
