<?php
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/articles.php';
require_once __DIR__ . '/analysis.php';

$page = $_GET['p'] ?? 'home';
if (!in_array($page, ['home', 'over25', 'gg', 'method', 'privacy', 'terms', 'match', 'results', 'live', 'table', 'art', 'paroli', 'past', '404', 'en', 'enmatch', 'enpast'], true)) $page = 'home';
$ART = $page === 'art' ? (ARTICLES[$_GET['a'] ?? ''] ?? null) : null;
if ($page === 'art' && !$ART) $page = 'home';
if ($ART) $ART = array_map(fn($x) => str_replace('{SITE}', SITE_NAME, $x), $ART);
$TL = ($page === 'table' && isset(LEAGUES[$_GET['lg'] ?? ''])) ? $_GET['lg'] : array_key_first(LEAGUES);

$LIST_PAGES = ['home' => 'o15', 'over25' => 'o25', 'gg' => 'gg'];
$mk = $LIST_PAGES[$page] ?? 'o15';
$ML = MARKETS[$mk]['label'];
$data = load_data();
$tips = isset($LIST_PAGES[$page]) ? analyse($data, $mk, null, true) : (in_array($page, ['match', 'enmatch'], true) ? analyse($data, 'all', null, true) : []);
// Κουπόνι ημέρας: μόνο αγώνες της ίδιας (πιο κοντινής) ημέρας
$coupon = pick_day_tips(array_filter($tips, fn($t) => $t['ts'] > time()), MARKETS[$mk]['def'], 3);
$top3 = $coupon['tips'];
$stats = track_stats(load_tracked(), 30, MARKETS[$mk]['def'], $mk);
$M = null;
if ($page === 'match' || $page === 'enmatch') {
    foreach ($tips as $t) if ((string)$t['id'] === (string)($_GET['id'] ?? '')) $M = $t;
    if (!$M) $page = $page === 'match' ? 'home' : 'en';
}
// Ολοκληρωμένος αγώνας (μόνιμη σελίδα αποτελέσματος, ώστε τα παλιά URL να μη βγάζουν 404)
$P = null;
if ($page === 'past' || $page === 'enpast') {
    foreach ($data['leagues'] as $code => $ms) foreach ($ms as $m) if ((string)$m['id'] === (string)($_GET['id'] ?? '')) $P = $m + ['lg' => $code, 'ts' => strtotime($m['utc'])];
    if (!$P) $page = $page === 'past' ? 'home' : 'en';
}
$updated = $data['fetched'] ? date('d/m H:i', $data['fetched']) : '—';
$totalUpcoming = 0;
$__now = gmdate('Y-m-d\TH:i:s\Z'); $__until = gmdate('Y-m-d\TH:i:s\Z', time() + DAYS_AHEAD * 86400);
foreach ($data['leagues'] as $ms) foreach ($ms as $m) if (in_array($m['status'], ['SCHEDULED', 'TIMED']) && $m['utc'] >= $__now && $m['utc'] <= $__until) $totalUpcoming++;

$titles = [
    'home'    => 'Over 1.5 Προγνωστικά Σήμερα — Πιθανότητες & Στατιστικά | ' . SITE_NAME,
    'method'  => 'Πώς βγαίνουν τα προγνωστικά Over 1.5 | ' . SITE_NAME,
    'privacy' => 'Πολιτική Απορρήτου & Cookies | ' . SITE_NAME,
    'terms'   => 'Όροι Χρήσης & Υπεύθυνο Παιχνίδι | ' . SITE_NAME,
    'results' => 'Ιστορικό Επιτυχίας Προγνωστικών Over 1.5, Over 2.5, Γκολ-Γκολ | ' . SITE_NAME,
    'over25'  => 'Over 2.5 Προγνωστικά Σήμερα — Αγώνες με 3+ Γκολ | ' . SITE_NAME,
    'gg'      => 'Γκολ-Γκολ (GG) Προγνωστικά Σήμερα — Σκοράρουν και οι δύο | ' . SITE_NAME,
    'table'   => 'Βαθμολογία ' . (LEAGUES[$TL] ?? '') . ' ' . season_label() . ' — Over 1.5, Over 2.5 & GG ανά ομάδα | ' . SITE_NAME,
    'paroli'  => 'Παρολί Ημέρας — Τι να παίξω σήμερα (Over 1.5, Over 2.5, GG) | ' . SITE_NAME,
    'art'     => $ART ? (str_contains($ART[0], SITE_NAME) ? $ART[0] : $ART[0] . ' | ' . SITE_NAME) : '',
    '404'     => 'Η σελίδα δεν βρέθηκε | ' . SITE_NAME,
    'live'    => 'Live Score Σήμερα — Ζωντανά Αποτελέσματα & Προγνωστικά | ' . SITE_NAME,
];
$HERO = [
    'o15' => ['Over 1.5 γκολ — οι πιο πιθανοί αγώνες της αγωνιστικής', 'για 2+ γκολ'],
    'o25' => ['Over 2.5 γκολ — οι αγώνες με τα περισσότερα γκολ', 'για 3+ γκολ'],
    'gg'  => ['Γκολ-Γκολ — σκοράρουν και οι δύο ομάδες', 'για γκολ και από τις δύο ομάδες'],
];
$descs = [
    'results' => 'Όλες οι προτάσεις μας για Over 1.5, Over 2.5 και Γκολ-Γκολ με το αποτέλεσμά τους: πόσες πέτυχαν, πόσες όχι και τι πιθανότητα είχαμε δώσει.',
    'method'  => 'Πώς υπολογίζουμε τις πιθανότητες για Over 1.5, Over 2.5 και Γκολ-Γκολ: επίθεση, άμυνα, αναμενόμενα γκολ και μοντέλο Poisson.',
    'privacy' => 'Πολιτική απορρήτου και cookies του ' . SITE_NAME . ': τι δεδομένα χρησιμοποιούνται, από ποιους και πώς αλλάζεις την επιλογή σου.',
    'terms'   => 'Όροι χρήσης του ' . SITE_NAME . ' και πληροφορίες για υπεύθυνο παιχνίδι. 21+, γραμμή βοήθειας 1114.',
    '404'     => 'Η σελίδα που ζήτησες δεν υπάρχει.',
];
$desc = isset($descs[$page]) ? $descs[$page] : ($page === 'over25' ? 'Δωρεάν προγνωστικά Over 2.5 γκολ για σήμερα και τις επόμενες ημέρες, με βάση τα στατιστικά της σεζόν σε ' . count(LEAGUES) . ' ευρωπαϊκές διοργανώσεις.'
     : ($page === 'art' ? $ART[1]
     : ($page === 'paroli' ? 'Το παρολί ημέρας: διπλό και τριπλό Over 1.5, παρολί Over 2.5 και Γκολ-Γκολ, με συνδυαστική πιθανότητα και δίκαιη απόδοση. Δωρεάν, κάθε μέρα.'
     : ($page === 'table' ? 'Βαθμολογία ' . LEAGUES[$TL] . ' ' . season_label() . ': θέσεις, βαθμοί, γκολ και ποσοστό Over 1.5, Over 2.5 και Γκολ-Γκολ για κάθε ομάδα της σεζόν.'
     : ($page === 'live' ? 'Live score για Premier League, La Liga, Serie A, Bundesliga, Ligue 1 και άλλα, μαζί με τα προγνωστικά Over 1.5, Over 2.5 και Γκολ-Γκολ για κάθε αγώνα.'
     : ($page === 'gg' ? 'Δωρεάν προγνωστικά Γκολ-Γκολ (GG) για σήμερα και τις επόμενες ημέρες, με βάση τα στατιστικά της σεζόν σε ' . count(LEAGUES) . ' ευρωπαϊκές διοργανώσεις.'
     : 'Δωρεάν προγνωστικά Over 1.5 γκολ για σήμερα και αύριο. Ανάλυση όλων των αγώνων της σεζόν σε Premier League, Serie A, La Liga, Bundesliga και άλλα.'))))));
$canon = SITE_URL . ($page === 'home' ? '/' : ($page === 'table' ? '/vathmologia/' . slugify(LEAGUES[$TL]) : ($page === 'art' ? '/' . $_GET['a'] : '/' . $page)));
if ($P) {
    $pn = gr_team($P['h']['n']) . ' – ' . gr_team($P['a']['n']);
    $psc = $P['status'] === 'FINISHED' && $P['hg'] !== null ? $P['hg'] . '-' . $P['ag'] : '';
    $titles['past'] = $pn . ($psc ? " $psc" : '') . ' (' . date('d/m', $P['ts']) . ') Αποτέλεσμα & Προγνωστικά | ' . SITE_NAME;
    $desc = $pn . ' (' . $P['h']['n'] . ' – ' . $P['a']['n'] . '), ' . (LEAGUES[$P['lg']] ?? '') . ', ' . date('d/m/Y', $P['ts']) . ($psc ? ": τελικό σκορ $psc" : '') . '. Τι είχαμε προβλέψει για Over 1.5, Over 2.5 και Γκολ-Γκολ και ποιοι είναι οι επόμενοι αγώνες των δύο ομάδων.';
    $canon = SITE_URL . '/agonas/' . slugify($P['h']['n'] . ' ' . $P['a']['n']) . '-' . date('Y-m-d', $P['ts']);
}
if ($M) {
    $mn = $M['home']['g'] . ' – ' . $M['away']['g'];
    $mnL = $M['home']['n'] . ' – ' . $M['away']['n'];
    $titles['match'] = $mn . ' Προγνωστικά (' . date('d/m', $M['ts']) . ') Over 1.5, Over 2.5, GG | ' . SITE_NAME;
    $desc = $mn . ' (' . $mnL . ') ' . date('d/m/Y', $M['ts']) . ', ' . $M['leagueName'] . ': Over 1.5 ' . $M['m']['o15']['conf'] . '%, Over 2.5 ' . $M['m']['o25']['conf'] . '%, Γκολ-Γκολ ' . $M['m']['gg']['conf'] . '%. Στατιστικά σεζόν και τελευταίοι αγώνες.';
    $canon = SITE_URL . '/agonas/' . match_slug($M);
}

