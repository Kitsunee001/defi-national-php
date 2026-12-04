<?php
// pages/carnet.php : le carnet du surfeur. Année dans l'eau, statistiques, badges, historique, détail d'une session.

function weekIdx(string $ds): int { return (int)floor((dayMs($ds) - dayMs('2024-01-01')) / (7 * 864e5) + 1e-6); } // 2024-01-01 est un lundi
function streakWeeks(array $list): int {
  $weeks = array_flip(array_map(fn($s) => weekIdx($s['date']), $list));
  $w = weekIdx(today()); $n = 0;
  if (!isset($weeks[$w])) $w--;
  while (isset($weeks[$w])) { $n++; $w--; }
  return $n;
}
function topSpot(array $list): string { $c = array_count_values(array_column($list, 'spot')); arsort($c); return (string)array_key_first($c); }
function sommeDur(array $l): int { return array_sum(array_column($l, 'dur')); }

// Calendrier sur 53 semaines. La boîte est en direction rtl : elle s'ouvre déjà défilée sur la semaine en cours (plus besoin de scrollLeft).
function yearGrid(array $list): string {
  $today = today(); $wd = ((int)date('w') + 6) % 7; $start = addDays($today, -$wd - 52 * 7); $byDay = [];
  foreach ($list as $s) $byDay[$s['date']][] = $s;
  $cells = $months = $season = ''; $sFrom = $sTo = -1; $lastM = -1;
  for ($c = 0; $c < 53; $c++) for ($r = 0; $r < 7; $r++) {
    $ds = addDays($start, $c * 7 + $r); $day = $byDay[$ds] ?? []; $m = sommeDur($day); $mo = (int)substr($ds, 5, 2) - 1; $dd = (int)substr($ds, 8, 2);
    if ($dd === 1 && $mo !== $lastM && $c < 50) { $months .= '<span class="m" style="grid-column:' . ($c + 1) . '/span 4">' . MONTHS[$mo] . '</span>'; $lastM = $mo; }
    if (inSeason($ds) && $ds <= $today) { if ($sFrom < 0) $sFrom = $c; $sTo = $c; }
    $lv = $ds > $today ? 'fut' : (!$m ? '' : ($m < 60 ? 'l1' : ($m < 120 ? 'l2' : ($m < 180 ? 'l3' : 'l4'))));
    $tip = $m ? ' title="' . e($dd . ' ' . MONTHS[$mo] . "\n" . fmtDur($m) . ' à ' . implode(', ', array_map(fn($s) => spotName($s['spot']), $day))) . '"' : '';
    $cells .= '<i class="' . $lv . '" style="grid-column:' . ($c + 1) . ';grid-row:' . ($r + 3) . '"' . $tip . '></i>';
  }
  if ($sFrom >= 0) $season = '<span class="sb" style="grid-column:' . ($sFrom + 1) . '/' . ($sTo + 2) . '" title="Saison balnéaire : seule période où la qualité de l’eau est contrôlée"></span>';
  $off = sommeDur(array_filter($list, fn($s) => !inSeason($s['date']))); $tot = sommeDur($list);
  return '<div class="yg-box" role="img" aria-label="Calendrier des sessions sur 12 mois"><div class="yg">' . $months . $season . $cells . '</div></div>'
    . '<div class="legend"><span>Moins</span><span><i style="background:color-mix(in srgb,var(--ink) 9%,transparent)"></i><i style="background:color-mix(in srgb,var(--aqua) 35%,var(--bg))"></i><i style="background:color-mix(in srgb,var(--aqua) 60%,var(--bg))"></i><i style="background:color-mix(in srgb,var(--aqua) 82%,var(--bg))"></i><i style="background:var(--sea)"></i>Plus de 3 h</span><span><i style="background:var(--red);height:6px;width:22px;vertical-align:2px"></i>Saison balnéaire, seule période contrôlée</span></div>'
    . '<p style="margin-top:12px;max-width:70ch">' . ($tot ? '<b>' . pct($off, $tot) . ' % de ton temps dans l’eau</b> se passe hors saison balnéaire, quand personne ne contrôle la qualité de l’eau.' : 'Tes sessions apparaîtront ici, jour par jour.') . '</p>';
}
function impactCard(array $year): string {
  $pf = count(pendingFollow());
  return '<div class="card"><h2>Tes données</h2><dl class="dl" style="margin-top:12px">'
    . '<dt>Exposition documentée</dt><dd>' . hoursTxt(sommeDur($year)) . ', dont ' . hoursTxt(sommeDur(array_filter($year, fn($s) => !inSeason($s['date'])))) . ' hors saison</dd>'
    . '<dt>Pollutions signalées</dt><dd>' . count(array_filter($year, fn($s) => !empty($s['poll']))) . '</dd>'
    . '<dt>Suivis santé</dt><dd>' . count(array_filter($year, fn($s) => !empty($s['health']))) . ' réponses' . ($pf ? ', ' . $pf . ' en attente' : '') . '</dd>'
    . '<dt>Comptages du spot</dt><dd>' . count(array_filter($year, 'hasCrowd')) . '</dd></dl></div>';
}
function sessionList(array $all): string {
  global $ST;
  $list = $ST['showAll'] ? $all : array_slice($all, 0, 12); $now = nowMs();
  $h = '<ul class="rows">';
  foreach ($list as $s) {
    $mo = (int)substr($s['date'], 5, 2) - 1;
    $flags = ($s['poll'] ? '<span class="flag" title="Pollution signalée"></span>' : '') . (!empty($s['health']) && !$s['health']['ok'] ? '<span class="flag s" title="Symptômes"></span>' : '');
    $h .= '<li><a class="srow" href="' . url(['page' => 'carnet', 'detail' => $s['id']]) . '"><span class="d">' . (int)substr($s['date'], 8, 2) . '<small>' . MONTHS[$mo] . '</small></span><span class="t"><b>' . e(spotName($s['spot'])) . '</b><span>'
      . e(nameOf(ACTS, $s['act'])) . ', ' . e($s['start']) . ' à ' . e($s['end']) . (empty($s['health']) && $now - $s['ts'] < 8 * 864e5 ? ', suivi santé en attente' : '') . (!empty($s['demo']) ? ' <span class="demo-tag">démo</span>' : '')
      . '</span></span><span class="r">' . $flags . fmtDur($s['dur']) . '<small>+' . xpOf($s) . ' XP</small></span></a></li>';
  }
  $h .= '</ul>';
  if (count($all) > 12) $h .= '<a class="link" style="display:inline-block;margin-top:12px" href="' . url(['page' => 'carnet', 'all' => $ST['showAll'] ? '0' : '1']) . '">' . ($ST['showAll'] ? 'Afficher moins' : 'Afficher les ' . count($all) . ' sessions') . '</a>';
  return $h;
}
// Détail d'une session : la « modale » est rendue par PHP quand l'URL contient ?detail=ID ; la fermer = suivre un lien.
function sessionDetail(array $s): string {
  global $ST;
  $c = $s['cond'] ?? []; $none = '<span class="muted">non renseigné</span>'; $mine = isMine($s); $real = empty($s['demo']) && $s['uid'] === myUid();
  $rows = [
    ['Activité', e(nameOf(ACTS, $s['act'])) . ($s['rating'] ? ', vagues ' . $s['rating'] . '/5' : '')],
    ['Fréquentation', hasCrowd($s) ? e(implode(', ', array_map(fn($k, $v) => $s['crowd'][$k] . ' ' . strtolower($v), array_keys(CROWD), CROWD))) : $none],
    ['Pollution', $s['poll'] ? e(implode(', ', array_map(fn($k) => nameOf(POLLS, $k), $s['poll']))) : ($s['clean'] ? 'Rien d’anormal' : $none)],
    ['Eau avalée', $s['swallow'] === null ? $none : SWALLOW[$s['swallow']] . ($s['cut'] ? ', plaie ouverte' : '')],
    ['Produits', is_array($s['prod']) ? ($s['prod'] ? e(implode(', ', array_map(fn($k) => nameOf(PRODS, $k), $s['prod']))) : 'Aucun') : $none],
    ['Conditions', 'houle ' . fmt($c['wave'] ?? 0, 1) . ' m, ' . ($c['period'] ?? 0) . ' s ; vent ' . ($c['wind'] ?? 0) . ' km/h ' . compass($c['windDir'] ?? 0) . ' ; eau ' . fmt($c['water'] ?? 0, 1) . ' °C ; pluie 48 h ' . fmt($c['rain48'] ?? 0, 1) . ' mm ; coef. ' . ($c['coef'] ?? 0)],
    ['Suivi santé', !empty($s['health']) ? ($s['health']['ok'] ? 'Aucun symptôme' : e(implode(', ', array_map(fn($k) => nameOf(SYMS, $k), $s['health']['sym'])))) : '<span class="muted">en attente</span>'],
  ];
  if ($s['note']) $rows[] = ['Remarque', e($s['note'])];
  $h = '<h2 id="modalTitle" style="padding-right:48px">' . e(spotName($s['spot'])) . '</h2>'
    . '<p class="muted" style="margin-top:4px">' . e(longDate($s['date'])) . ', ' . e($s['start']) . ' à ' . e($s['end']) . ' (' . fmtDur($s['dur']) . '). ' . ($mine ? '' : e(pseudoOf($s)) . '.') . ' ' . (!empty($s['demo']) ? '<span class="demo-tag">démo</span>' : '') . '</p>'
    . '<dl class="dl" style="margin-top:16px">';
  foreach ($rows as [$k, $v]) $h .= '<dt>' . $k . '</dt><dd>' . $v . '</dd>';
  $h .= '<dt>XP</dt><dd>+' . xpOf($s) . (inSeason($s['date']) ? '' : ' (bonus hors saison)') . '</dd></dl>';
  if ($mine && empty($s['health'])) $h .= '<div style="margin-top:18px">' . followCard($s) . '</div>';
  if ($real) $h .= '<div class="wz-nav"><span class="muted small">Supprimer retire aussi la session des statistiques.</span>' . bouton('delSession', icon('trash') . ($ST['confirm'] === 'del:' . $s['id'] ? 'Confirmer la suppression' : 'Supprimer'), 'btn', ['id' => $s['id']]) . '</div>';
  return $h;
}

