<?php
// store.php : état de l'utilisateur (session PHP), base des sessions (fichier JSON), messages flash, utilitaires d'affichage.

date_default_timezone_set('Europe/Paris');
define('DATA_DIR', dirname(__DIR__) . '/data');
if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0775, true);
define('DB_FILE', DATA_DIR . '/sessions.json');

// ---------- affichage ----------
function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function fmt($n, int $d = 0): string { return number_format((float)$n, $d, ',', "\u{202F}"); }
function pct($a, $b): int { return $b ? (int)jsRound($a / $b * 100) : 0; }
function fmtDur($m): string { $m = (int)jsRound((float)$m); $h = intdiv($m, 60); $r = $m % 60; return $h ? $h . ' h' . ($r ? ' ' . pad($r) : '') : $r . ' min'; }
function hoursTxt($m): string { return fmt($m / 60, $m < 600 ? 1 : 0) . ' h'; }
function clockTxt(int $s): string { $s = max(0, $s); return pad(intdiv($s, 3600)) . ':' . pad(intdiv($s, 60) % 60) . ':' . pad($s % 60); }
function url(array $q = []): string { return 'index.php' . ($q ? '?' . http_build_query($q) : ''); }

const ICON = [
  'wave' => 'M2 9c2-2 4-2 6 0s4 2 6 0 4-2 6 0M2 15c2-2 4-2 6 0s4 2 6 0 4-2 6 0', 'play' => 'M7 4l13 8-13 8z', 'plus' => 'M12 5v14M5 12h14', 'minus' => 'M5 12h14',
  'check' => 'M5 12l5 5 9-10', 'alert' => 'M12 3l10 18H2zM12 10v4M12 17.5v.5', 'flag' => 'M5 21V4M5 4h11l-2 4 2 4H5', 'drop' => 'M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z',
  'heart' => 'M3 12h4l2-4 3 8 2-4h7', 'star' => 'M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3l-5.6 2.9 1.1-6.2L3 9.6l6.2-.9z',
  'trash' => 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3', 'download' => 'M12 4v11M7 10l5 5 5-5M5 20h14', 'copy' => 'M8 8h12v12H8zM4 16V4h12',
  'sun' => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4',
  'snow' => 'M12 2v20M4 6l16 12M20 6L4 18', 'map' => 'M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11zM12 8a2 2 0 1 0 0 4 2 2 0 0 0 0-4z',
  'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z', 'timer' => 'M12 5a8 8 0 1 0 0 16 8 8 0 0 0 0-16zM12 9v4l2.5 2M9 2h6',
  'calendar' => 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4', 'left' => 'M15 6l-6 6 6 6', 'right' => 'M9 6l6 6-6 6', 'stop' => 'M7 7h10v10H7z', 'x' => 'M6 6l12 12M18 6L6 18',
];
function icon(string $n, string $cls = 'ic'): string { return '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true"><path d="' . ICON[$n] . '"/></svg>'; }

// ---------- état de l'utilisateur : session PHP + cookie d'identité longue durée ----------
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
if (empty($_SESSION['uid'])) {
  $c = $_COOKIE['sv_uid'] ?? '';
  $_SESSION['uid'] = preg_match('/^u-[a-z0-9]{10}$/', $c) ? $c : 'u-' . substr(bin2hex(random_bytes(8)), 0, 10);
  $_SESSION['pseudo'] = couper((string)($_COOKIE['sv_pseudo'] ?? ''), 0, 40);
}
setcookie('sv_uid', $_SESSION['uid'], ['expires' => time() + 400 * 86400, 'httponly' => true, 'samesite' => 'Lax']);
$_SESSION += ['spot' => 'cdb', 'demo' => true, 'intro' => true, 'live' => null, 'draft' => null, 'done' => null, 'follow' => [], 'confirm' => null,
  'showAll' => false, 'assoc' => ['days' => 365, 'spot' => 'all'], 'flash' => null, 'pseudo' => ''];
if (!isset(SPOTS[$_SESSION['spot']])) $_SESSION['spot'] = 'cdb';
$ST = &$_SESSION;

function flash(string $msg): void { $_SESSION['flash'] = $msg; }

// ---------- base partagée : un fichier JSON verrouillé pendant l'écriture ----------
function dbRead(): array {
  if (!is_file(DB_FILE)) return [];
  $j = json_decode((string)file_get_contents(DB_FILE), true);
  return is_array($j) ? $j : [];
}
function dbWrite(callable $change): void {
  $f = fopen(DB_FILE, 'c+');
  flock($f, LOCK_EX);
  $all = json_decode((string)stream_get_contents($f), true) ?: [];
  $all = array_values($change($all));
  ftruncate($f, 0); rewind($f);
  fwrite($f, json_encode($all, JSON_UNESCAPED_UNICODE));
  fflush($f); flock($f, LOCK_UN); fclose($f);
}

