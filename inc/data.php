<?php
// data.php : listes de référence, modèle de prévisions (simulation + Open-Meteo), données de démo, règles d'XP.
// Les dates sont des chaînes 'AAAA-MM-JJ', les instants des millisecondes (comme Date.getTime() en JS).

const SPOTS = [
  'cdb' => ['id' => 'cdb', 'name' => 'Côte des Basques', 'city' => 'Biarritz', 'lat' => 43.4789, 'lon' => -1.5680, 'face' => 280, 'reg' => 'pb'],
  'gp' => ['id' => 'gp', 'name' => 'Grande Plage', 'city' => 'Biarritz', 'lat' => 43.4840, 'lon' => -1.5585, 'face' => 310, 'reg' => 'pb'],
  'cav' => ['id' => 'cav', 'name' => 'Les Cavaliers', 'city' => 'Anglet', 'lat' => 43.5235, 'lon' => -1.5310, 'face' => 290, 'reg' => 'pb'],
  'par' => ['id' => 'par', 'name' => 'Parlementia', 'city' => 'Guéthary', 'lat' => 43.4270, 'lon' => -1.6120, 'face' => 315, 'reg' => 'pb'],
  'grav' => ['id' => 'grav', 'name' => 'La Gravière', 'city' => 'Hossegor', 'lat' => 43.6690, 'lon' => -1.4430, 'face' => 270, 'reg' => 'la'],
  'nord' => ['id' => 'nord', 'name' => 'La Nord', 'city' => 'Hossegor', 'lat' => 43.6785, 'lon' => -1.4425, 'face' => 270, 'reg' => 'la'],
  'pen' => ['id' => 'pen', 'name' => 'Le Penon', 'city' => 'Seignosse', 'lat' => 43.7120, 'lon' => -1.4390, 'face' => 270, 'reg' => 'la'],
  'lac' => ['id' => 'lac', 'name' => 'Lacanau Océan', 'city' => 'Lacanau', 'lat' => 45.0010, 'lon' => -1.2030, 'face' => 270, 'reg' => 'gi'],
  'tor' => ['id' => 'tor', 'name' => 'La Torche', 'city' => 'Plomeur', 'lat' => 47.8370, 'lon' => -4.3500, 'face' => 250, 'reg' => 'br'],
];

const ACTS = ['surf' => 'Surf', 'longboard' => 'Longboard', 'bodyboard' => 'Bodyboard', 'kite' => 'Kitesurf', 'windsurf' => 'Windsurf', 'sup' => 'Paddle', 'nage' => 'Nage'];
const POLLS = ['plastique' => 'Déchets plastiques', 'filets' => 'Filets, cordages', 'megots' => 'Mégots', 'macro' => 'Gros déchets', 'mousse' => 'Mousse suspecte', 'irisation' => 'Irisations, hydrocarbures', 'trouble' => 'Eau trouble ou colorée', 'odeur' => 'Mauvaise odeur', 'algues' => 'Algues en excès', 'rejet' => 'Rejet ou émissaire actif', 'animaux' => 'Animaux morts'];
const PRODS = ['solaire' => 'Crème solaire', 'parfum' => 'Parfum, déodorant', 'hydratante' => 'Crème hydratante', 'maquillage' => 'Maquillage', 'essence' => 'Essence', 'cigarette' => 'Cigarette', 'engrais' => 'Engrais, pesticides', 'peinture' => 'Peintures', 'autre' => 'Autre'];
const SYMS = ['otite' => 'Otite', 'gastro' => 'Gastro-entérite', 'peau' => 'Irritation cutanée', 'yeux' => 'Yeux irrités', 'orl' => 'Nez, gorge, sinus', 'autre' => 'Autre'];
const CROWD = ['swimmers' => 'Baigneurs', 'riders' => 'Pratiquants nautiques', 'fishing' => 'Bateaux de pêche', 'leisure' => 'Bateaux de loisir', 'sailing' => 'Voiliers'];
const SWALLOW = ['Pas du tout', 'Un peu', 'Beaucoup'];
const DAYS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
const MONTHS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const MONTHS_L = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

