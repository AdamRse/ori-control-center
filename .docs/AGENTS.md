# AGENTS — Ori Control Center (OCC)

Dashboard de supervision/contrôle d'un Raspberry Pi (Raspberry Pi OS 64 bits, ARM64). Laravel, 100 % conteneurisé.

## À lire au démarrage (dans cet ordre, rien d'autre sans besoin)
1. Ce fichier.
2. `.docs/ARCHITECTURE.md` — stack, décisions, carte du code.
3. `.docs/ROADMAP.md` — ton étape (lots, marqueurs d'état ⬜🔄✅⛔, dépendances).
4. `.docs/LOG.md` — notes laissées par les agents précédents.
Ne scanne pas le code en entier : cible les fichiers indiqués dans ARCHITECTURE/LOG.

## Règles absolues
- **Langue** : code, commentaires, noms, commits en anglais. Réponses à l'utilisateur, formulaires, et toute l'interface de l'app en **français uniquement**.
- **Concision** : docs et réponses courtes mais exhaustives. Économie de tokens.
- **Aucune installation sur l'hôte** (dev ni prod) : tout passe par Docker / Sail.
- **Racine propre** : fichiers Docker dans `.docker/`, docs agents dans `.docs/`. Seuls `install.sh`, `README.md` et les fichiers standards Laravel à la racine.
- **Aucune dépendance tierce** (composer/npm/image Docker) sans accord explicite. Liste des dépendances approuvées : ARCHITECTURE.md §Dépendances.
- **1 étape de la roadmap = 1 agent = 1 branche.** Ne déborde pas sur les étapes suivantes.
- **Dev/prod synchronisés** : tout service ajouté → `.docker/dev/compose.yml` + `.docker/prod/compose.yml` + `install.sh`, avec `mem_limit`.
- **Pas d'over-engineering** : peser pour/contre, trancher et justifier. Pas de généricité spéculative. Doute critique → demander.
- **Performance** : cible = Pi avec peu de RAM et déjà chargé. Chaque process, requête, conteneur et dépendance doit se justifier (voir ARCHITECTURE §Budget).

## Front / UI
- **Propositions de design** : route `/designs` (index auto des propositions). Sur demande de l'utilisateur uniquement, créer une proposition `resources/views/designs/<AAAA-MM-JJ>-<slug>/` avec **≥ 6 variantes** (`v1`…`v6`+). Chaque variante est pensée pour écran large, tablette **et** smartphone ; la page de la proposition affiche chaque variante dans 3 cadres (`iframe` 1440 / 820 / 390 px) + lien plein écran. Données fictives, aucun appel backend. **Ne jamais supprimer ni modifier** une proposition existante : on en ajoute.
- **Repères dans les vues** : au-dessus de chaque section/bloc d'une vue ou d'un composant, un commentaire Blade court (`{{-- Header: hostname + logout --}}`), non rendu. But : l'utilisateur retrouve vite ce qu'il veut modifier.
- **Thème** : clair / sombre / système, **système par défaut** ; choix persisté (`localStorage`). Tailwind `dark:` en stratégie classe ; script anti-flash inline minimal dans `<head>` (seule exception au JS inline), suivi des changements `prefers-color-scheme` en mode système.
- **Dynamique & temps réel** : l'UI est pilotée par JS au maximum (mises à jour sans rechargement, actions en `fetch`, retours immédiats). Privilégier le temps réel (Reverb/Echo) plutôt que le polling ; repli propre si WS coupé.
- **JS séparé et modulaire** : aucun `<script>` ni logique dans le HTML (hors anti-flash thème). Blade = structure + attributs (`x-data="cpuTile"`, `data-module="dashboard"`). Code dans `resources/js/` :
  - `app.js` : point d'entrée, bootstrap uniquement ;
  - `core/` : briques partagées (theme, http, echo, format FR) ;
  - `components/` : composants Alpine (`Alpine.data`), 1 fichier = 1 composant ;
  - `pages/` : logique par page, chargée paresseusement via `import()` selon `data-module`.

## Workflow (strict, dans l'ordre)
1. **Lire** les fichiers ci-dessus.
2. **Analyser** l'étape demandée.
3. **Questionner** : formulaire (outil de questions) avec options et recommandation en 1re position « (Recommandé) ». Uniquement les vrais choix.
4. **Brancher** (avant tout fichier/commit) : `git checkout master && git pull && git checkout -b step-XX-<slug>`.
5. **Planifier** : écrire `.docs/plans/STEP-XX.md` — lots/sous-lots numérotés (repris de la roadmap, affinés), fichiers touchés, tests prévus, réponses du formulaire. Ajouter les sous-lots dans ROADMAP.md. Passer l'étape à 🔄.
6. **Coder** lot par lot. Après chaque lot/sous-lot : tests complets (§Tests) **verts**, marqueur ✅ dans ROADMAP.md, puis commit.
7. **Documenter** (dans le dernier lot) :
   - `README.md` : toute nouvelle commande de dev utile ; toute modif liée à la prod (env, install.sh, nginx…).
   - `.docs/ARCHITECTURE.md` : si stack/structure/décision change (garder à jour, pas d'historique).
   - `.docs/LOG.md` : entrée de l'étape (format dans le fichier).
   - `.docs/ROADMAP.md` : étape ✅ (⛔ + raison si bloquée).
8. **Finaliser** : dernier commit, `git push -u origin step-XX-<slug>`. **Seulement si le push réussit** : `git checkout master` puis `git branch -D step-XX-<slug>`. Puis s'arrêter. Ne jamais merger ni pousser sur master (l'utilisateur gère la PR).
9. **Rapport final** (français, bref) : étapes réalisées, point technique, où tester (routes/URL, commandes).

## Git
- Branche : `step-XX-<slug>` (XX = numéro sur 2 chiffres).
- Commits : Conventional Commits, anglais, préfixés par l'étape : `feat(step-03): add cpu temperature widget`. Types : feat, fix, refactor, test, docs, chore, build.
- Un commit = un lot/sous-lot testé. Jamais de commit rouge.

## Tests (avant chaque commit)
Commande unique : `./vendor/bin/sail composer check` (créée à l'étape 1 ; enchaîne Pint `--test`, PHPUnit `--no-progress`, `npm run build`).
- Sortie minimale : succès, ou erreur + détail. Ne pas afficher les logs verbeux (filtrer avec `tail`/`grep` si besoin).
- Toute fonctionnalité a ses tests Feature/Unit. Services externes (VictoriaMetrics, Docker, host-agent) : `Http::fake()` / doubles, jamais d'appel réel en test.
- Infra (Dockerfile, compose, install.sh) : vérifier `docker compose config -q` et un build si modifié.

## Conventions Laravel
- Idiomes Laravel : Form Requests, Policies/Gates, Resources, Eloquent, Http client, config dédiée `config/occ.php` (env préfixées `OCC_`).
- Logique métier dans `app/Services/<Domain>/` ; contrôleurs fins ; Actions uniquement si réutilisées.
- Textes UI en français directement dans Blade ; messages framework via `lang/fr/`.
- Pas de requête N+1, pas de polling serveur inutile, cache pour ce qui est coûteux.
- Format : Pint (preset Laravel).
