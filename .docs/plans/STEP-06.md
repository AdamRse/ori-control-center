# STEP-06 — Tableau de bord & historique

Branche : `step-06-dashboard`.

## Réponses du formulaire
- Graphes : **grille par domaine** (CPU + temp, mémoire + swap, réseau rx/tx, disque I/O), sélecteur de période commun, chargement paresseux (à l'apparition).
- Disques : **tuile « / »** dans la rangée + autres montages en barres dans une carte « Stockage ».
- Seuils ok/warn/crit : **`config/occ.php` + env `OCC_THRESHOLD_*`** (défauts raisonnables).
- Design : **proposition d'abord** (`2026-12-19-dashboard`, ≥ 6 variantes) → **V6 « Sparklines » retenue** : tuiles avec mini-courbe 1 h, **un seul graphe à onglets** par domaine (remplace la grille), carte Système + Stockage.
- `/designs` rendu **public** (demande utilisateur pendant l'étape).

## Lots
- L1 Proposition `resources/views/designs/2026-12-19-dashboard/` (≥ 6 variantes, shell Néon réel, données fictives, graphes SVG statiques) → choix utilisateur.
- L2 Tuiles : `config('occ.thresholds')` (warn/crit par métrique), `Metric::level()`, `DashboardController` (rendu serveur via `snapshot()`, cache court), formatage FR côté serveur pour le 1er rendu, carte Stockage, état « Métriques indisponibles » si VM KO.
- L3 Endpoints `GET /metrics/sparklines` (1 requête VM, cache 60 s) et `GET /metrics/{metric}?period=` (`MetricRangeRequest`, `Rule::enum(Period)`, binding enum `Metric`, cache = step de la période, 503 JSON si VM KO).
- L4 Graphes : dépendance `uplot` (approuvée), `core/format.js` (nombres/octets/dates FR), `pages/dashboard.js` (sélecteur de période persisté, `IntersectionObserver`, uPlot chargé via `import()`, couleurs selon thème, redimensionnement).
- L5 Docs (README si besoin, ARCHITECTURE, LOG, ROADMAP).

## Fichiers touchés
`resources/views/designs/2026-12-19-dashboard/*`, `config/occ.php`, `.env.example`, `app/Services/Metrics/*`, `app/Http/Controllers/{Dashboard,Metric}Controller.php`, `app/Http/Requests/MetricRangeRequest.php`, `routes/web.php`, `resources/views/pages/dashboard.blade.php` (+ partials), `resources/js/{core/format.js,pages/dashboard.js}`, `package.json`, `tests/{Feature,Unit}/…`, `.docs/*`.

## Tests
- Proposition : rendu de toutes les variantes (`DesignProposalsTest`).
- Unit : niveaux selon seuils (bornes, null, métriques sans seuil).
- Feature dashboard : tuiles avec valeurs/niveaux (`Http::fake`), VM KO → page OK + message, auth requise.
- Feature endpoint : JSON attendu, période invalide → 422, métrique inconnue → 404, VM KO → 503, cache (1 seul appel HTTP pour 2 requêtes), auth requise.