// Coupe une chaîne UTF-8 à $n caractères sans l'extension mbstring (absente des installations PHP minimales).
function couper(string $s, int $debut, int $n): string { preg_match('/^.{0,' . $n . '}/us', $s, $m); return $m[0] ?? ''; }
function nameOf(array $list, $k): string { return $list[$k] ?? (string)$k; }
function spot(string $id): array { return SPOTS[$id] ?? SPOTS['cdb']; }
function spotName(string $id): string { return SPOTS[$id]['name'] ?? $id; }

// ---------- dates ----------
function pad($n): string { return str_pad((string)$n, 2, '0', STR_PAD_LEFT); }
function today(): string { return date('Y-m-d'); }
function nowMs(): float { return microtime(true) * 1000; }
function dayMs(string $ds): float { [$y, $m, $d] = array_map('intval', explode('-', $ds)); return mktime(0, 0, 0, $m, $d, $y) * 1000.0; }
function addDays(string $ds, int $n): string { [$y, $m, $d] = array_map('intval', explode('-', $ds)); return date('Y-m-d', mktime(12, 0, 0, $m, $d + $n, $y)); }
function dsOf(float $ms): string { return date('Y-m-d', (int)floor($ms / 1000)); }
function inSeason(string $ds): bool { $md = substr($ds, 5); return $md >= '06-15' && $md <= '09-15'; }
function toMin($t): int { $p = array_map('intval', explode(':', (string)($t ?: '0:0'))); return ($p[0] ?? 0) * 60 + ($p[1] ?? 0); }
function hhmm($m): string { $v = (int)round($m); return pad(intdiv($v, 60) % 24) . ':' . pad($v % 60); }
function nowMin(): int { return (int)date('G') * 60 + (int)date('i'); }
function longDate(string $ds): string { $t = dayMs($ds) / 1000; return DAYS[(int)date('w', (int)$t)] . ' ' . (int)date('j', (int)$t) . ' ' . MONTHS_L[(int)date('n', (int)$t) - 1]; }
function dayLabel(string $ds): string {
  $diff = (int)round((dayMs(today()) - dayMs($ds)) / 864e5); $t = (int)(dayMs($ds) / 1000);
  if ($diff === 0) return "aujourd'hui";
  if ($diff === 1) return 'hier';
  if ($diff > 1 && $diff < 7) return DAYS[(int)date('w', $t)];
  return (int)date('j', $t) . ' ' . MONTHS[(int)date('n', $t) - 1];
}

// ---------- hasard déterministe (identique à la version JS) ----------
function hash32(string $str): float {
  $h = 2166136261;
  for ($i = 0, $n = strlen($str); $i < $n; $i++) { $h ^= ord($str[$i]); $h = ($h * 16777619) & 0xFFFFFFFF; }
  return $h / 4294967296;
}
final class Rng {
  private int $s;
  function __construct(float $seed) { $s = ((int)floor($seed)) % 2147483647; if ($s <= 0) $s += 2147483646; $this->s = $s; }
  function __invoke(): float { $this->s = ($this->s * 16807) % 2147483647; return $this->s / 2147483647; }
}
function pickW(callable $r, array $w) { $x = $r() * array_sum($w); foreach ($w as $k => $v) { if (($x -= $v) < 0) return $k; } return array_key_first($w); }
function pickL(callable $r, array $l) { return $l[(int)floor($r() * count($l))]; }
function jsRound(float $v): float { return floor($v + 0.5); } // Math.round de JS (arrondi vers +∞ à .5)

