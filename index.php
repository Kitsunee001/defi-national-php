<?php
// index.php : point d'entrée unique. Les formulaires (POST) modifient l'état puis redirigent (Post/Redirect/Get),
// les liens (GET) choisissent la page : ?page=spots|session|carnet|association.
require __DIR__ . '/inc/data.php';
require __DIR__ . '/inc/store.php';
require __DIR__ . '/inc/actions.php';

const PAGES = ['spots' => 'Spots', 'session' => 'Session', 'carnet' => 'Carnet', 'association' => 'Association'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $retour = agir((string)($_POST['a'] ?? ''));
  $r = (string)($_POST['r'] ?? '');
  header('Location: ' . ($retour ?? (str_starts_with($r, 'index.php') ? $r : url())), true, 303);
  exit;
}

// Réglages passés dans l'URL (liens et filtres GET)
if (isset($_GET['spot']) && isset(SPOTS[$_GET['spot']])) $ST['spot'] = $_GET['spot'];
if (isset($_GET['days']) && in_array((int)$_GET['days'], [30, 90, 365], true)) $ST['assoc']['days'] = (int)$_GET['days'];
if (isset($_GET['aspot'])) $ST['assoc']['spot'] = isset(SPOTS[$_GET['aspot']]) ? $_GET['aspot'] : 'all';
if (isset($_GET['all'])) $ST['showAll'] = $_GET['all'] === '1';
if (isset($_GET['export'])) { require __DIR__ . '/inc/export.php'; exporter((string)$_GET['export']); exit; }

$page = isset(PAGES[$_GET['page'] ?? '']) ? $_GET['page'] : 'spots';
$here = url(array_filter(['page' => $page, 'detail' => $_GET['detail'] ?? null]));
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/vues.php';
entete($page);
require __DIR__ . '/pages/' . $page . '.php';
pied();
