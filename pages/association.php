<?php
// pages/association.php : tableau de bord de l'association. Agrégats, graphique d'exposition, tableaux, export.

require_once dirname(__DIR__) . '/inc/assoc.php';
require_once dirname(__DIR__) . '/inc/export.php';

function seasonBand(array $bk): ?array {
  $n = count($bk); $start = $bk[0]['f']; $end = $bk[$n - 1]['t'];
  $pos = function ($d) use ($bk, $n, $start, $end) {
    if ($d <= $start) return 0; if ($d >= $end) return 1;
    foreach ($bk as $i => $b) if ($d >= $b['f'] && $d < $b['t']) return ($i + (dayMs($d) - dayMs($b['f'])) / (dayMs($b['t']) - dayMs($b['f']))) / $n;
    return 0;
  };
  foreach ([(int)substr($end, 0, 4), (int)substr($end, 0, 4) - 1] as $y) { $a = $y . '-06-15'; $b = $y . '-09-16'; if ($b > $start && $a < $end) return ['l' => $pos($a), 'r' => $pos($b)]; }
  return null;
}
function hbars(array $items): string {
  $max = max(0.0001, ...array_column($items, 'v'));
  $h = '<div class="bars">';
  foreach ($items as $i) $h .= '<div class="bar' . (!empty($i['hi']) ? ' hi' : '') . '" title="' . e($i['txt'] . "\n" . $i['label'] . (!empty($i['sub']) ? "\n" . $i['sub'] : '')) . '"><span>' . e($i['label']) . '</span><span class="tr"><i style="width:' . number_format($i['v'] / $max * 100, 1, '.', '') . '%"></i></span><b>' . e($i['txt']) . '</b></div>';
  return $h . '</div>';
}
function colChart(array $bk, array $list): string {
  $v = array_map(function ($b) use ($list) { $ss = array_filter($list, fn($s) => $s['date'] >= $b['f'] && $s['date'] < $b['t']); return ['b' => $b, 'min' => array_sum(array_column($ss, 'dur')), 'n' => count($ss)]; }, $bk);
  $max = max(1, ...array_column($v, 'min')); $top = array_reduce($v, fn($a, $x) => $x['min'] > $a['min'] ? $x : $a, $v[0]); $band = seasonBand($bk);
  $cols = 'grid-template-columns:repeat(' . count($bk) . ',minmax(0,1fr))'; $every = count($bk) > 20 ? 5 : (count($bk) > 12 ? 2 : 1);
  $h = '<div class="chart"><div class="cols" style="' . $cols . '">';
  if ($band) $h .= '<div class="season" style="left:' . number_format($band['l'] * 100, 2, '.', '') . '%;width:' . number_format(($band['r'] - $band['l']) * 100, 2, '.', '') . '%">' . ($band['r'] - $band['l'] > .14 ? '<span>Saison balnéaire</span>' : '') . '</div>';
  foreach ($v as $x) $h .= '<div class="c" title="' . e(fmt($x['min'] / 60, 1) . " h\n" . $x['b']['long'] . "\n" . $x['n'] . ' session' . ($x['n'] > 1 ? 's' : '')) . '">' . ($x === $top ? '<em>' . fmt($x['min'] / 60) . ' h</em>' : '') . '<i style="height:' . number_format($x['min'] / $max * 100, 1, '.', '') . '%"></i></div>';
  $h .= '</div><div class="xl" style="' . $cols . '">';
  foreach ($bk as $i => $b) $h .= '<span>' . ((count($bk) - 1 - $i) % $every === 0 ? e($b['label']) : '') . '</span>';
  $h .= '</div></div><details><summary>Voir les valeurs</summary><div class="scroll"><table><thead><tr><th>Période</th><th class="n">Heures</th><th class="n">Sessions</th></tr></thead><tbody>';
  foreach ($v as $x) $h .= '<tr><td>' . e($x['b']['long']) . '</td><td class="n">' . fmt($x['min'] / 60, 1) . '</td><td class="n">' . $x['n'] . '</td></tr>';
  return $h . '</tbody></table></div></details>';
}
function compte(array $keys, array $list, callable $has, int $base, string $unite): array {
  $items = [];
  foreach ($keys as $k => $v) { $c = count(array_filter($list, fn($s) => $has($s, $k))); if ($c) $items[] = ['label' => $v, 'v' => $c, 'txt' => pct($c, $base) . ' %', 'sub' => $c . ' ' . $unite . ($c > 1 ? 's' : '')]; }
  usort($items, fn($a, $b) => $b['v'] <=> $a['v']);
  return $items;
}
function detailBands(array $list, array $fol): string {
  $n = count($list); $rate = fn($a) => $a ? count(array_filter($a, fn($s) => !$s['health']['ok'])) / count($a) : 0;
  $wet = array_filter($fol, fn($s) => $s['cond']['rain48'] >= 10); $dry = array_filter($fol, fn($s) => $s['cond']['rain48'] < 10); $rw = $rate($wet); $rd = $rate($dry); $ratio = $rd ? $rw / $rd : 0;
  $withProd = array_filter($list, fn($s) => is_array($s['prod']));
  $sym = compte(SYMS, $fol, fn($s, $k) => in_array($k, $s['health']['sym'], true), count($fol), 'session');
  $pol = compte(POLLS, $list, fn($s, $k) => in_array($k, $s['poll'], true), $n, 'signalement');
  $prd = compte(PRODS, $withProd, fn($s, $k) => in_array($k, $s['prod'], true), count($withProd), 'session');
  return '<section class="band" style="padding-top:0"><div class="wrap grid2">'
    . '<div class="card"><div class="card-head"><h2>Symptômes après la session</h2><span class="muted small">part des ' . count($fol) . ' suivis santé</span></div>' . ($sym ? hbars($sym) : '<p class="muted">Aucun symptôme déclaré.</p>') . '</div>'
    . '<div class="card"><div class="card-head"><h2>' . ($ratio >= 1.3 ? 'Après forte pluie, ' . fmt($ratio, 1) . ' fois plus de symptômes' : 'Pluie et symptômes') . '</h2></div>'
    . hbars([['label' => 'Plus de 10 mm de pluie sur 48 h', 'v' => $rw, 'txt' => round($rw * 100) . ' %', 'sub' => count($wet) . ' suivis', 'hi' => true], ['label' => 'Moins de 10 mm', 'v' => $rd, 'txt' => round($rd * 100) . ' %', 'sub' => count($dry) . ' suivis']])
    . '<p class="muted small" style="margin-top:12px">Taux de sessions suivies de symptômes. Les fortes pluies font déborder les réseaux d’eaux usées vers la mer : un argument direct pour des contrôles après chaque épisode pluvieux.</p></div>'
    . '<div class="card"><div class="card-head"><h2>Pollution observée</h2><span class="muted small">part des ' . $n . ' sessions</span></div>' . ($pol ? hbars($pol) : '<p class="muted">Aucun signalement.</p>') . '</div>'
    . '<div class="card"><div class="card-head"><h2>Produits utilisés le jour même</h2><span class="muted small">part des ' . count($withProd) . ' réponses</span></div>' . ($prd ? hbars($prd) : '<p class="muted">Aucune réponse.</p>') . '</div>'
    . '</div></section><section class="band" style="padding-top:0"><div class="wrap col-gap">'
    . '<div class="card" style="background:var(--bg)"><div class="card-head"><h2>Par spot</h2><span class="muted small">trié par nombre de sessions</span></div>' . spotTable($list) . '</div>'
    . exportCard($list) . '</div></section>';
}
function spotTable(array $list): string {
  $rows = [];
  foreach (SPOTS as $sp) {
    $ss = array_filter($list, fn($s) => $s['spot'] === $sp['id']); if (!$ss) continue;
    $f = array_filter($ss, fn($s) => !empty($s['health'])); $cr = array_filter($ss, 'hasCrowd');
    $rows[] = ['sp' => $sp, 'n' => count($ss), 'h' => array_sum(array_column($ss, 'dur')) / 60, 'p' => pct(count(array_filter($ss, fn($s) => !empty($s['poll']))), count($ss)),
      'y' => pct(count(array_filter($f, fn($s) => !$s['health']['ok'])), count($f)), 'b' => $cr ? array_sum(array_map(fn($s) => $s['crowd']['swimmers'], $cr)) / count($cr) : null];
  }
  usort($rows, fn($a, $b) => $b['n'] <=> $a['n']);
  $h = '<div class="scroll"><table><thead><tr><th>Spot</th><th class="n">Sessions</th><th class="n">Heures</th><th class="n">Pollution</th><th class="n">Symptômes</th><th class="n">Baigneurs moy.</th></tr></thead><tbody>';
  foreach ($rows as $r) $h .= '<tr><td><b>' . e($r['sp']['name']) . '</b> <span class="muted">' . e($r['sp']['city']) . '</span></td><td class="n">' . $r['n'] . '</td><td class="n">' . fmt($r['h']) . '</td><td class="n">' . $r['p'] . ' %</td><td class="n">' . $r['y'] . ' %</td><td class="n">' . ($r['b'] === null ? '–' : fmt($r['b'])) . '</td></tr>';
  return $h . '</tbody></table></div>';
}
function exportCard(array $list): string {
  usort($list, fn($a, $b) => $b['ts'] <=> $a['ts']);
  $h = '<div class="card" style="background:var(--bg)"><div class="card-head"><h2>Extraire les données</h2><span class="muted small">' . count($list) . ' lignes, format de la fiche papier, conditions incluses</span></div>'
    . '<div class="chips"><a class="btn pri" href="' . url(['export' => 'csv']) . '">' . icon('download') . 'Télécharger le CSV</a><a class="btn" href="' . url(['export' => 'json']) . '">' . icon('download') . 'JSON</a></div>'
    . '<div class="scroll" style="margin-top:16px"><table><thead><tr><th>Date</th><th>Spot</th><th>Waterman</th><th class="n">Durée</th><th>Pollution</th><th>Suivi santé</th></tr></thead><tbody>';
  foreach (array_slice($list, 0, 6) as $s) $h .= '<tr><td>' . e($s['date']) . '</td><td>' . e(spotName($s['spot'])) . '</td><td>' . e(pseudoOf($s)) . '</td><td class="n">' . fmtDur($s['dur']) . '</td><td>'
    . ($s['poll'] ? e(implode(', ', array_map(fn($k) => nameOf(POLLS, $k), $s['poll']))) : ($s['clean'] ? 'RAS' : '–')) . '</td><td>'
    . (!empty($s['health']) ? ($s['health']['ok'] ? 'RAS' : e(implode(', ', array_map(fn($k) => nameOf(SYMS, $k), $s['health']['sym'])))) : 'en attente') . '</td></tr>';
  // « Copier le CSV » : sans JavaScript, pas d'accès au presse-papiers ; on affiche le texte prêt à sélectionner.
  return $h . '</tbody></table></div><details style="margin-top:12px"><summary>' . icon('copy') . 'Afficher le CSV à copier</summary><textarea readonly class="csv-zone">' . e(toCSV(array_slice($list, 0, 300), false)) . '</textarea>'
    . (count($list) > 300 ? '<p class="muted small">Aperçu des 300 lignes les plus récentes : le téléchargement contient tout.</p>' : '') . '</details>'
    . '<p class="muted small" style="margin-top:10px">Séparateur point-virgule et virgule décimale, prêt pour Excel ou LibreOffice. Les filtres ci-dessus s’appliquent à l’export.</p></div>';
}