// ---------- simulation des prévisions ----------
const WATER = [13.4, 12.8, 13.0, 13.9, 15.6, 18.2, 20.6, 21.8, 20.6, 18.6, 16.1, 14.4];
define('T0', gmmktime(4, 10, 0, 1, 3, 2026) * 1000.0);
const SEMI = 12.4206 * 36e5, SPRING = 14.7653 * 864e5;
function coefAt(float $ms): int { return (int)jsRound(70 + 33 * cos(2 * M_PI * ($ms - T0 - 1.5 * 864e5) / SPRING)); }
function tideAt(float $ms): float { return 2.3 + (0.95 + coefAt($ms) / 100 * 1.15) * cos(2 * M_PI * ($ms - T0) / SEMI); }
function waterTemp(array $sp, string $ds): float {
  $m = (int)substr($ds, 5, 2) - 1; $f = (int)substr($ds, 8, 2) / 31;
  return WATER[$m] * (1 - $f) + WATER[($m + 1) % 12] * $f - ($sp['reg'] === 'br' ? 2.2 : ($sp['reg'] === 'gi' ? 0.6 : 0));
}
function rainDay(string $ds, string $reg): float {
  $wet = [.55, .5, .5, .55, .5, .35, .25, .25, .35, .5, .6, .6][(int)substr($ds, 5, 2) - 1]; $r = hash32('rain' . $ds . $reg);
  return $r > $wet ? 0 : jsRound((($r / $wet) ** 2) * 220) / 10;
}
function rain48(string $ds, string $reg): float { return jsRound((rainDay($ds, $reg) + rainDay(addDays($ds, -1), $reg)) * 10) / 10; }
function swellAt(array $sp, float $ms): array {
  $t = $ms / 864e5; $day = (int)floor($t); $f = $t - $day;
  $base = hash32('sw' . $day . $sp['reg']) * (1 - $f) + hash32('sw' . ($day + 1) . $sp['reg']) * $f;
  $amp = [1.5, 1.4, 1.3, 1.1, .9, .7, .6, .6, .9, 1.2, 1.4, 1.5][(int)date('n', (int)floor($ms / 1000)) - 1];
  $local = ['grav' => 1.15, 'nord' => 1.1, 'par' => 1.05, 'gp' => .8, 'lac' => 1.05][$sp['id']] ?? 1;
  return ['wave' => jsRound((0.4 + $base * 1.9) * $amp * $local * 10) / 10, 'period' => (int)jsRound(8 + $base * 6 + ($amp - 1) * 3), 'dir' => (int)jsRound(285 + (hash32('dir' . $day . $sp['reg']) - .5) * 40)];
}
function windAt(array $sp, float $ms): array {
  $t = (int)floor($ms / 1000); $h = (int)date('G', $t) + (int)date('i', $t) / 60; $g = hash32('wd' . (int)floor($ms / 864e5) . $sp['reg']);
  $breeze = max(0, sin(M_PI * ($h - 11) / 9));
  $speed = 6 + $g * 10 + $breeze * 14 + ($g < .15 ? 18 : 0);
  $dir = $breeze > .35 ? $sp['face'] + ($g - .5) * 40 : $sp['face'] + 180 + ($g - .5) * 50;
  return ['wind' => (int)jsRound($speed), 'windDir' => (int)jsRound(fmod(fmod($dir, 360) + 360, 360))];
}
function sunTimes(string $ds, float $lat, float $lon): array {
  $t = (int)(dayMs($ds) / 1000); $doy = (int)date('z', $t) + 1; $mo = (int)date('n', $t) - 1;
  $decl = 23.44 * M_PI / 180 * sin(2 * M_PI * (284 + $doy) / 365); $la = $lat * M_PI / 180;
  $cosH = (sin(-0.833 * M_PI / 180) - sin($la) * sin($decl)) / (cos($la) * cos($decl));
  $H = acos(max(-1, min(1, $cosH))) * 180 / M_PI;
  $B = 2 * M_PI * ($doy - 81) / 364; $eot = 9.87 * sin(2 * $B) - 7.53 * cos($B) - 1.5 * sin($B);
  $noon = 720 + (($mo > 2 && $mo < 10) ? 120 : 60) - $lon * 4 - $eot;
  return ['rise' => $noon - $H * 4, 'set' => $noon + $H * 4];
}
function extremes(array $curve): array {
  $out = [];
  for ($i = 1; $i < count($curve) - 1; $i++) {
    [$m, $v] = $curve[$i];
    if ($v > $curve[$i - 1][1] && $v >= $curve[$i + 1][1]) $out[] = ['m' => $m, 'v' => $v, 'hi' => true];
    if ($v < $curve[$i - 1][1] && $v <= $curve[$i + 1][1]) $out[] = ['m' => $m, 'v' => $v, 'hi' => false];
  }
  return $out;
}
function simDay(array $sp, string $ds): array {
  $start = dayMs($ds); $hours = []; $curve = [];
  for ($h = 0; $h < 24; $h++) { $ms = $start + $h * 36e5; $hours[] = ['h' => $h, 'tide' => tideAt($ms)] + swellAt($sp, $ms) + windAt($sp, $ms); }
  for ($m = 0; $m <= 1440; $m += 10) $curve[] = [$m, tideAt($start + $m * 6e4)];
  $sun = sunTimes($ds, $sp['lat'], $sp['lon']);
  return ['spot' => $sp['id'], 'date' => $ds, 'hours' => $hours, 'curve' => $curve, 'ext' => extremes($curve), 'coef' => coefAt($start + 432e5),
    'water' => jsRound(waterTemp($sp, $ds) * 10) / 10, 'rain48' => rain48($ds, $sp['reg']), 'rise' => $sun['rise'], 'set' => $sun['set'], 'src' => 'sim'];
}

