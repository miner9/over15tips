<?php
// Φτιάχνει στατικό site στο dist/ (για Cloudflare Pages). Χρήση: php build.php
if (PHP_SAPI !== 'cli') exit;
define('STATIC_BUILD', true);
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/articles.php';
require_once __DIR__ . '/analysis.php';
if (!is_demo() && (!is_file(CACHE_FILE) || time() - filemtime(CACHE_FILE) > 600)) refresh_cache();

$out = __DIR__ . '/dist';
@mkdir("$out/agonas", 0755, true);
@mkdir("$out/en/match", 0755, true);

// καταγραφή προτάσεων + αποτελεσμάτων (ιστορικό επιτυχίας)
$data = load_data();
$tips = analyse($data);
track_tips(['o15' => $tips, 'o25' => analyse($data, 'o25'), 'gg' => analyse($data, 'gg')], $data);

function render(array $get): string {
    $_GET = $get;
    ob_start();
    include __DIR__ . '/index.php';
    $html = ob_get_clean();
    foreach (['method', 'privacy', 'terms', 'results', 'over25', 'gg', 'live', 'paroli'] as $p) $html = str_replace('href="?p=' . $p . '"', 'href="/' . $p . '"', $html);
    return str_replace('href="./"', 'href="/"', $html);
}

$pages = ['home' => 'index.html', 'over25' => 'over25.html', 'gg' => 'gg.html', 'method' => 'method.html', 'privacy' => 'privacy.html', 'terms' => 'terms.html', 'results' => 'results.html', 'live' => 'live.html', 'paroli' => 'paroli.html'];
$urls = [];
foreach ($pages as $p => $file) {
    file_put_contents("$out/$file", render(['p' => $p]));
    $urls[] = SITE_URL . '/' . ($file === 'index.html' ? '' : basename($file, '.html'));
}
// οδηγοί / διαφάνεια / σχετικά
foreach (array_keys(ARTICLES) as $sl) {
    @mkdir(dirname("$out/$sl.html"), 0755, true);
    file_put_contents("$out/$sl.html", render(['p' => 'art', 'a' => $sl]));
    $urls[] = SITE_URL . '/' . $sl;
}
// βαθμολογίες
@mkdir("$out/vathmologia", 0755, true);
foreach (LEAGUES as $code => $name) {
    if (empty($data['tables'][$code])) continue;
    $f = 'vathmologia/' . slugify($name) . '.html';
    file_put_contents("$out/$f", render(['p' => 'table', 'lg' => $code]));
    $urls[] = SITE_URL . '/' . substr($f, 0, -5);
}
// σελίδα για κάθε αγώνα που εμφανίζεται σε τουλάχιστον μία αγορά
$matchPages = match_pages($data);
file_put_contents("$out/en/index.html", render(['p' => 'en']));
$urls[] = SITE_URL . '/en/';
foreach ($matchPages as $t) {
    $f = 'agonas/' . match_slug($t) . '.html';
    file_put_contents("$out/$f", render(['p' => 'match', 'id' => $t['id']]));
    $urls[] = SITE_URL . '/' . substr($f, 0, -5);
    file_put_contents("$out/en/match/" . match_slug($t) . '.html', render(['p' => 'enmatch', 'id' => $t['id']]));
    $urls[] = SITE_URL . '/en/match/' . match_slug($t);
}
echo count($matchPages) . " σελίδες αγώνων\n";
// Μόνιμες σελίδες για αγώνες που έπαιξαν (τελευταίες 120 ημέρες), ώστε τα παλιά URL να μην επιστρέφουν 404
$have = []; foreach ($matchPages as $t) $have[$t['id']] = true;
$past = 0; $since = gmdate('Y-m-d\TH:i:s\Z', time() - 120 * 86400);
foreach ($data['leagues'] as $code => $ms) foreach ($ms as $m) {
    if (isset($have[$m['id']]) || $m['status'] !== 'FINISHED' || $m['utc'] < $since) continue;
    $f = 'agonas/' . slugify($m['h']['n'] . ' ' . $m['a']['n']) . '-' . date('Y-m-d', strtotime($m['utc'])) . '.html';
    file_put_contents("$out/$f", render(['p' => 'past', 'id' => $m['id']]));
    if ($m['utc'] >= EN_SINCE) file_put_contents("$out/en/match/" . basename($f), render(['p' => 'enpast', 'id' => $m['id']]));
    $past++;
}
echo "$past σελίδες ολοκληρωμένων αγώνων\n";

