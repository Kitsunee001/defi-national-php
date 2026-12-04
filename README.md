# Sous la vague : version PHP

🌐 **En ligne :** <https://defi-national-php.onrender.com>

Défi « Re-bienvenue au PHP » (Nuit de l'Info). Sujet national : suivre l'activité des surfeurs et leur exposition à la pollution (Surfrider Foundation Europe).

Le site est écrit **from scratch en PHP, HTML et CSS uniquement**. Il ne contient ni JavaScript (aucun fichier `.js`, aucune balise `<script>`), ni framework, ni bibliothèque.

## Lancer le site

PHP 8.1 ou plus suffit. Aucune extension n'est requise en dehors de celles livrées par défaut (pas besoin de mbstring, de SQLite ni d'OpenSSL).

```
php -S localhost:8000 router.php
```

Ouvrir ensuite http://localhost:8000. Avec Apache (XAMPP, WAMP…), il suffit de copier le dossier dans `htdocs` : les fichiers `.htaccess` protègent `data/`, `inc/` et `pages/`.

Le dossier `data/` doit être accessible en écriture. Il contient la base des sessions (`sessions.json`), le record du jeu caché et des caches.

## Hébergement (Render)

Render ne propose pas PHP directement : le site tourne dans un conteneur Docker (`php:8.3-apache`), décrit par le `Dockerfile`. Le fichier `render.yaml` déclare un service web Docker gratuit.

- Apache écoute sur le port fourni par Render (`PORT`, 10000 par défaut).
- `AllowOverride All` est activé pour que les `.htaccess` protègent `data/`, `inc/` et `pages/`.
- `data/` appartient à l'utilisateur d'Apache (`www-data`) pour pouvoir y écrire.

Pour tester l'image en local :

```
docker build -t sous-la-vague .
docker run -p 8000:10000 sous-la-vague
```

> ⚠️ Sur l'offre gratuite de Render, le disque est éphémère : les sessions enregistrées et le record du radeau sont remis à zéro à chaque redémarrage ou redéploiement. Le service se met aussi en veille après ~15 minutes sans visite (premier chargement ensuite : 30 à 60 s).

## Organisation

| Fichier | Rôle |
|---|---|
| `index.php` | Point d'entrée unique : `?page=spots`, `session`, `carnet` ou `association`. Il traite les formulaires (POST) puis redirige (Post/Redirect/Get) |
| `inc/data.php` | Listes de référence, simulation des marées, de la houle et du vent, prévisions Open-Meteo, XP, badges, données de démo |
| `inc/store.php` | Session PHP de l'utilisateur, base JSON verrouillée (`flock`), validation des données, utilitaires d'affichage |
| `inc/actions.php` | Toutes les actions : chrono, questionnaire en 5 étapes, envoi, suivi santé, suppression, pseudo… |
| `inc/layout.php`, `inc/vues.php` | En-tête, menus, pied de page, message flash, morceaux d'affichage partagés |
| `inc/assoc.php`, `inc/export.php` | Filtres de l'espace association, export CSV et JSON |
| `pages/*.php` | Les 4 pages |
| `radeau.php` | Le jeu caché, au tour par tour |
| `router.php` | Protection des dossiers internes avec le serveur intégré de PHP |

## Ce qui remplace le JavaScript

| Avant (JS) | Maintenant (PHP / HTML / CSS) |
|---|---|
| Routage par `#ancre` et `innerHTML` | `index.php?page=…`, pages générées par PHP, textes échappés avec `htmlspecialchars` |
| `localStorage` et base partagée | Session PHP + cookie d'identité ; sessions enregistrées dans `data/sessions.json` |
| Boutons `data-a` gérés en JS | Formulaires POST, puis redirection |
| Boutons à bascule (activité, pollution, symptômes…) | Cases à cocher et boutons radio stylés en CSS avec `:has(:checked)` |
| Note en étoiles | Boutons radio, avec le sélecteur `~` en CSS |
| Questionnaire en 5 étapes | Un formulaire par étape ; le brouillon est gardé dans la session PHP |
| Confirmation en deux clics | État `confirm` gardé dans la session |
| Fenêtre modale du détail d'une session | Rendue par PHP quand l'URL contient `?detail=ID` ; on la ferme avec un simple lien |
| `toast()` | Message flash de session, qui disparaît grâce à une animation CSS |
| Infobulles JS | Attribut `title` (infobulle native) |
| Graphique de la journée en SVG construit en JS | Même SVG, généré par PHP, avec des zones de survol heure par heure (`<title>`) |
| Chrono `setInterval` | PHP calcule le temps écoulé ; les secondes défilent grâce à un compteur CSS animé (`@property`) ; la page se recharge toutes les 30 s |
| Barre d'XP animée | `@keyframes` CSS |
| Calendrier défilé avec `scrollLeft` | `direction: rtl` en CSS |
| `fetch` vers Open-Meteo | `file_get_contents` côté serveur, mis en cache 30 min ; simulation si le serveur n'a pas accès à internet ou n'a pas OpenSSL |
| Téléchargement via `Blob` | `index.php?export=csv` ou `json` avec l'en-tête `Content-Disposition` |
| « Copier le CSV » | Zone de texte prête à sélectionner (pas d'accès au presse-papiers sans JS) |

## Le jeu caché : « Le radeau du chat »

On l'ouvre en cliquant sur le chat en bas à gauche. Le jeu d'origine tournait en temps réel dans un canvas : il est devenu un jeu **au tour par tour** dont l'état est gardé dans la session PHP.

À chaque tour, on peut :

- lancer le grappin sur une case à portée pour repêcher un déchet (🧴 🛍️ 🥫 +10, 🕸️ +20) ;
- déplacer le radeau ;
- chasser le requin (+5) ;
- ou attendre.

Ensuite, la mer avance d'une ligne et le requin se rapproche. S'il atteint le radeau, il mange une planche. Trois planches 🪵 agrandissent le radeau, et pêcher un poisson 🐟 coûte −15. La partie dure 40 tours. Le site garde votre record et le record du site.

## Données de démo

Un an de sessions fictives (36 surfeurs) est généré de façon déterministe, avec le même générateur que la version JS. On peut l'afficher ou le masquer avec « Données de démo » dans le Carnet ou l'espace Association. Ces données ne sont jamais écrites dans la base.