// ---------- prévisions réelles Open-Meteo (côté serveur, avec cache fichier) ----------
function getJSON(string $url): ?array {
  $ctx = stream_context_create(['http' => ['timeout' => 4, 'ignore_errors' => false], 'ssl' => ['verify_peer' => true]]);
  $txt = @file_get_contents($url, false, $ctx);
  if ($txt === false) return null;
  $j = json_decode($txt, true);
  return is_array($j) ? $j : null;
}
function liveDay(array $sp, string $ds): ?array {
  if (!extension_loaded('openssl')) return null; // https impossible sans OpenSSL : on garde la simulation
  $ll = 'latitude=' . $sp['lat'] . '&longitude=' . number_format($sp['lon'] - 0.05, 3, '.', '') . '&timezone=Europe%2FParis&forecast_days=2';
  $m = getJSON('https://marine-api.open-meteo.com/v1/marine?' . $ll . '&hourly=wave_height,wave_period,wave_direction');
  $w = $m ? getJSON('https://api.open-meteo.com/v1/forecast?latitude=' . $sp['lat'] . '&longitude=' . $sp['lon'] . '&timezone=Europe%2FParis&hourly=wind_speed_10m,wind_direction_10m,precipitation&past_days=2&forecast_days=2') : null;
  if (!$m || !$w) return null;
  $x = getJSON('https://marine-api.open-meteo.com/v1/marine?' . $ll . '&hourly=sea_level_height_msl,sea_surface_temperature');
  $idx = fn($times) => array_keys(array_filter($times, fn($t) => str_starts_with($t, $ds)));
  $mi = $idx($m['hourly']['time'] ?? []); $wi = $idx($w['hourly']['time'] ?? []); $xi = $x ? $idx($x['hourly']['time'] ?? []) : [];
  if (count($mi) < 24 || count($wi) < 24) return null;
  $num = fn($v, $f) => is_numeric($v) ? (float)$v : $f;
  $base = simDay($sp, $ds);
  $tideOK = count($xi) >= 24 && is_numeric($x['hourly']['sea_level_height_msl'][$xi[0]] ?? null);
  $hours = [];
  foreach ($base['hours'] as $k => $h) $hours[] = ['h' => $k,
    'wave' => jsRound($num($m['hourly']['wave_height'][$mi[$k]] ?? null, $h['wave']) * 10) / 10, 'period' => (int)jsRound($num($m['hourly']['wave_period'][$mi[$k]] ?? null, $h['period'])),
    'dir' => (int)jsRound($num($m['hourly']['wave_direction'][$mi[$k]] ?? null, $h['dir'])), 'wind' => (int)jsRound($num($w['hourly']['wind_speed_10m'][$wi[$k]] ?? null, $h['wind'])),
    'windDir' => (int)jsRound($num($w['hourly']['wind_direction_10m'][$wi[$k]] ?? null, $h['windDir'])),
    'tide' => $tideOK ? $num($x['hourly']['sea_level_height_msl'][$xi[$k]], 0) + 2.3 : $h['tide']];
  $nowKey = $ds . 'T' . pad(date('G')) . ':00'; $nowI = count($w['hourly']['time']);
  foreach ($w['hourly']['time'] as $i => $t) if ($t >= $nowKey) { $nowI = $i; break; }
  $rain = array_sum(array_map('floatval', array_slice($w['hourly']['precipitation'], max(0, $nowI - 48), min(48, $nowI))));
  $curve = $tideOK ? array_map(fn($h) => [$h['h'] * 60, $h['tide']], $hours) : $base['curve'];
  $sst = $xi ? ($x['hourly']['sea_surface_temperature'][$xi[12]] ?? null) : null;
  return array_merge($base, ['hours' => $hours, 'curve' => $curve, 'ext' => $tideOK ? extremes($curve) : $base['ext'], 'rain48' => jsRound($rain * 10) / 10,
    'water' => is_numeric($sst) ? jsRound($sst * 10) / 10 : $base['water'], 'src' => 'live']);
}
// Prévisions du jour : réelles pour le spot affiché si possible (cache 30 min, échec mémorisé 10 min), simulées sinon.
function forecast(string $spotId, ?string $ds = null, bool $tryLive = false): array {
  static $FC = [];
  $sp = spot($spotId); $ds = $ds ?? today(); $key = $sp['id'] . '|' . $ds;
  if (isset($FC[$key]) && ($FC[$key]['src'] === 'live' || !$tryLive)) return $FC[$key];
  $day = null;
  if ($ds === today()) {
    $file = DATA_DIR . '/fc-' . $sp['id'] . '-' . $ds . '.json';
    if (is_file($file)) { $c = json_decode((string)file_get_contents($file), true); if ($c && time() - $c['t'] < ($c['d'] ? 1800 : 600)) $day = $c['d']; }
    if (!$day && $tryLive && !(is_file($file) && time() - filemtime($file) < 600)) {
      $day = liveDay($sp, $ds);
      @file_put_contents($file, json_encode(['t' => time(), 'd' => $day]));
    }
  }
  return $FC[$key] = $day ?: simDay($sp, $ds);
}
function condAt(string $spotId, string $ds, int $min): array {
  $sp = spot($spotId); $live = forecast($sp['id'], $ds);
  if ($live['src'] === 'live') { $h = $live['hours'][min(23, intdiv($min, 60))]; return ['wave' => $h['wave'], 'period' => $h['period'], 'wind' => $h['wind'], 'windDir' => $h['windDir'], 'water' => $live['water'], 'rain48' => $live['rain48'], 'coef' => $live['coef'], 'tide' => jsRound($h['tide'] * 10) / 10]; }
  $ms = dayMs($ds) + $min * 6e4; $s = swellAt($sp, $ms); $w = windAt($sp, $ms);
  return ['wave' => $s['wave'], 'period' => $s['period'], 'wind' => $w['wind'], 'windDir' => $w['windDir'], 'water' => jsRound(waterTemp($sp, $ds) * 10) / 10, 'rain48' => rain48($ds, $sp['reg']), 'coef' => coefAt($ms), 'tide' => jsRound(tideAt($ms) * 10) / 10];
}
function interp(array $curve, float $m): float {
  for ($i = 1; $i < count($curve); $i++) if ($curve[$i][0] >= $m) { [$a, $av] = $curve[$i - 1]; [$b, $bv] = $curve[$i]; return $av + ($bv - $av) * ($m - $a) / (($b - $a) ?: 1); }
  return end($curve)[1];
}

