<?php
// actions.php : tout ce que faisaient les boutons JS (ACT.*), traité côté serveur.
// Chaque action renvoie l'URL où rediriger, ou null pour revenir à la page d'où vient le formulaire.

function blankDraft(string $spot, string $date, int $s, int $e): array {
  return ['spot' => $spot, 'date' => $date, 'start' => hhmm($s), 'end' => hhmm($e), 'act' => 'surf', 'rating' => 0, 'crowd' => array_fill_keys(array_keys(CROWD), 0),
    'crowdDone' => false, 'poll' => [], 'clean' => false, 'note' => '', 'prod' => null, 'swallow' => null, 'cut' => false, 'step' => 0];
}
function draftDur(array $d): int { return toMin($d['end']) - toMin($d['start']); }
function draftErr(array $d): string {
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['date']) || $d['date'] > today()) return 'Choisis une date qui n’est pas dans le futur.';
  $du = draftDur($d);
  if ($du <= 0) return 'L’heure de fin doit suivre l’heure de début.';
  if ($du > 720) return 'Plus de 12 h dans l’eau ? Vérifie les heures.';
  return '';
}
// Enregistre dans le brouillon les champs de l'étape du questionnaire qui vient d'être envoyée.
function lireEtape(array &$d): void {
  $P = $_POST; $only = fn($v, $keys) => array_values(array_intersect(array_map('strval', (array)$v), array_keys($keys)));
  switch ((int)($P['step'] ?? -1)) {
    case 0:
      if (isset(SPOTS[$P['spot'] ?? ''])) $d['spot'] = $P['spot'];
      foreach (['date', 'start', 'end'] as $k) if (isset($P[$k])) $d[$k] = couper((string)$P[$k], 0, 10);
      if (isset(ACTS[$P['act'] ?? ''])) $d['act'] = $P['act'];
      $d['rating'] = max(0, min(5, (int)($P['rating'] ?? 0)));
      break;
    case 1:
      foreach (CROWD as $k => $_) $d['crowd'][$k] = max(0, min(9999, (int)($P['crowd'][$k] ?? 0)));
      $d['crowdDone'] = array_sum($d['crowd']) > 0 || !empty($P['crowdZero']);
      break;
    case 2:
      $d['poll'] = $only($P['poll'] ?? [], POLLS);
      $d['clean'] = !$d['poll'] && !empty($P['clean']);
      $d['swallow'] = isset($P['swallow']) && in_array((int)$P['swallow'], [0, 1, 2], true) ? (int)$P['swallow'] : null;
      $d['cut'] = !empty($P['cut']);
      $d['note'] = couper(trim((string)($P['note'] ?? '')), 0, 280);
      break;
    case 3:
      $p = $only($P['prod'] ?? [], PRODS);
      $d['prod'] = $p ?: (!empty($P['prodNone']) ? [] : null);
      break;
  }
}

