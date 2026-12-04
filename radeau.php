<?php
// radeau.php : jeu caché « Le radeau du chat », version au tour par tour en PHP pur.
// Chaque clic est un tour : lancer le grappin sur une case, déplacer le radeau, chasser le requin ou attendre.
// Puis la mer avance : les objets dérivent d'une ligne, le requin se rapproche, de nouveaux objets arrivent.
require __DIR__ . '/inc/data.php';
require __DIR__ . '/inc/store.php';

const COLS = 9, ROWS = 6, TOURS = 40, PORTEE = 3, LARGEUR_MAX = 6;
const OBJETS = [
  'bouteille' => ['pts' => 10, 'poids' => 4, 'nom' => 'Bouteille', 'emoji' => '🧴'],
  'sac' => ['pts' => 10, 'poids' => 3, 'nom' => 'Sac plastique', 'emoji' => '🛍️'],
  'canette' => ['pts' => 10, 'poids' => 3, 'nom' => 'Canette', 'emoji' => '🥫'],
  'filet' => ['pts' => 20, 'poids' => 2, 'nom' => 'Filet fantôme', 'emoji' => '🕸️'],
  'planche' => ['pts' => 0, 'poids' => 3, 'nom' => 'Planche', 'emoji' => '🪵'],
  'poisson' => ['pts' => -15, 'poids' => 2, 'nom' => 'Poisson', 'emoji' => '🐟'],
];
define('RECORD_FILE', DATA_DIR . '/radeau-record.json');

function tirer(): string { $t = []; foreach (OBJETS as $k => $o) for ($i = 0; $i < $o['poids']; $i++) $t[] = $k; return $t[mt_rand(0, count($t) - 1)]; }
function nouvellePartie(): array {
  $g = ['tour' => 0, 'x' => 3, 'w' => 3, 'bois' => 0, 'score' => 0, 'dechets' => 0, 'mer' => array_fill(0, ROWS, array_fill(0, COLS, null)),
    'requin' => ['r' => 0, 'c' => 0, 'repos' => 3], 'msg' => 'Le radeau dérive… Clique un déchet à portée pour le repêcher.', 'fin' => null];
  for ($r = 0; $r < 3; $r++) avancerMer($g, false);
  return $g;
}
function centre(array $g): float { return $g['x'] + ($g['w'] - 1) / 2; }
function aPortee(array $g, int $c): bool { return abs($c - centre($g)) <= PORTEE + .01; }

