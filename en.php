<?php // Αγγλικές σελίδες (περιλαμβάνεται από το index.php): en = λίστα, enmatch = ανάλυση, enpast = αποτέλεσμα
if ($page === 'en'):
  $days = [];
  foreach (match_pages($data) as $t) if ($t['ts'] > time()) $days[gmdate('Y-m-d', $t['ts'])][] = $t;
  ksort($days); ?>
<div class="wrap page" style="max-width:860px">
  <h1>Football match analysis and goal predictions</h1>
  <p>Standings, form and season stats for upcoming matches in <?= count(LEAGUES) ?> European competitions, with the probability of Over 1.5, Over 2.5 and both teams to score.</p>
  <?php if (!$days): ?><div class="empty">No upcoming matches right now.</div><?php endif; ?>
  <?php foreach ($days as $d): usort($d, fn($x, $y) => [$x['ts'], -$x['conf']] <=> [$y['ts'], -$y['conf']]); ?>
  <h2><?= en_day($d[0]['ts']) ?></h2>
  <div class="pc">
  <?php foreach ($d as $t): ?>
    <a class="pc-r" href="<?= e(en_match_url($t)) ?>"><span><b><?= e(en_team($t['home']['n'])) ?> – <?= e(en_team($t['away']['n'])) ?></b><small><?= gmdate('H:i', $t['ts']) ?> UTC · <?= e($t['leagueName']) ?></small></span><span class="pc-m">Over 1.5 <?= $t['conf'] ?>%</span></a>
  <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
  <h2>How it works</h2>
  <p>We compare each team's goals scored and conceded this season with the league average, work out the expected goals for the match, and turn that into probabilities with a Poisson model. Every prediction is logged before kick-off and its result is published in our <a href="?p=results">track record (in Greek)</a>.</p>
</div>

<?php elseif ($page === 'enmatch'): $t = $M; $hn = en_team($t['home']['n']); $an = en_team($t['away']['n']); ?>
<div class="wrap page" style="max-width:860px">
  <div class="crumbs"><a href="<?= en_index_url() ?>">Match analysis</a> › <?= e($t['leagueName']) ?> › <?= e($hn) ?> – <?= e($an) ?></div>
  <h1><?= e($hn) ?> vs <?= e($an) ?>: prediction and analysis</h1>
  <p style="color:var(--mut)"><?= e($t['leagueName']) ?> · <?= gmdate('l j F Y, H:i', $t['ts']) ?> UTC (<?= date('H:i', $t['ts']) ?> in Greece) <?= str_replace(['Τελικό', 'Ημίχρ.'], ['FT', 'HT'], live_badge($t, 'o15')) ?></p>
  <div class="mhead">
    <?php foreach (['home' => 'Home', 'away' => 'Away'] as $s => $lb): $ps = team_pos($data, $t['league'], $t[$s]['id']); if ($s === 'away'): ?>
    <div class="vs"><b><?= gmdate('H:i', $t['ts']) ?></b>UTC, <?= en_day($t['ts']) ?></div><?php endif; ?>
    <div class="team <?= $s ?>"><?= crest($t[$s]) ?><div class="nm"><?= e(en_team($t[$s]['n'])) ?></div><div class="hint"><?= $lb ?><?= $ps ? ' · ' . an_ord($ps) : '' ?></div></div>
    <?php endforeach; ?>
  </div>
  <h2>Probabilities</h2>
  <div class="mb">
  <?php foreach (MARKETS as $k => $info): $x = $t['m'][$k]; $xt = tier($x['conf'], $k)[0]; ?>
    <div style="--p:<?= $x['conf'] ?>;--rc:<?= $x['conf'] < $info['min'] ? 'var(--mut)' : ['top' => 'var(--gold)', 'strong' => 'var(--acc)', 'good' => 'var(--blue)'][$xt] ?>"><b><?= MK_EN[$k] ?></b><div class="bar"><i></i></div><span class="pp"><?= $x['conf'] ?>%</span><small>Fair odds <?= number_format($x['fair'], 2) ?></small></div>
  <?php endforeach; ?></div>
  <?= analysis_html($data, $t, 'en') ?>
  <?php $others = array_values(array_filter(match_pages($data), fn($o) => $o['id'] !== $t['id'] && $o['ts'] > time() && $o['conf'] >= MIN_SHOW));
  $same = array_values(array_filter($others, fn($o) => date('Y-m-d', $o['ts']) === date('Y-m-d', $t['ts'])));
  if ($others = array_slice($same ?: $others, 0, 8)): ?>
  <h2>More matches</h2>
  <ul><?php foreach ($others as $o): ?><li><a href="<?= e(en_match_url($o)) ?>"><?= e(en_team($o['home']['n'])) ?> – <?= e(en_team($o['away']['n'])) ?></a> · <?= en_day($o['ts']) ?> · Over 1.5 <?= $o['conf'] ?>%</li><?php endforeach; ?></ul><?php endif; ?>
  <?= match_ld($t, 'en') ?>
</div>

<?php elseif ($page === 'enpast'): $fin = $P['status'] === 'FINISHED' && $P['hg'] !== null; $tr = load_tracked(); ?>
<div class="wrap page" style="max-width:860px">
  <div class="crumbs"><a href="<?= en_index_url() ?>">Match analysis</a> › <?= e(LEAGUES[$P['lg']] ?? '') ?> › Result</div>
  <h1><?= e(en_team($P['h']['n'])) ?> – <?= e(en_team($P['a']['n'])) ?><?= $fin ? ' <span style="color:var(--acc)">' . $P['hg'] . '-' . $P['ag'] . '</span>' : '' ?></h1>
  <p><?= e(LEAGUES[$P['lg']] ?? '') ?> · <?= gmdate('j F Y', $P['ts']) ?> · Full time</p>
  <?php $rows = ''; foreach (MK_EN as $k => $lb) if ($r = $tr[($k === 'o15' ? '' : "$k:") . $P['id']] ?? null) $rows .= "<tr><td>$lb</td><td>{$r['conf']}%</td><td>" . ($fin ? (market_hit($k, $P['hg'], $P['ag']) ? '✅ Yes' : '❌ No') : '–') . '</td></tr>';
  if ($rows): ?><h2>What we predicted</h2><table class="tbl"><tr><th>Market</th><th>Probability before kick-off</th><th>Happened</th></tr><?= $rows ?></table><?php endif; ?>
  <p><a href="<?= en_index_url() ?>">See upcoming matches</a></p>
</div>
<?php endif; ?>