// ---- Εικόνες για Instagram/TikTok (το PNG το βγάζει το GitHub Action με headless Chrome)
@mkdir("$out/share", 0755, true);
foreach (['story', 'post'] as $f) file_put_contents("$out/share/$f.html", shell_exec('php ' . escapeshellarg(__DIR__ . '/share.php') . ' ' . $f));
$pk = pick_day_tips($tips, TG_MIN_CONF, 7);
$dayLbl = $pk['day'] ? ['Κυριακή','Δευτέρα','Τρίτη','Τετάρτη','Πέμπτη','Παρασκευή','Σάββατο'][(int)date('w', strtotime($pk['day']))] . ' ' . date('d/m', strtotime($pk['day'])) : '';
$cap = "⚽ Προγνωστικά Over 1.5 γκολ" . ($dayLbl ? " — $dayLbl" : '') . "\n\n";
foreach ($pk['tips'] as $t) $cap .= "✅ {$t['home']['g']} – {$t['away']['g']} ({$t['conf']}%)\n";
$cap .= "\n📲 Δωρεάν κάθε πρωί στο Telegram — link στο bio\n🔎 Ανάλυση: " . preg_replace('#^https?://#', '', SITE_URL) . "\n\n21+ | Παίξε υπεύθυνα\n#στοιχημα #προγνωστικα #over15 #ποδοσφαιρο #footballtips #bettingtips";
file_put_contents("$out/share/caption.txt", $cap);
// Feed για αυτόματο post στο Facebook (Make.com): έχει εγγραφή μόνο την ημέρα των tips, από τις 08:00
$fbItem = '';
if ($pk['tips']) {
    $fbCap = str_replace(['Telegram — link στο bio', 'Ανάλυση: ' . preg_replace('#^https?://#', '', SITE_URL)], [TELEGRAM_URL ? 'Telegram: ' . TELEGRAM_URL : 'Telegram', 'Ανάλυση: ' . SITE_URL], $cap);
    $img = SITE_URL . '/share/post.png?d=' . $pk['day'];
    $x1 = fn($t) => htmlspecialchars($t, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $fbItem = '<item><title>' . $x1("Προγνωστικά Over 1.5 — $dayLbl") . '</title><link>' . $x1(SITE_URL . '/?d=' . $pk['day']) . '</link><guid isPermaLink="false">over15-' . $pk['day'] . '</guid><pubDate>' . date(DATE_RSS, strtotime($pk['day'] . ' 08:00')) . '</pubDate><description>' . $x1($fbCap) . '</description><enclosure url="' . $x1($img) . '" type="image/png" length="0"/></item>';
}
$fbFeed = fn($item) => '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>' . e(SITE_NAME) . '</title><link>' . e(SITE_URL) . '</link><description>Tips ημέρας για Facebook</description>' . $item . '</channel></rss>';
$fbToday = $pk['day'] === date('Y-m-d') && (int)date('G') >= 8;
file_put_contents("$out/share/facebook.xml", $fbFeed($fbToday ? $fbItem : ''));
file_put_contents("$out/share/facebook-next.xml", $fbFeed($fbItem)); // προεπισκόπηση, δεν δημοσιεύεται
$v = date('YmdHi');
file_put_contents("$out/share/index.html", '<!DOCTYPE html><html lang="el"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Social — ' . e(SITE_NAME) . '</title>
<style>body{font-family:system-ui,sans-serif;background:#0a0e13;color:#e9eef4;margin:0;padding:18px;max-width:560px;margin:auto}h1{font-size:20px}h2{font-size:15px;color:#8796a8;margin:22px 0 8px}img{width:100%;border-radius:12px;border:1px solid #283545}a.b,button{display:block;width:100%;text-align:center;background:#2bd576;color:#04140b;font-weight:800;padding:12px;border-radius:10px;margin-top:8px;text-decoration:none;border:0;font-size:15px}pre{white-space:pre-wrap;background:#121922;border:1px solid #283545;border-radius:10px;padding:12px;font-size:14px}p{color:#8796a8;font-size:13px}</style></head><body>
<h1>📲 Εικόνες για social — ' . e($dayLbl ?: 'επόμενη αγωνιστική') . '</h1><p>Στο κινητό: πάτα παρατεταμένα την εικόνα → Αποθήκευση. Ανανεώνεται αυτόματα κάθε 3 ώρες.</p>
<h2>Story (Instagram / TikTok / Facebook)</h2><img src="story.png?v=' . $v . '" alt=""><a class="b" href="story.png?v=' . $v . '" download="over15-story.png">Κατέβασμα story</a>
<h2>Post (Instagram feed)</h2><img src="post.png?v=' . $v . '" alt=""><a class="b" href="post.png?v=' . $v . '" download="over15-post.png">Κατέβασμα post</a>
<h2>Κείμενο για τη λεζάντα</h2><pre id="c">' . e($cap) . '</pre><button onclick="navigator.clipboard.writeText(document.getElementById(\'c\').innerText);this.textContent=\'Αντιγράφηκε ✓\'">Αντιγραφή κειμένου</button>
</body></html>');

copy(__DIR__ . '/ads.txt', "$out/ads.txt");
// Cloudflare Pages Functions (π.χ. /api/live)
@mkdir("$out/functions/api", 0755, true);
foreach (glob(__DIR__ . '/functions/api/*.js') as $f) copy($f, "$out/functions/api/" . basename($f));
@mkdir("$out/assets", 0755, true);
copy(__DIR__ . '/_headers', "$out/_headers");
foreach (glob(__DIR__ . '/assets/*') as $a) copy($a, "$out/assets/" . basename($a));
file_put_contents("$out/robots.txt", "User-agent: *\nAllow: /\nSitemap: " . SITE_URL . "/sitemap.xml\n");
$x = '';
foreach ($urls as $u) $x .= '<url><loc>' . htmlspecialchars($u) . '</loc><lastmod>' . date('Y-m-d') . '</lastmod></url>';
file_put_contents("$out/sitemap.xml", '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . $x . '</urlset>');
file_put_contents("$out/404.html", render(['p' => '404']));
echo "OK\n";