$all = sessionsMine(); usort($all, fn($a, $b) => $b['ts'] <=> $a['ts']);
$yearAgo = addDays(today(), -365); $year = array_values(array_filter($all, fn($s) => $s['date'] > $yearAgo));
$xp = array_sum(array_map('xpOf', $all)); $lv = levelOf($xp); $prog = $lv['to'] ? (int)round(($xp - $lv['from']) / ($lv['to'] - $lv['from']) * 100) : 100;
$mins = sommeDur($year); $B = badges(); $nbBadges = count(array_filter($B, fn($b) => $b[2]($all)));
$detail = isset($_GET['detail']) ? findSession((string)$_GET['detail']) : null;
?>
<section class="band sea"><div class="wrap">
  <div class="spot-head">
    <div><h1>Mon carnet</h1><p class="muted" style="margin-top:6px"><?= e($lv['name']) ?>, <?= fmt($xp) ?> XP. <?= $lv['to'] ? fmt($lv['to'] - $xp) . ' XP avant ' . e($lv['next']) . '.' : 'Niveau maximum atteint.' ?></p>
      <div class="xpbar grow" style="margin-top:10px;max-width:420px;background:var(--onl)"><i style="--w:<?= $prog ?>%"></i></div></div>
    <form method="post" action="index.php" class="field pseudo-form" style="width:min(100%,320px)">
      <?= champsCaches('pseudo') ?>
      <label for="pseudo" style="color:var(--on2)">Pseudo de waterman</label>
      <span class="inline-row"><input type="text" id="pseudo" name="pseudo" value="<?= e($ST['pseudo']) ?>" placeholder="Léa B." maxlength="40" autocomplete="nickname"><button class="btn on" type="submit">OK</button></span>
    </form>
  </div>
  <div class="reads">
    <div class="read"><span class="k">Sessions sur 12 mois</span><b><?= count($year) ?></b><span><?= count(array_filter($year, fn($s) => !inSeason($s['date']))) ?> hors saison balnéaire</span></div>
    <div class="read"><span class="k">Temps dans l’eau</span><b><?= hoursTxt($mins) ?></b><span><?= $year ? 'moyenne ' . fmtDur($mins / count($year)) : 'sur 12 mois' ?></span></div>
    <div class="read"><span class="k">Série en cours</span><b><?= streakWeeks($all) ?> sem.</b><span>semaines d’affilée avec une session</span></div>
    <div class="read"><span class="k">Spots</span><b><?= count(array_unique(array_column($year, 'spot'))) ?></b><span><?= $year ? e(spotName(topSpot($year))) . ' en tête' : 'aucun pour l’instant' ?></span></div>
  </div>
