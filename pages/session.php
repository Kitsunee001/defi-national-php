<?php
// pages/session.php : chrono de session, debrief en 5 étapes (un formulaire par étape), récompense.

const WZ_TITLES = ['Ta session', 'Le spot', 'L’eau et le milieu', 'Toi aujourd’hui', 'On envoie ?'];
$chk = fn(bool $on) => $on ? ' checked' : '';

if ($ST['live']):
  $L = $ST['live']; $sp = spot($L['spot']); $m0 = (int)date('G', $L['t0']) * 60 + (int)date('i', $L['t0']); $c = condAt($sp['id'], date('Y-m-d', $L['t0']), $m0);
  $ecoule = time() - $L['t0'];
?>
<section class="band sea"><div class="wrap">
  <p class="muted">En session à</p><h1><?= e($sp['name']) ?></h1>
  <!-- Chrono sans JavaScript : PHP donne le temps écoulé, une animation CSS fait défiler les secondes, la page se recharge toutes les 30 s. -->
  <div class="clock" style="margin-top:18px" aria-label="Temps écoulé"><?= substr(clockTxt($ecoule), 0, 6) ?><span class="sec" style="--s:<?= $ecoule % 60 ?>"></span></div>
  <p class="muted" style="margin-top:6px">Départ à <?= hhmm($m0) ?>. Houle <?= fmt($c['wave'], 1) ?> m, <?= $c['period'] ?> s. Vent <?= $c['wind'] ?> km/h de <?= compass($c['windDir']) ?>. Eau <?= fmt($c['water'], 1) ?> °C.</p>
  <div class="chips" style="margin-top:24px">
    <?= bouton('endLive', icon('stop') . 'Je sors de l’eau', 'btn pri big') ?>
    <?= bouton('cancelLive', $ST['confirm'] === 'live' ? 'Confirmer l’annulation' : 'Annuler la session', 'btn on big') ?>
  </div>
  <p class="muted small" style="margin-top:16px">Tu peux quitter la page : le chrono est gardé sur le serveur et reprend à ton retour.</p>
</div></section>
<?php
elseif ($ST['draft']):
  $d = $ST['draft']; $st = max(0, min(4, (int)$d['step'])); $err = draftErr($d); $du = draftDur($d);
