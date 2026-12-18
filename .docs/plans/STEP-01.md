# STEP-01 — Bootstrap dev (Laravel + Sail)

Branche : `step-01-bootstrap`.

## Réponses du formulaire
- Périmètre : **STEP-01 strict** (aucune infra prod ; README Production renvoie à STEP-04).
- Accès MySQL hôte en prod : **`network_mode: host`** (décision pour STEP-04 L3, consignée dans ARCHITECTURE).
- PHP : **8.4** (Sail runtime 8.4 ; prod FrankenPHP `php8.4`).

## Lots
- L1 Laravel dernière stable via conteneur `composer` éphémère (uid/gid hôte) ; `.gitignore`, `.editorconfig`.
- L2 Sail + MySQL : `.docker/dev/compose.yml` (build `../../vendor/laravel/sail/runtimes/8.4`, `mem_limit`), `SAIL_FILES` dans `.env`/`.env.example`. Aucun compose à la racine.
- L3 Locale `fr` (APP_LOCALE, APP_FAKER_LOCALE, timezone Europe/Paris via `config/app.php`), `lang/fr/{auth,pagination,passwords,validation}.php` traduits à la main.
- L4 Script `composer check` ; `config/occ.php` vide ; variables `OCC_*` prévues dans `.env.example`.
- L5 README (commandes dev, alias `sail`) + docs (ARCHITECTURE, LOG, ROADMAP).

## Fichiers touchés
Skeleton Laravel, `.docker/dev/compose.yml`, `.env.example`, `config/app.php`, `config/occ.php`, `lang/fr/*`, `composer.json`, `README.md`, `.docs/*`.

## Tests
- `docker compose -f .docker/dev/compose.yml config -q`, `sail up -d`, `curl localhost` → 200.
- `sail composer check` vert ; test Feature : locale `fr` + timezone.
