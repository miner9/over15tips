<?php
// Ανάλυση αγώνα (ελληνικά + αγγλικά) από βαθμολογία, φόρμα και στατιστικά σεζόν.
// Κάθε πρόταση βγαίνει από τα δεδομένα· ό,τι δεν έχουμε (τραυματισμοί, ενδεκάδες) δεν αναφέρεται.
require_once __DIR__ . '/lib.php';

const EN_SINCE = '2027-01-01'; // από πότε υπάρχουν αγγλικές σελίδες (για τις σελίδες αποτελεσμάτων)
const TEAMS_EN = ['Barça' => 'Barcelona', 'Atleti' => 'Atlético Madrid', 'Athletic' => 'Athletic Bilbao', 'Brighton Hove' => 'Brighton',
    'Como 1907' => 'Como', 'Nottingham' => 'Nottingham Forest', 'Preston NE' => 'Preston', 'Santander' => 'Racing Santander'];
const MK_EN = ['o15' => 'Over 1.5', 'o25' => 'Over 2.5', 'gg' => 'Both teams to score'];

function en_team(string $n): string { return TEAMS_EN[$n] ?? $n; }
function en_index_url(): string { return is_static() ? '/en/' : '?p=en'; }
function en_match_url(array $t): string { return is_static() ? '/en/match/' . match_slug($t) : '?p=enmatch&id=' . $t['id']; }
function en_day(int $ts): string {
    $d = gmdate('Y-m-d', $ts);
    return $d === gmdate('Y-m-d') ? 'Today' : ($d === gmdate('Y-m-d', time() + 86400) ? 'Tomorrow' : gmdate('D j M', $ts));
}
/** Αγώνες που έχουν δική τους σελίδα: τουλάχιστον μία αγορά πάνω από το ελάχιστο. */
function match_pages(array $data): array {
    return array_values(array_filter(analyse($data, 'all', null, true), function ($t) {
        foreach (MARKETS as $k => $info) if ($t['m'][$k]['conf'] >= $info['min']) return true;
        return false;
    }));
}

/* ---------- Στοιχεία ---------- */

function an_rec(): array { return ['n' => 0, 'w' => 0, 'd' => 0, 'l' => 0, 'gf' => 0, 'ga' => 0, 'cs' => 0, 'fts' => 0, 'o15' => 0, 'o25' => 0, 'gg' => 0]; }
function an_add(array &$r, int $f, int $a): void {
    $r['n']++; $r['gf'] += $f; $r['ga'] += $a;
    $r[$f > $a ? 'w' : ($f === $a ? 'd' : 'l')]++;
    if ($a === 0) $r['cs']++;
    if ($f === 0) $r['fts']++;
    foreach (['o15', 'o25', 'gg'] as $k) if (market_hit($k, $f, $a)) $r[$k]++;
}

/** Στοιχεία μιας ομάδας πριν από τη σέντρα. Σεζόν/έδρα: μόνο αυτή η διοργάνωση. Φόρμα: $pool. */
function an_team(array $data, array $pool, string $code, int $id, string $utc): array {
    $S = an_rec(); $sp = ['H' => an_rec(), 'A' => an_rec()];
    foreach ($data['leagues'][$code] as $m) {
        if ($m['status'] !== 'FINISHED' || $m['hg'] === null || $m['utc'] >= $utc) continue;
        if ($m['h']['id'] === $id) { an_add($S, $m['hg'], $m['ag']); an_add($sp['H'], $m['hg'], $m['ag']); }
        elseif ($m['a']['id'] === $id) { an_add($S, $m['ag'], $m['hg']); an_add($sp['A'], $m['ag'], $m['hg']); }
    }
    $last = team_last3($pool, $id, $utc, 10);
    $res = array_map(fn($g) => $g['gf'] <=> $g['ga'], $last);
    $run = function (callable $ok) use ($res) { $n = 0; foreach ($res as $r) { if (!$ok($r)) break; $n++; } return $n; };
    $F = an_rec(); foreach (array_slice($last, 0, 5) as $g) an_add($F, $g['gf'], $g['ga']);
    $row = null; foreach ($data['tables'][$code] ?? [] as $r) if ($r['id'] === $id && $r['pg'] > 0) $row = $r;
    return ['S' => $S, 'sp' => $sp, 'last' => array_slice($last, 0, 5), 'F' => $F, 'fp' => 3 * $F['w'] + $F['d'], 'row' => $row,
        'run' => ['win' => $run(fn($r) => $r > 0), 'lose' => $run(fn($r) => $r < 0), 'unb' => $run(fn($r) => $r >= 0), 'nowin' => $run(fn($r) => $r <= 0)]];
}