function avancerMer(array &$g, bool $requin = true): void {
  // les objets descendent d'une ligne ; les poissons nagent de côté
  for ($r = ROWS - 1; $r >= 0; $r--) for ($c = 0; $c < COLS; $c++) {
    $o = $g['mer'][$r][$c]; if (!$o) continue;
    $g['mer'][$r][$c] = null;
    if ($r + 1 >= ROWS) continue; // emporté par le courant
    $nc = $o === 'poisson' ? max(0, min(COLS - 1, $c + mt_rand(-1, 1))) : $c;
    if ($g['mer'][$r + 1][$nc]) $nc = $c;
    if (!$g['mer'][$r + 1][$nc]) $g['mer'][$r + 1][$nc] = $o;
  }
  for ($i = 0, $n = mt_rand(1, 2); $i < $n; $i++) { $c = mt_rand(0, COLS - 1); if (!$g['mer'][0][$c]) $g['mer'][0][$c] = tirer(); }
  if (!$requin) return;
  // le requin se repose, puis fonce vers le radeau d'une case par tour
  $q = &$g['requin'];
  if ($q['repos'] > 0) { $q['repos']--; $q['c'] = max(0, min(COLS - 1, $q['c'] + mt_rand(-1, 1))); return; }
  $cible = (int)round(centre($g));
  if ($q['c'] !== $cible) $q['c'] += $q['c'] < $cible ? 1 : -1;
  if ($q['r'] < ROWS - 1) $q['r']++;
  elseif ($q['c'] >= $g['x'] && $q['c'] < $g['x'] + $g['w']) { // il atteint le radeau
    $g['w']--; $g['msg'] = 'Croc ! Le requin a mangé une planche du radeau.';
    if ($g['x'] + $g['w'] > COLS) $g['x'] = COLS - $g['w'];
    $q = ['r' => 0, 'c' => mt_rand(0, COLS - 1), 'repos' => 4];
    if ($g['w'] <= 0) finir($g, 'Le requin a mangé tout le radeau…');
  }
}
function ramener(array &$g, string $o): void {
  $t = OBJETS[$o];
  if ($o === 'poisson') { $g['score'] += $t['pts']; $g['msg'] = 'Laisse les poissons tranquilles ! ' . $t['pts']; return; }
  if ($o === 'planche') {
    if (++$g['bois'] >= 3 && $g['w'] < LARGEUR_MAX) { $g['bois'] = 0; $g['w']++; if ($g['x'] + $g['w'] > COLS) $g['x'] = COLS - $g['w']; $g['msg'] = 'Le radeau s’agrandit !'; return; }
    $g['bois'] = min($g['bois'], 3); $g['msg'] = 'Planche ' . $g['bois'] . '/3'; return;
  }
  $g['score'] += $t['pts']; $g['dechets']++; $g['msg'] = $t['nom'] . ' repêché·e : +' . $t['pts'];
}
function finir(array &$g, string $raison): void {
  $g['fin'] = $raison;
  $rec = is_file(RECORD_FILE) ? (json_decode((string)file_get_contents(RECORD_FILE), true) ?: []) : [];
  if ($g['score'] > ($_SESSION['radeauRecord'] ?? 0)) { $_SESSION['radeauRecord'] = $g['score']; $g['nouveauRecord'] = true; }
  if ($g['score'] > ($rec['score'] ?? 0)) file_put_contents(RECORD_FILE, json_encode(['score' => $g['score'], 'pseudo' => $_SESSION['pseudo'] ?: 'Anonyme', 'date' => today()], JSON_UNESCAPED_UNICODE));
}

// ---------- un tour de jeu ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $a = (string)($_POST['a'] ?? '');
  if ($a === 'jouer' || empty($_SESSION['radeau'])) $_SESSION['radeau'] = nouvellePartie();
  elseif (!$_SESSION['radeau']['fin']) {
    $g = &$_SESSION['radeau']; $joue = true; $g['msg'] = '';
    if ($a === 'gauche') $g['x'] = max(0, $g['x'] - 1);
    elseif ($a === 'droite') $g['x'] = min(COLS - $g['w'], $g['x'] + 1);
    elseif ($a === 'case' && preg_match('/^(\d)-(\d)$/', (string)($_POST['c'] ?? ''), $m)) {
      [$r, $c] = [(int)$m[1], (int)$m[2]];
      if ($g['requin']['r'] === $r && $g['requin']['c'] === $c) { $g['score'] += 5; $g['requin'] = ['r' => 0, 'c' => mt_rand(0, COLS - 1), 'repos' => 3]; $g['msg'] = 'Ouste ! Le requin file au large. +5'; }
      elseif (!aPortee($g, $c)) { $g['msg'] = 'Trop loin pour le grappin : rapproche le radeau.'; $joue = false; }
      elseif ($o = $g['mer'][$r][$c]) { $g['mer'][$r][$c] = null; ramener($g, $o); }
      else $g['msg'] = 'Le grappin revient vide.';
    }
    if ($joue) {
      $g['tour']++;
      avancerMer($g);
      if (!$g['fin'] && $g['tour'] >= TOURS) finir($g, 'Le soleil se couche.');
    }
    unset($g);
  }
  header('Location: radeau.php', true, 303);
  exit;
}