?>
<section class="band"><div class="wrap wz">
  <p class="muted">Debrief, étape <?= $st + 1 ?> sur 5. Toutes les questions après la première sont facultatives.</p>
  <h1 style="margin-top:4px"><?= WZ_TITLES[$st] ?></h1>
  <div class="wz-steps" aria-hidden="true"><?php foreach (WZ_TITLES as $i => $_): ?><i class="<?= $i <= $st ? 'on' : '' ?>"></i><?php endforeach; ?></div>
  <form method="post" action="index.php">
    <input type="hidden" name="step" value="<?= $st ?>"><input type="hidden" name="r" value="<?= e($here) ?>">
    <?php if ($st === 0): ?>
      <div class="q"><div class="row">
        <div class="field"><label for="dSpot">Spot</label><select id="dSpot" class="inp" name="spot"><?php foreach (SPOTS as $s): ?><option value="<?= $s['id'] ?>"<?= $s['id'] === $d['spot'] ? ' selected' : '' ?>><?= e($s['name'] . ', ' . $s['city']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="dDate">Date</label><input type="date" id="dDate" name="date" value="<?= e($d['date']) ?>" max="<?= today() ?>" required></div>
      </div></div>
      <div class="q"><div class="row">
        <div class="field"><label for="dStart">Début</label><input type="time" id="dStart" name="start" value="<?= e($d['start']) ?>" required></div>
        <div class="field"><label for="dEnd">Fin</label><input type="time" id="dEnd" name="end" value="<?= e($d['end']) ?>" required></div>
        <div class="field"><span style="font-weight:600;font-size:15px">Durée</span><output style="font:600 28px/44px var(--head)"><?= $du > 0 ? fmtDur($du) : '–' ?></output></div>
      </div>
      <p class="small" role="alert" style="color:var(--red);min-height:1.4em"><?= e($err) ?></p></div>
      <div class="q"><span class="lab">Activité</span><div class="chips"><?php foreach (ACTS as $k => $v): ?><label class="chip"><input type="radio" name="act" value="<?= $k ?>"<?= $chk($d['act'] === $k) ?>><span><?= e($v) ?></span></label><?php endforeach; ?></div></div>
      <div class="q"><span class="lab" id="rateLab">Qualité des vagues</span>
        <div class="stars" role="radiogroup" aria-labelledby="rateLab">
          <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="r<?= $i ?>" name="rating" value="<?= $i ?>"<?= $chk($d['rating'] === $i) ?>><label for="r<?= $i ?>" title="<?= $i ?> sur 5"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= ICON['star'] ?>"/></svg><span class="sr"><?= $i ?> sur 5</span></label><?php endfor; ?>
        </div></div>
    <?php elseif ($st === 1): ?>
      <p class="muted" style="margin-top:12px">Un coup d’œil en sortant de l’eau suffit : une estimation vaut mieux que rien.</p>
      <div class="q"><?php foreach (CROWD as $k => $v): ?>
        <label class="stepper"><span><?= e($v) ?></span><input type="number" class="nb" name="crowd[<?= $k ?>]" min="0" max="9999" step="1" value="<?= (int)$d['crowd'][$k] ?>"></label>
      <?php endforeach; ?>
        <label class="check"><input type="checkbox" name="crowdZero" value="1"<?= $chk($d['crowdDone'] && !array_sum($d['crowd'])) ?>> J’ai compté : personne à l’eau</label>
      </div>
    <?php elseif ($st === 2): ?>
      <div class="q"><span class="lab">Pollution visible pendant la session</span>
        <div class="chips"><label class="chip ok"><input type="checkbox" name="clean" value="1"<?= $chk($d['clean']) ?>><span>Rien d’anormal</span></label><?php foreach (POLLS as $k => $v): ?><label class="chip"><input type="checkbox" name="poll[]" value="<?= $k ?>"<?= $chk(in_array($k, $d['poll'], true)) ?>><span><?= e($v) ?></span></label><?php endforeach; ?></div>
        <p class="muted small">Si tu coches une pollution, « Rien d’anormal » est ignoré.</p></div>
      <div class="q"><span class="lab">As-tu bu la tasse ?</span><div class="seg" role="radiogroup" aria-label="Eau avalée"><?php foreach (SWALLOW as $i => $v): ?><label><input type="radio" name="swallow" value="<?= $i ?>"<?= $chk($d['swallow'] === $i) ?>><span><?= $v ?></span></label><?php endforeach; ?></div></div>
      <div class="q"><span class="lab">Coupure ou plaie ouverte</span><div class="chips"><label class="chip"><input type="checkbox" name="cut" value="1"<?= $chk($d['cut']) ?>><span>Oui, j’avais une plaie</span></label></div><p class="muted small">L’eau avalée et les plaies sont les principales portes d’entrée des bactéries.</p></div>
      <div class="q field"><label for="dNote">Une remarque (facultatif)</label><textarea id="dNote" name="note" maxlength="280" placeholder="Odeur près de l’émissaire, sac plastique au line-up…"><?= e($d['note']) ?></textarea></div>
    <?php elseif ($st === 3): $p = $d['prod']; ?>
      <p class="muted" style="margin-top:12px">Ces produits finissent dans l’eau ou sur ta peau. Ils aident à interpréter les analyses chimiques.</p>
      <div class="q"><span class="lab">Utilisés aujourd’hui</span><div class="chips"><label class="chip ok"><input type="checkbox" name="prodNone" value="1"<?= $chk(is_array($p) && !$p) ?>><span>Aucun</span></label><?php foreach (PRODS as $k => $v): ?><label class="chip"><input type="checkbox" name="prod[]" value="<?= $k ?>"<?= $chk(is_array($p) && in_array($k, $p, true)) ?>><span><?= e($v) ?></span></label><?php endforeach; ?></div></div>
    <?php else:
      $none = '<span class="muted">non renseigné</span>';
      $xp = xpOf(['dur' => $du, 'date' => $d['date'], 'crowd' => $d['crowdDone'] ? $d['crowd'] : null, 'clean' => $d['clean'], 'poll' => $d['poll'], 'prod' => $d['prod'], 'swallow' => $d['swallow'], 'health' => null]);
      $rows = [
        ['Spot', e(spotName($d['spot']) . ', ' . spot($d['spot'])['city'])],
        ['Date', e(longDate($d['date']))],
        ['Horaires', e($d['start'] . ' à ' . $d['end']) . ' (' . fmtDur($du) . ')'],
        ['Activité', e(nameOf(ACTS, $d['act'])) . ($d['rating'] ? ', vagues ' . $d['rating'] . '/5' : '')],
        ['Fréquentation', $d['crowdDone'] ? e(implode(', ', array_map(fn($k, $v) => $d['crowd'][$k] . ' ' . strtolower($v), array_keys(CROWD), CROWD))) : $none],
        ['Pollution', $d['clean'] ? 'Rien d’anormal' : ($d['poll'] ? e(implode(', ', array_map(fn($k) => nameOf(POLLS, $k), $d['poll']))) : $none)],
        ['Eau avalée', $d['swallow'] === null ? $none : SWALLOW[$d['swallow']] . ($d['cut'] ? ', plaie ouverte' : '')],
        ['Produits', is_array($d['prod']) ? ($d['prod'] ? e(implode(', ', array_map(fn($k) => nameOf(PRODS, $k), $d['prod']))) : 'Aucun') : $none],
      ];
      if (trim($d['note']) !== '') $rows[] = ['Remarque', e($d['note'])];
    ?>
      <dl class="dl" style="margin-top:20px"><?php foreach ($rows as [$k, $v]): ?><dt><?= $k ?></dt><dd><?= $v ?></dd><?php endforeach; ?></dl>
      <div class="card" style="margin-top:22px"><div class="card-head"><h3>+<?= $xp ?> XP</h3><?= inSeason($d['date']) ? '' : '<span class="pill neu">Bonus hors saison +50 %</span>' ?></div>
        <p class="muted small">Les conditions (houle, vent, marée, pluie sur 48 h, température de l’eau) sont ajoutées automatiquement. Ton pseudo et cette session seront enregistrés sur le serveur et visibles dans l’onglet Association.</p></div>
    <?php endif; ?>
    <div class="wz-nav">
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <?php if ($st): ?><button class="btn" name="a" value="wzBack" formnovalidate><?= icon('left') ?>Retour</button><?php endif; ?>
        <button class="btn" name="a" value="cancelDraft" formnovalidate><?= $ST['confirm'] === 'draft' ? 'Confirmer : tout effacer' : 'Abandonner' ?></button>
      </div>
      <?php if ($st < 4): ?>
        <button class="btn pri" name="a" value="wzNext">Suivant<?= icon('right') ?></button>
      <?php else: ?>
        <button class="btn pri big" name="a" value="submit"><?= icon('check') ?>Envoyer ma session</button>
      <?php endif; ?>
    </div>
  </form>
</div></section>
<?php
elseif ($ST['done']):
  $D = $ST['done']; $xp = array_sum(array_map('xpOf', sessionsMine())); $lv = levelOf($xp);
  $prog = $lv['to'] ? (int)round(($xp - $lv['from']) / ($lv['to'] - $lv['from']) * 100) : 100; $B = badges();
?>
<section class="band sea"><div class="wrap">
  <p class="muted">Session enregistrée</p><h1>+<?= $D['xp'] ?> XP, merci !</h1>
  <p class="muted" style="margin-top:8px;max-width:62ch"><?= fmtDur($D['dur']) ?> à <?= e(spotName($D['spot'])) ?><?= $D['off'] ? ', hors saison balnéaire, quand aucun contrôle officiel n’a lieu' : '' ?>.<?= $D['poll'] ? ' Ton signalement apparaît dans l’onglet Spots.' : '' ?></p>
  <div style="max-width:520px;margin-top:22px"><div style="display:flex;justify-content:space-between;gap:12px;font-weight:600"><span><?= e($lv['name']) ?></span><span><?= $lv['to'] ? fmt($lv['to'] - $xp) . ' XP avant ' . e($lv['next']) : 'Niveau maximum' ?></span></div><div class="xpbar grow" style="margin-top:8px;background:var(--onl)"><i style="--w:<?= $prog ?>%"></i></div></div>
  <?php if ($D['badges']): ?>
    <h2 style="margin-top:26px">Nouveau badge</h2><div class="badges" style="margin-top:12px;color:var(--ink)"><?php foreach ($D['badges'] as $id): ?><div class="badge"><span class="med"><?= icon(BADGE_IC[$id] ?? 'star') ?></span><span><b><?= e($B[$id][0]) ?></b><small><?= e($B[$id][1]) ?></small></span></div><?php endforeach; ?></div>
  <?php endif; ?>
  <div class="chips" style="margin-top:26px"><a class="btn pri" href="<?= url(['page' => 'carnet']) ?>">Voir mon carnet</a><?= bouton('doneOk', 'Retour aux spots', 'btn on') ?></div>
  <p class="muted small" style="margin-top:14px">Dans 12 h, on te demandera si tu as eu des symptômes.</p>
</div></section>
<?php
else:
  $sp = spot($ST['spot']); $n = count(myReal());
?>
<section class="band sea"><div class="wrap">
  <h1>Nouvelle session</h1>
  <p class="muted" style="margin-top:8px;max-width:62ch">Lance le chrono en entrant dans l’eau, ou ajoute une session passée. Le debrief prend une minute et remplace la fiche papier : durée, fréquentation, pollution visible, produits utilisés.</p>
  <div class="choices">
    <?= bouton('startLive', icon('play') . '<b>Je pars à l’eau</b><span>Chrono lancé à ' . e($sp['name']) . '. Le spot se change dans l’onglet Spots.</span>', 'choice', ['spot' => $sp['id']]) ?>
    <?= bouton('manual', icon('plus') . '<b>J’ajoute une session passée</b><span>Date, horaires et observations, à remplir maintenant.</span>', 'choice') ?>
  </div>
</div></section>
<section class="band"><div class="wrap grid2">
  <div class="card"><h2>Pourquoi chaque session compte</h2><p style="margin-top:8px">En Europe, la qualité des eaux de baignade n’est surveillée qu’en saison estivale. Les surfeurs sont à l’eau toute l’année. Tes sessions donnent la fréquence, la durée d’exposition et l’état du milieu qui manquent pour défendre une surveillance toute l’année.</p></div>
  <div class="card"><h2>Ce qui est partagé</h2><p style="margin-top:8px">Ton pseudo et tes sessions sont enregistrés sur le serveur et agrégés dans l’onglet Association.</p><p class="muted small" style="margin-top:8px"><?= $n ? $n . ' session' . ($n > 1 ? 's' : '') . ' enregistrée' . ($n > 1 ? 's' : '') . ' par toi.' : 'Aucune session enregistrée par toi pour l’instant.' ?></p></div>
</div></section>
<?php endif;
