# STEP-09 — Services systemd & alimentation

Branche : `step-09-systemd`.

## Réponses du formulaire
- Infos par unité : **état + détails** (description, état/sous-état, activé au démarrage, depuis, mémoire) en 1 seul `systemctl show`.
- Reboot/arrêt : **modale + case à cocher** obligatoire (vérifiée aussi côté serveur).
- Fraîcheur : **live via `occ:live`** (canal privé `services`, agent interrogé seulement si la page est ouverte).
- Whitelist `OCC_SYSTEMD_UNITS` : **demandée par `install.sh`** au 1er install (défaut `nginx,mysql`), modifiable dans `.env`.

## Décisions (agent)
- Whitelist lue **par l'agent** (env `OCC_SYSTEMD_UNITS` du conteneur, noms validés `[A-Za-z0-9@._:-]`) et par l'app (FormRequest) : double contrôle, jamais d'argument libre.
- Routes agent : `GET /units`, `POST /units/{unit}/{start|stop|restart}`, `POST /power/{reboot|poweroff}`. Actions en `systemctl --no-block` : réponse immédiate (job en file), l'état final arrive en live ; reboot répond avant l'arrêt effectif.
- App : `HostAgentClient::post()`, `App\Services\Host\Systemd` (formatage FR), Gate `manage-host`, contrôleurs fins + FormRequests, réponses JSON.
- Front : composant Alpine `servicesList` (état, actions `fetch`, modale) ; `pages/services.js` (chunk paresseux) écoute le canal et réémet `services:live` (pusher-js reste hors du bundle principal). Header : composant `powerMenu`.
- `occ:live` : vérifie l'occupation de `private-metrics` et `private-services` indépendamment.

## Lots
- L1 Agent : routes units/power, whitelist, env compose dev + prod, `.env.example`, `install.sh` (question), `config/occ.php`.
- L2 Page Services
  - L2.1 Backend : client `post`, `Systemd`, Gate, routes, FormRequest, contrôleur, page + composant `servicesList`.
  - L2.2 Live : évènement `ServicesUpdated`, canal `services`, `occ:live`, `pages/services.js`.
- L3 Reboot/arrêt : route + FormRequest (`confirmed` accepted), `powerMenu` dans le header ; docs.

## Fichiers touchés
`.docker/host-agent/agent.php`, `.docker/{dev,prod}/compose.yml`, `install.sh`, `.env.example`, `config/occ.php`, `app/Services/Host/{HostAgentClient,Systemd}.php`, `app/Http/Controllers/{Service,Power}Controller.php`, `app/Http/Requests/{UnitAction,Power}Request.php`, `app/Providers/AppServiceProvider.php`, `app/Events/ServicesUpdated.php`, `app/Console/Commands/OccLive.php`, `routes/{web,channels}.php`, `resources/views/pages/services.blade.php`, `resources/views/partials/app/header.blade.php`, `resources/views/components/icon.blade.php`, `resources/js/{core/http,components/servicesList,components/powerMenu,pages/services}.js`, tests, docs.

## Tests
- Agent : `/units` parse `systemctl show` (ordre, not-found, `[not set]`), action whitelistée (argv exact), unité hors liste / action inconnue → 404/403 sans commande, échec commande → 502, power reboot/poweroff.
- App : `Systemd` formatage (niveaux, libellés FR) ; page Services (agent OK / KO / liste vide) ; POST action (validation unité/action, 202, agent KO → 503) ; power (case non cochée → 422, OK → 202) ; garde auth ; canal `services` ; `occ:live` (services occupé seul).
- Infra : `docker compose config -q` dev + prod ; agent dev réel (`GET /units` via socket).
