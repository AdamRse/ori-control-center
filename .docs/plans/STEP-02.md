# STEP-02 — Shell UI

Branche : `step-02-shell-ui`.

## Réponses du formulaire
- Police : **pile système** (`system-ui`), plus de Bunny Fonts.
- Icônes : **SVG inline** via composant `<x-icon name="…">` (tracés Lucide, licence ISC), aucun paquet.
- Accent / style : **propositions `/designs` d'abord**. 1re proposition `2026-12-19-shell` → demande : V1 + jauges circulaires, translucide, fond dégradé, thème clair non blanc → `2026-12-19-shell-glass` → **V5 « Néon » retenue**.
- Sidebar large écran : **fixe, repliable en icônes** (état `localStorage`) ; mobile/tablette : tiroir off-canvas.

## Lots (ordre réajusté : `/designs` avant le layout)
- L1 Vite : retirer `concurrently`, `@laravel/multiplex`, Bunny Fonts, script composer `dev` ; ajouter `alpinejs` ; `vite.config.js` lit `VITE_PORT` (HMR via Sail) ; `resources/js/{core,components,pages}` + chargement `import()` par `data-module`.
- L2 Thème clair/sombre/système : `core/theme.js`, composant `themeSwitcher`, script anti-flash inline (partial `theme-init`), `@custom-variant dark` classe.
- L3 Route `/designs` : index auto (scan `resources/views/designs/*/`), page proposition = variantes en 3 iframes (1440/820/390) + plein écran. Puis proposition `2026-12-19-shell` (≥ 6 variantes) → **choix utilisateur**.
- L4 Layout Blade `x-layouts.app` (design retenu) : sidebar (Tableau de bord, Docker, Services, Alertes, Réglages) repliable, header (hostname, déconnexion si route `logout`, thème), tiroir mobile.
- L5 Composants Blade : `card`, `stat`, `badge`, `button`, `modal-confirm` (Alpine), `icon`.
- L6 Pages : `/` tableau de bord (placeholders) + `/docker`, `/services`, `/alertes`, `/reglages` vides ; docs (README, ARCHITECTURE, LOG, ROADMAP).

## Fichiers touchés
`package.json`, `vite.config.js`, `composer.json`, `resources/{css,js,views}/**`, `routes/web.php`, `app/Http/Controllers/DesignController.php`, `app/Services/Designs/`, `config/occ.php` (`hostname`), `.env.example`, `tests/Feature/*`, `.docs/*`, `README.md`.

## Tests
- Feature : pages de navigation 200 + lien actif ; layout (hostname, sélecteur thème, anti-flash) ; `/designs` index + proposition + variante + 404 ; composants (rendu `stat` niveaux, `badge`, `button`).
- `sail composer check` vert à chaque lot.