function match_facts(array $data, array $t): array {
    $code = $t['league']; $utc = gmdate('Y-m-d\TH:i:s\Z', $t['ts']);
    $pool = $code === 'CL' ? array_merge(...array_values($data['leagues'])) : $data['leagues'][$code];
    $h2h = [];
    foreach ($data['leagues'][$code] as $m) {
        $ids = [$m['h']['id'], $m['a']['id']];
        if ($m['status'] === 'FINISHED' && $m['hg'] !== null && $m['utc'] < $utc && in_array($t['home']['id'], $ids, true) && in_array($t['away']['id'], $ids, true)) $h2h[] = $m;
    }
    return ['H' => an_team($data, $pool, $code, $t['home']['id'], $utc), 'A' => an_team($data, $pool, $code, $t['away']['id'], $utc), 'h2h' => $h2h, 'teams' => count($data['tables'][$code] ?? [])];
}

/* ---------- Κείμενο ---------- */

function an_ord(int $n): string { return $n . ($n % 100 >= 11 && $n % 100 <= 13 ? 'th' : (['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th')); }
function an_pl(int $n, string $one, string $many): string { return $n . ' ' . ($n === 1 ? $one : $many); }
function an_f(int $sum, int $n): string { return number_format($n ? $sum / $n : 0, 1); }
function an_wdl(array $r, bool $el): string { // μόνο ό,τι δεν είναι μηδέν: «3 νίκες και 2 ισοπαλίες»
    $w = $el ? ['w' => ['νίκη', 'νίκες'], 'd' => ['ισοπαλία', 'ισοπαλίες'], 'l' => ['ήττα', 'ήττες']] : ['w' => ['win', 'wins'], 'd' => ['draw', 'draws'], 'l' => ['defeat', 'defeats']];
    $p = [];
    foreach ($w as $k => [$one, $many]) if ($r[$k]) $p[] = an_pl($r[$k], $one, $many);
    $last = array_pop($p);
    return ($p ? implode(', ', $p) . ($el ? ' και ' : ' and ') : '') . $last;
}
/** Σταθερή επιλογή διατύπωσης ανά αγώνα, ώστε οι σελίδες να μη διαβάζονται όλες ίδιες. */
function an_pick(int $id, string $salt, array $v): string { return $v[crc32($id . $salt) % count($v)]; }

function an_streak(array $r, string $name, bool $el): string {
    if ($r['win'] >= 3)   return $el ? " Η $name τρέχει σερί {$r['win']}" . ($r['win'] === 10 ? '+' : '') . ' νικών.' : " $name are on a run of {$r['win']}" . ($r['win'] === 10 ? '+' : '') . ' straight wins.';
    if ($r['lose'] >= 3)  return $el ? " Η $name μετρά {$r['lose']}" . ($r['lose'] === 10 ? '+' : '') . ' συνεχόμενες ήττες.' : " $name have lost {$r['lose']}" . ($r['lose'] === 10 ? '+' : '') . ' in a row.';
    if ($r['unb'] >= 5)   return $el ? " Η $name είναι αήττητη εδώ και {$r['unb']}" . ($r['unb'] === 10 ? '+' : '') . ' αγώνες.' : " $name are unbeaten in {$r['unb']}" . ($r['unb'] === 10 ? '+' : '') . '.';
    if ($r['nowin'] >= 4) return $el ? " Η $name δεν έχει κερδίσει στους τελευταίους {$r['nowin']}" . ($r['nowin'] === 10 ? '+' : '') . ' αγώνες.' : " $name are without a win in {$r['nowin']}" . ($r['nowin'] === 10 ? '+' : '') . '.';
    return '';
}

/** Ενότητες κειμένου: [[τίτλος, κείμενο], ...]. Τα ονόματα είναι ήδη escaped. */
function an_sections(array $t, array $f, string $lang): array {
    $el = $lang === 'el'; $H = $f['H']; $A = $f['A']; $id = (int)$t['id'];
    $h = e($el ? $t['home']['g'] : en_team($t['home']['n'])); $a = e($el ? $t['away']['g'] : en_team($t['away']['n']));
    $out = [];

    // Βαθμολογία
    if ($H['row'] && $A['row']) {
        $x = $H['row']; $y = $A['row']; $gap = abs($x['pts'] - $y['pts']);
        if ($el) {
            $s = "Η <b>$h</b> βρίσκεται στην {$x['p']}η θέση με " . an_pl($x['pts'], 'βαθμό', 'βαθμούς') . ' σε ' . an_pl($x['pg'], 'αγώνα', 'αγώνες') . " και η <b>$a</b> στην {$y['p']}η με " . an_pl($y['pts'], 'βαθμό', 'βαθμούς') . ' σε ' . $y['pg'] . '. ';
            $s .= $gap === 0 ? 'Οι δύο ομάδες είναι ισόβαθμες' : ($gap === 1 ? 'Τις χωρίζει 1 βαθμός' : "Τις χωρίζουν $gap βαθμοί");
            $s .= ', με διαφορά τερμάτων ' . sprintf('%+d', $x['gd']) . ' για τους γηπεδούχους και ' . sprintf('%+d', $y['gd']) . ' για τους φιλοξενούμενους.';
        } else {
            $s = "<b>$h</b> are " . an_ord($x['p']) . ' with ' . an_pl($x['pts'], 'point', 'points') . ' from ' . an_pl($x['pg'], 'game', 'games') . "; <b>$a</b> are " . an_ord($y['p']) . ' with ' . $y['pts'] . ' from ' . $y['pg'] . '. ';
            $s .= $gap === 0 ? 'The sides are level on points' : ($gap === 1 ? 'One point separates them' : "$gap points separate them");
            $s .= ', with a goal difference of ' . sprintf('%+d', $x['gd']) . ' for the hosts and ' . sprintf('%+d', $y['gd']) . ' for the visitors.';
        }
        $out[] = [$el ? 'Βαθμολογία' : 'Standings', $s];
    }

    // Φόρμα
    $n1 = $H['F']['n']; $n2 = $A['F']['n'];
    if ($el) {
        $s = an_pick($id, 'f', ["Στα τελευταία $n1 παιχνίδια της η $h έχει ", "Η $h έρχεται από ", "Ο πρόσφατος απολογισμός της $h είναι "]) . an_wdl($H['F'], true);
        $s .= (str_contains($s, 'έρχεται από') || str_contains($s, 'απολογισμός') ? " στα τελευταία $n1" : '') . ", με γκολ {$H['F']['gf']}-{$H['F']['ga']}. ";
        $s .= "Η $a έχει " . an_wdl($A['F'], true) . " στα δικά της $n2, με γκολ {$A['F']['gf']}-{$A['F']['ga']}.";
    } else {
        $s = an_pick($id, 'f', ["Over their last $n1 games $h have ", "$h come in with "]) . an_wdl($H['F'], false) . (crc32($id . 'f') % 2 ? " from their last $n1" : '') . " (goals {$H['F']['gf']}-{$H['F']['ga']}). ";
        $s .= "$a have " . an_wdl($A['F'], false) . " from their last $n2 (goals {$A['F']['gf']}-{$A['F']['ga']}).";
    }
    $s .= an_streak($H['run'], $h, $el) . an_streak($A['run'], $a, $el);
    if ($n1 === $n2) {
        $d = $H['fp'] - $A['fp'];
        if (abs($d) >= 4) { $b = $d > 0 ? $h : $a; $p1 = max($H['fp'], $A['fp']); $p2 = min($H['fp'], $A['fp']);
            $s .= $el ? " Σε καλύτερη φόρμα είναι η $b: $p1 βαθμοί έναντι $p2 στους ίδιους αγώνες." : " $b have the better recent form, $p1 points to $p2 over that span."; }
        else $s .= $el ? ' Σε βαθμούς οι δύο ομάδες κινούνται κοντά στο ίδιο διάστημα.' : ' There is little between them on recent points.';
    }
    $out[] = [$el ? 'Φόρμα' : 'Form', $s];

    // Έδρα / εκτός
    $x = $H['sp']['H']; $y = $A['sp']['A'];
    if ($x['n'] >= 2 && $y['n'] >= 2) {
        $s = $el
            ? "Στην έδρα της η $h έχει " . an_wdl($x, true) . ', σκοράρει ' . an_f($x['gf'], $x['n']) . ' και δέχεται ' . an_f($x['ga'], $x['n']) . " γκολ ανά αγώνα. Εκτός έδρας η $a έχει " . an_wdl($y, true) . ', με ' . an_f($y['gf'], $y['n']) . ' γκολ υπέρ και ' . an_f($y['ga'], $y['n']) . ' κατά.'
            : "At home $h have " . an_wdl($x, false) . ', scoring ' . an_f($x['gf'], $x['n']) . ' and conceding ' . an_f($x['ga'], $x['n']) . " per game. On the road $a have " . an_wdl($y, false) . ', with ' . an_f($y['gf'], $y['n']) . ' scored and ' . an_f($y['ga'], $y['n']) . ' conceded per game.';
        $out[] = [$el ? 'Έδρα και εκτός' : 'Home and away', $s];
    }

    // Μεταξύ τους
    if ($f['h2h']) {
        $b = array_map(fn($m) => e($el ? gr_team($m['h']['n']) : en_team($m['h']['n'])) . ' – ' . e($el ? gr_team($m['a']['n']) : en_team($m['a']['n'])) . " <b>{$m['hg']}-{$m['ag']}</b> (" . date('d/m', strtotime($m['utc'])) . ')', $f['h2h']);
        $out[] = $el ? ['Μεταξύ τους φέτος', implode(', ', $b) . '.'] : ['Already met this season', implode(', ', $b) . '.'];
    }
    return $out;
}

/** Τι δείχνει γκολ και τι όχι: [υπέρ[], κατά[]]. */
function an_signals(array $t, array $f, string $lang): array {
    $el = $lang === 'el'; $pro = []; $con = [];
    foreach (['H' => 'home', 'A' => 'away'] as $k => $side) {
        $T = $f[$k]; $S = $T['S']; $n = $S['n'];
        $nm = e($el ? $t[$side]['g'] : en_team($t[$side]['n']));
        if ($n >= 5) {
            $x = "{$S['o15']}/$n";
            if ($S['o15'] / $n >= .8) $pro[] = $el ? "$nm: 2+ γκολ σε $x αγώνες" : "$nm: 2+ goals in $x games";
            elseif ($S['o15'] / $n <= .65) $con[] = $el ? "$nm: 2+ γκολ μόνο σε $x αγώνες" : "$nm: 2+ goals in only $x games";
            if ($S['cs'] / $n >= .35) $con[] = $el ? "$nm: κράτησε το μηδέν σε {$S['cs']}/$n" : "$nm: clean sheet in {$S['cs']}/$n";
            if ($S['fts'] / $n >= .35) $con[] = $el ? "$nm: δεν σκόραρε σε {$S['fts']}/$n" : "$nm: failed to score in {$S['fts']}/$n";
        }
        $V = $T['sp'][$k];
        if ($V['n'] >= 3) {
            $w = $el ? ($k === 'H' ? 'εντός' : 'εκτός') : ($k === 'H' ? 'at home' : 'away');
            $g = an_f($V['gf'], $V['n']); $c = an_f($V['ga'], $V['n']);
            if ($V['gf'] / $V['n'] >= 1.8) $pro[] = $el ? "$nm: $g γκολ ανά αγώνα $w" : "$nm: $g goals per game $w";
            elseif ($V['gf'] / $V['n'] <= .9) $con[] = $el ? "$nm: μόλις $g γκολ ανά αγώνα $w" : "$nm: just $g goals per game $w";
            if ($V['ga'] / $V['n'] >= 1.7) $pro[] = $el ? "$nm: δέχεται $c ανά αγώνα $w" : "$nm: concede $c per game $w";
        }
    }
    return [$pro, $con];
}

/** Πίνακας σύγκρισης. */
function an_table(array $t, array $f, string $lang): string {
    $el = $lang === 'el'; $H = $f['H']; $A = $f['A'];
    $pc = fn($T, $k) => $T['S']['n'] ? round(100 * $T['S'][$k] / $T['S']['n']) . '%' : '–';
    $av = fn($r, $k) => $r['n'] ? an_f($r[$k], $r['n']) : '–';
    $rows = [];
    if ($H['row'] && $A['row']) {
        $rows[] = [$el ? 'Θέση' : 'Position', $H['row']['p'], $A['row']['p']];
        $rows[] = [$el ? 'Βαθμοί (αγώνες)' : 'Points (played)', "{$H['row']['pts']} ({$H['row']['pg']})", "{$A['row']['pts']} ({$A['row']['pg']})"];
    }
    $rows[] = [$el ? 'Βαθμοί, τελευταία 5' : 'Points, last 5', $H['fp'] . '/' . 3 * $H['F']['n'], $A['fp'] . '/' . 3 * $A['F']['n']];
    $rows[] = [$el ? 'Γκολ υπέρ / αγώνα' : 'Scored per game', $av($H['S'], 'gf'), $av($A['S'], 'gf')];
    $rows[] = [$el ? 'Γκολ κατά / αγώνα' : 'Conceded per game', $av($H['S'], 'ga'), $av($A['S'], 'ga')];
    foreach (['o15' => 'Over 1.5', 'o25' => 'Over 2.5', 'gg' => $el ? 'Γκολ-Γκολ' : 'Both teams scored', 'cs' => $el ? 'Μηδέν παθητικό' : 'Clean sheets', 'fts' => $el ? 'Χωρίς γκολ' : 'Failed to score'] as $k => $lb) $rows[] = [$lb, $pc($H, $k), $pc($A, $k)];
    $o = '<table class="cmp"><thead><tr><th>' . e($el ? $t['home']['g'] : en_team($t['home']['n'])) . '</th><th></th><th>' . e($el ? $t['away']['g'] : en_team($t['away']['n'])) . '</th></tr></thead><tbody>';
    foreach ($rows as [$l, $x, $y]) $o .= "<tr><td>$x</td><th scope=\"row\">$l</th><td>$y</td></tr>";
    return $o . '</tbody></table>';
}

/** Τελευταία 5 σκορ με Ν/Ι/Η. */
function an_form(array $t, array $f, string $lang): string {
    $el = $lang === 'el'; $o = '<div class="form fm5">';
    foreach (['H' => 'home', 'A' => 'away'] as $k => $side) {
        $o .= '<div><h4>' . e($el ? $t[$side]['g'] : en_team($t[$side]['n'])) . ' <span>' . $f[$k]['fp'] . '/' . 3 * $f[$k]['F']['n'] . ($el ? ' β.' : ' pts') . '</span></h4><ul>';
        foreach ($f[$k]['last'] as $g) {
            $r = $g['gf'] <=> $g['ga'];
            $o .= '<li><i class="r' . ($r > 0 ? 'w' : ($r < 0 ? 'l' : 'd')) . '">' . ($el ? ['Η', 'Ι', 'Ν'] : ['L', 'D', 'W'])[$r + 1] . '</i><b>' . $g['gf'] . '-' . $g['ga'] . '</b><span class="op">' . ($el ? ($g['venue'] === 'H' ? 'εντός, ' : 'εκτός, ') : ($g['venue'] === 'H' ? 'home, ' : 'away, ')) . e($el ? $g['opp'] : en_team($g['oppn'])) . '</span></li>';
        }
        $o .= '</ul></div>';
    }
    return $o . '</div>';
}

/** Σύντομη ανάλυση μίας γραμμής για τα κουπόνια: θέση, φόρμα, γκολ. */
function an_short(array $data, array $t): string {
    $f = match_facts($data, $t); $H = $f['H']; $A = $f['A']; $p = [];
    if ($H['row'] && $A['row']) $p[] = "{$H['row']['p']}η με {$A['row']['p']}η";
    $p[] = "Φόρμα {$H['fp']}/" . 3 * $H['F']['n'] . " και {$A['fp']}/" . 3 * $A['F']['n'] . ' β.';
    $p[] = 'Αναμ. γκολ ' . number_format($t['xg'], 1);
    return implode(' · ', $p);
}

/** Όλη η ανάλυση σε HTML. */
function analysis_html(array $data, array $t, string $lang): string {
    $el = $lang === 'el'; $f = match_facts($data, $t); $o = '<h2>' . ($el ? 'Ανάλυση αγώνα' : 'Match analysis') . '</h2>';
    foreach (an_sections($t, $f, $lang) as [$h, $p]) $o .= "<h3>$h</h3><p>$p</p>";
    $o .= '<h2>' . ($el ? 'Τελευταία 5 παιχνίδια' : 'Last 5 games') . '</h2>' . an_form($t, $f, $lang);
    if ($t['league'] === 'CL') $o .= '<p class="note">' . ($el ? 'Η φόρμα μετράει και τα παιχνίδια πρωταθλήματος, όπου τα καλύπτουμε.' : 'Form also counts domestic league games where we cover them.') . '</p>';
    $o .= '<h2>' . ($el ? 'Στατιστικά σεζόν' : 'Season stats') . '</h2>' . an_table($t, $f, $lang);
    [$pro, $con] = an_signals($t, $f, $lang);
    if ($pro || $con) {
        $li = fn($x) => $x ? '<ul><li>' . implode('</li><li>', $x) . '</li></ul>' : '<p>' . ($el ? 'Τίποτα έντονο στα στατιστικά.' : 'Nothing notable in the stats.') . '</p>';
        $o .= '<h2>' . ($el ? 'Τι δείχνουν τα νούμερα' : 'What the numbers say') . '</h2><div class="sig"><div class="pro"><h3>' . ($el ? 'Υπέρ των γκολ' : 'Points to goals') . '</h3>' . $li($pro) . '</div><div class="con"><h3>' . ($el ? 'Κατά των γκολ' : 'Points against') . '</h3>' . $li($con) . '</div></div>';
    }
    $xh = number_format($t['xh'], 1); $xa = number_format($t['xa'], 1); $x = number_format($t['xg'], 2); $fair = number_format($t['fair'], 2);
    $o .= '<h2>' . ($el ? 'Συμπέρασμα' : 'Verdict') . '</h2><p>' . ($el
        ? 'Το μοντέλο περιμένει <b>' . $x . ' γκολ</b> συνολικά: ' . $xh . ' από την ' . e($t['home']['g']) . ' και ' . $xa . ' από την ' . e($t['away']['g']) . ". Η πιθανότητα για <b>Over 1.5 είναι {$t['conf']}%</b> (δίκαιη απόδοση $fair), για Over 2.5 {$t['m']['o25']['conf']}% και για Γκολ-Γκολ {$t['m']['gg']['conf']}%. Απόδοση μεγαλύτερη από τη δίκαιη σημαίνει ότι το στοίχημα έχει αξία σύμφωνα με το μοντέλο."
        : 'The model expects <b>' . $x . ' goals</b> in total: ' . $xh . ' from ' . e(en_team($t['home']['n'])) . ' and ' . $xa . ' from ' . e(en_team($t['away']['n'])) . ". That gives <b>Over 1.5 a {$t['conf']}% chance</b> (fair odds $fair), Over 2.5 {$t['m']['o25']['conf']}% and both teams to score {$t['m']['gg']['conf']}%. Odds above the fair price mean the bet has value according to the model.") . '</p>';
    $o .= '<p class="note">' . ($el
        ? 'Οι πιθανότητες βγαίνουν από την επίθεση και την άμυνα των ομάδων σε όλη τη σεζόν. Βαθμολογία και φόρμα δίνουν εικόνα του αγώνα και δεν αλλάζουν το ποσοστό. Απουσίες και ενδεκάδες δεν λαμβάνονται υπόψη.'
        : 'Probabilities come from each team\'s attack and defence over the whole season. Standings and form give context and do not change the percentage. Injuries and line-ups are not taken into account.') . '</p>';
    return $o;
}

function match_ld(array $t, string $lang): string {
    $el = $lang === 'el'; $hn = $el ? $t['home']['g'] : en_team($t['home']['n']); $an = $el ? $t['away']['g'] : en_team($t['away']['n']);
    $tm = fn($n) => ['@type' => 'SportsTeam', 'name' => $n];
    return '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@type' => 'SportsEvent', 'name' => "$hn vs $an", 'startDate' => date('c', $t['ts']), 'sport' => 'Soccer', 'homeTeam' => $tm($hn), 'awayTeam' => $tm($an), 'endDate' => date('c', $t['ts'] + 7200), 'image' => [SITE_URL . '/assets/og.png'],
        'description' => "$hn – $an ({$t['leagueName']}): Over 1.5 {$t['m']['o15']['conf']}%, Over 2.5 {$t['m']['o25']['conf']}%, " . ($el ? 'Γκολ-Γκολ' : 'both teams to score') . " {$t['m']['gg']['conf']}%.",
        'location' => ['@type' => 'Place', 'name' => $el ? 'Γήπεδο ' . $hn : "$hn stadium", 'address' => ['@type' => 'PostalAddress', 'name' => $t['home']['n'], 'addressCountry' => ['PL' => 'GB', 'ELC' => 'GB', 'PD' => 'ES', 'SA' => 'IT', 'BL1' => 'DE', 'FL1' => 'FR', 'DED' => 'NL', 'PPL' => 'PT'][$t['league']] ?? 'EU']],
        'organizer' => ['@type' => 'Organization', 'name' => $t['leagueName']], 'performer' => [$tm($hn), $tm($an)], 'eventStatus' => 'https://schema.org/EventScheduled', 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode'], JSON_UNESCAPED_UNICODE) . '</script>';
}