// ---------- lecture des conditions ----------
const COMPASS = ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSO', 'SO', 'OSO', 'O', 'ONO', 'NO', 'NNO'];
function compass($deg): string { return COMPASS[((int)jsRound(fmod(fmod((float)$deg, 360) + 360, 360) / 22.5)) % 16]; }
function windRel(array $sp, $dir): string { $off = ($sp['face'] + 180) % 360; $d = abs(fmod($dir - $off + 540, 360) - 180); return $d <= 50 ? 'off' : ($d >= 130 ? 'on' : 'side'); }
const REL = ['off' => 'offshore', 'on' => 'onshore', 'side' => 'side-shore'];
function suit(float $t): string { return $t >= 22 ? 'lycra ou shorty' : ($t >= 19 ? 'combi 3/2' : ($t >= 16.5 ? 'combi 4/3' : ($t >= 14 ? 'combi 4/3, chaussons' : 'combi 5/4, chaussons, cagoule'))); }
function surfScore(array $sp, array $h): int {
  $w = $h['wave']; $rel = windRel($sp, $h['windDir']);
  $s = $w < .5 ? 0 : ($w < .8 ? 1 : ($w <= 2.5 ? 2 : ($w <= 3.5 ? 1.5 : .5)));
  $s += $h['period'] >= 12 ? 1.5 : ($h['period'] >= 9 ? 1 : .3);
  $s += $rel === 'off' ? ($h['wind'] < 30 ? 1.5 : .7) : ($rel === 'side' ? ($h['wind'] < 15 ? .8 : .2) : ($h['wind'] < 10 ? .5 : 0));
  return max(1, min(5, (int)jsRound($s)));
}
const SCORE_TXT = ['', 'Plat ou en vrac', 'Médiocre', 'Correct', 'Bon', 'Excellent'];

