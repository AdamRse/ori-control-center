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