</div></section>
<section class="band" style="padding-bottom:0"><div class="wrap">
  <div class="card-head"><h2>Ton année dans l’eau</h2><?= bouton('demo', '<span class="box' . ($ST['demo'] ? ' on' : '') . '"></span> Données de démo', 'check', [], ' aria-pressed="' . ($ST['demo'] ? 'true' : 'false') . '"') ?></div>
  <?= yearGrid($year) ?>
</div></section>
<section class="band"><div class="wrap grid2">
  <div class="card"><div class="card-head"><h2>Sessions</h2><span class="muted small"><?= count($all) ?> au total</span></div>
    <?= $all ? sessionList($all) : '<div class="empty"><p>Ton carnet est vide. Lance ta première session : le chrono, puis une minute de debrief.</p><a class="btn pri" href="' . url(['page' => 'session']) . '" style="margin-top:12px">' . icon('play') . 'Nouvelle session</a></div>' ?></div>
  <div class="col-gap"><?= impactCard($year) ?>
    <div class="card"><div class="card-head"><h2>Badges</h2><span class="muted small"><?= $nbBadges ?> sur <?= count($B) ?></span></div><div class="badges">
      <?php foreach ($B as $id => [$nom, $desc, $test]): ?><div class="badge<?= $test($all) ? '' : ' lock' ?>"><span class="med"><?= icon(BADGE_IC[$id]) ?></span><span><b><?= e($nom) ?></b><small><?= e($desc) ?></small></span></div><?php endforeach; ?>
    </div></div></div>
</div></section>
<?php if ($detail): ?>
<div class="modal">
  <a class="modal-back" href="<?= url(['page' => 'carnet']) ?>" aria-label="Fermer"></a>
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <a class="icon-btn modal-x" href="<?= url(['page' => 'carnet']) ?>" aria-label="Fermer"><?= icon('x') ?></a>
    <?= sessionDetail($detail) ?>
  </div>
</div>
<?php endif;