$g = $_SESSION['radeau'] ?? null;
$rec = is_file(RECORD_FILE) ? (json_decode((string)file_get_contents(RECORD_FILE), true) ?: []) : [];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Le radeau du chat · Sous la vague</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400..700&family=Manrope:wght@400..800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="styles.css">
</head>
<body class="radeau-page">
<main class="wrap">
  <div class="radeau radeau-php">
    <div class="radeau-tete">
      <div><p class="eyebrow">Jeu caché</p><h1 id="radeauTitre">Le radeau du chat</h1></div>
      <a class="icon-btn" href="index.php" aria-label="Fermer le jeu"><?= icon('x') ?></a>
    </div>
    <p class="radeau-stats"><span>Points <b><?= $g['score'] ?? 0 ?></b></span><span>Tours <b><?= $g ? TOURS - $g['tour'] : TOURS ?></b></span><span>Planches <b><?= $g['bois'] ?? 0 ?>/3</b></span><span>Record <b><?= (int)($_SESSION['radeauRecord'] ?? 0) ?></b></span><?php if ($rec): ?><span>Record du site <b><?= (int)$rec['score'] ?></b> <?= e($rec['pseudo']) ?></span><?php endif; ?></p>
    <?php if (!$g): ?>
      <div class="mer-intro"><p>Le radeau dérive au milieu des déchets. Repêche-les au grappin avant le coucher du soleil, sans pêcher les poissons, et méfie-toi du requin qui grignote les planches.</p>
        <form method="post"><button class="btn pri big" name="a" value="jouer">Jouer</button></form></div>
    <?php else: ?>
      <p class="mer-msg" role="status"><?= e($g['msg']) ?: '&nbsp;' ?></p>
      <form method="post" class="mer<?= $g['fin'] ? ' finie' : '' ?>" style="--cols:<?= COLS ?>">
        <input type="hidden" name="a" value="case">
        <?php for ($r = 0; $r < ROWS; $r++) for ($c = 0; $c < COLS; $c++):
          $req = $g['requin']['r'] === $r && $g['requin']['c'] === $c; $o = $g['mer'][$r][$c]; $loin = !aPortee($g, $c) && !$req;
          $titre = $req ? 'Requin : clique pour le chasser' : ($o ? OBJETS[$o]['nom'] . ($loin ? ' (trop loin)' : '') : 'Eau'); ?>
          <button class="case<?= $loin ? ' loin' : '' ?><?= $req ? ' requin' : '' ?>" name="c" value="<?= $r ?>-<?= $c ?>" title="<?= e($titre) ?>"<?= $g['fin'] ? ' disabled' : '' ?>><?= $req ? '🦈' : ($o ? OBJETS[$o]['emoji'] : '') ?></button>
        <?php endfor; ?>
        <?php for ($c = 0; $c < COLS; $c++): $sur = $c >= $g['x'] && $c < $g['x'] + $g['w']; ?>
          <span class="bord<?= $sur ? ' planche' : '' ?>"><?= $sur && $c === (int)floor(centre($g)) ? '🐱' : '' ?></span>
        <?php endfor; ?>
      </form>
      <?php if ($g['fin']): ?>
        <div class="mer-fin"><h2><?= !empty($g['nouveauRecord']) ? 'Nouveau record !' : 'Fin de la dérive' ?></h2>
          <p><?= e($g['fin']) ?> <?= $g['dechets'] ?> déchet<?= $g['dechets'] > 1 ? 's' : '' ?> repêché<?= $g['dechets'] > 1 ? 's' : '' ?> · <?= $g['score'] ?> points.</p>
          <form method="post"><button class="btn pri big" name="a" value="jouer">Rejouer</button></form></div>
      <?php else: ?>
        <form method="post" class="radeau-pied">
          <span class="chips"><button class="btn" name="a" value="gauche"><?= icon('left') ?>Radeau</button><button class="btn" name="a" value="attendre">Attendre</button><button class="btn" name="a" value="droite">Radeau<?= icon('right') ?></button></span>
          <button class="btn" name="a" value="jouer">Recommencer</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
    <p class="muted small" style="margin-top:12px">Chaque clic est un tour : clique un déchet à portée (cases claires) pour le repêcher, déplace le radeau ou clique le requin pour le chasser (+5). Tous les tours, la mer avance d’une ligne. 3 planches = le radeau s’agrandit. Ne pêche pas les poissons (−15) ! 🧴 🛍️ 🥫 +10 · 🕸️ +20 · 🪵 planche · 🐟 −15</p>
  </div>
</main>
</body>
</html>
