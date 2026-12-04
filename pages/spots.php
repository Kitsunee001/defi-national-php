<?php
// pages/spots.php : conditions au spot, graphique de la journée (SVG généré en PHP), qualité de l'eau, suivi santé.

$sp = spot($ST['spot']); $day = forecast($sp['id'], null, true); $nm = nowMin(); $h = $day['hours'][min(23, intdiv($nm, 60))];
$rel = windRel($sp, $h['windDir']); $sc = surfScore($sp, $h); $tideNow = interp($day['curve'], $nm); $rising = interp($day['curve'], $nm + 20) > $tideNow;
$next = null; foreach ($day['ext'] as $x) if ($x['m'] > $nm) { $next = $x; break; }
$q = spotQuality($sp['id']); $pend = pendingFollow()[0] ?? null;
$demarrer = $ST['live'] ? '<a class="btn pri big" href="' . url(['page' => 'session']) . '">' . icon('timer') . 'Session en cours</a>' : bouton('startLive', icon('play') . 'Démarrer ma session', 'btn pri big', ['spot' => $sp['id']]);

// Le graphique de la journée : masse de marée, colonnes de houle, flèches de vent, axe horaire commun.
function graphiqueJour(array $sp, array $day, int $nm): string {
  global $ST;
  $W = 1000; $H = 310; $t0 = 300; $t1 = 1380; $L = 6; $R = 6;
  $x = fn($m) => $L + ($m - $t0) / ($t1 - $t0) * ($W - $L - $R);
  $tT = 30; $tB = (int)round($H * .36); $wT = $tB + 34; $wB = $H - 72; $arY = $H - 36;
  $tv = array_values(array_filter($day['curve'], fn($p) => $p[0] >= $t0 && $p[0] <= $t1));
  $tMax = max(4.6, ...array_column($tv, 1)); $ty = fn($v) => $tB - $v / $tMax * ($tB - $tT);
  $line = implode(' ', array_map(fn($p, $i) => ($i ? 'L' : 'M') . round($x($p[0]), 1) . ' ' . round($ty($p[1]), 1), $tv, array_keys($tv)));
  $hrs = array_values(array_filter($day['hours'], fn($hd) => $hd['h'] >= 5 && $hd['h'] < 23));
  $wMax = max(2.5, ...array_column($hrs, 'wave')); $wy = fn($v) => $wB - $v / $wMax * ($wB - $wT);
  $colW = $x(360) - $x(300); $bw = max(3, min(24, $colW * .6));
  $peak = array_reduce($hrs, fn($a, $b) => $b['wave'] > $a['wave'] ? $b : $a, $hrs[0]);
  $relC = ['off' => '#e3fb9c', 'side' => 'rgba(255,255,255,.85)', 'on' => '#ffb3a6'];
  $s = '<rect x="' . $x($t0) . '" y="0" width="' . max(0, $x(max($t0, $day['rise'])) - $x($t0)) . '" height="' . ($H - 22) . '" fill="rgba(0,12,22,.25)"/>';
  $s .= '<rect x="' . $x(min($t1, $day['set'])) . '" y="0" width="' . max(0, $x($t1) - $x(min($t1, $day['set']))) . '" height="' . ($H - 22) . '" fill="rgba(0,12,22,.25)"/>';
  if ($ST['live'] && $ST['live']['spot'] === $sp['id']) { $m0 = max($t0, (int)date('G', $ST['live']['t0']) * 60 + (int)date('i', $ST['live']['t0'])); $s .= '<rect x="' . $x($m0) . '" y="' . ($tT - 6) . '" width="' . max(2, $x($nm) - $x($m0)) . '" height="' . ($wB - $tT + 6) . '" fill="rgba(255,108,87,.18)"/>'; }
  $s .= '<text x="' . $L . '" y="16">Marée (m)</text><text x="' . $L . '" y="' . ($tB + 22) . '">Houle (m)</text><text x="' . $L . '" y="' . ($wB + 18) . '">Vent</text>';
  $s .= '<path d="' . $line . ' L' . round($x(end($tv)[0]), 1) . ' ' . $tB . ' L' . round($x($tv[0][0]), 1) . ' ' . $tB . 'Z" fill="rgba(255,255,255,.16)"/><path d="' . $line . '" fill="none" stroke="#cfe8d8" stroke-width="2" stroke-linejoin="round"/>';
  $s .= '<line x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $tB . '" y2="' . $tB . '" stroke="rgba(255,255,255,.25)"/><line x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $wB . '" y2="' . $wB . '" stroke="rgba(255,255,255,.25)"/>';
  foreach ($day['ext'] as $ex) {
    if ($ex['m'] < $t0 + 20 || $ex['m'] > $t1 - 20) continue;
    $X = $x($ex['m']); $Y = $ty($ex['v']); $anchor = $X < 60 ? 'start' : ($X > $W - 60 ? 'end' : 'middle');
    $s .= '<circle cx="' . $X . '" cy="' . $Y . '" r="4" fill="#cfe8d8" stroke="#122923" stroke-width="2"/><text class="hl" x="' . $X . '" y="' . ($Y - 9) . '" text-anchor="' . $anchor . '">' . ($ex['hi'] ? 'PM' : 'BM') . ' ' . hhmm($ex['m']) . ', ' . fmt($ex['v'], 1) . ' m</text>';
  }
  foreach ($hrs as $hd) {
    $cx = $x($hd['h'] * 60 + 30); $y = $wy($hd['wave']); $r = min(4, $bw / 2); $l = round($cx - $bw / 2, 1); $rr = round($cx + $bw / 2, 1);
    $s .= '<path d="M' . $l . ' ' . $wB . ' V' . round($y + $r, 1) . ' Q' . $l . ' ' . round($y, 1) . ' ' . round($l + $r, 1) . ' ' . round($y, 1) . ' H' . round($rr - $r, 1) . ' Q' . $rr . ' ' . round($y, 1) . ' ' . $rr . ' ' . round($y + $r, 1) . ' V' . $wB . 'Z" fill="#a8d8c4"/>';
    if ($hd === $peak) $s .= '<text class="hl" x="' . $cx . '" y="' . ($y - 7) . '" text-anchor="middle">' . fmt($hd['wave'], 1) . '</text>';
    $s .= '<g transform="translate(' . round($cx, 1) . ' ' . $arY . ') rotate(' . $hd['windDir'] . ')"><path d="M0 -8V8M-4.5 3.5L0 8 4.5 3.5" fill="none" stroke="' . $relC[windRel($sp, $hd['windDir'])] . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></g>';
    if ($hd['h'] % 3 === 0) $s .= '<text x="' . ($cx + 11) . '" y="' . ($arY + 5) . '">' . $hd['wind'] . '</text>';
  }
  for ($hh = 6; $hh <= 21; $hh += 2) $s .= '<text x="' . $x($hh * 60) . '" y="' . ($H - 4) . '" text-anchor="middle">' . $hh . ' h</text>';
  if ($nm >= $t0 && $nm <= $t1) { $nx = $x($nm); $s .= '<line x1="' . $nx . '" x2="' . $nx . '" y1="' . ($tT - 8) . '" y2="' . ($H - 22) . '" stroke="#ff6c57" stroke-width="2"/><text class="hl" x="' . ($nx + ($nx > $W - 90 ? -6 : 6)) . '" y="' . ($tT - 12) . '" text-anchor="' . ($nx > $W - 90 ? 'end' : 'start') . '">' . hhmm($nm) . '</text>'; }
  // Survol heure par heure : bandes transparentes avec une infobulle native <title> (remplace le pointermove JS).
  foreach ($hrs as $hd) {
    $cx = $x($hd['h'] * 60 + 30);
    $s .= '<rect class="heure" x="' . round($cx - $colW / 2, 1) . '" y="' . ($tT - 6) . '" width="' . round($colW, 1) . '" height="' . ($H - 22 - $tT + 6) . '"><title>' . $hd['h'] . " h\nHoule " . fmt($hd['wave'], 1) . ' m, ' . $hd['period'] . " s\nVent " . $hd['wind'] . ' km/h ' . compass($hd['windDir']) . ', ' . REL[windRel($sp, $hd['windDir'])] . "\nMarée " . fmt(interp($day['curve'], $hd['h'] * 60 + 30), 1) . ' m</title></rect>';
  }
  return '<svg viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Journée au spot : marée, houle et vent heure par heure">' . $s . '</svg>';
}