// Αγγλικές σελίδες + αντιστοίχιση γλωσσών (hreflang)
$EN = in_array($page, ['en', 'enmatch', 'enpast'], true);
$alt = null; // [ελληνικό path, αγγλικό path]
if ($M) {
    $alt = ['/agonas/' . match_slug($M), '/en/match/' . match_slug($M)];
    $has = false; foreach (MARKETS as $k => $info) $has = $has || $M['m'][$k]['conf'] >= $info['min'];
    if (!$has) $alt = null;
} elseif ($P && $P['utc'] >= EN_SINCE) {
    $sl = slugify($P['h']['n'] . ' ' . $P['a']['n']) . '-' . date('Y-m-d', $P['ts']);
    $alt = ['/agonas/' . $sl, '/en/match/' . $sl];
} elseif ($page === 'home' || $page === 'en') $alt = ['/', '/en/'];
if ($EN) {
    $canon = SITE_URL . ($alt[1] ?? '/en/');
    if ($M) {
        $n = en_team($M['home']['n']) . ' vs ' . en_team($M['away']['n']);
        $titles[$page] = "$n Prediction & Analysis (" . gmdate('j M', $M['ts']) . ') | ' . SITE_NAME;
        $desc = "$n, {$M['leagueName']}, " . gmdate('j F Y', $M['ts']) . ": form, standings and stats. Over 1.5 {$M['m']['o15']['conf']}%, Over 2.5 {$M['m']['o25']['conf']}%, both teams to score {$M['m']['gg']['conf']}%.";
    } elseif ($P) {
        $n = en_team($P['h']['n']) . ' – ' . en_team($P['a']['n']);
        $titles[$page] = "$n {$P['hg']}-{$P['ag']} (" . gmdate('j M', $P['ts']) . ') Result | ' . SITE_NAME;
        $desc = "$n final score and how our goal predictions did.";
    } else {
        $titles[$page] = 'Football Match Analysis & Over 1.5 Goals Predictions | ' . SITE_NAME;
        $desc = 'Free match analysis with form, standings and season stats, plus Over 1.5, Over 2.5 and both teams to score probabilities for ' . count(LEAGUES) . ' European competitions.';
    }
}
$altHref = function (int $i) use ($alt, $M, $P) { // link αλλαγής γλώσσας
    if (!$alt) return $i ? en_index_url() : './';
    if (is_static()) return $alt[$i] === '/' ? './' : $alt[$i];
    return $M ? '?p=' . ($i ? 'enmatch' : 'match') . '&id=' . $M['id'] : ($P ? '?p=' . ($i ? 'enpast' : 'past') . '&id=' . $P['id'] : ($i ? '?p=en' : './'));
};
?><!DOCTYPE html>
<html lang="<?= $EN ? 'en' : 'el' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titles[$page]) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php // Σελίδες χωρίς δικό τους περιεχόμενο (404, αποτελέσματα χωρίς πρόβλεψη) δεν χρειάζονται ευρετηρίαση
$thin = $page === '404';
if ($P) { $trk = load_tracked(); $thin = !array_filter(['', 'o25:', 'gg:'], fn($k) => isset($trk[$k . $P['id']])); }
if ($thin): ?><meta name="robots" content="noindex, follow"><?php endif; ?>
<?php if ($page !== '404'): ?><link rel="canonical" href="<?= e($canon) ?>"><?php endif; ?>
<?php if ($alt): ?><link rel="alternate" hreflang="el" href="<?= e(SITE_URL . $alt[0]) ?>"><link rel="alternate" hreflang="en" href="<?= e(SITE_URL . $alt[1]) ?>"><link rel="alternate" hreflang="x-default" href="<?= e(SITE_URL . $alt[1]) ?>"><?php endif; ?>
<meta property="og:site_name" content="<?= e(SITE_NAME) ?>"><meta property="og:locale" content="<?= $EN ? 'en_GB' : 'el_GR' ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:title" content="<?= e($titles[$page]) ?>">
<meta property="og:type" content="website">
<meta name="theme-color" content="#0a0e13">
<link rel="icon" type="image/png" href="/assets/favicon.png">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
<meta property="og:image" content="<?= e(SITE_URL) ?>/assets/og.png">
<meta property="og:url" content="<?= e($canon) ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<?php if (ADSENSE_CLIENT): ?><meta name="google-adsense-account" content="<?= e(ADSENSE_CLIENT) ?>"><?php endif; ?>
<script>
/* Διαφημίσεις / Analytics φορτώνουν μόνο μετά την αποδοχή cookies */
function loadTracking(){
  if(window.__trk)return;window.__trk=1;
  function add(u,co){var s=document.createElement('script');s.async=true;s.src=u;if(co)s.crossOrigin='anonymous';document.head.appendChild(s)}
  <?php if (ADSENSE_CLIENT): ?>add('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?= e(ADSENSE_CLIENT) ?>',1);<?php endif; ?>

  <?php if (GA_ID): ?>window.dataLayer=window.dataLayer||[];window.gtag=function(){dataLayer.push(arguments)};gtag('js',new Date());gtag('config','<?= e(GA_ID) ?>');add('https://www.googletagmanager.com/gtag/js?id=<?= e(GA_ID) ?>');<?php endif; ?>

}
try{if(localStorage.getItem('ck')==='1')loadTracking()}catch(e){}
</script>
<style>
:root{
  --bg:#0a0e13;--bg2:#0e131a;--card:#121922;--card2:#161f2a;--line:#1f2a37;--line2:#283545;
  --tx:#e9eef4;--mut:#8796a8;--mut2:#5d6b7c;
  --acc:#2bd576;--acc-d:#1a9e55;--acc-bg:rgba(43,213,118,.10);
  --gold:#f4b740;--gold-bg:rgba(244,183,64,.10);--blue:#5aa9ff;--red:#ef5d5d;
  --r:14px;--mono:Manrope,system-ui,sans-serif;
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Manrope,system-ui,sans-serif;background:var(--bg);color:var(--tx);font-size:15px;line-height:1.5;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}
.wrap{max-width:1480px;margin:0 auto;padding:0 28px}

