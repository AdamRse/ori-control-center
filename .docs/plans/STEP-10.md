# STEP-10 — Conteneurs Docker

Branche : `step-10-docker`.

## Réponses du formulaire
- Filtrage : **config HAProxy maison** (image approuvée `tecnativa/docker-socket-proxy`, ses variables ne savent ouvrir start/stop/restart qu'avec `POST=1` = create/exec possibles = root sur l'hôte).
- Fraîcheur : **live via `occ:live`** (canal privé `docker`, API Docker interrogée seulement si la page est ouverte).
- Conteneurs OCC : **visibles, sans actions** (badge « OCC », refus serveur aussi).

## Décisions (agent)
- `docker-proxy` : image `tecnativa/docker-socket-proxy:v0.5.0` (épinglée), `entrypoint` = `haproxy -db -f` sur `.docker/docker-proxy/haproxy.cfg` (monté ro). Autorisé, rien d'autre : `GET /containers/json`, `GET /containers/{id}/stats`, `POST /containers/{id}/{start|stop|restart}` (préfixe `/vX.Y` optionnel, id sans `.` initial ni `%`). Pas d'`inspect` (expose l'env = secrets), logs, archive, exec.
- Écoute un **socket Unix** `/run/occ-docker/docker.sock` (volume `occ-docker`, propriétaire `OCC_UID`, `0600`), `network_mode: none`, `read_only`, `cap_drop ALL` + `CHOWN`/`FOWNER` (chown du socket), `nbthread 1`, ~12 Mo (`mem_limit` 32m). Même motif que host-agent : aucune surface réseau, même en `network_mode: host`.
- Uptime : parsé depuis `Status` de la liste (« Up 3 hours (healthy) » → FR) plutôt qu'`inspect` (sécurité). Santé : champ `Health` (API récente) sinon suffixe de `Status`.
- Stats : `stats?stream=false` (CPU calculé par Docker sur ~1 s), en parallèle (`Http::pool`, 16 max : chaque appel attend ~2 s côté Docker, 1 seule vague), conteneurs en marche seulement. CPU en % **de l'hôte** (0-100, cohérent avec la tuile CPU) ; RAM = usage − cache inactif (comme `docker stats`).
- Pas de cache : 1 seul utilisateur, la boucle live est le seul appelant périodique ; un cache `database` coûterait plus qu'il n'économise.
- Protection : label `com.docker.compose.project` = `occ.docker.project` (`OCC_DOCKER_PROJECT`, défaut `occ` ; `occ-dev` fixé par le compose dev).
- 1er rendu serveur sans stats (liste seule, rapide), puis JS charge les stats ; live ensuite.

## Lots
- L1 Service `docker-proxy` (haproxy.cfg, compose dev + prod, volume, `config/occ.php`).
- L2 `app/Services/Docker/` : `DockerClient` (liste, stats parallèles, actions ; erreurs → `DockerUnavailableException`) + `Docker` (formatage FR, protection) ; tests unitaires (`Http::fake`).
- L3 Page Docker
  - L3.1 Routes, contrôleur, FormRequest (Gate `manage-host`), page (liste responsive + actions confirmées), composant `dockerList`.
  - L3.2 Live : `DockerUpdated` (canal `docker`), `occ:live`, `pages/docker.js`.
- L4 Tests complémentaires + docs (README, ARCHITECTURE, LOG, ROADMAP).

## Fichiers touchés
`.docker/docker-proxy/haproxy.cfg`, `.docker/{dev,prod}/compose.yml`, `.env.example`, `config/occ.php`, `app/Services/Docker/{DockerClient,Docker,DockerUnavailableException}.php`, `app/Http/Controllers/DockerController.php`, `app/Http/Requests/ContainerActionRequest.php`, `app/Events/DockerUpdated.php`, `app/Console/Commands/OccLive.php`, `routes/{web,channels}.php`, `resources/views/pages/docker.blade.php`, `resources/js/{components/dockerList,pages/docker}.js`, tests, docs.

## Tests
- Unit : parsing `Status` (Up/Exited/Restarting/Created, santé, pause), calcul CPU/RAM, niveaux, protection, `can.*`.
- Feature : page (proxy OK / KO), `GET /docker/containers` (stats), POST action (202, conteneur OCC → 403, inconnu → 404, action invalide → 404/422, proxy KO → 503), garde auth, canal `docker`, `occ:live` (docker occupé seul).
- Infra : `docker compose config -q` dev + prod ; proxy réel en dev (liste 200, `inspect`/`create`/`exec` 403).