// Nettoie et valide un enregistrement venu du formulaire (même contrat que cleanRec en JS).
function cleanRec(array $s, string $uid, string $pseudo): ?array {
  if (!isset(SPOTS[$s['spot'] ?? '']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $s['date'] ?? '')) return null;
  $int = fn($v, $max) => max(0, min($max, (int)jsRound((float)$v)));
  $arr = fn($v, $keys) => is_array($v) ? array_values(array_filter($v, fn($k) => isset($keys[$k]))) : [];
  $tm = fn($v) => preg_match('/^\d{2}:\d{2}$/', (string)$v) ? $v : '00:00';
  $c = $s['crowd'] ?? [];
  return ['id' => couper((string)($s['id'] ?? ''), 0, 40) ?: $s['date'] . '-' . bin2hex(random_bytes(3)), 'uid' => $uid, 'pseudo' => couper($pseudo, 0, 40),
    'spot' => $s['spot'], 'date' => $s['date'], 'start' => $tm($s['start'] ?? ''), 'end' => $tm($s['end'] ?? ''), 'dur' => $int($s['dur'] ?? 0, 1440),
    'act' => isset(ACTS[$s['act'] ?? '']) ? $s['act'] : 'surf', 'rating' => $int($s['rating'] ?? 0, 5),
    'crowd' => ['swimmers' => $int($c['swimmers'] ?? 0, 9999), 'riders' => $int($c['riders'] ?? 0, 9999), 'fishing' => $int($c['fishing'] ?? 0, 999), 'leisure' => $int($c['leisure'] ?? 0, 999), 'sailing' => $int($c['sailing'] ?? 0, 999)],
    'poll' => $arr($s['poll'] ?? [], POLLS), 'clean' => !empty($s['clean']), 'note' => couper((string)($s['note'] ?? ''), 0, 280),
    'prod' => is_array($s['prod'] ?? null) ? $arr($s['prod'], PRODS) : null, 'swallow' => in_array($s['swallow'] ?? null, [0, 1, 2], true) ? $s['swallow'] : null, 'cut' => !empty($s['cut']),
    'health' => is_array($s['health'] ?? null) ? ['ok' => !empty($s['health']['ok']), 'sym' => $arr($s['health']['sym'] ?? [], SYMS)] : null,
    'cond' => array_map('floatval', array_intersect_key($s['cond'] ?? [], array_flip(['wave', 'period', 'wind', 'windDir', 'water', 'rain48', 'coef', 'tide']))) + ['wave' => 0, 'period' => 0, 'wind' => 0, 'windDir' => 0, 'water' => 0, 'rain48' => 0, 'coef' => 0, 'tide' => 0],
    'demo' => false, 'ts' => (float)($s['ts'] ?? dayMs($s['date']))];
}

// ---------- accès aux sessions ----------
function myUid(): string { return $_SESSION['uid']; }
function realAll(): array { static $all = null; return $all ??= dbRead(); }
function sessionsAll(): array {
  if (!$_SESSION['demo']) return realAll();
  $hd = $_SESSION['hDemo'] ?? [];
  $demo = array_map(fn($s) => isset($hd[$s['id']]) ? array_merge($s, ['health' => $hd[$s['id']]]) : $s, demoData());
  return array_merge($demo, realAll());
}
function isMine(array $s): bool { return $s['uid'] === 'demo-me' || $s['uid'] === myUid(); }
function sessionsMine(): array { return array_values(array_filter(sessionsAll(), 'isMine')); }
function myReal(): array { return array_values(array_filter(realAll(), fn($s) => $s['uid'] === myUid())); }
function pseudoOf(array $s): string { return isMine($s) ? ($_SESSION['pseudo'] ?: 'Toi') : ($s['pseudo'] ?: 'Surfeur·euse'); }
function findSession(string $id): ?array { foreach (sessionsAll() as $s) if ($s['id'] === $id) return $s; return null; }

function setHealth(string $id, array $health): void {
  if (str_starts_with($id, 'd')) { $_SESSION['hDemo'][$id] = $health; } // séance de démo : réponse gardée dans la session PHP
  else dbWrite(fn($all) => array_map(fn($s) => $s['id'] === $id && $s['uid'] === myUid() ? array_merge($s, ['health' => $health]) : $s, $all));
  unset($_SESSION['follow'][$id]);
  flash('Merci, suivi santé enregistré (+15 XP).');
}
function pendingFollow(): array {
  $now = nowMs();
  $l = array_filter(sessionsMine(), fn($s) => empty($s['health']) && $now - $s['ts'] > 12 * 36e5 && $now - $s['ts'] < 8 * 864e5);
  usort($l, fn($a, $b) => $b['ts'] <=> $a['ts']);
  return array_values($l);
}
