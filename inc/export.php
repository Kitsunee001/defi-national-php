<?php
// export.php : extraction CSV / JSON des sessions filtrées (index.php?export=csv|json), envoyée en pièce jointe.

function csvCols(): array {
  $j = fn($keys, $list) => implode(' | ', array_map(fn($k) => nameOf($list, $k), $keys));
  return [
    'ville' => fn($s) => spot($s['spot'])['city'], 'spot' => fn($s) => spotName($s['spot']), 'waterman' => fn($s) => pseudoOf($s), 'date' => fn($s) => $s['date'],
    'heure_debut' => fn($s) => $s['start'], 'heure_fin' => fn($s) => $s['end'], 'duree_hhmm' => fn($s) => pad(intdiv($s['dur'], 60)) . ':' . pad($s['dur'] % 60),
    'activite' => fn($s) => nameOf(ACTS, $s['act']), 'note_vagues' => fn($s) => $s['rating'] ?: '',
    'baigneurs' => fn($s) => $s['crowd']['swimmers'], 'pratiquants_nautiques' => fn($s) => $s['crowd']['riders'], 'bateaux_peche' => fn($s) => $s['crowd']['fishing'],
    'bateaux_loisir' => fn($s) => $s['crowd']['leisure'], 'voiliers' => fn($s) => $s['crowd']['sailing'],
    'pollution_visible' => fn($s) => $j($s['poll'], POLLS), 'rien_anormal' => fn($s) => $s['clean'] ? 'oui' : '', 'eau_avalee' => fn($s) => $s['swallow'] === null ? '' : SWALLOW[$s['swallow']],
    'plaie' => fn($s) => $s['cut'] ? 'oui' : '', 'produits' => fn($s) => is_array($s['prod']) ? ($s['prod'] ? $j($s['prod'], PRODS) : 'aucun') : '',
    'suivi_sante' => fn($s) => !empty($s['health']) ? ($s['health']['ok'] ? 'aucun symptôme' : 'symptômes') : '', 'symptomes' => fn($s) => !empty($s['health']) ? $j($s['health']['sym'], SYMS) : '',
    'remarque' => fn($s) => $s['note'] ?? '', 'houle_m' => fn($s) => (float)$s['cond']['wave'], 'periode_s' => fn($s) => (float)$s['cond']['period'], 'vent_kmh' => fn($s) => (float)$s['cond']['wind'],
    'eau_c' => fn($s) => (float)$s['cond']['water'], 'pluie_48h_mm' => fn($s) => (float)$s['cond']['rain48'], 'coef_maree' => fn($s) => (float)$s['cond']['coef'],
    'hors_saison' => fn($s) => inSeason($s['date']) ? 'non' : 'oui', 'demo' => fn($s) => !empty($s['demo']) ? 'oui' : 'non',
  ];
}
function csvCell($v): string {
  $t = is_float($v) || is_int($v) ? str_replace('.', ',', (string)$v) : (string)$v;
  if (!is_numeric($v) && preg_match('/^[=+\-@]/', $t)) $t = "'" . $t; // protection contre l'injection de formules dans Excel
  return preg_match('/[";\r\n]/', $t) ? '"' . str_replace('"', '""', $t) . '"' : $t;
}
function toCSV(array $list, bool $bom = true): string {
  $cols = csvCols(); $lines = [implode(';', array_keys($cols))];
  foreach ($list as $s) $lines[] = implode(';', array_map(fn($f) => csvCell($f($s)), $cols));
  return ($bom ? "\u{FEFF}" : '') . implode("\r\n", $lines);
}
function exporter(string $format): void {
  require_once __DIR__ . '/assoc.php';
  [, $list] = assocSlice();
  if ($format === 'json') {
    $cols = csvCols();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="sous-la-vague-sessions.json"');
    echo json_encode(array_map(fn($s) => array_map(fn($f) => $f($s), $cols), $list), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return;
  }
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="sous-la-vague-sessions.csv"');
  echo toCSV($list);
}