function qualityCard(array $q): string {
  $n = count($q['reports']);
  $h = '<div class="card"><div class="card-head"><h2>Qualité de l’eau</h2>' . qPill($q['level']) . '</div>'
    . '<p>' . ($n ? $n . ' signalement' . ($n > 1 ? 's' : '') . ' de pollution sur 72 h.' : 'Aucun signalement de pollution sur 72 h.') . ' '
    . ($q['sick'] === 1 ? '1 surfeur a déclaré des symptômes cette semaine.' : ($q['sick'] > 1 ? $q['sick'] . ' surfeurs ont déclaré des symptômes cette semaine.' : '')) . '</p>'
    . '<p class="muted" style="margin-top:8px">Pluie sur 48 h : <b>' . fmt($q['rain'], 1) . ' mm</b>.' . ($q['rain'] >= 10 ? ' Après de fortes pluies, les débordements des réseaux d’eaux usées augmentent le risque bactériologique.' : '') . '</p>'
    . '<p class="muted" style="margin-top:8px">' . (inSeason(today()) ? 'Saison balnéaire : des contrôles sanitaires officiels ont lieu en ce moment.' : 'Hors saison balnéaire, aucun contrôle sanitaire officiel n’est imposé. Tes observations comblent ce vide.') . '</p>';
  if ($n) {
    $h .= '<ul class="rows" style="margin-top:10px">';
    foreach (array_slice($q['reports'], 0, 3) as $s) $h .= '<li style="padding:8px 0"><b>' . e(dayLabel($s['date'])) . ' ' . e($s['start']) . '</b> : ' . e(implode(', ', array_map(fn($k) => nameOf(POLLS, $k), $s['poll']))) . ' <span class="muted">(' . e(pseudoOf($s)) . ')</span></li>';
    $h .= '</ul>';
  }
  return $h . '<p class="muted small" style="margin-top:10px">Indicateur communautaire calculé à partir des sessions. Il ne remplace pas un contrôle officiel.</p></div>';
}
function alertsCard(): string {
  $list = array_slice(recentReports(sessionsAll()), 0, 5);
  $h = '<div class="card"><div class="card-head"><h2>Signalements récents</h2><span class="muted small">72 dernières heures</span></div>';
  if (!$list) return $h . '<p class="muted">Aucun signalement sur les spots suivis.</p></div>';
  $h .= '<ul class="rows">';
  foreach ($list as $s) $h .= '<li><a class="srow" href="' . url(['page' => 'spots', 'spot' => $s['spot']]) . '"><span class="flag"></span><span class="t"><b>' . e(spotName($s['spot'])) . '</b><span>' . e(implode(', ', array_map(fn($k) => nameOf(POLLS, $k), $s['poll']))) . '</span></span><span class="r">' . e(dayLabel($s['date'])) . '<small>' . e($s['start']) . '</small></span></a></li>';
  return $h . '</ul></div>';
}
function spotsCard(string $cur): string {
  $hr = min(23, intdiv(nowMin(), 60));
  $h = '<div class="card"><div class="card-head"><h2>Autres spots</h2><span class="muted small">houle et vent maintenant</span></div><ul class="rows">';
  foreach (SPOTS as $s) {
    if ($s['id'] === $cur) continue;
    $hd = forecast($s['id'])['hours'][$hr]; $rel = windRel($s, $hd['windDir']);
    $h .= '<li><a class="srow" href="' . url(['page' => 'spots', 'spot' => $s['id']]) . '"><span class="d">' . fmt($hd['wave'], 1) . '<small>m</small></span><span class="t"><b>' . e($s['name']) . '</b><span>' . e($s['city']) . ', vent ' . REL[$rel] . ' ' . $hd['wind'] . ' km/h</span></span><span class="r">' . qPill(spotQuality($s['id'])['level'], true) . '</span></a></li>';
  }
  return $h . '</ul></div>';
}
?>
<section class="hero">
  <img class="hero-image" src="https://images.unsplash.com/photo-1502680390469-be75c86b636f?auto=format&amp;fit=crop&amp;w=1920&amp;h=1080&amp;q=82" alt="" fetchpriority="high">
  <div class="wrap hero-inner">
    <p class="eyebrow">Le carnet de surf</p>
    <h1>Chaque session<br><em>compte.</em></h1>
    <p class="hero-description">Préparez vos sorties, gardez une trace de vos sessions et observez l’état de l’eau sur vos spots.</p>
    <div class="hero-actions">
      <?= $demarrer ?>
      <a class="text-link" href="#mission">Pourquoi ce projet ? <span aria-hidden="true">↓</span></a>
    </div>
  </div>
