<?php
// layout.php : en-tête, menus, message flash et pied de page communs à toutes les pages.

// Petit formulaire d'un seul bouton : remplace les boutons data-a="…" de la version JS.
function bouton(string $a, string $label, string $cls = 'btn', array $champs = [], string $extra = ''): string {
  global $here;
  $h = '<form method="post" action="index.php" class="inline"><input type="hidden" name="a" value="' . e($a) . '"><input type="hidden" name="r" value="' . e($here) . '">';
  foreach ($champs as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
  return $h . '<button type="submit" class="' . e($cls) . '"' . $extra . '>' . $label . '</button></form>';
}
function champsCaches(string $a): string { global $here; return '<input type="hidden" name="a" value="' . e($a) . '"><input type="hidden" name="r" value="' . e($here) . '">'; }

function entete(string $page): void {
  global $ST;
  $live = $ST['live'];
  $nav = fn($cls) => implode('', array_map(fn($k) => '<a href="' . url(['page' => $k]) . '"' . ($k === $page ? ' aria-current="page"' : '') . '>' . PAGES[$k] . '</a>', array_keys(PAGES)));
  ?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#f7f7ef">
<?php if ($live && $page === 'session'): ?><meta http-equiv="refresh" content="30"><?php endif; ?>
<title><?= e(PAGES[$page]) ?> · Sous la vague : le carnet de surf</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400..700&family=Manrope:wght@400..800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="top">
  <div class="wrap top-in">
    <a class="logo" href="<?= url() ?>" aria-label="Sous la vague, accueil">
      <span class="brand-icon" aria-hidden="true"><i></i><i></i><i></i></span>
      <span>sous la vague<span class="brand-period">.</span></span>
    </a>
    <nav class="nav" aria-label="Sections"><?= $nav('') ?></nav>
    <?php if ($live && $page !== 'session'): ?>
      <a class="live-pill" href="<?= url(['page' => 'session']) ?>"><i></i><span>En session depuis <?= e(date('H:i', $live['t0'])) ?></span></a>
    <?php endif; ?>
  </div>
</header>
<main id="view" tabindex="-1">
<?php
}

function pied(): void {
  global $ST;
  $flash = $ST['flash']; $ST['flash'] = null;
  $tabs = [
    'spots' => ['M2 8c2-2 4-2 6 0s4 2 6 0 4-2 6 0M2 13c2-2 4-2 6 0s4 2 6 0 4-2 6 0M2 18c2-2 4-2 6 0s4 2 6 0 4-2 6 0', 'Spots'],
    'session' => ['M12 5a8 8 0 1 0 0 16 8 8 0 0 0 0-16zM12 9v4l2.5 2M9 2h6M12 2v3', 'Session'],
    'carnet' => ['M5 4h10a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3zM5 17a3 3 0 0 1 3-3h10', 'Carnet'],
    'association' => ['M3 20h18M6 16v-4M11 16V6M16 16v-7M20 16v-2', 'Asso'],
  ];
  global $page;
  ?>
</main>
<footer class="foot">
  <div class="wrap">
    <p><strong>Sous la vague</strong> est un prototype réalisé pour le défi « Suivre l'activité des surfeurs et l'exposition à leur milieu » de la Nuit de l'Info 2020, sujet porté par Surfrider Foundation Europe. Projet indépendant, non affilié à l'association.</p>
    <p>Site écrit uniquement en PHP, HTML et CSS, sans JavaScript. Prévisions : Open-Meteo quand le serveur peut y accéder, simulation sinon. Saison balnéaire indiquée selon un calendrier type, du 15 juin au 15 septembre.</p>
  </div>
</footer>
<nav class="tabs" aria-label="Sections">
<?php foreach ($tabs as $k => [$d, $l]): ?>
  <a href="<?= url(['page' => $k]) ?>"<?= $k === $page ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $d ?>"/></svg><span><?= $l ?></span></a>
<?php endforeach; ?>
</nav>
<?php if ($flash): ?><div class="toast flash" role="status"><?= e($flash) ?></div><?php endif; ?>
<a class="chat-sticker" href="radeau.php" aria-label="Un chat dort ici… Clique pour le réveiller (jeu caché)">
  <svg viewBox="0 0 120 120" aria-hidden="true">
    <g class="chat-queue"><path d="M86 92c22-2 26-22 16-34" fill="none" stroke="#fff" stroke-width="17" stroke-linecap="round"/><path d="M86 92c22-2 26-22 16-34" fill="none" stroke="#e8893a" stroke-width="9" stroke-linecap="round"/></g>
    <g class="chat-corps">
      <path d="M26 46 30 14 50 34M94 46 90 14 70 34" fill="#e8893a" stroke="#fff" stroke-width="7" stroke-linejoin="round" class="chat-oreilles"/>
      <ellipse cx="60" cy="88" rx="32" ry="24" fill="#e8893a" stroke="#fff" stroke-width="7"/>
      <circle cx="60" cy="52" r="32" fill="#e8893a" stroke="#fff" stroke-width="7"/>
      <path d="M36 32l6 8M84 32l-6 8M60 22v9" stroke="#c4661e" stroke-width="4" stroke-linecap="round"/>
      <path d="M33 28 36 18 44 26M87 28 84 18 76 26" fill="#f7b3a6"/>
      <g class="chat-yeux"><ellipse cx="47" cy="52" rx="5" ry="6.5" fill="#142a24"/><ellipse cx="73" cy="52" rx="5" ry="6.5" fill="#142a24"/><circle cx="49" cy="50" r="1.8" fill="#fff"/><circle cx="75" cy="50" r="1.8" fill="#fff"/></g>
      <path d="M56 62h8l-4 4z" fill="#f28c9b"/>
      <path d="M60 66c-2 5-8 6-11 2M60 66c2 5 8 6 11 2" fill="none" stroke="#142a24" stroke-width="2.4" stroke-linecap="round"/>
      <path d="M30 60h-14M30 66l-13 4M90 60h14M90 66l13 4" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>
      <ellipse cx="46" cy="106" rx="9" ry="6" fill="#f6c08a" stroke="#fff" stroke-width="4"/><ellipse cx="74" cy="106" rx="9" ry="6" fill="#f6c08a" stroke="#fff" stroke-width="4"/>
    </g>
  </svg>
  <span class="chat-bulle" aria-hidden="true">miaou ?</span>
</a>
</body>
</html>
<?php
}
