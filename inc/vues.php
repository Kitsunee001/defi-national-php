<?php
// vues.php : morceaux d'affichage partagés par plusieurs pages.

const QTXT = ['ok' => 'Rien à signaler', 'warn' => 'Vigilance', 'bad' => 'Alerte pollution'];
const QICON = ['ok' => 'check', 'warn' => 'alert', 'bad' => 'flag'];
function qPill(string $q, bool $short = false): string { return '<span class="pill ' . $q . '">' . icon(QICON[$q]) . ($short && $q === 'ok' ? 'RAS' : QTXT[$q]) . '</span>'; }

function recentReports(array $list): array {
  $now = nowMs();
  $r = array_filter($list, fn($s) => $s['poll'] && $now - $s['ts'] < 72 * 36e5 && $s['ts'] <= $now);
  usort($r, fn($a, $b) => $b['ts'] <=> $a['ts']);
  return array_values($r);
}
function spotQuality(string $spotId): array {
  $now = nowMs(); $all = array_filter(sessionsAll(), fn($s) => $s['spot'] === $spotId);
  $reports = recentReports($all);
  $sick = count(array_filter($all, fn($s) => !empty($s['health']) && !$s['health']['ok'] && $now - $s['ts'] < 7 * 864e5));
  $rain = forecast($spotId)['rain48'];
  $severe = (bool)array_filter($reports, fn($s) => array_intersect($s['poll'], ['rejet', 'irisation', 'mousse', 'odeur', 'animaux']));
  $level = count($reports) >= 2 || $severe || $sick >= 2 ? 'bad' : ($reports || $rain >= 10 || $sick ? 'warn' : 'ok');
  return ['level' => $level, 'reports' => $reports, 'sick' => $sick, 'rain' => $rain];
}

// Carte « suivi santé » : questionnaire en deux temps, sans JavaScript.
function followCard(array $s): string {
  global $ST;
  $open = !empty($ST['follow'][$s['id']]);
  $h = '<div class="card alert"><div class="card-head"><h2>Suivi santé</h2><span class="pill neu">' . icon('heart') . '+15 XP</span></div>'
    . '<p>Ta session à <b>' . e(spotName($s['spot'])) . '</b>, ' . e(dayLabel($s['date'])) . ' à ' . e($s['start']) . '. As-tu eu des symptômes depuis ?</p>'
    . '<p class="muted small" style="margin-top:6px">Un tiers des surfeurs dit avoir déjà eu une otite, une gastro ou une irritation après une session. Ta réponse aide à relier qualité de l’eau et santé.</p>';
  if ($open) {
    $h .= '<form method="post" action="index.php">' . champsCaches('fSend') . '<input type="hidden" name="id" value="' . e($s['id']) . '">'
      . '<div class="q"><span class="lab">Qu’as-tu ressenti ?</span><div class="chips">';
    foreach (SYMS as $k => $v) $h .= '<label class="chip"><input type="checkbox" name="sym[]" value="' . $k . '"><span>' . e($v) . '</span></label>';
    $h .= '</div></div><div class="wz-nav"><button class="btn" name="a" value="fCancel">Annuler</button><button class="btn pri" type="submit">Envoyer</button></div></form>';
  } else {
    $h .= '<div class="chips" style="margin-top:14px">' . bouton('fOk', icon('check') . 'Rien à signaler', 'btn pri', ['id' => $s['id']]) . bouton('fOpen', 'J’ai eu des symptômes', 'btn', ['id' => $s['id']]) . '</div>';
  }
  return $h . '</div>';
}