</section>
<section class="band sea">
  <div class="wrap">
    <?php if ($ST['intro']): ?>
      <div class="intro"><p>Choisis ton spot, lance ta session, réponds au debrief en une minute : chaque sortie documente la qualité de l’eau, toute l’année.</p><?= bouton('hideIntro', 'Compris', 'btn on') ?></div>
    <?php endif; ?>
    <div class="spot-head">
      <div>
        <form method="get" action="index.php" class="spot-form">
          <input type="hidden" name="page" value="spots">
          <label class="sr" for="spotSel">Spot</label>
          <select id="spotSel" class="spot-sel" name="spot"><?php foreach (SPOTS as $s): ?><option value="<?= $s['id'] ?>"<?= $s['id'] === $sp['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
          <button class="btn on" type="submit">Voir</button>
        </form>
        <p class="muted"><?= e($sp['city']) ?>, <?= e(longDate(today())) ?>. <?= $day['src'] === 'live' ? 'Prévisions Open-Meteo.' : 'Prévisions simulées pour la démo.' ?></p>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center">
        <span class="tag">Indice <?= $sc ?>/5, <?= strtolower(SCORE_TXT[$sc]) ?></span>
        <?= $demarrer ?>
      </div>
    </div>
    <div class="reads">
      <div class="read"><span class="k">Houle</span><b><?= fmt($h['wave'], 1) ?> m</b><span><?= $h['period'] ?> s, de <?= compass($h['dir']) ?></span></div>
      <div class="read"><span class="k">Vent</span><b><?= $h['wind'] ?> km/h</b><span><?= compass($h['windDir']) ?> <em class="tag <?= $rel === 'off' ? 'g' : ($rel === 'on' ? 'b' : '') ?>" style="font-style:normal"><?= REL[$rel] ?></em></span></div>
      <div class="read"><span class="k">Marée <?= $rising ? 'montante' : 'descendante' ?></span><b><?= $next ? ($next['hi'] ? 'PM ' : 'BM ') . hhmm($next['m']) : fmt($tideNow, 1) . ' m' ?></b><span>coef. <?= $day['coef'] ?>, <?= fmt($tideNow, 1) ?> m maintenant</span></div>
      <div class="read"><span class="k">Eau</span><b><?= fmt($day['water'], 1) ?> °C</b><span><?= suit($day['water']) ?></span></div>
    </div>
    <div class="fig day"><?= graphiqueJour($sp, $day, $nm) ?></div>
    <div class="legend" style="color:var(--on2)">
      <span><i style="background:#a8d8c4"></i>Houle (m)</span><span><i style="background:rgba(255,255,255,.35)"></i>Marée</span>
      <span><i style="background:#e3fb9c"></i>Vent offshore</span><span><i style="background:rgba(255,255,255,.85)"></i>side-shore</span><span><i style="background:#ffb3a6"></i>onshore</span>
      <span><i style="background:#ff6c57;width:3px"></i>Maintenant</span><span class="muted small">Survole une heure pour le détail.</span>
    </div>
  </div>
</section>
<section class="band">
  <div class="wrap grid2">
    <div class="col-gap"><?= $pend ? followCard($pend) : '' ?><?= qualityCard($q) ?></div>
    <div class="col-gap"><?= alertsCard() ?><?= spotsCard($sp['id']) ?></div>
  </div>
</section>
<section class="mission" id="mission" aria-labelledby="mission-title">
  <div class="wrap mission-layout">
    <div class="mission-copy">
      <p class="eyebrow">La mission</p>
      <h2 id="mission-title">Des eaux surveillées toute l’année.</h2>
      <p>Les surfeurs et surfeuses se mettent à l’eau en toute saison. Les pollutions bactériennes, chimiques et les déchets peuvent affecter leur santé.</p>
      <p>La fréquence des sorties, le temps passé dans l’eau et les observations sur les spots aident à documenter cette exposition. Surfrider Foundation Europe s’appuie sur ce travail pour défendre une surveillance des eaux littorales toute l’année.</p>
      <a class="text-link" href="https://surfrider.eu/">Découvrir Surfrider Foundation Europe <span aria-hidden="true">↗</span></a>
    </div>
    <figure class="mission-photo"><img src="https://images.pexels.com/photos/19135523/pexels-photo-19135523.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1200" alt="Une personne porte sa planche de surf dans l’eau." width="1200" height="900" loading="lazy" decoding="async"></figure>
  </div>
</section>
<section class="carnet-callout" aria-labelledby="carnet-title">
  <div class="wrap callout-inner">
    <div><h2 id="carnet-title">Essayez le carnet.</h2><p>Vos sessions sont enregistrées sur le serveur, dans le fichier de données du site.</p></div>
    <a class="btn big dark" href="<?= url(['page' => 'carnet']) ?>">Ouvrir mon carnet <span aria-hidden="true">↗</span></a>
  </div>
</section>
