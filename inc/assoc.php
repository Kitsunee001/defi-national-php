<?php
// assoc.php : périodes et filtres de l'espace association, partagés par la page et par l'export.

const PERIODS = [30 => ['30 jours', '30 derniers jours'], 90 => ['13 semaines', '13 dernières semaines'], 365 => ['12 mois', '12 derniers mois']];

function buckets(int $days): array {
  $today = today(); $out = []; [$y, $m] = [(int)date('Y'), (int)date('n')];
  if ($days === 365) for ($i = 11; $i >= 0; $i--) {
    $f = date('Y-m-d', mktime(12, 0, 0, $m - $i, 1, $y)); $t = date('Y-m-d', mktime(12, 0, 0, $m - $i + 1, 1, $y)); $mo = (int)substr($f, 5, 2) - 1;
    $out[] = ['f' => $f, 't' => $t, 'label' => MONTHS[$mo], 'long' => MONTHS_L[$mo] . ' ' . substr($f, 0, 4)];
  } elseif ($days === 90) { $wd = ((int)date('w') + 6) % 7; for ($i = 12; $i >= 0; $i--) {
    $f = addDays($today, -$wd - $i * 7); $mo = (int)substr($f, 5, 2) - 1;
    $out[] = ['f' => $f, 't' => addDays($f, 7), 'label' => (int)substr($f, 8, 2) . '/' . ($mo + 1), 'long' => 'semaine du ' . (int)substr($f, 8, 2) . ' ' . MONTHS[$mo]];
  } } else for ($i = 29; $i >= 0; $i--) {
    $f = addDays($today, -$i); $mo = (int)substr($f, 5, 2) - 1;
    $out[] = ['f' => $f, 't' => addDays($f, 1), 'label' => (string)(int)substr($f, 8, 2), 'long' => (int)substr($f, 8, 2) . ' ' . MONTHS_L[$mo]];
  }
  return $out;
}
function assocSlice(): array {
  global $ST;
  $bk = buckets($ST['assoc']['days']); $from = $bk[0]['f']; $now = nowMs(); $sp = $ST['assoc']['spot'];
  return [$bk, array_values(array_filter(sessionsAll(), fn($s) => $s['date'] >= $from && $s['ts'] <= $now && ($sp === 'all' || $s['spot'] === $sp)))];
}
