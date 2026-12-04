<?php
// router.php : pour le serveur intégré de PHP (php -S localhost:8000 router.php).
// Bloque l'accès direct au dossier data/ (Apache, lui, utilise data/.htaccess) et sert le reste normalement.
$chemin = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
if (preg_match('#^/data(/|$)|^/inc/|^/pages/#', $chemin)) { http_response_code(403); exit('Accès interdit'); }
return false;
