# STEP-03 — Authentification mono-utilisateur

Branche : `step-03-auth`.

## Réponses du formulaire
- Identifiant : **e-mail** (schéma `users` inchangé, e-mail réutilisable pour les alertes STEP-11).
- Design login : **style Néon direct** (carte verre centrée, fond dégradé + halos, sélecteur de thème).
- Soumission : **POST classique + Alpine léger** (état « Connexion… », afficher/masquer le mot de passe) ; fonctionne sans JS.

## Lots
- L1 Commande `occ:user` (`app/Console/Commands/OccUser.php`, Laravel Prompts) :
  - aucun compte → crée (nom, e-mail, mot de passe + confirmation) ; compte existant → modifie e-mail/nom/mot de passe (idempotent, toujours 1 seul user) ;
  - option `--email=` ; validation `Validator` (e-mail, `Password::defaults()` min 8, messages FR) ;
  - après changement : `remember_token` régénéré + sessions de l'utilisateur supprimées (driver `database`) → déconnexion partout.
- L2 Login/logout :
  - `Auth\LoginController` (`create`, `store`, `destroy`) ; `Auth\LoginRequest` (`authenticate()`, rate limit 5 essais / clé e-mail|IP, message `auth.throttle`) ;
  - session régénérée au login, invalidée + token CSRF régénéré au logout ; « Se souvenir de moi » ; redirection `intended` ;
  - vue `pages/auth/login` dans nouveau layout `layouts/guest` ; fond extrait dans `partials/app/background` (partagé avec `layouts/app`) ;
  - composant Alpine `loginForm` ; icônes `eye`, `eye-off`, `log-in`.
- L3 Middleware `auth` sur toutes les routes (pages + `/designs`) sauf `login` (`guest`) et `/up` ; tests existants passés en `actingAs` ; docs (README, ARCHITECTURE, LOG, ROADMAP).

## Fichiers touchés
`app/Console/Commands/OccUser.php`, `app/Http/Controllers/Auth/LoginController.php`, `app/Http/Requests/Auth/LoginRequest.php`, `routes/web.php`, `resources/views/{components/layouts,partials/app,pages/auth}/*`, `resources/views/components/icon.blade.php`, `resources/js/components/loginForm.js`, `tests/Feature/**`, `.docs/*`, `README.md`.

## Tests
- `OccUserTest` : création, refus 2e compte (mise à jour à la place), validation (e-mail invalide, mot de passe court/non confirmé), reset mot de passe → sessions/remember token invalidés.
- `LoginTest` : affichage FR, login OK (redirect intended), mauvais mot de passe, rate limit (6e essai), remember me (cookie), logout, utilisateur connecté redirigé depuis `/login`.
- `AuthGuardTest` : chaque route → redirect `/login` sans session ; `/up` public.