[$bk, $list] = assocSlice(); $n = count($list); $per = PERIODS[$ST['assoc']['days']];
$tot = array_sum(array_column($list, 'dur')); $off = array_sum(array_column(array_filter($list, fn($s) => !inSeason($s['date'])), 'dur'));
$who = count(array_unique(array_column($list, 'uid'))); $polled = count(array_filter($list, fn($s) => !empty($s['poll'])));
$fol = array_values(array_filter($list, fn($s) => !empty($s['health']))); $sick = count(array_filter($fol, fn($s) => !$s['health']['ok'])); $realN = count(realAll());
?>
<section class="band"><div class="wrap">
  <p class="muted">Espace association, données agrégées</p>
  <h1 style="max-width:24ch;margin-top:6px"><?= $n ? pct($off, $tot) . ' % du temps dans l’eau échappe à la surveillance sanitaire' : 'Aucune session sur cette période' ?></h1>
  <p class="muted" style="margin-top:10px;max-width:70ch">Part des heures d’exposition passées hors saison balnéaire (15 juin au 15 septembre), sur <?= $n ?> session<?= $n > 1 ? 's' : '' ?> de <?= $who ?> surfeur·euse<?= $who > 1 ? 's' : '' ?>, <?= $per[1] ?>. <?= $ST['demo'] ? '<span class="demo-tag">inclut des données de démo</span>' : '' ?></p>
  <div class="filters" style="margin:20px 0">
    <nav class="seg" aria-label="Période"><?php foreach (PERIODS as $d => [$court]): ?><a href="<?= url(['page' => 'association', 'days' => $d]) ?>"<?= $d === $ST['assoc']['days'] ? ' aria-current="true"' : '' ?>><?= $court ?></a><?php endforeach; ?></nav>
    <form method="get" action="index.php" class="inline-row">
      <input type="hidden" name="page" value="association">
      <label class="sr" for="aSpot">Spot</label>
      <select id="aSpot" class="inp" name="aspot" style="width:auto"><option value="all">Tous les spots</option><?php foreach (SPOTS as $s): ?><option value="<?= $s['id'] ?>"<?= $s['id'] === $ST['assoc']['spot'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
      <button class="btn" type="submit">Filtrer</button>
    </form>
    <?= bouton('demo', '<span class="box' . ($ST['demo'] ? ' on' : '') . '"></span> Données de démo', 'check', [], ' aria-pressed="' . ($ST['demo'] ? 'true' : 'false') . '"') ?>
  </div>
  <div class="kpis">
    <div class="kpi"><span>Sessions documentées</span><b><?= fmt($n) ?></b><small><?= $who ?> contributeur·rice<?= $who > 1 ? 's' : '' ?></small></div>
    <div class="kpi"><span>Heures d’exposition</span><b><?= fmt($tot / 60) ?></b><small><?= $n ? 'moyenne ' . fmtDur($tot / $n) . ' par session' : 'aucune session' ?></small></div>
    <div class="kpi"><span>Pollution signalée</span><b><?= pct($polled, $n) ?> %</b><small><?= $polled ?> session<?= $polled > 1 ? 's' : '' ?> avec un signalement</small></div>
    <div class="kpi"><span>Symptômes déclarés</span><b><?= pct($sick, count($fol)) ?> %</b><small><?= $sick ?> sur <?= count($fol) ?> suivis santé</small></div>
  </div>
  <div class="card" style="margin-top:22px;background:var(--bg)">
    <div class="card-head"><h2>Heures d’exposition, <?= $per[1] ?></h2><span class="muted small">La bande claire marque la saison balnéaire, seule période contrôlée</span></div>
    <?= $n ? colChart($bk, $list) : '<div class="empty"><p>Aucune session pour ces filtres. Les sessions envoyées depuis l’onglet Session apparaissent ici.</p></div>' ?>
  </div>
  <p class="muted small" style="margin-top:10px">Base du serveur : <?= $realN ?> session<?= $realN > 1 ? 's' : '' ?> réelle<?= $realN > 1 ? 's' : '' ?> enregistrée<?= $realN > 1 ? 's' : '' ?> (fichier data/sessions.json).</p>
</div></section>
<?= $n ? detailBands($list, $fol) : '' ?>