// ---------- XP, niveaux, badges ----------
function hasCrowd(array $s): bool { return !empty($s['crowd']) && array_sum($s['crowd']) > 0; }
function xpOf(array $s): int {
  $x = 20 + min(18, (int)jsRound(($s['dur'] ?? 0) / 10));
  if (hasCrowd($s)) $x += 10;
  if (!empty($s['clean']) || !empty($s['poll'])) $x += 10;
  if (is_array($s['prod'] ?? null)) $x += 5;
  if (($s['swallow'] ?? null) !== null) $x += 5;
  if (!empty($s['health'])) $x += 15;
  return inSeason($s['date']) ? $x : (int)jsRound($x * 1.5);
}
const LEVELS = [[0, 'Grom'], [200, 'Local'], [600, 'Waterman'], [1300, 'Sentinelle'], [2500, 'Gardien·ne du spot']];
function levelOf(int $xp): array {
  $i = 0; while ($i < count(LEVELS) - 1 && $xp >= LEVELS[$i + 1][0]) $i++;
  $nx = LEVELS[$i + 1] ?? null;
  return ['i' => $i, 'name' => LEVELS[$i][1], 'from' => LEVELS[$i][0], 'to' => $nx[0] ?? null, 'next' => $nx[1] ?? null];
}
function badges(): array {
  $m = fn($s) => (int)substr($s['date'], 5, 2);
  return [
    'first' => ['Première session', 'Enregistrer une session', fn($S) => count($S) >= 1],
    'dawn' => ['Dawn patrol', 'Être à l’eau avant 8 h', fn($S) => (bool)array_filter($S, fn($s) => $s['start'] < '08:00')],
    'winter' => ['Hivernal·e', 'Surfer en décembre, janvier ou février', fn($S) => (bool)array_filter($S, fn($s) => in_array($m($s), [12, 1, 2]))],
    'sentinel' => ['Sentinelle', 'Signaler une pollution 3 fois', fn($S) => count(array_filter($S, fn($s) => !empty($s['poll']))) >= 3],
    'health' => ['Suivi santé', 'Répondre à 5 suivis santé', fn($S) => count(array_filter($S, fn($s) => !empty($s['health']))) >= 5],
    'explorer' => ['Explorateur·rice', 'Surfer sur 3 spots différents', fn($S) => count(array_unique(array_column($S, 'spot'))) >= 3],
    'marathon' => ['Marathon', 'Rester 2 h 30 à l’eau', fn($S) => (bool)array_filter($S, fn($s) => $s['dur'] >= 150)],
    'lookout' => ['Œil de vigie', 'Compter la fréquentation 10 fois', fn($S) => count(array_filter($S, 'hasCrowd')) >= 10],
    'allyear' => ['Toute l’année', '10 sessions hors saison balnéaire', fn($S) => count(array_filter($S, fn($s) => !inSeason($s['date']))) >= 10],
  ];
}
const BADGE_IC = ['first' => 'star', 'dawn' => 'sun', 'winter' => 'snow', 'sentinel' => 'flag', 'health' => 'heart', 'explorer' => 'map', 'marathon' => 'timer', 'lookout' => 'eye', 'allyear' => 'calendar'];