/* header */
header{position:sticky;top:0;z-index:20;background:rgba(10,14,19,.86);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
.hd{display:flex;align-items:center;gap:28px;height:64px}
.logo{display:flex;align-items:center;gap:10px;font-weight:800;font-size:18px;letter-spacing:-.02em}
.logo-mark{width:34px;height:34px;border-radius:9px;background:linear-gradient(135deg,var(--acc),#13a35a);display:grid;place-items:center;font-family:var(--mono);font-size:13px;font-weight:700;color:#04140b}
.logo b{color:var(--acc)}
nav{display:flex;gap:4px;flex:1;min-width:0;overflow-x:auto;scrollbar-width:none}nav::-webkit-scrollbar{display:none}
nav a{padding:8px 14px;border-radius:8px;color:var(--mut);font-weight:600;font-size:14px;white-space:nowrap}
.logo{white-space:nowrap}@media(max-width:1100px){nav a{padding:8px 10px}}
nav a:hover,nav a.on{color:var(--tx);background:var(--card)}
.btn-tg{display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:9px;background:#229ED9;color:#fff;font-weight:700;font-size:14px}
.btn-tg svg{width:16px;height:16px}

/* hero */
.hero{padding:44px 0 28px;border-bottom:1px solid var(--line);background:radial-gradient(900px 300px at 15% -20%,rgba(43,213,118,.12),transparent 70%)}
.eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--acc)}
.dot{width:7px;height:7px;border-radius:50%;background:var(--acc);box-shadow:0 0 0 4px var(--acc-bg);animation:p 2s infinite}
@keyframes p{50%{box-shadow:0 0 0 7px transparent}}
h1{font-size:clamp(28px,4.2vw,44px);line-height:1.1;letter-spacing:-.03em;font-weight:800;margin:14px 0 10px;max-width:760px}
.hero p.sub{color:var(--mut);max-width:620px;font-size:16px}
.stats{display:flex;gap:12px;margin-top:26px;flex-wrap:wrap}
.stat{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:12px 18px;min-width:140px}
.stat .v{font-family:var(--mono);font-size:22px;font-weight:700}
.stat .l{font-size:12px;color:var(--mut);font-weight:600}
.demo{margin-top:18px;padding:10px 14px;border-radius:10px;background:var(--gold-bg);border:1px solid rgba(244,183,64,.3);color:var(--gold);font-size:13px;font-weight:600}

/* layout */
.main{display:grid;grid-template-columns:1fr 360px;gap:32px;padding:28px 28px 60px;align-items:start}
@media(max-width:980px){.main{grid-template-columns:1fr}}
@media(max-width:600px){.hd{gap:12px}.logo{white-space:nowrap;font-size:16px}nav a{padding:6px 8px;font-size:13px}nav{overflow-x:auto;white-space:nowrap;scrollbar-width:none}header .btn-tg{display:none}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.stat{min-width:0;padding:10px 12px}.stat .v{font-size:18px}.stat .l{font-size:11px}.hero{padding:30px 0 22px}.wrap{padding:0 14px}.main{padding:20px 14px 60px}}

/* filters */
.filters{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:18px}
.chips{display:flex;gap:6px;flex-wrap:wrap}
.chip{padding:7px 13px;border-radius:999px;border:1px solid var(--line2);background:transparent;color:var(--mut);font:600 13px Manrope,sans-serif;cursor:pointer}
.chip:hover{color:var(--tx)}
.chip.on{background:var(--tx);color:var(--bg);border-color:var(--tx)}
select{background:var(--card);color:var(--tx);border:1px solid var(--line2);border-radius:9px;padding:8px 12px;font:600 13px Manrope,sans-serif}
.spacer{flex:1}
.count{font-size:13px;color:var(--mut)}

/* card */
.list{display:flex;flex-direction:column;gap:12px}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--r);overflow:hidden;transition:border-color .15s}
.card:hover{border-color:var(--line2)}
.card.top{border-color:rgba(244,183,64,.35);box-shadow:0 0 0 1px rgba(244,183,64,.08) inset}
.c-top{display:flex;align-items:center;gap:10px;padding:12px 18px;border-bottom:1px solid var(--line);font-size:12px;color:var(--mut);font-weight:600}
.lg{display:inline-flex;align-items:center;gap:6px;color:var(--tx)}
.lg i{width:6px;height:6px;border-radius:2px;background:var(--blue)}
.when{font-family:var(--mono)}
.lv{margin-left:auto;padding:3px 9px;border-radius:6px;font-size:11px;font-weight:800;font-family:var(--mono);background:rgba(255,255,255,.06);color:var(--tx);white-space:nowrap}
.lv.on{background:rgba(255,77,77,.14);color:#ff6b6b}.lv.on::before{content:'';display:inline-block;width:6px;height:6px;border-radius:50%;background:#ff4d4d;margin-right:6px;vertical-align:1px;animation:pl 1.2s infinite}
.lv.win{background:var(--acc-bg);color:var(--acc)}.lv.lose{background:rgba(255,77,77,.1);color:#ff8080}
.lv:not([hidden])+.badge{margin-left:8px}
@keyframes pl{50%{opacity:.25}}
.ldot{display:inline-block;width:7px;height:7px;border-radius:50%;background:#ff4d4d;margin-right:6px;vertical-align:1px;animation:pl 1.6s infinite}
.lvt{width:100%;border-collapse:collapse;margin:0 0 26px;table-layout:fixed}.lvt .p{width:230px}.lvt tr.lvon .t{color:#ff6b6b;font-weight:700}h1 .ldot{width:12px;height:12px;margin-right:12px;vertical-align:6px}.lvt .h,.lvt .a{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.lvt td{padding:11px 10px;border-bottom:1px solid var(--line);font-size:14px;vertical-align:middle}
.lvt .t{color:var(--mut);font-family:var(--mono);width:58px}.lvt .h{text-align:right;font-weight:600}.lvt .a{font-weight:600}
.lvt .s{text-align:center;width:96px}.lvt .s b{font-family:var(--mono);font-size:15px}.lvt .p{text-align:right;white-space:nowrap}
.lvt .p a{display:inline-block;margin-left:4px;padding:2px 7px;border-radius:5px;font-size:11px;font-weight:700;background:var(--card);color:var(--mut)}
.lvt .p a.hi{background:var(--acc-bg);color:var(--acc)}.lvt tr.lvon .s b{color:#ff6b6b}
.pgrid{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin:18px 0;align-items:start}.pc{background:var(--card);border:1px solid var(--line);border-radius:14px;overflow:hidden}
.pc-h{padding:14px 16px;border-bottom:1px solid var(--line)}.pc-h b{display:block;font-size:16px}.pc-h small{color:var(--mut);font-size:12.5px}
.pc-r{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:11px 16px;border-bottom:1px solid var(--line);color:var(--tx)}.pc-r:hover{background:rgba(255,255,255,.03)}
.pc-r small{display:block;color:var(--mut);font-size:12px;margin-top:2px}.pc-m{text-align:right;font-weight:700;color:var(--acc);font-size:13px;white-space:nowrap}
.pc-f{display:flex;justify-content:space-between;padding:12px 16px;font-size:13px;color:var(--mut)}.pc-f b{color:var(--tx);font-family:var(--mono);font-size:15px;margin-left:4px}
.art h2{margin-top:28px}.art ul{padding-left:20px}.art li{margin:6px 0}.art p,.art li{line-height:1.7}
.tbl{border-collapse:collapse;margin:10px 0 6px;width:100%;max-width:520px}.tbl th,.tbl td{border-bottom:1px solid var(--line);padding:9px 10px;text-align:left;font-size:14px}.tbl th{color:var(--mut);font-size:12px;text-transform:uppercase}
@media(max-width:700px){.pgrid{grid-template-columns:1fr}}
.tabs{display:flex;gap:8px;overflow-x:auto;scrollbar-width:none;margin:16px 0 18px;padding-bottom:2px}.tabs a{white-space:nowrap;padding:7px 13px;border-radius:999px;background:var(--card);border:1px solid var(--line);color:var(--mut);font-size:13px;font-weight:600}.tabs a.on{background:var(--acc-bg);color:var(--acc);border-color:transparent}
.stt{width:100%;border-collapse:collapse;font-size:14px;margin:4px 0 12px}.stt th{font-size:11px;color:var(--mut2);text-transform:uppercase;letter-spacing:.04em;padding:8px 6px;border-bottom:1px solid var(--line);text-align:center}
.stt td{padding:9px 6px;border-bottom:1px solid var(--line);text-align:center;font-variant-numeric:tabular-nums}.stt .tm{text-align:left;font-weight:600;white-space:nowrap}.stt .tm img{vertical-align:-5px;margin-right:9px}
.stt .ps{color:var(--mut);width:30px}.stt .pt{font-weight:800}.stt .mk{font-family:var(--mono);font-size:12.5px;color:var(--mut)}.stt td.mk.hi{color:var(--acc);font-weight:700}
.stt th.mk{color:var(--acc)}.note{font-size:13px;color:var(--mut)}
@media(max-width:600px){.stt .x{display:none}.stt td,.stt th{padding:8px 4px;font-size:12.5px}}
.lvh{font-size:15px;margin:22px 0 4px;color:var(--mut);text-transform:uppercase;letter-spacing:.04em}
@media(max-width:600px){.lvt .p{display:none;width:0}.lvt td{padding:10px 4px;font-size:13px}.lvt .t{width:44px}}
.badge{margin-left:auto;padding:3px 9px;border-radius:6px;font-size:11px;font-weight:700;letter-spacing:.02em}
.badge.top{background:var(--gold-bg);color:var(--gold)}
.badge.strong{background:var(--acc-bg);color:var(--acc)}
.badge.good{background:rgba(90,169,255,.1);color:var(--blue)}
.c-body{display:grid;grid-template-columns:1fr auto 1fr;gap:16px;align-items:center;padding:18px}
.team{display:flex;align-items:center;gap:12px;min-width:0}
.team.away{flex-direction:row-reverse;text-align:right}
.team .nm{font-weight:700;font-size:16px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.team .hint{font-size:12px;color:var(--mut)}
.crest{width:36px;height:36px;flex:none;object-fit:contain}
.crest-i{border-radius:50%;background:var(--card2);border:1px solid var(--line2);display:grid;place-items:center;font-size:12px;font-weight:800;color:var(--mut)}
.ring{--p:0;width:76px;height:76px;border-radius:50%;display:grid;place-items:center;background:conic-gradient(var(--rc) calc(var(--p)*1%),var(--line) 0)}
.ring>div{width:62px;height:62px;border-radius:50%;background:var(--card);display:grid;place-items:center;text-align:center;line-height:1}
.ring b{font-family:var(--mono);font-size:19px}
.ring small{display:block;font-size:9px;color:var(--mut);font-weight:700;letter-spacing:.06em;margin-top:3px}
.form{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:var(--line);border-top:1px solid var(--line)}
.form>div{background:var(--bg2);padding:12px 18px}
.form h4{font-size:11px;color:var(--mut2);text-transform:uppercase;letter-spacing:.08em;font-weight:700;margin-bottom:8px;display:flex;justify-content:space-between}
.form h4 span{color:var(--acc);font-family:var(--mono)}
.form ul{list-style:none;display:flex;flex-direction:column;gap:5px}
.form li{display:grid;grid-template-columns:44px 1fr 16px;gap:8px;align-items:center;font-size:13px}
.form .sc{font-family:var(--mono);font-weight:700;text-align:center;border-radius:5px;padding:2px 0}
.form .ov .sc{background:var(--acc-bg);color:var(--acc)}
.form .un .sc{background:rgba(239,93,93,.1);color:var(--red)}
.form .op{color:var(--mut);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.form .tick{font-size:12px;color:var(--mut2)}
.form .ov .tick{color:var(--acc)}
.c-foot{display:flex;flex-wrap:wrap;gap:18px;align-items:center;padding:12px 18px;border-top:1px solid var(--line);font-size:12px;color:var(--mut)}
.c-foot b{color:var(--tx);font-family:var(--mono);font-size:13px;margin-left:4px}
.btn-aff{margin-left:auto;padding:8px 14px;border-radius:8px;background:var(--acc);color:#04140b;font-weight:800;font-size:13px}
.btn-aff:hover{background:#3be585}
@media(max-width:600px){
  .c-body{grid-template-columns:1fr auto;grid-template-areas:"h r" "a r"}
  .team.home{grid-area:h}.team.away{grid-area:a;flex-direction:row;text-align:left}.ring{grid-area:r}
  .form{grid-template-columns:1fr}.btn-aff{margin-left:0;width:100%;text-align:center}
}

/* ads */
.ad{border-radius:var(--r);position:relative;min-height:100px}
.ad-label{position:absolute;top:6px;left:10px;font-size:10px;color:var(--mut2);text-transform:uppercase;letter-spacing:.08em}
.ad-ph{border:1px dashed var(--line2);display:grid;place-items:center;color:var(--mut2);font-size:13px;background:var(--bg2)}
.ad-top{margin-bottom:18px;min-height:90px}
.ad-side{min-height:250px}

/* sidebar */
.side{display:flex;flex-direction:column;gap:16px;position:sticky;top:84px;max-height:calc(100vh - 100px);overflow-y:auto;scrollbar-width:none}
@media(max-width:980px){.side{position:static;max-height:none}}
@media(min-width:1500px){.lst header .wrap,.lst .hero .wrap,.lst footer .wrap{max-width:none;padding-left:calc(50% - 500px);padding-right:max(28px,calc(50% - 892px))}
.wrap.main{max-width:none;grid-template-columns:minmax(0,1fr) minmax(0,1000px) minmax(0,1fr)}.main>section{grid-column:2}.main>aside{grid-column:3;width:100%;max-width:360px}}
.box{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:18px}
.box h3{font-size:14px;font-weight:800;margin-bottom:4px;display:flex;align-items:center;gap:8px}
.box .s{font-size:12px;color:var(--mut);margin-bottom:14px}
.slip li{list-style:none;display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-top:1px solid var(--line);font-size:13px}
.slip li:first-child{border-top:0}
.slip .t{font-weight:700}.slip .m{font-size:11px;color:var(--mut)}
.slip .o{font-size:11px;font-weight:800;color:var(--acc);background:var(--acc-bg);padding:4px 8px;border-radius:6px;align-self:center;white-space:nowrap}
.slip-tot{display:flex;justify-content:space-between;margin:12px 0;padding-top:12px;border-top:1px solid var(--line2);font-weight:700}
.slip-tot span:last-child{font-family:var(--mono);color:var(--gold)}
.box .btn-aff{display:block;text-align:center;margin:0}
.tgbox{background:linear-gradient(160deg,rgba(34,158,217,.18),var(--card) 60%)}
.tgbox .btn-tg{width:100%;justify-content:center}
.aff-banner{background:linear-gradient(135deg,#123d26,#0f1a14);border:1px solid rgba(43,213,118,.3)}
.aff-banner .nm{font-size:20px;font-weight:800}
.aff-banner p{font-size:13px;color:var(--mut);margin:6px 0 14px}
.aff-banner .tc{font-size:10px;color:var(--mut2);margin-top:10px}
.empty{padding:50px 20px;text-align:center;color:var(--mut);background:var(--card);border:1px dashed var(--line2);border-radius:var(--r)}

/* content pages */
.page{max-width:816px;padding-top:44px;padding-bottom:70px}
.page h1{margin-top:0}
.page h2{font-size:20px;margin:28px 0 8px}
.page p,.page li{color:#c3ccd7;margin-bottom:10px}
.page ul{padding-left:20px}
.formula{font-family:var(--mono);background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;font-size:13px;color:var(--acc);margin:12px 0;overflow-x:auto}

/* track record */
.trk{margin-top:14px;line-height:1.7;font-size:13px;color:var(--mut)}
.trk b{color:var(--acc);font-family:var(--mono);font-size:15px}
.trk a{color:var(--acc);font-weight:700}
.rtab{width:100%;border-collapse:collapse;font-size:14px;margin-top:10px}
.rtab th{text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:var(--mut2);padding:8px 10px;border-bottom:1px solid var(--line2)}
.rtab td{padding:9px 10px;border-bottom:1px solid var(--line)}
.rtab .sc{font-family:var(--mono);font-weight:700}
.rtab .ok{color:var(--acc);font-weight:800}.rtab .no{color:var(--red);font-weight:800}
.tiers{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin:18px 0}
/* match page */
.crumbs{font-size:13px;color:var(--mut);margin-bottom:14px}.crumbs a{color:var(--acc)}
.mhead{display:grid;grid-template-columns:1fr auto 1fr;gap:20px;align-items:center;background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:26px;margin:18px 0}
.mhead .team{flex-direction:column;text-align:center;gap:8px}.mhead .team.away{flex-direction:column;text-align:center}
.mhead .crest{width:56px;height:56px}.mhead .crest-i{font-size:16px}
.mhead .nm{font-size:18px;white-space:normal}
.mhead .ring{width:110px;height:110px}.mhead .ring>div{width:92px;height:92px}.mhead .ring b{font-size:26px}
.kv{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;margin:14px 0}
.cta-tg{display:flex;gap:14px;align-items:center;justify-content:space-between;flex-wrap:wrap;background:linear-gradient(135deg,rgba(34,158,217,.18),var(--card));border:1px solid rgba(34,158,217,.35);border-radius:var(--r);padding:18px;margin:22px 0}
.cta-tg b{font-size:16px}.cta-tg p{color:var(--mut);font-size:13px;margin:0}
.more{color:var(--acc);font-weight:700;font-size:13px}
@media(max-width:600px){.mhead{grid-template-areas:none;padding:16px 10px;gap:6px}.mhead .team.home,.mhead .team.away,.mhead .ring{grid-area:auto}.mhead .ring{width:84px;height:84px}.mhead .ring>div{width:70px;height:70px}.mhead .ring b{font-size:19px}.mhead .nm{font-size:14px}.mhead .crest{width:40px;height:40px}}
.page .form ul{padding-left:0}.page .form li{margin-bottom:0;color:inherit}


/* footer */
footer{border-top:1px solid var(--line);background:var(--bg2);padding:32px 0;font-size:13px;color:var(--mut)}
.ft{display:flex;flex-wrap:wrap;gap:24px;justify-content:space-between;align-items:flex-start}
.ft nav{flex:1 1 520px;display:flex;flex-wrap:wrap;justify-content:flex-end;gap:2px 0}
.page p a,.page li a,.page td a{color:var(--acc)}.page p a:hover,.page li a:hover{text-decoration:underline}
.rg{display:flex;gap:12px;align-items:center;max-width:640px}
.r18{flex:none;width:40px;height:40px;border-radius:50%;border:2px solid var(--red);display:grid;place-items:center;font-weight:800;color:var(--red);font-size:13px}
.legal{margin-top:20px;font-size:11px;color:var(--mut2)}

/* cookies */
@media(max-width:600px){#ck{bottom:68px!important}}
#ck{position:fixed;left:16px;right:16px;bottom:16px;max-width:560px;margin:auto;background:var(--card2);border:1px solid var(--line2);border-radius:12px;padding:16px;display:none;gap:12px;align-items:center;z-index:50;font-size:13px;box-shadow:0 20px 50px rgba(0,0,0,.5)}
#ck .ckb{display:flex;gap:8px;flex:none}#ck #ckno{background:transparent;color:var(--tx);border:1px solid var(--line2)}
@media(max-width:600px){#ck{flex-direction:column;align-items:stretch!important}#ck .ckb button{flex:1!important}
.chips{flex-wrap:nowrap;overflow-x:auto;scrollbar-width:none;margin:0 -14px;padding:0 14px}.chips::-webkit-scrollbar{display:none}.chip{white-space:nowrap;flex:none}.filters{display:grid;grid-template-columns:1fr auto}.filters .chips{grid-column:1/-1;min-width:0}.filters .spacer{display:none}
header nav{-webkit-mask-image:linear-gradient(90deg,#000 86%,transparent);mask-image:linear-gradient(90deg,#000 86%,transparent);padding-right:24px}}
#ck button{flex:none;padding:8px 16px;border-radius:8px;border:0;background:var(--acc);color:#04140b;font:800 13px Manrope,sans-serif;cursor:pointer}
#ck a{text-decoration:underline}
/* ===== λίστα αγώνων ===== */
.tm-c,.pr,.pips,.form .sc,.lvt,.rtab,.slip,.mb,.lv{font-variant-numeric:tabular-nums}
@media(min-width:761px){.lst .filters{display:grid;grid-template-columns:minmax(0,1fr) auto auto}.lst .filters .spacer{display:none}.lst .chips{flex-wrap:nowrap;overflow-x:auto;scrollbar-width:none;-webkit-mask-image:linear-gradient(90deg,#000 94%,transparent);mask-image:linear-gradient(90deg,#000 94%,transparent);padding-right:30px}.lst .chip{flex:none;white-space:nowrap}.pr .tl{display:none}}
a:focus-visible,button:focus-visible,select:focus-visible,summary:focus-visible{outline:2px solid var(--acc);outline-offset:2px;border-radius:6px}
.hero{padding:30px 0 24px;background:none}
.hero-in{display:flex;justify-content:space-between;align-items:flex-end;gap:32px}
.hero h1{font-size:clamp(25px,3.2vw,36px);margin:0 0 8px;max-width:none;text-wrap:balance}
.hero p.sub{font-size:15px;max-width:60ch}
.rate{flex:none;display:grid;grid-template-columns:auto auto;gap:0 14px;align-items:center;color:var(--mut);font-size:13px;line-height:1.4}
.rate b{font-size:44px;line-height:1;font-weight:800;letter-spacing:-.04em;color:var(--acc)}
.rate:hover u{color:var(--tx)}.rate u{text-underline-offset:3px}
.mkts{display:none}
.list{gap:0;border:1px solid var(--line);border-radius:var(--r);overflow:hidden;background:var(--card)}
.list .empty{border:0}
.card,.card.top{border:0;border-radius:0;box-shadow:none;border-bottom:1px solid var(--line);background:none}
.card:last-child{border-bottom:0}
.card summary{display:grid;grid-template-columns:92px minmax(0,1fr) 200px 20px;gap:18px;align-items:center;padding:14px 18px;cursor:pointer;list-style:none}
.card summary::-webkit-details-marker{display:none}
.card summary:hover,.card[open] summary{background:var(--card2)}
.tm-c{font-size:12px;color:var(--mut);line-height:1.35}.tm-c b{display:block;font-size:17px;color:var(--tx);font-weight:700}
.tm-c .lv{display:inline-block;margin:4px 0 0;padding:2px 7px}.tm-c .lv[hidden]{display:none}
.duo{display:grid;gap:7px;min-width:0}
.duo>div{display:flex;align-items:center;gap:10px;min-width:0}
.duo .nm{font-weight:700;font-size:15.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.duo .crest{width:24px;height:24px}
.pips{display:flex;gap:3px;margin-left:auto;flex:none}
.pips i{width:30px;text-align:center;font:700 11.5px/20px var(--mono);border-radius:4px;background:rgba(255,255,255,.05);color:var(--mut)}
.pips i.ov{background:var(--acc-bg);color:var(--acc)}
.pr{display:grid;gap:6px}.pr>div:first-child{display:flex;align-items:baseline;justify-content:space-between;gap:8px;font-size:12px;color:var(--mut)}
.pr b{font-size:25px;line-height:1;font-weight:800;letter-spacing:-.03em;color:var(--rc)}
.bar{height:5px;border-radius:3px;background:var(--line2);overflow:hidden}.bar i{display:block;height:100%;width:calc(var(--p)*1%);background:var(--rc);border-radius:3px}
.chev{width:9px;height:9px;border-right:2px solid var(--mut2);border-bottom:2px solid var(--mut2);transform:rotate(45deg);transition:transform .15s;justify-self:center;margin-top:-4px}
.card[open] .chev{transform:rotate(225deg);margin-top:4px}
.crest{position:relative;overflow:hidden;font-size:9px}.crest img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;background:var(--card)}
.crest-i:has(img){border-color:transparent;border-radius:0}
.form h4{text-transform:none;letter-spacing:0;font-size:12.5px;color:var(--mut)}
.c-foot .more{margin-left:auto}
.side .slip .o{background:none;padding:0;font-size:15px}
/* αγορές στη σελίδα αγώνα */
.mb{border:1px solid var(--line);border-radius:var(--r);background:var(--card);overflow:hidden;margin:10px 0 22px}
.mb>div{display:grid;grid-template-columns:110px minmax(0,1fr) 62px 150px;gap:16px;align-items:center;padding:15px 18px;border-bottom:1px solid var(--line)}
.mb>div:last-child{border-bottom:0}.mb .bar{height:8px;border-radius:4px}.mb b{font-size:15px}.mb .pp{font-size:22px;font-weight:800;color:var(--rc);text-align:right;letter-spacing:-.02em}.mb small{color:var(--mut);font-size:12.5px;text-align:right;line-height:1.45}
.mhead{padding:22px;margin:16px 0}.mhead .vs{text-align:center;color:var(--mut);font-size:13px}.mhead .vs b{display:block;font-size:28px;line-height:1.1;color:var(--tx);font-weight:800;letter-spacing:-.02em}
.mb .sep{display:none}
/* live */
.lvt .lgr td{padding:20px 4px 7px;font-size:13px;font-weight:700;color:var(--mut);text-align:left}
.lvt tr:not(.lgr):hover td{background:var(--card)}.lvh{color:var(--tx);text-transform:none;letter-spacing:0;font-size:18px}
@media(min-width:761px){.lvt .lbl span{display:none}}
/* footer */
.fcols{display:grid;grid-template-columns:minmax(260px,1.6fr) repeat(3,1fr);gap:32px}
.fcols h4{font-size:13px;color:var(--tx);margin-bottom:8px}.fcols a{display:block;padding:4px 0;color:var(--mut)}.fcols a:hover{color:var(--tx)}.rg{align-items:flex-start}
/* κάτω μενού κινητού */
#tabs{display:none}
@media(max-width:980px){.hero-in{align-items:center}}
@media(max-width:760px){
  header nav{display:none}.hd{height:56px;justify-content:space-between}header .btn-tg{display:inline-flex;padding:7px 12px;font-size:13px}
  .hero{padding:20px 0 16px;border-bottom:0}.hero-in{display:block}.hero h1{font-size:24px}.hero p.sub{font-size:14px}
  .rate{display:flex;gap:10px;margin-top:12px}.rate b{font-size:26px}.rate br{display:none}
  .mkts{display:grid;grid-template-columns:repeat(3,1fr);gap:4px;margin-bottom:14px;padding:4px;border-radius:11px;background:var(--card);border:1px solid var(--line)}
  .mkts a{text-align:center;padding:9px 4px;border-radius:8px;font-weight:700;font-size:13.5px;color:var(--mut)}.mkts a.on{background:var(--acc);color:#04140b}
  .main{padding-top:4px}
  .card summary{grid-template-columns:56px minmax(0,1fr) 62px;gap:10px;padding:13px 12px}.chev{display:none}
  .tm-c{font-size:11px}.tm-c b{font-size:14px}.pr .lgn{display:none}.tm-c{white-space:nowrap}.page{padding-top:22px}.lvt .lbl{display:table-cell!important;text-align:right!important;font-size:11px!important}.duo .nm{font-size:14.5px}.duo .crest{width:20px;height:20px}
  .pips{display:none}.pr b{font-size:21px}.pr>div:first-child{display:block;text-align:right}.pr .fo{display:block;margin-top:3px;font-size:11px;white-space:nowrap}
  .card[open] .form{grid-template-columns:1fr 1fr}.form>div{padding:12px}.form li{grid-template-columns:36px 1fr;font-size:12.5px;gap:7px}.form .tick{display:none}
  .c-foot{gap:8px 14px;padding:12px}.c-foot .more{margin-left:0;width:100%;padding:10px;text-align:center;border:1px solid var(--line2);border-radius:9px}
  .mb>div{grid-template-columns:minmax(0,1fr) auto;gap:8px 12px;padding:13px 14px}.mb .bar{grid-column:1/-1;grid-row:2}.mb small{grid-column:1/-1;text-align:left}.mb small br{display:none}.mb .sep{display:inline}
  .mhead .vs b{font-size:22px}
  .lvt .p{display:table-cell;width:54px}.lvt .p a{display:none}.lvt .p a:first-child{display:inline-block;margin:0;font-size:0}.lvt .p a:first-child span{font-size:12px}.lvt .s{width:52px}.lvt .t{width:44px}
  .fcols{grid-template-columns:1fr 1fr;gap:24px}.fcols .rg{grid-column:1/-1}
  .stt .gdc{display:none}
  #tabs{display:grid;grid-template-columns:repeat(5,1fr);position:fixed;left:0;right:0;bottom:0;z-index:40;background:rgba(14,19,26,.97);border-top:1px solid var(--line2);padding:6px 4px calc(6px + env(safe-area-inset-bottom))}
  #tabs a{display:grid;justify-items:center;gap:3px;padding:4px 0;font-size:11px;font-weight:600;color:var(--mut)}#tabs a.on{color:var(--acc)}#tabs svg{width:21px;height:21px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
  body{padding-bottom:62px}#ck{bottom:74px!important}
}
/* ανάλυση αγώνα */
.pc-r small.anl{color:var(--acc);font-weight:700}
.page h3{font-size:15px;margin:18px 0 4px}
.lang{font-size:13px;font-weight:700;color:var(--mut);padding:7px 10px;border:1px solid var(--line2);border-radius:9px;margin-left:auto;white-space:nowrap}.lang:hover{color:var(--tx)}
.cmp{width:100%;border-collapse:collapse;background:var(--card);border:1px solid var(--line);border-radius:var(--r);overflow:hidden;margin:12px 0;font-variant-numeric:tabular-nums;table-layout:fixed}
.cmp th,.cmp td{padding:10px 12px;text-align:center;border-bottom:1px solid var(--line);font-size:14px}.cmp td{font-weight:700}.cmp tbody th{color:var(--mut);font-weight:500;font-size:13px}.cmp tbody tr:last-child>*{border-bottom:0}
.fm5{border:1px solid var(--line);border-radius:var(--r);overflow:hidden;margin:12px 0}.page .fm5 li{display:grid;grid-template-columns:22px 34px minmax(0,1fr);gap:8px}
.fm5 i{font:700 11.5px/20px var(--mono);text-align:center;border-radius:4px;background:rgba(255,255,255,.07);color:var(--mut)}.fm5 .rw{background:var(--acc-bg);color:var(--acc)}.fm5 .rl{background:rgba(239,93,93,.1);color:var(--red)}
.sig{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:12px 0}.sig>div{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:14px 16px}.sig h3{margin:0 0 8px}.sig .pro h3{color:var(--acc)}.sig .con h3{color:var(--gold)}.sig li,.sig p{font-size:14px;margin-bottom:6px}.sig ul{padding-left:17px}
@media(max-width:600px){.sig{grid-template-columns:1fr}.cmp th,.cmp td{padding:9px 6px;font-size:13px}.lang+.btn-tg{margin-left:0}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style>
</head>
<body class="<?= isset($LIST_PAGES[$page]) ? 'lst' : '' ?>">
<header><div class="wrap hd">
  <a href="<?= $EN ? en_index_url() : './' ?>" class="logo"><span class="logo-mark">1.5</span><span><?= preg_replace('/(\d[\d.]*)/', '<b>$1</b>', e(SITE_NAME)) ?></span></a>
  <?php if ($EN): ?><nav><a href="<?= en_index_url() ?>" class="on">Match analysis</a></nav><?php else: ?>
  <nav>
    <a href="./" class="<?= $page === 'home' ? 'on' : '' ?>">Over 1.5</a>
    <a href="?p=over25" class="<?= $page === 'over25' ? 'on' : '' ?>">Over 2.5</a>
    <a href="?p=gg" class="<?= $page === 'gg' ? 'on' : '' ?>">Γκολ-Γκολ</a>
    <a href="?p=paroli" class="<?= $page === 'paroli' ? 'on' : '' ?>">Παρολί</a>
    <a href="?p=live" class="<?= $page === 'live' ? 'on' : '' ?>"><span class="ldot"></span>Live</a>
    <a href="<?= e(table_url(array_key_first(LEAGUES))) ?>" class="<?= $page === 'table' ? 'on' : '' ?>">Βαθμολογίες</a>
    <a href="?p=results" class="<?= $page === 'results' ? 'on' : '' ?>">Ιστορικό</a>
  </nav>
  <?php endif; ?>
  <a class="lang" href="<?= e($altHref($EN ? 0 : 1)) ?>" hreflang="<?= $EN ? 'el' : 'en' ?>" lang="<?= $EN ? 'el' : 'en' ?>"><?= $EN ? 'Ελληνικά' : 'English' ?></a>
  <?php if (TELEGRAM_URL && !$EN): ?><a class="btn-tg" href="<?= e(TELEGRAM_URL) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M9.8 15.3 9.6 19c.4 0 .6-.2.8-.4l2-1.9 4.1 3c.8.4 1.3.2 1.5-.7L20.9 5c.3-1.2-.4-1.7-1.2-1.4L3.4 9.9c-1.1.4-1.1 1.1-.2 1.4l4.2 1.3 9.7-6.1c.5-.3.9-.1.5.2"/></svg>Telegram</a><?php endif; ?>
</div></header>

<?php if (isset($LIST_PAGES[$page])): ?>
<section class="hero"><div class="wrap">
  <div class="hero-in">
    <div>
      <h1><?= e($HERO[$mk][0]) ?></h1>
      <p class="sub">Η πιθανότητα κάθε αγώνα <?= e($HERO[$mk][1]) ?>, από όλα τα παιχνίδια της σεζόν σε <?= count(LEAGUES) ?> διοργανώσεις. Ενημερώθηκε <?= e($updated) ?>.</p>
    </div>
    <?php if ($stats['n'] >= 5): ?><a class="rate" href="?p=results"><b><?= pct($stats['w'], $stats['n']) ?></b><span>επιτυχία σε <?= $stats['n'] ?> προτάσεις <?= MARKETS[$mk]['def'] ?>%+<br> τις τελευταίες 30 ημέρες. <u>Ιστορικό</u></span></a><?php endif; ?>
  </div>
  <?php if (is_demo()): ?><div class="demo">DEMO δεδομένα — βάλε το API key στο config.php για πραγματικούς αγώνες.</div><?php endif; ?>
</div></section>

<div class="wrap main">
  <section>
    <?= ad_slot(ADSENSE_SLOT_TOP, 'ad-top') ?>
    <div class="mkts"><a href="./" class="<?= $mk === 'o15' ? 'on' : '' ?>">Over 1.5</a><a href="?p=over25" class="<?= $mk === 'o25' ? 'on' : '' ?>">Over 2.5</a><a href="?p=gg" class="<?= $mk === 'gg' ? 'on' : '' ?>">Γκολ-Γκολ</a></div>
    <div class="filters">
      <div class="chips" id="days">
        <button class="chip on" data-d="all">Όλες</button>
        <?php $seen = []; foreach ($tips as $t) { $k = date('Y-m-d', $t['ts']); if (isset($seen[$k])) continue; $seen[$k] = gr_day($t['ts']); }
        ksort($seen); foreach ($seen as $k => $lbl): ?><button class="chip" data-d="<?= $k ?>"><?= e($lbl) ?></button><?php endforeach; ?>
      </div>
      <span class="spacer"></span>
      <select id="lg" aria-label="Πρωτάθλημα"><option value="all">Όλα τα πρωταθλήματα</option><?php foreach (LEAGUES as $c => $n): ?><option value="<?= e($c) ?>"><?= e($n) ?></option><?php endforeach; ?></select>
      <select id="mn" aria-label="Ελάχιστη πιθανότητα"><?php foreach (MARKETS[$mk]['steps'] as $v): ?><option value="<?= $v ?>" <?= $v === MARKETS[$mk]['def'] ? 'selected' : '' ?>><?= $v ?>%+</option><?php endforeach; ?></select>
    </div>
    <p class="count" id="cnt" style="margin:-6px 0 12px"></p>

    <div class="list" id="list">
    <?php if (!$tips): ?><div class="empty">Δεν βρέθηκαν αγώνες αυτή τη στιγμή. Δοκίμασε ξανά αργότερα.</div><?php endif; ?>
    <?php foreach ($tips as $i => $t): [$tc, $tl] = tier($t['conf'], $mk);
      $rc = $tc === 'top' ? 'var(--gold)' : ($tc === 'strong' ? 'var(--acc)' : 'var(--blue)'); ?>
      <details class="card" data-d="<?= date('Y-m-d', $t['ts']) ?>" data-l="<?= e($t['league']) ?>" data-c="<?= $t['conf'] ?>" style="--p:<?= $t['conf'] ?>;--rc:<?= $rc ?>">
        <summary>
          <div class="tm-c"><b><?= date('H:i', $t['ts']) ?></b><?= e(gr_day($t['ts'])) ?><?= live_badge($t, $mk) ?></div>
          <div class="duo">
            <div><?= crest($t['home']) ?><span class="nm"><?= e($t['home']['g']) ?></span><?= form_pips($t['H'], $mk) ?></div>
            <div><?= crest($t['away']) ?><span class="nm"><?= e($t['away']['g']) ?></span><?= form_pips($t['A'], $mk) ?></div>
          </div>
          <div class="pr"><div><b><?= $t['conf'] ?>%</b><span class="fo"><span class="lgn"><?= e($t['leagueName']) ?></span><span class="tl"><?= e($tl === 'Κορυφαία επιλογή' ? 'Κορυφαία' : $tl) ?></span></span></div><div class="bar"><i></i></div></div>
          <span class="chev" aria-hidden="true"></span>
        </summary>
        <div class="form">
          <div><h4><?= e($t['home']['g']) ?> <span><?= $t['m'][$mk]['H'] ?>/3</span></h4><ul><?= form_rows($t['H'], $mk) ?></ul></div>
          <div><h4><?= e($t['away']['g']) ?> <span><?= $t['m'][$mk]['A'] ?>/3</span></h4><ul><?= form_rows($t['A'], $mk) ?></ul></div>
        </div>
        <div class="c-foot">
          <span><?= e($t['leagueName']) ?></span>
          <span>Στα πρόσφατα <b><?= $t['hits'] ?>/6</b></span>
          <span>Αναμ. γκολ <b><?= number_format($t['xg'], 2) ?></b></span>
          <span>Δίκαιη απόδοση <b><?= number_format($t['fair'], 2) ?></b></span>
          <a class="more" href="<?= e(match_url($t)) ?>">Πλήρης ανάλυση →</a>
          <?= aff_btn(AFF_OFFER) ?>
        </div>
      </details>
      <?php if (($i + 1) % ADS_EVERY_N_CARDS === 0): ?><?= ad_slot(ADSENSE_SLOT_INFEED, 'feed') ?><?php endif; ?>
    <?php endforeach; ?>
    </div>
    <div style="margin-top:20px"><?= ad_slot(ADSENSE_SLOT_BOTTOM) ?></div>
  </section>

  <aside class="side">
    <?php if (count($top3) >= 2): $prod = array_product(array_column($top3, 'fair')); ?>
    <div class="box">
      <h3>Κουπόνι ημέρας</h3>
      <p class="s">Οι υψηλότερες επιλογές <?= e($ML) ?> · <?= e(gr_day(strtotime($coupon['day']))) ?></p>
      <ul class="slip"><?php foreach ($top3 as $t): ?>
        <li><div><div class="t"><?= e($t['home']['g']) ?> – <?= e($t['away']['g']) ?></div><div class="m"><?= e(gr_day($t['ts'])) ?> <?= date('H:i', $t['ts']) ?></div><div class="m"><?= an_short($data, $t) ?></div><a class="more" href="<?= e(match_url($t)) ?>">Ανάλυση αγώνα →</a></div><span class="o"><?= $t['conf'] ?>%</span></li>
      <?php endforeach; ?></ul>
      <div class="slip-tot"><span>Συνδυαστική πιθανότητα</span><span><?= round(100 / $prod) ?>%</span></div>
      <?= aff_btn('Παίξε το κουπόνι') ?>
    </div>
    <?php endif; ?>

    <?php if (AFF_URL && AFF_NAME): ?>
    <a class="box aff-banner" href="<?= e(AFF_URL) ?>" target="_blank" rel="sponsored noopener">
      <div class="nm"><?= e(AFF_NAME) ?></div><p><?= e(AFF_BANNER_TEXT) ?></p>
      <span class="btn-aff">Εγγραφή <span aria-hidden="true">→</span></span>
      <div class="tc">21+ | Διαφήμιση | Παίξε υπεύθυνα. Ισχύουν όροι.</div>
    </a>
    <?php endif; ?>

    <?php if (TELEGRAM_URL): ?>
    <div class="box tgbox">
      <h3>Τα tips κάθε πρωί στο κινητό</h3>
      <p class="s">Μπες στο δωρεάν κανάλι μας στο Telegram.</p>
      <a class="btn-tg" href="<?= e(TELEGRAM_URL) ?>" target="_blank" rel="noopener">Μπες στο κανάλι</a>
    </div>
    <?php endif; ?>

    <?= ad_slot(ADSENSE_SLOT_INFEED, 'ad-side') ?>

    <div class="box">
      <h3>Πώς διαβάζεται</h3>
      <p class="s" style="margin:0">Το % είναι η πιθανότητα να βγει το σημείο, από τα γκολ που βάζει και δέχεται κάθε ομάδα στη σεζόν. Τα 3 τελευταία παιχνίδια φαίνονται για πληροφορία. Αν η απόδοση του bookmaker είναι πάνω από τη «δίκαιη», έχει αξία. <a href="?p=method" style="color:var(--acc)">Περισσότερα →</a></p>
    </div>
  </aside>
</div>

<?php elseif ($EN): include __DIR__ . '/en.php'; ?>
<?php elseif ($page === 'match'): $t = $M; [$tc, $tl] = tier($t['conf']);
  $rc = $tc === 'top' ? 'var(--gold)' : ($tc === 'strong' ? 'var(--acc)' : 'var(--blue)');
  $H = $t['H']; $A = $t['A']; $hn = $t['home']['g']; $an = $t['away']['g']; ?>
<div class="wrap page" style="max-width:860px">
  <div class="crumbs"><a href="./">Προγνωστικά</a> › <?= e($t['leagueName']) ?> › <?= e($hn) ?> – <?= e($an) ?></div>
  <h1><?= e($hn) ?> – <?= e($an) ?>: Προγνωστικά</h1>
  <p style="color:var(--mut)"><?= e($t['home']['n']) ?> – <?= e($t['away']['n']) ?> · <?= e($t['leagueName']) ?> · <?= ['Κυριακή','Δευτέρα','Τρίτη','Τετάρτη','Πέμπτη','Παρασκευή','Σάββατο'][(int)date('w', $t['ts'])] ?> <?= date('d/m/Y H:i', $t['ts']) ?> (ώρα Ελλάδας) <?= live_badge($t, 'o15') ?></p>
  <div class="mhead">
    <div class="team home"><?= crest($t['home']) ?><div class="nm"><?= e($hn) ?></div><div class="hint">Γηπεδούχος<?php $ps = team_pos($data, $t['league'], $t['home']['id']); if ($ps): ?> · <a href="<?= e(table_url($t['league'])) ?>"><?= $ps ?>η θέση</a><?php endif; ?></div></div>
    <div class="vs"><b><?= date('H:i', $t['ts']) ?></b><?= e(gr_day($t['ts'])) ?></div>
    <div class="team away"><?= crest($t['away']) ?><div class="nm"><?= e($an) ?></div><div class="hint">Φιλοξενούμενος<?php $ps = team_pos($data, $t['league'], $t['away']['id']); if ($ps): ?> · <a href="<?= e(table_url($t['league'])) ?>"><?= $ps ?>η θέση</a><?php endif; ?></div></div>
  </div>
  <h2>Πιθανότητες</h2>
  <div class="mb">
  <?php foreach (MARKETS as $k => $info): $x = $t['m'][$k]; $xt = tier($x['conf'], $k)[0]; ?>
    <div style="--p:<?= $x['conf'] ?>;--rc:<?= $x['conf'] < $info['min'] ? 'var(--mut)' : ['top' => 'var(--gold)', 'strong' => 'var(--acc)', 'good' => 'var(--blue)'][$xt] ?>"><b><?= e($info['label']) ?></b><div class="bar"><i></i></div><span class="pp"><?= $x['conf'] ?>%</span><small>Δίκαιη απόδοση <?= number_format($x['fair'], 2) ?><br><span class="sep"> · </span><?= $x['hits'] ?>/6 στα πρόσφατα</small></div>
  <?php endforeach; ?></div>
  <?= ad_slot(ADSENSE_SLOT_TOP, 'ad-top') ?>
  <?= analysis_html($data, $t, 'el') ?>
  <?php if (TELEGRAM_URL): ?><div class="cta-tg"><div><b>Θες τα tips κάθε πρωί στο κινητό;</b><p>Δωρεάν κανάλι Telegram με τις ισχυρότερες επιλογές και τα αποτελέσματα.</p></div><a class="btn-tg" href="<?= e(TELEGRAM_URL) ?>" target="_blank" rel="noopener">Μπες στο κανάλι</a></div><?php endif; ?>
  <?php if (AFF_URL): ?><p><?= aff_btn(AFF_OFFER) ?></p><?php endif; ?>
  <?php $tips = array_values(array_filter($tips, fn($o) => $o['conf'] >= MIN_SHOW));
  $others = array_slice(array_values(array_filter($tips, fn($o) => $o['id'] !== $t['id'] && date('Y-m-d', $o['ts']) === date('Y-m-d', $t['ts']))), 0, 8);
  if (!$others) $others = array_slice(array_values(array_filter($tips, fn($o) => $o['id'] !== $t['id'])), 0, 8);
  if ($others): ?>
  <h2>Άλλα προγνωστικά Over 1.5</h2>
  <ul><?php foreach ($others as $o): ?>
    <li><a href="<?= e(match_url($o)) ?>" style="color:var(--acc)"><?= e($o['home']['g']) ?> – <?= e($o['away']['g']) ?></a> · <?= e(gr_day($o['ts'])) ?> · <?= $o['conf'] ?>%</li>
  <?php endforeach; ?></ul><?php endif; ?>
  <?= ad_slot(ADSENSE_SLOT_BOTTOM) ?>
  <p style="font-size:12px;color:var(--mut2);margin-top:18px">Στατιστική εκτίμηση, όχι εγγύηση. 21+ | Παίξε υπεύθυνα.</p>
  <?= match_ld($t, 'el') ?>
</div>

<?php elseif ($page === 'past'):
  $tr = load_tracked(); $hg = $P['hg']; $ag = $P['ag']; $fin = $P['status'] === 'FINISHED' && $hg !== null;
  $upc = array_values(array_filter(analyse($data, 'all', 0), fn($t) => in_array($P['h']['id'], [$t['home']['id'], $t['away']['id']], true) || in_array($P['a']['id'], [$t['home']['id'], $t['away']['id']], true)));
  usort($upc, fn($a, $b) => $a['ts'] <=> $b['ts']); $upc = array_slice($upc, 0, 4); ?>
<div class="wrap page" style="max-width:860px">
  <div class="crumbs"><a href="./">Αρχική</a> › <a href="<?= e(table_url($P['lg'])) ?>"><?= e(LEAGUES[$P['lg']] ?? '') ?></a> › Αποτέλεσμα</div>
  <h1><?= e(gr_team($P['h']['n'])) ?> – <?= e(gr_team($P['a']['n'])) ?><?= $fin ? ' <span style="color:var(--acc)">' . $hg . '-' . $ag . '</span>' : '' ?></h1>
  <p><?= e(LEAGUES[$P['lg']] ?? '') ?> · <?= date('d/m/Y H:i', $P['ts']) ?> · <?= $fin ? 'Ο αγώνας ολοκληρώθηκε.' : 'Ο αγώνας δεν έχει ολοκληρωθεί ακόμα.' ?></p>
  <?php $rows = []; foreach (['o15' => 'Over 1.5', 'o25' => 'Over 2.5', 'gg' => 'Γκολ-Γκολ'] as $k => $lb) { $e = $tr[($k === 'o15' ? '' : "$k:") . $P['id']] ?? null; if ($e) $rows[] = [$lb, $e['conf'], $fin ? market_hit($k, $hg, $ag) : null]; } ?>
  <?php if ($rows): ?>
  <h2>Τι είχαμε προβλέψει</h2>
  <table class="tbl"><tr><th>Αγορά</th><th>Πιθανότητα πριν τον αγώνα</th><th>Αποτέλεσμα</th></tr>
  <?php foreach ($rows as [$lb, $c, $hit]): ?><tr><td><?= $lb ?></td><td><?= $c ?>%</td><td><?= $hit === null ? '–' : ($hit ? '✅ Πέρασε' : '❌ Δεν πέρασε') ?></td></tr><?php endforeach; ?>
  </table>
  <p class="note">Όλες οι προβλέψεις καταγράφονται πριν τη σέντρα. Δες ολόκληρο το <a href="?p=results">ιστορικό</a>.</p>
  <?php endif; ?>
  <?php if ($upc): ?>
  <h2>Επόμενοι αγώνες των δύο ομάδων</h2>
  <div class="pgrid">
  <?php foreach ($upc as $t): ?>
    <a class="pc" href="<?= e(match_url($t)) ?>" style="display:block;color:var(--tx)"><div class="pc-h"><b><?= e($t['home']['g']) ?> – <?= e($t['away']['g']) ?></b><small><?= e($t['leagueName']) ?> · <?= e(gr_day($t['ts'])) ?> <?= date('d/m H:i', $t['ts']) ?></small></div>
    <div class="pc-f"><span>Over 1.5 <b><?= $t['m']['o15']['conf'] ?>%</b></span><span>Over 2.5 <b><?= $t['m']['o25']['conf'] ?>%</b></span><span>GG <b><?= $t['m']['gg']['conf'] ?>%</b></span></div></a>
  <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <p><a class="btn-tg" href="./" style="display:inline-block;color:#fff">Δες τα σημερινά προγνωστικά →</a></p>
  <?= ad_slot(ADSENSE_SLOT_BOTTOM) ?>
</div>

<?php elseif ($page === 'art'): ?>
<div class="wrap page art" style="max-width:820px">
  <div class="crumbs"><a href="./">Αρχική</a> › <?= str_starts_with($_GET['a'], 'odigos/') ? 'Οδηγοί › ' : '' ?><?= e($ART[2]) ?></div>
  <h1><?= e($ART[2]) ?></h1>
  <?= $ART[3] ?>
  <?php if (str_starts_with($_GET['a'], 'odigos/')): ?>
  <h2>Άλλοι οδηγοί</h2>
  <ul><?php foreach (ARTICLES as $sl => $a): if ($sl === $_GET['a'] || !str_starts_with($sl, 'odigos/')) continue; ?><li><a href="<?= e(article_url($sl)) ?>"><?= e($a[2]) ?></a></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <?= ad_slot(ADSENSE_SLOT_BOTTOM) ?>
</div>

<?php elseif ($page === 'paroli'):
  $up = fn($mk) => array_values(array_filter(analyse($data, $mk), fn($t) => $t['ts'] > time()));
  $o15 = $up('o15');
  $cnt = []; foreach ($o15 as $t) if ($t['conf'] >= 70) $cnt[date('Y-m-d', $t['ts'])] = ($cnt[date('Y-m-d', $t['ts'])] ?? 0) + 1;
  ksort($cnt); $day = null; foreach ($cnt as $d => $c) if ($c >= 3) { $day = $d; break; }
  $day ??= array_key_first($cnt);
  $byConf = function ($list, $n) use ($day) { $d = array_values(array_filter($list, fn($t) => date('Y-m-d', $t['ts']) === $day)); usort($d, fn($a, $b) => $b['conf'] <=> $a['conf']); return array_slice($d, 0, $n); };
  $coupons = $day ? [
    ['Διπλό Over 1.5', 'Τα 2 πιο πιθανά Over 1.5 της ημέρας', 'Over 1.5', $byConf($o15, 2)],
    ['Τριπλό Over 1.5', 'Τα 3 πιο πιθανά Over 1.5 της ημέρας', 'Over 1.5', $byConf($o15, 3)],
    ['Διπλό Over 2.5', 'Οι 2 αγώνες με τα περισσότερα αναμενόμενα γκολ', 'Over 2.5', $byConf($up('o25'), 2)],
    ['Διπλό Γκολ-Γκολ', 'Οι 2 αγώνες που πιο πιθανά σκοράρουν και οι δύο', 'Γκολ-Γκολ', $byConf($up('gg'), 2)],
  ] : []; ?>
<div class="wrap page" style="max-width:900px">
  <h1>Παρολί ημέρας<?= $day ? ' — ' . e(gr_day(strtotime($day))) . (in_array(gr_day(strtotime($day)), ['Σήμερα', 'Αύριο'], true) ? ' ' . date('d/m', strtotime($day)) : '') : '' ?></h1>
  <p>Έτοιμα κουπόνια με τα πιο δυνατά σημεία της αγωνιστικής, όπως τα βγάζει το στατιστικό μας μοντέλο. Δίπλα σε κάθε κουπόνι θα βρεις τη <b>συνδυαστική πιθανότητα</b> και τη <b>δίκαιη απόδοση</b>: αν η εταιρεία δίνει μεγαλύτερη απόδοση, το παρολί έχει αξία. <a href="<?= e(article_url('odigos/paroli')) ?>">Πώς λειτουργεί το παρολί →</a></p>
  <?= ad_slot(ADSENSE_SLOT_TOP, 'ad-top') ?>
  <?php if (!array_filter($coupons, fn($c) => count($c[3]) >= 2)): ?><div class="empty">Δεν υπάρχουν αρκετά δυνατά σημεία αυτή τη στιγμή. Δες τα <a href="./">προγνωστικά</a> για τις επόμενες ημέρες.</div><?php endif; ?>
  <div class="pgrid">
  <?php foreach ($coupons as [$ttl, $sub, $lbl, $sel]): if (count($sel) < 2) continue;
    $p = array_product(array_map(fn($t) => $t['conf'] / 100, $sel)); $fo = array_product(array_map(fn($t) => $t['fair'], $sel)); ?>
    <div class="pc">
      <div class="pc-h"><b><?= e($ttl) ?></b><small><?= e($sub) ?></small></div>
      <?php foreach ($sel as $t): ?>
      <a class="pc-r" href="<?= e(match_url($t)) ?>"><span><b><?= e($t['home']['g']) ?> – <?= e($t['away']['g']) ?></b><small><?= e($t['leagueName']) ?> · <?= date('H:i', $t['ts']) ?></small><small><?= an_short($data, $t) ?></small><small class="anl">Ανάλυση αγώνα →</small></span><span class="pc-m"><?= e($lbl) ?><small><?= $t['conf'] ?>% · <?= number_format($t['fair'], 2) ?></small></span></a>
      <?php endforeach; ?>
      <div class="pc-f"><span>Πιθανότητα <b><?= round($p * 100) ?>%</b></span><span>Δίκαιη απόδοση <b><?= number_format($fo, 2) ?></b></span></div>
    </div>
  <?php endforeach; ?>
  </div>
  <p class="note">Τα κουπόνια ανανεώνονται αυτόματα κάθε 3 ώρες. Οι πιθανότητες είναι στατιστικές εκτιμήσεις και όχι εγγυήσεις · 21+ · Παίξε υπεύθυνα.</p>
  <?php if (TELEGRAM_URL): ?><div class="cta-tg"><div><b>Το παρολί κάθε πρωί στο κινητό</b><p>Δωρεάν κανάλι Telegram με τα πιο δυνατά σημεία και τα αποτελέσματα.</p></div><a class="btn-tg" href="<?= e(TELEGRAM_URL) ?>" target="_blank" rel="noopener">Μπες στο κανάλι</a></div><?php endif; ?>
  <?= ad_slot(ADSENSE_SLOT_BOTTOM) ?>
</div>

<?php elseif ($page === 'table'):
  $rows = $data['tables'][$TL] ?? []; $ms = $data['leagues'][$TL] ?? []; ?>
<div class="wrap page" style="max-width:1080px">
  <h1>Βαθμολογία <?= e(LEAGUES[$TL]) ?> <?= season_label() ?></h1>
  <p>Η βαθμολογία της <?= e(LEAGUES[$TL]) ?> και, για κάθε ομάδα, σε πόσους από τους αγώνες της φέτος έπιασε <b>Over 1.5</b>, <b>Over 2.5</b> και <b>Γκολ-Γκολ</b>.</p>
  <div class="tabs"><?php foreach (LEAGUES as $c => $n): if (empty($data['tables'][$c])) continue; ?><a href="<?= e(table_url($c)) ?>" class="<?= $c === $TL ? 'on' : '' ?>"><?= e($n) ?></a><?php endforeach; ?></div>
  <?= ad_slot(ADSENSE_SLOT_TOP, 'ad-top') ?>
  <?php if (!$rows): ?><div class="empty">Η βαθμολογία δεν είναι διαθέσιμη αυτή τη στιγμή.</div><?php else: ?>
  <div style="overflow-x:auto"><table class="stt">
    <thead><tr><th>#</th><th class="tm">Ομάδα</th><th>Αγ</th><th class="x">Ν</th><th class="x">Ι</th><th class="x">Η</th><th class="x">Γκολ</th><th class="gdc">Δ</th><th>Β</th><th class="mk">O1.5</th><th class="mk">O2.5</th><th class="mk">GG</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $pc = team_season_pct($ms, $r['id']); ?>
      <tr>
        <td class="ps"><?= $r['p'] ?></td>
        <td class="tm"><?php if ($r['c']): ?><img src="<?= e($r['c']) ?>" alt="" width="20" height="20" loading="lazy"><?php endif; ?><?= e(gr_team($r['n'])) ?></td>
        <td><?= $r['pg'] ?></td><td class="x"><?= $r['w'] ?></td><td class="x"><?= $r['d'] ?></td><td class="x"><?= $r['l'] ?></td>
        <td class="x"><?= $r['gf'] ?>:<?= $r['ga'] ?></td><td class="gdc"><?= $r['gd'] > 0 ? '+' : '' ?><?= $r['gd'] ?></td><td class="pt"><?= $r['pts'] ?></td>
        <?php foreach (['o15' => 75, 'o25' => 55, 'gg' => 55] as $k => $hi): $v = $pc[$k]; ?><td class="mk<?= $v !== null && $v >= $hi ? ' hi' : '' ?>"><?= $v === null ? '–' : $v . '%' ?></td><?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <p class="note">Τα ποσοστά O1.5 / O2.5 / GG δείχνουν σε πόσους από τους αγώνες της ομάδας στη φετινή <?= e(LEAGUES[$TL]) ?> μπήκαν 2+ γκολ, 3+ γκολ ή σκόραραν και οι δύο ομάδες. Με πράσινο οι ομάδες με υψηλά ποσοστά.</p>
  <?php endif; ?>
  <?= ad_slot(ADSENSE_SLOT_BOTTOM) ?>
</div>

<?php elseif ($page === 'live'):
  $byId = []; foreach (analyse($data, 'all', 0, true) as $x) $byId[$x['id']] = $x;
  $days = [];
  foreach ($data['leagues'] as $code => $ms) foreach ($ms as $m) {
    if (!in_array($m['status'], ['SCHEDULED', 'TIMED', 'IN_PLAY', 'PAUSED', 'FINISHED'], true)) continue;
    $ts = strtotime($m['utc']); if ($ts < strtotime('today')) continue;
    $days[date('Y-m-d', $ts)][] = $m + ['lg' => $code, 'ts' => $ts];
  }
  ksort($days); $days = array_slice($days, 0, 2, true); ?>
<div class="wrap page" style="max-width:980px">
  <h1><span class="ldot"></span>Live score</h1>
  <p>Ζωντανά σκορ για τα <?= count(LEAGUES) ?> πρωταθλήματα που αναλύουμε, μαζί με τις πιθανότητές μας για κάθε αγώνα. Ανανεώνεται αυτόματα κάθε λεπτό, με μικρή καθυστέρηση.</p>
  <?= ad_slot(ADSENSE_SLOT_TOP, 'ad-top') ?>
  <?php if (!$days): ?><div class="empty">Δεν υπάρχουν προγραμματισμένοι αγώνες τις επόμενες ημέρες.</div><?php endif; ?>
  <?php foreach ($days as $day => $ms): $ord = array_flip(array_keys(LEAGUES)); usort($ms, fn($a, $b) => $ord[$a['lg']] <=> $ord[$b['lg']] ?: $a['ts'] <=> $b['ts']); $lgPrev = null; ?>
  <h2 class="lvh"><?php $gl = gr_day(strtotime($day)); ?><?= e($gl) ?><?= in_array($gl, ['Σήμερα', 'Αύριο'], true) ? ' ' . date('d/m', strtotime($day)) : '' ?></h2>
  <div style="overflow-x:auto"><table class="lvt"><colgroup><col class="t"><col><col class="s"><col><col class="p"></colgroup>
  <?php foreach ($ms as $m): $live = in_array($m['status'], ['IN_PLAY', 'PAUSED'], true); $t = $byId[$m['id']] ?? null; ?>
    <?php if ($m['lg'] !== $lgPrev): $lgPrev = $m['lg']; ?><tr class="lgr"><td colspan="4"><?= e(LEAGUES[$m['lg']] ?? $m['lg']) ?></td><td class="lbl"><span>Over 1.5</span></td></tr><?php endif; ?>
    <tr data-id="<?= (int)$m['id'] ?>" data-ts="<?= $m['ts'] ?>" class="<?= $live ? 'lvon' : '' ?>">
      <td class="t"><?= $m['status'] === 'FINISHED' ? 'Τελ.' : ($m['status'] === 'PAUSED' ? 'Ημ.' : ($live ? 'LIVE' : date('H:i', $m['ts']))) ?></td>
      <td class="h"><?= e(gr_team($m['h']['n'])) ?></td>
      <td class="s"><b><?= $m['hg'] !== null && $m['status'] !== 'TIMED' && $m['status'] !== 'SCHEDULED' ? $m['hg'] . ' - ' . $m['ag'] : '–' ?></b></td>
      <td class="a"><?= e(gr_team($m['a']['n'])) ?></td>
      <td class="p"><?php if ($t): foreach (['o15' => 'O1.5', 'o25' => 'O2.5', 'gg' => 'GG'] as $k => $lb): $c = $t['m'][$k]['conf']; ?><a href="<?= e(match_url($t)) ?>" class="<?= $c >= MARKETS[$k]['strong'] ? 'hi' : '' ?>"><?= $lb ?> <span><?= $c ?>%</span></a><?php endforeach; endif; ?></td>
    </tr>
  <?php endforeach; ?></table></div>
  <?php endforeach; ?>
  <?php if (TELEGRAM_URL): ?><div class="cta-tg"><div><b>Θες τα tips κάθε πρωί στο κινητό;</b><p>Δωρεάν κανάλι Telegram με τις ισχυρότερες επιλογές και τα αποτελέσματα.</p></div><a class="btn-tg" href="<?= e(TELEGRAM_URL) ?>" target="_blank" rel="noopener">Μπες στο κανάλι</a></div><?php endif; ?>
  <?= ad_slot(ADSENSE_SLOT_BOTTOM) ?>
</div>

<?php elseif ($page === 'results'): $tr = load_tracked();
  $settled = array_filter($tr, fn($r) => isset($r['res'])); uasort($settled, fn($a, $b) => $b['ts'] <=> $a['ts']); ?>
<div class="wrap page" style="max-width:900px">
  <h1>Ιστορικό επιτυχίας</h1>
  <p>Κάθε πρόταση που εμφανίζεται στο site καταγράφεται αυτόματα πριν τη σέντρα και ελέγχεται μετά το τέλος του αγώνα. Δεν σβήνουμε τίποτα.</p>
  <div style="overflow-x:auto"><table class="rtab" style="margin:18px 0"><tr><th>Αγορά</th><th>30 ημέρες</th><th>Συνολικά</th><th>Μέση εκτίμησή μας</th></tr>
  <?php foreach (MARKETS as $k => $info): $m30 = track_stats($tr, 30, 0, $k); $all = track_stats($tr, 3650, 0, $k); ?>
    <tr><td><b><?= e($info['label']) ?></b></td><td class="sc"><?= pct($m30['w'], $m30['n']) ?> <small style="color:var(--mut)">(<?= $m30['w'] ?>/<?= $m30['n'] ?>)</small></td>
    <td class="sc"><?= pct($all['w'], $all['n']) ?> <small style="color:var(--mut)">(<?= $all['w'] ?>/<?= $all['n'] ?>)</small></td><td class="sc"><?= $all['n'] ? $all['avg'] . '%' : '—' ?></td></tr>
  <?php endforeach; ?></table></div>
  <h2>Νέο μοντέλο υπολογισμού</h2>
  <p>Στις αρχικές προβλέψεις το ποσοστό βασιζόταν μόνο στα 3 τελευταία παιχνίδια κάθε ομάδας και τα υψηλά ποσοστά έβγαιναν υπερβολικά. Πλέον χρησιμοποιούμε όλη τη σεζόν. Οι παλιές προβλέψεις μένουν στο ιστορικό όπως ήταν.</p>
  <?php $v2 = array_filter(array_map(fn($k) => track_stats($tr, 3650, 0, $k, MODEL_VERSION), array_combine(array_keys(MARKETS), array_keys(MARKETS))), fn($x) => $x['n'] >= 20);
  if ($v2): ?><table class="rtab"><tr><th>Νέο μοντέλο</th><th>Μέση εκτίμηση</th><th>Πραγματικό</th></tr><?php foreach ($v2 as $k => $x): ?><tr><td><b><?= e(MARKETS[$k]['label']) ?></b></td><td class="sc"><?= $x['avg'] ?>%</td><td class="sc"><?= pct($x['w'], $x['n']) ?> <small style="color:var(--mut)">(<?= $x['w'] ?>/<?= $x['n'] ?>)</small></td></tr><?php endforeach; ?></table>
  <?php else: ?><p class="note">Τα αποτελέσματα του νέου μοντέλου θα εμφανιστούν ξεχωριστά μόλις κριθούν 20 προτάσεις.</p><?php endif; ?>
  <h2>Τελευταίες προτάσεις</h2>
  <?php if (!$settled): ?><p>Οι πρώτες προτάσεις θα κριθούν με την επόμενη αγωνιστική.</p><?php else: ?>
  <div style="overflow-x:auto"><table class="rtab"><tr><th>Ημ/νία</th><th>Αγώνας</th><th>Αγορά</th><th>%</th><th>Σκορ</th><th></th></tr>
  <?php foreach (array_slice($settled, 0, 200, true) as $r): ?>
    <tr><td><?= date('d/m', $r['ts']) ?></td><td><?= e(gr_team($r['h'])) ?> – <?= e(gr_team($r['a'])) ?></td><td><?= e(MARKETS[$r['mk'] ?? 'o15']['label']) ?></td><td><?= $r['conf'] ?>%</td><td class="sc"><?= $r['res'][0] ?>-<?= $r['res'][1] ?></td><td class="<?= $r['hit'] ? 'ok' : 'no' ?>"><?= $r['hit'] ? '✓' : '✕' ?></td></tr>
  <?php endforeach; ?></table></div><?php endif; ?>
</div>

<?php elseif ($page === 'method'): ?>
<div class="wrap page">
  <h1>Πώς βγαίνουν τα προγνωστικά Over 1.5</h1>
  <p>Κάθε λίγες ώρες το σύστημα κατεβάζει όλα τα αποτελέσματα και το πρόγραμμα των διοργανώσεων που καλύπτουμε. Για κάθε επερχόμενο αγώνα χρησιμοποιεί όλα τα παιχνίδια της σεζόν και των δύο ομάδων.</p>
  <h2>1. Επίθεση και άμυνα</h2>
  <p>Συγκρίνουμε τα γκολ που βάζει και δέχεται κάθε ομάδα με τον μέσο όρο της διοργάνωσης. Όταν τα παιχνίδια είναι λίγα, η εκτίμηση μένει πιο κοντά στον μέσο όρο, ώστε δύο-τρία τυχαία σκορ να μη βγάζουν ακραία ποσοστά.</p>
  <h2>2. Αναμενόμενα γκολ</h2>
  <p>Συνδυάζουμε την επίθεση κάθε ομάδας με την άμυνα του αντιπάλου:</p>
  <div class="formula">λ_γηπ = μ.ό. γηπεδούχων × επίθεση_γηπ × άμυνα_φιλ<br>λ_φιλ = μ.ό. φιλοξενουμένων × επίθεση_φιλ × άμυνα_γηπ<br>λ = λ_γηπ + λ_φιλ</div>
  <h2>3. Πιθανότητα</h2>
  <div class="formula">Over 1.5 = 1 − e^(−λ)·(1 + λ)<br>Over 2.5 = 1 − e^(−λ)·(1 + λ + λ²/2)<br>Γκολ-Γκολ = (1 − e^(−λ_γηπ)) × (1 − e^(−λ_φιλ))</div>
  <table class="tbl"><tr><th>Κατηγορία</th><th>Over 1.5</th><th>Over 2.5 / GG</th></tr><tr><td>Κορυφαία επιλογή</td><td><?= MARKETS['o15']['top'] ?>%+</td><td><?= MARKETS['o25']['top'] ?>%+</td></tr><tr><td>Ισχυρή</td><td><?= MARKETS['o15']['strong'] ?>%+</td><td><?= MARKETS['o25']['strong'] ?>%+</td></tr><tr><td>Καλή</td><td><?= MARKETS['o15']['min'] ?>%+</td><td><?= MARKETS['o25']['min'] ?>%+</td></tr></table>
  <h2>Δίκαιη απόδοση</h2>
  <p>Είναι 100 / πιθανότητα (%). Αν ο bookmaker δίνει μεγαλύτερη απόδοση από αυτή, το στοίχημα έχει θετική αξία με βάση το μοντέλο.</p>
  <h2>Περιορισμοί</h2>
  <p>Στα μεγάλα πρωταθλήματα περίπου 8 στους 10 αγώνες βγάζουν ούτως ή άλλως 2+ γκολ, οπότε οι διαφορές ανάμεσα στους αγώνες είναι μικρές. Δεν λαμβάνονται υπόψη τραυματισμοί, κίνητρα ή καιρός. Κανένα προγνωστικό δεν είναι σίγουρο.</p>
</div>

<?php elseif ($page === 'privacy'): ?>
<div class="wrap page">
  <h1>Πολιτική Απορρήτου & Cookies</h1>
  <p>Το <?= e(SITE_NAME) ?> δεν ζητά εγγραφή και δεν συλλέγει προσωπικά στοιχεία απευθείας.</p>
  <h2>Cookies τρίτων</h2>
  <p>Για διαφημίσεις χρησιμοποιούμε το Google AdSense<?= GA_ID ? ' και για στατιστικά το Google Analytics' : '' ?>. Φορτώνουν <b>μόνο αν πατήσεις «Αποδοχή»</b>. Τότε η Google και οι συνεργάτες της μπορεί να χρησιμοποιούν cookies για την προβολή διαφημίσεων με βάση προηγούμενες επισκέψεις σου. Μπορείς να απενεργοποιήσεις τις εξατομικευμένες διαφημίσεις στο <a href="https://adssettings.google.com">adssettings.google.com</a>.</p>
  <p>Αλλάζεις την επιλογή σου όποτε θέλεις από το «Ρυθμίσεις cookies» στο κάτω μέρος κάθε σελίδας. Την επιλογή τη θυμάται μόνο ο browser σου.</p>
  <h2>Τεχνικές υπηρεσίες</h2>
  <p>Το site φιλοξενείται στην Cloudflare, που μετρά την επισκεψιμότητα χωρίς cookies. Οι γραμματοσειρές φορτώνουν από τη Google και τα σήματα των ομάδων από το football-data.org. Οι υπηρεσίες αυτές βλέπουν τη διεύθυνση IP σου, όπως κάθε server που επισκέπτεσαι.</p>
  <?php if (AFF_URL): ?><h2>Σύνδεσμοι συνεργατών</h2>
  <p>Ορισμένοι σύνδεσμοι είναι συνεργατικοί (affiliate). Αν εγγραφείς μέσω αυτών μπορεί να λάβουμε προμήθεια χωρίς επιπλέον κόστος για εσένα.</p><?php endif; ?>
  <h2>Επικοινωνία</h2>
  <p><?php if (SITE_EMAIL): ?><a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a><?php elseif (TELEGRAM_URL): ?>Μέσω του καναλιού μας στο <a href="<?= e(TELEGRAM_URL) ?>" target="_blank" rel="noopener">Telegram</a>.<?php endif; ?></p>
</div>

<?php elseif ($page === '404'): ?>
<div class="wrap page">
  <h1>Η σελίδα δεν βρέθηκε</h1>
  <p>Ο σύνδεσμος είναι παλιός ή γράφτηκε λάθος. Συνέχισε από εδώ:</p>
  <ul><li><a href="./">Προγνωστικά Over 1.5</a></li><li><a href="?p=over25">Προγνωστικά Over 2.5</a></li><li><a href="?p=gg">Προγνωστικά Γκολ-Γκολ</a></li><li><a href="?p=live">Live score</a></li></ul>
</div>

<?php else: ?>
<div class="wrap page">
  <h1>Όροι Χρήσης & Υπεύθυνο Παιχνίδι</h1>
  <p>Το περιεχόμενο είναι αποκλειστικά ενημερωτικό και βασίζεται σε στατιστικά. Δεν αποτελεί συμβουλή ή εγγύηση αποτελέσματος.</p>
  <h2>21+</h2>
  <p>Το site απευθύνεται μόνο σε άτομα 21 ετών και άνω. Η συμμετοχή σε τυχερά παίγνια επιτρέπεται μόνο σε άτομα άνω των 21 ετών στην Ελλάδα και μόνο σε εταιρείες αδειοδοτημένες από την ΕΕΕΠ.</p>
  <h2>Παίξε υπεύθυνα</h2>
  <ul><li>Βάλε όριο χρημάτων και χρόνου πριν ξεκινήσεις.</li><li>Μην κυνηγάς τις απώλειες.</li><li>Ο τζόγος δεν είναι τρόπος βιοπορισμού.</li></ul>
  <p>Αν χρειάζεσαι βοήθεια: ΚΕΘΕΑ ΑΛΦΑ — Γραμμή βοήθειας για τον τζόγο 1114.</p>
</div>
<?php endif; ?>

<?php if ($EN): ?>
<footer><div class="wrap">
  <div class="fcols">
    <div class="rg"><span class="r18">21+</span><span>For adults only (21+ in Greece). Gambling can be addictive and you can lose money. Help in Greece: 1114.</span></div>
    <div><h4>Over15 Tips</h4><a href="<?= en_index_url() ?>">Match analysis</a><a href="./" hreflang="el">Greek site</a></div>
    <div><h4>In Greek</h4><a href="?p=results" hreflang="el">Track record</a><a href="?p=method" hreflang="el">Method</a></div>
    <div><h4>Legal (Greek)</h4><a href="?p=terms" hreflang="el">Terms</a><a href="?p=privacy" hreflang="el">Privacy</a><a href="#" id="ckset">Cookie settings</a></div>
  </div>
  <p class="legal">© <?= date('Y') ?> <?= e(SITE_NAME) ?> · Predictions are statistical estimates, not guarantees. Data: football-data.org</p>
</div></footer>
<?php else: ?>
<footer><div class="wrap">
  <div class="fcols">
    <div class="rg"><span class="r18">21+</span><span>Παίξε υπεύθυνα. Το στοίχημα ενέχει κίνδυνο εθισμού και απώλειας περιουσίας. Γραμμή βοήθειας: 1114.</span></div>
    <div><h4>Προγνωστικά</h4><a href="./">Over 1.5</a><a href="?p=over25">Over 2.5</a><a href="?p=gg">Γκολ-Γκολ</a><a href="?p=paroli">Παρολί ημέρας</a><a href="?p=live">Live score</a><a href="?p=results">Ιστορικό</a></div>
    <div><h4>Οδηγοί</h4><a href="<?= e(article_url('odigos/over-15')) ?>">Τι είναι το Over 1.5</a><a href="<?= e(article_url('odigos/over-25')) ?>">Τι είναι το Over 2.5</a><a href="<?= e(article_url('odigos/gkol-gkol')) ?>">Τι είναι το Γκολ-Γκολ</a><a href="<?= e(article_url('odigos/paroli')) ?>">Τι είναι το παρολί</a><a href="?p=method">Μεθοδολογία</a></div>
    <div><h4>Το site</h4><a href="<?= e(article_url('sxetika')) ?>">Σχετικά</a><a href="<?= e(article_url('diafaneia')) ?>">Διαφάνεια</a><a href="?p=terms">Όροι & Υπεύθυνο Παιχνίδι</a><a href="?p=privacy">Απόρρητο</a><a href="#" id="ckset">Ρυθμίσεις cookies</a></div>
  </div>
  <p class="legal">© <?= date('Y') ?> <?= e(SITE_NAME) ?> · Τα προγνωστικά είναι στατιστικές εκτιμήσεις, όχι εγγυήσεις. Δεδομένα: football-data.org<?= AFF_URL ? ' · Ορισμένοι σύνδεσμοι είναι διαφημιστικοί.' : '' ?></p>
</div></footer>

<nav id="tabs" aria-label="Κύριο μενού">
  <a href="./" class="<?= isset($LIST_PAGES[$page]) || $page === 'match' ? 'on' : '' ?>"><svg viewBox="0 0 24 24"><path d="M4 19V11M10 19V5M16 19v-6M21 19H3"/></svg>Tips</a>
  <a href="?p=paroli" class="<?= $page === 'paroli' ? 'on' : '' ?>"><svg viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/></svg>Παρολί</a>
  <a href="?p=live" class="<?= $page === 'live' ? 'on' : '' ?>"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="2"/><path d="M7.5 7.5a6.4 6.4 0 0 0 0 9M16.500 7.500a6.400 6.400 0 0 1 0 9M4.500 4.500a10.600 10.600 0 0 0 0 15M19.500 4.500a10.600 10.600 0 0 1 0 15"/></svg>Live</a>
  <a href="<?= e(table_url(array_key_first(LEAGUES))) ?>" class="<?= $page === 'table' ? 'on' : '' ?>"><svg viewBox="0 0 24 24"><path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01"/></svg>Βαθμολογίες</a>
  <a href="?p=results" class="<?= $page === 'results' ? 'on' : '' ?>"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>Ιστορικό</a>
</nav>
<?php endif; ?>
<?php if ($EN): ?><div id="ck"><span>We would like to use Google cookies for ads. They load only if you accept. <a href="?p=privacy">More (Greek)</a></span><span class="ckb"><button id="ckno">Reject</button><button id="ckok">Accept</button></span></div><?php else: ?>
<div id="ck"><span>Θέλουμε να χρησιμοποιήσουμε cookies της Google για διαφημίσεις. Φορτώνουν μόνο αν τα αποδεχτείς. <a href="?p=privacy">Περισσότερα</a></span><span class="ckb"><button id="ckno">Απόρριψη</button><button id="ckok">Αποδοχή</button></span></div>
<?php endif; ?>

<script>
(function(){
  var list=document.getElementById('list'); if(!list) return initCk();
  var st={d:'all',l:'all',m:+document.getElementById('mn').value};
  function apply(){
    var n=0;
    list.querySelectorAll('.card').forEach(function(c){
      var ok=(st.d==='all'||c.dataset.d===st.d)&&(st.l==='all'||c.dataset.l===st.l)&&(+c.dataset.c>=st.m);
      c.style.display=ok?'':'none'; if(ok)n++;
    });
    document.getElementById('cnt').textContent=n===1?'1 αγώνας ταιριάζει στα φίλτρα':n+' αγώνες ταιριάζουν στα φίλτρα';
  }
  document.querySelectorAll('#days .chip').forEach(function(b){b.onclick=function(){
    document.querySelectorAll('#days .chip').forEach(function(x){x.classList.remove('on')});b.classList.add('on');st.d=b.dataset.d;apply();}});
  document.getElementById('lg').onchange=function(){st.l=this.value;apply()};
  document.getElementById('mn').onchange=function(){st.m=+this.value;apply()};
  /* Ξεκινάμε από την πιο κοντινή μέρα με αγώνες, όχι και από τις 14 μαζί */
  var ds=[].slice.call(document.querySelectorAll('#days .chip')).filter(function(b){return b.dataset.d!=='all'&&list.querySelector('.card[data-d="'+b.dataset.d+'"]')&&[].some.call(list.querySelectorAll('.card[data-d="'+b.dataset.d+'"]'),function(c){return +c.dataset.c>=st.m})});
  if(ds[0]) ds[0].click(); else apply();
  initCk();
  function initCk(){
    var k=document.getElementById('ck'),v=null; try{v=localStorage.getItem('ck')}catch(e){}
    function set(x){try{localStorage.setItem('ck',x)}catch(e){} k.style.display='none'; if(x==='1')loadTracking(); else if(window.__trk)location.reload()}
    document.getElementById('ckok').onclick=function(){set('1')}; document.getElementById('ckno').onclick=function(){set('0')};
    document.getElementById('ckset').onclick=function(e){e.preventDefault();k.style.display='flex'};
    if(v===null)k.style.display='flex';
  }
})();
</script>
<script>
/* Live σκορ: ρωτά το /api/live κάθε λεπτό όσο κάποιος αγώνας της σελίδας είναι σε εξέλιξη */
(function(){
  var els=[].slice.call(document.querySelectorAll('[data-id][data-ts]')); if(!els.length||!window.fetch) return;
  function hit(mk,h,a){return mk==='o25'?h+a>=3:(mk==='gg'?(h>0&&a>0):h+a>=2)}
  function want(){var n=Date.now()/1e3;return els.some(function(e){var t=+e.dataset.ts;return e.dataset.done!=='1'&&n>t-300&&n<t+3*3600})}
  function upd(d){els.forEach(function(e){
    var m=d.m[e.dataset.id]; if(!m||m[1]==null) return;
    var st=m[0],h=m[1],a=m[2],on=st==='IN_PLAY'||st==='PAUSED',fin=st==='FINISHED',min=m[3]?m[3]+"' ":'';
    if(!on&&!fin) return; if(fin) e.dataset.done='1';
    if(e.classList.contains('lv')){var ok=hit(e.dataset.mk,h,a);e.hidden=false;
      if(fin){e.className='lv '+(ok?'win':'lose');e.textContent='<?= $EN ? 'FT' : 'Τελικό' ?> '+h+'-'+a+(ok?' ✅':' ❌')}
      else{e.className='lv on';e.textContent=(st==='PAUSED'?'<?= $EN ? 'HT' : 'Ημίχρ.' ?> ':'LIVE '+min)+h+'-'+a+(ok?' ✅':'')}
    }else{var s=e.querySelector('.s b'),t=e.querySelector('.t');if(s)s.textContent=h+' - '+a;
      e.classList.toggle('lvon',on);if(t)t.textContent=fin?'Τελ.':(st==='PAUSED'?'Ημ.':(m[3]?m[3]+"'":'LIVE'))}
  })}
  function go(){
    if(want()&&!document.hidden) fetch('/api/live').then(function(r){return r.ok?r.json():null}).then(function(d){if(d&&d.m)upd(d)}).catch(function(){});
    setTimeout(go,60000);
  }
  go();
})();
</script>
</body>
</html>