function agir(string $a): ?string {
  global $ST;
  $id = (string)($_POST['id'] ?? '');
  switch ($a) {
    case 'startLive':
      $ST['live'] = ['spot' => isset(SPOTS[$_POST['spot'] ?? '']) ? $_POST['spot'] : $ST['spot'], 't0' => time()];
      $ST['done'] = null; $ST['confirm'] = null;
      flash('Chrono lancé. Bonne session !');
      return url(['page' => 'session']);
    case 'endLive':
      if (!$ST['live']) return null;
      $t0 = $ST['live']['t0']; $s = (int)date('G', $t0) * 60 + (int)date('i', $t0);
      $e = min(1439, $s + max(5, (int)round((time() - $t0) / 60)));
      $ST['draft'] = blankDraft($ST['live']['spot'], date('Y-m-d', $t0), $s, $e);
      $ST['live'] = null; $ST['confirm'] = null;
      return url(['page' => 'session']);
    case 'cancelLive':
      if ($ST['confirm'] !== 'live') { $ST['confirm'] = 'live'; return null; }
      $ST['confirm'] = null; $ST['live'] = null;
      return null;
    case 'manual':
      $e = max(90, intdiv(nowMin(), 5) * 5);
      $ST['draft'] = blankDraft($ST['spot'], today(), $e - 90, $e); $ST['done'] = null;
      return url(['page' => 'session']);
    case 'cancelDraft':
      if ($ST['confirm'] !== 'draft') { $ST['confirm'] = 'draft'; return null; }
      $ST['confirm'] = null; $ST['draft'] = null;
      return null;
    case 'wzNext': case 'wzBack': // étape suivante / précédente du debrief : on garde d'abord les réponses de l'étape
      if (!$ST['draft']) return null;
      lireEtape($ST['draft']);
      $to = max(0, min(4, $ST['draft']['step'] + ($a === 'wzNext' ? 1 : -1)));
      if ($to > $ST['draft']['step'] && draftErr($ST['draft'])) $to = 0;
      $ST['draft']['step'] = $to; $ST['confirm'] = null;
      return url(['page' => 'session']);
    case 'submit':
      $d = $ST['draft'];
      if (!$d) return null;
      if (draftErr($d)) { $ST['draft']['step'] = 0; return url(['page' => 'session']); }
      $m0 = toMin($d['start']);
      $rec = cleanRec(['id' => 's' . base_convert((string)time(), 10, 36) . bin2hex(random_bytes(2)), 'spot' => $d['spot'], 'date' => $d['date'], 'start' => $d['start'], 'end' => $d['end'],
        'dur' => draftDur($d), 'act' => $d['act'], 'rating' => $d['rating'], 'crowd' => $d['crowdDone'] ? $d['crowd'] : [], 'poll' => $d['poll'], 'clean' => $d['clean'],
        'note' => $d['note'], 'prod' => $d['prod'], 'swallow' => $d['swallow'], 'cut' => $d['cut'], 'health' => null, 'cond' => condAt($d['spot'], $d['date'], $m0),
        'ts' => dayMs($d['date']) + $m0 * 6e4], myUid(), $ST['pseudo']);
      $B = badges(); $had = array_keys(array_filter($B, fn($b) => $b[2](sessionsMine())));
      dbWrite(fn($all) => array_merge($all, [$rec]));
      $mine = array_merge(sessionsMine(), [$rec]);
      $ST['done'] = ['xp' => xpOf($rec), 'off' => !inSeason($rec['date']), 'spot' => $rec['spot'], 'dur' => $rec['dur'], 'poll' => count($rec['poll']),
        'badges' => array_values(array_diff(array_keys(array_filter($B, fn($b) => $b[2]($mine))), $had))];
      $ST['draft'] = null;
      return url(['page' => 'session']);
    case 'doneOk':
      $ST['done'] = null;
      return url(['page' => 'spots']);
    case 'hideIntro':
      $ST['intro'] = false;
      return null;
    case 'demo':
      $ST['demo'] = !$ST['demo'];
      return null;
    case 'pseudo':
      $p = couper(trim(strip_tags((string)($_POST['pseudo'] ?? ''))), 0, 40);
      $ST['pseudo'] = $p;
      setcookie('sv_pseudo', $p, ['expires' => time() + 400 * 86400, 'samesite' => 'Lax']);
      dbWrite(fn($all) => array_map(fn($s) => $s['uid'] === myUid() ? array_merge($s, ['pseudo' => $p]) : $s, $all));
      flash('Pseudo enregistré.');
      return null;
    case 'fOk': setHealth($id, ['ok' => true, 'sym' => []]); return null;
    case 'fOpen': $ST['follow'][$id] = true; return null;
    case 'fCancel': unset($ST['follow'][$id]); return null;
    case 'fSend':
      $sym = array_values(array_intersect((array)($_POST['sym'] ?? []), array_keys(SYMS)));
      if (!$sym) { flash('Coche au moins un symptôme.'); return null; }
      setHealth($id, ['ok' => false, 'sym' => $sym]);
      return null;
    case 'delSession':
      if ($ST['confirm'] !== 'del:' . $id) { $ST['confirm'] = 'del:' . $id; return null; }
      $ST['confirm'] = null;
      dbWrite(fn($all) => array_filter($all, fn($s) => !($s['id'] === $id && $s['uid'] === myUid())));
      flash('Session supprimée.');
      return url(['page' => 'carnet']);
  }
  return null;
}