// ---------- données de démo (marquées demo, jamais écrites dans la base) ----------
const DEMO_NAMES = ['Léa B.', 'Maxime D.', 'Inès L.', 'Hugo P.', 'Camille R.', 'Yanis M.', 'Manon T.', 'Lucas G.', 'Chloé V.', 'Nathan F.', 'Jade C.', 'Théo S.', 'Sarah K.', 'Enzo A.', 'Louise H.', 'Mathis J.', 'Zoé N.', 'Gabriel O.', 'Lina E.', 'Tom W.', 'Anaïs Q.', 'Raphaël U.', 'Eva I.', 'Noah Y.', 'Clara Z.', 'Jules X.', 'Maëlle B.', 'Arthur L.', 'Romane D.', 'Paul M.', 'Alice F.', 'Sacha P.', 'Mila G.', 'Antoine R.', 'Lou T.', 'Ethan V.'];
const SPOT_W = ['cdb' => 16, 'gp' => 6, 'cav' => 12, 'par' => 7, 'grav' => 14, 'nord' => 8, 'pen' => 9, 'lac' => 9, 'tor' => 6];
const MONTH_W = [.8, .75, .85, .95, 1, 1.1, 1.35, 1.4, 1.2, 1.1, .9, .8];
function demoSession(Rng $r, array $o): array {
  $ds = $o['date']; $summer = inSeason($ds);
  $start = (int)jsRound(pickL($r, [7, 7.5, 8, 8.5, 9, 10, 11, 12, 13, 14, 15, 16, 17, 17.5, 18, 18.5, 19]) * 12) * 5;
  $dur = (int)min(jsRound((50 + $r() * 110 + ($r() < .12 ? 60 : 0)) / 5) * 5, 1435 - $start);
  $cond = condAt($o['spot'], $ds, $start); $rainy = $cond['rain48'] >= 10; $poll = [];
  if ($r() < .16 + ($rainy ? .35 : 0) + ($summer ? .08 : 0)) {
    $pool = $rainy ? ['trouble', 'mousse', 'odeur', 'macro', 'plastique', 'rejet'] : ['plastique', 'megots', 'filets', 'algues', 'irisation', 'mousse', 'macro', 'animaux'];
    $n = 1 + ($r() < .35 ? 1 : 0);
    while (count($poll) < $n) { $k = pickL($r, $pool); if (!in_array($k, $poll)) $poll[] = $k; }
  }
  $pr = ['solaire' => $summer ? .85 : .3, 'parfum' => .38, 'hydratante' => .2, 'maquillage' => .07, 'essence' => .09, 'cigarette' => .11, 'engrais' => .025, 'peinture' => .02, 'autre' => .04];
  $prod = []; foreach ($pr as $k => $p) if ($r() < $p) $prod[] = $k;
  $swallow = $r() < .4 ? 0 : ($r() < .78 ? 1 : 2);
  $health = null;
  if ($r() < .74) {
    if ($r() < .05 + ($rainy ? .15 : 0) + ($swallow === 2 ? .06 : 0) + ($poll ? .04 : 0)) {
      $sym = []; $n = 1 + ($r() < .25 ? 1 : 0);
      while (count($sym) < $n) { $k = pickL($r, ['otite', 'otite', 'peau', 'peau', 'gastro', 'gastro', 'yeux', 'orl']); if (!in_array($k, $sym)) $sym[] = $k; }
      $health = ['ok' => false, 'sym' => $sym];
    } else $health = ['ok' => true, 'sym' => []];
  }
  $id = 'd' . base_convert((string)(int)floor($r() * 1e9), 10, 36) . str_replace('-', '', $ds);
  $act = pickW($r, ['surf' => 70, 'longboard' => 9, 'bodyboard' => 9, 'kite' => 4, 'windsurf' => 2, 'sup' => 4, 'nage' => 2]);
  $rating = 1 + (int)floor($r() * 5);
  $crowd = ['swimmers' => (int)jsRound($summer ? 15 + $r() * 160 : $r() * 8), 'riders' => (int)jsRound(3 + $r() * ($summer ? 55 : 25)), 'fishing' => $r() < .5 ? 0 : (int)jsRound($r() * 3), 'leisure' => (int)jsRound($r() * ($summer ? 6 : 1)), 'sailing' => (int)jsRound($r() * ($summer ? 4 : 1))];
  return ['id' => $id, 'uid' => $o['uid'], 'pseudo' => $o['pseudo'], 'spot' => $o['spot'], 'date' => $ds, 'start' => hhmm($start), 'end' => hhmm($start + $dur), 'dur' => $dur,
    'act' => $act, 'rating' => $rating, 'crowd' => $crowd, 'poll' => $poll, 'clean' => !$poll && $r() < .85, 'note' => '', 'prod' => $prod, 'swallow' => $swallow, 'cut' => $r() < .07,
    'health' => $health, 'cond' => $cond, 'demo' => true, 'ts' => dayMs($ds) + $start * 6e4];
}
function makeDemo(string $today): array {
  $r = new Rng(20201203); $out = []; $users = [];
  foreach (DEMO_NAMES as $i => $n) $users[] = ['uid' => 'demo-' . $i, 'pseudo' => $n, 'keep' => .2 + $r() * .8, 'fav' => pickW($r, SPOT_W)];
  for ($back = 365; $back >= 1; $back--) {
    $d = addDays($today, -$back); $n = (int)jsRound(MONTH_W[(int)substr($d, 5, 2) - 1] * (.6 + $r() * 1.4));
    for ($i = 0; $i < $n; $i++) { $u = pickL($r, $users); if ($r() > $u['keep']) continue; $out[] = demoSession($r, ['uid' => $u['uid'], 'pseudo' => $u['pseudo'], 'spot' => $r() < .6 ? $u['fav'] : pickW($r, SPOT_W), 'date' => $d]); }
  }
  foreach ([[1, 'cav', '17:10', 70, ['mousse', 'trouble'], 4], [1, 'cav', '18:05', 55, ['trouble'], 9], [1, 'cdb', '09:20', 80, ['plastique'], 2], [2, 'grav', '08:40', 95, [], 13], [2, 'lac', '16:00', 75, ['filets'], 21]] as [$b, $spot, $st, $dur, $poll, $ui]) {
    $s = demoSession($r, ['uid' => $users[$ui]['uid'], 'pseudo' => $users[$ui]['pseudo'], 'spot' => $spot, 'date' => addDays($today, -$b)]);
    $out[] = array_merge($s, ['start' => $st, 'end' => hhmm(toMin($st) + $dur), 'dur' => $dur, 'poll' => $poll, 'clean' => !$poll, 'health' => null, 'ts' => dayMs(addDays($today, -$b)) + toMin($st) * 6e4]);
  }
  $mine = ['cdb' => 5, 'cav' => 3, 'par' => 2, 'grav' => 2];
  for ($back = 330; $back >= 9; $back -= 8 + (int)floor($r() * 12)) $out[] = demoSession($r, ['uid' => 'demo-me', 'pseudo' => '', 'spot' => pickW($r, $mine), 'date' => addDays($today, -$back)]);
  $p = demoSession($r, ['uid' => 'demo-me', 'pseudo' => '', 'spot' => 'cdb', 'date' => addDays($today, -2)]);
  $out[] = array_merge($p, ['start' => '08:10', 'end' => '09:55', 'dur' => 105, 'poll' => ['mousse'], 'clean' => false, 'health' => null, 'ts' => dayMs(addDays($today, -2)) + 490 * 6e4]);
  usort($out, fn($a, $b) => $a['ts'] <=> $b['ts']);
  return $out;
}
// La démo est recalculée une fois par jour puis mise en cache.
function demoData(): array {
  static $demo = null;
  if ($demo !== null) return $demo;
  $file = DATA_DIR . '/demo-' . today() . '.ser';
  if (is_file($file)) { $demo = unserialize((string)file_get_contents($file)); if (is_array($demo)) return $demo; }
  $demo = makeDemo(today());
  foreach (glob(DATA_DIR . '/demo-*.ser') ?: [] as $old) @unlink($old);
  @file_put_contents($file, serialize($demo));
  return $demo;
}
