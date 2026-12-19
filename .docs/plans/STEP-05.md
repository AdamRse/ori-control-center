# STEP-05 — Collecte des métriques (VictoriaMetrics + node_exporter)

Branche : `step-05-metrics`.

## Réponses du formulaire
- Hôte : **dev = ce PC (x86), prod = le Pi (arm64)**. En dev, node_exporter mesure le PC de dev ; mêmes services, même `scrape.yml`, PromQL compatibles Pi et x86.
- Rétention par défaut : **1 an** (`OCC_VM_RETENTION=1y`).

## Gestion dev (x86) / prod (Pi)
- node_exporter mesure la machine où il tourne ; `network_mode: host` + `pid: host` + rootfs RO dans les deux environnements (sinon le réseau mesuré serait celui du conteneur).
- Prod : tout en réseau hôte, écoute `127.0.0.1` (VM `OCC_VM_PORT` 8428, exporter `OCC_NODE_EXPORTER_PORT` 9100, configurables si déjà pris sur le Pi).
- Dev : VM dans le réseau `sail` ; l'exporter (réseau hôte) écoute sur la passerelle du réseau `sail`, fixée à `10.89.42.1` (subnet `10.89.42.0/24`) → joignable par VM, invisible du LAN. VM exposée sur `localhost:${FORWARD_VM_PORT}` (VMUI).
- Cible du scrape injectée par env (`%{OCC_NODE_EXPORTER_TARGET}` dans `scrape.yml`), `instance` réécrit en `host` (séries stables).
- Temp CPU : `thermal_zone` `cpu-thermal` (Pi) / `x86_pkg_temp` (Intel), repli `hwmon` `coretemp|k10temp|zenpower|cpu_thermal` (AMD…). Filtres fs/interfaces/disques couvrant Pi (`mmcblk0pN`) et PC (`veth`, `br-`, `nvme…p`, fuse/sshfs).

## Lots
- L1 Services `victoriametrics` (v1.158.0) + `node-exporter` (v1.13.1) dans dev + prod (`mem_limit` 128m / 32m, `read_only`, `cap_drop: ALL`) ; `.docker/victoriametrics/scrape.yml` (15 s, `metric_relabel_configs` keep des seules séries utiles) ; `.env.example`, `install.sh`.
- L2 `app/Services/Metrics/VictoriaMetricsClient` (`query`, `queryRange`, POST form, timeout 3 s, `MetricsUnavailableException` pour toute erreur, NaN/Inf → null) ; `config/occ.php` `metrics.*`.
- L3 Catalogue : enum `Metric` (clé, libellé FR, unité, PromQL avec fenêtre `$w`, label de regroupement), enum `Period` (1h/6h/24h/7j/30j/1an → step 15s/1m/5m/30m/2h/1d) ; `MetricsService::snapshot()` (1 requête MetricsQL `union(label_set(...))`) et `range(Metric, Period)` (fenêtre = max(step, 1m), jauges en `avg_over_time`).
- L4 Tests unitaires (`Http::fake`) ; validation manuelle des PromQL contre la VM de dev ; docs.

## Fichiers touchés
`.docker/{dev,prod}/compose.yml`, `.docker/victoriametrics/scrape.yml`, `.env.example`, `install.sh`, `config/occ.php`, `app/Services/Metrics/*`, `tests/Unit/Metrics/*`, `README.md`, `.docs/*`.

## Tests
- Client : parsing vecteur/matrice, NaN → null, erreur HTTP / connexion / `status: error` → exception, paramètres envoyés.
- Service : snapshot (union unique, scalaires + regroupés par `mountpoint`, métriques absentes → null), range (step/fenêtre par période, start/end).
- Enums : steps des périodes, chaque métrique a libellé/unité/requête.
- Infra : `docker compose config -q` (dev + prod), `sail up`, cible `up` = 1 dans VM, requêtes du catalogue non vides sur la VM de dev.
