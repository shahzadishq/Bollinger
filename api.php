<?php
/* Abbruch Böllinger – Backend für Formular, Dashboard und Terminbuchung (PHP, läuft auf STRATO).
   Portierung von assets/js/automation-core.js (engine) und worker/index.js. Keine Fremdbibliotheken. */

// ===================== Einstellungen =====================
// Solange hier eine Adresse steht, gehen ALLE E-Mails (auch an Kunden und an den Betrieb) nur an diese Adresse.
// Erst leeren ('') wenn der Versand an echte Empfänger freigegeben ist.
const MAIL_LOCK = 'info@xn--abbruch-bllinger-uwb.de';
// Absender: muss ein echtes Postfach (oder Alias) dieser Domain bei STRATO sein
const MAIL_FROM = 'info@xn--abbruch-bllinger-uwb.de';
// Benachrichtigung über neue Anfragen geht an diese Adresse (leer = Adresse aus den Dashboard-Einstellungen)
const BENACHRICHTIGUNG_AN = MAIL_LOCK; // Test. Später: 'info@xn--abbruch-bllinger-uwb.de'
// true = Kunden bekommen E-Mails (Bestätigung, Kostenschätzung, Termin). false = Kunden bekommen keine E-Mail.
const KUNDEN_EMAILS = false;
// true = Dashboard (dashboard.html) ist nutzbar und die Benachrichtigung enthält den Dashboard-Button. false = ausgeblendet.
const DASHBOARD_AN = false;
// ==========================================================

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Berlin');
mb_internal_encoding('UTF-8');

const DATA_DIR = __DIR__ . '/boe-data';
$BOE = json_decode(<<<'JSONDATA'
{"DEFAULTS":{"counter":0,"siteUrl":"https://xn--abbruch-bllinger-uwb.de/","company":{"name":"Abbruch Böllinger","street":"Im Schlangengarten 40","city":"76877 Offenbach an der Queich","tel":"06348 9848744","mobil":"0176 65357084"},"mail":{"testMode":true,"testEmail":"info@xn--abbruch-bllinger-uwb.de","ownerEmail":"info@xn--abbruch-bllinger-uwb.de"},"auto":{"autoQuote":true,"delayMin":2,"spread":15,"vat":19,"validDays":30,"followDays":3,"followMail":false},"booking":{"url":"","times":"08:00, 10:00, 13:00, 15:00","days":10},"prices":{"demontage":{"label":"Demontage","rate":45,"disposal":12,"min":900},"abbruch":{"label":"Abbruch","rate":85,"disposal":35,"min":4500},"entruempelung":{"label":"Entrümpelung","rate":22,"disposal":10,"min":450},"entkernung":{"label":"Entkernung & Entsorgung","rate":55,"disposal":22,"min":1800},"industriedemontage":{"label":"Industriedemontage","rate":60,"disposal":15,"min":3500},"schadstoffdemontage":{"label":"Schadstoffdemontage","rate":75,"disposal":30,"min":1900}},"factors":{"haus":100,"wohnung":105,"gewerbe":90,"nebengebaeude":85,"sonstiges":100},"setup":350,"asap":10,"tplV":2,"templates":{"thanks":{"subject":"Vielen Dank für Ihre Anfrage, {{name}}","title":"Vielen Dank für Ihre Anfrage.","body":"Guten Tag **{{name}}**,\n\nvielen Dank für Ihre Anfrage bei **Abbruch Böllinger**. Ihre Angaben sind bei uns eingegangen:\n\n{{projekt}}\n\n**So geht es weiter:**\n1. In den nächsten **5 Minuten** erhalten Sie eine erste Kostenschätzung als PDF per E-Mail.\n2. Innerhalb von **24 Stunden** melden wir uns persönlich bei Ihnen.\n\n*Sie möchten nicht warten?* Dann buchen Sie direkt einen Termin:\n\n{{termin_button}}\n\nOder rufen Sie uns an: **{{telefon}}**\n\nMit freundlichen Grüßen\n**Markus & Joshua Böllinger**"},"quote":{"subject":"Ihre Kostenschätzung {{nummer}} – {{leistung}}","title":"Ihre Kostenschätzung ist da.","body":"Guten Tag **{{name}}**,\n\nwie angekündigt erhalten Sie im Anhang Ihre **Kostenschätzung als PDF**.\n\n> {{leistung}}, ca. {{flaeche}} m² in {{ort}}:\n> voraussichtlich **{{preis_von}} bis {{preis_bis}}** inkl. MwSt.\n\n*Die Schätzung beruht auf Ihren Angaben und ist unverbindlich. Den genauen Preis nennen wir Ihnen nach einer Besichtigung vor Ort.*\n\n{{termin_button}}\n\nUnabhängig davon meldet sich innerhalb von **24 Stunden** ein Ansprechpartner bei Ihnen und klärt die Details.\n\nMit freundlichen Grüßen\n**Markus & Joshua Böllinger**"},"booking":{"subject":"Ihr Termin am {{termin}}","title":"Ihr Termin ist eingetragen.","body":"Guten Tag **{{name}}**,\n\nIhr Besichtigungstermin ist eingetragen:\n\n> **{{termin}} Uhr**\n> {{ort}}\n\n*Falls etwas dazwischenkommt, rufen Sie uns bitte kurz an:* **{{telefon}}**\n\nMit freundlichen Grüßen\n**Markus & Joshua Böllinger**"},"followup":{"subject":"Ihre Kostenschätzung {{nummer}}: Haben Sie noch Fragen?","title":"Haben Sie noch Fragen?","body":"Guten Tag **{{name}}**,\n\nvor ein paar Tagen haben wir Ihnen die Kostenschätzung **{{nummer}}** für {{leistung}} in {{ort}} geschickt:\n\n> voraussichtlich **{{preis_von}} bis {{preis_bis}}** inkl. MwSt.\n\nHaben Sie noch Fragen, oder sollen wir uns das Objekt vor Ort ansehen? Die Besichtigung ist *unverbindlich*.\n\n{{termin_button}}\n\nOder rufen Sie uns einfach an: **{{telefon}}**\n\nMit freundlichen Grüßen\n**Markus & Joshua Böllinger**"}}},"STATUS":[["neu","Neu"],["angebot","Angebot gesendet"],["termin","Termin gebucht"],["gewonnen","Gewonnen"],["verloren","Verloren"]],"OBJEKT":{"haus":"Haus / Einfamilienhaus","wohnung":"Wohnung","gewerbe":"Gewerbe- oder Industriefläche","nebengebaeude":"Garage oder Nebengebäude","sonstiges":"Sonstiges / weiß ich nicht"},"ZEITRAUM":{"asap":"So schnell wie möglich","monate":"In den nächsten 1–3 Monaten","spaeter":"Später","info":"Ich möchte mich erst informieren"},"QUELLE":{"telefon":"Telefon","whatsapp":"WhatsApp","email":"E-Mail","persoenlich":"Persönlich","empfehlung":"Empfehlung","sonstiges":"Sonstiges"}}
JSONDATA, true);

/* Logo und Schriftbreiten aus assets/js/automation-core.js (gemeinsame Quelle mit dem Dashboard) */
(function () {
  global $BOE;
  $core = @file_get_contents(__DIR__ . '/assets/js/automation-core.js');
  if (!$core || !preg_match("/var LOGO=\{w:(\d+),h:(\d+),b64:'([A-Za-z0-9+\/=]+)'\}/", $core, $m) || !preg_match('/var W=\{n:\[([^\]]*)\],b:\[([^\]]*)\]\}/', $core, $w)) { $BOE['LOGO'] = null; return; }
  $BOE['LOGO'] = ['w' => (int)$m[1], 'h' => (int)$m[2], 'b64' => $m[3]];
  $BOE['W'] = ['n' => array_map('intval', explode(',', $w[1])), 'b' => array_map('intval', explode(',', $w[2]))];
})();

/* ---------------- Helfer ---------------- */
function has($o, $k) { return is_array($o) && array_key_exists($k, $o); }
function esc($s) { return htmlspecialchars((string)($s === null ? '' : $s), ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE, 'UTF-8'); }
function jsround($n) { return floor($n + 0.5); }
function round2($n) { return jsround($n * 100) / 100; }
function fixed($n, $d) { return number_format((float)$n, $d, '.', ''); }
function num($n, $d) { $s = number_format(abs((float)$n), $d, ',', '.'); return ($n < 0 ? '-' : '') . $s; }
function eur($n, $d = 2) { return num($n, $d) . ' €'; }
function pad($n) { return ($n < 10 ? '0' : '') . $n; }
function dateDe($iso) { if (!preg_match('/^(\d{4})-(\d\d)-(\d\d)(?:[ T](\d\d:\d\d))?/', (string)$iso, $m)) return ''; return $m[3] . '.' . $m[2] . '.' . $m[1] . (!empty($m[4]) ? ', ' . $m[4] : ''); }
function addDays($ymd, $n) { $p = explode('-', $ymd); $t = gmmktime(0, 0, 0, (int)$p[1], (int)$p[2] + $n, (int)$p[0]); return gmdate('Y-m-d', $t); }
function weekday($ymd) { $p = explode('-', $ymd); return (int)gmdate('w', gmmktime(0, 0, 0, (int)$p[1], (int)$p[2], (int)$p[0])); }
function holiday($ymd) {
  if (preg_match('/-(01-01|05-01|10-03|11-01|12-24|12-25|12-26|12-31)$/', $ymd)) return true;
  $y = (int)substr($ymd, 0, 4); $a = $y % 19; $b = intdiv($y, 100); $c = $y % 100;
  $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
  $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451); $n = $h + $l - 7 * $m + 114;
  $easter = $y . '-' . pad(intdiv($n, 31)) . '-' . pad($n % 31 + 1);
  foreach ([-2, 1, 39, 50, 60] as $d) if (addDays($easter, $d) === $ymd) return true;
  return false;
}
function clean($v, $max) { $s = (string)($v === null ? '' : (is_bool($v) ? ($v ? 'true' : 'false') : $v)); $s = preg_replace('/[\x{0000}-\x{0008}\x{000b}-\x{001f}]/u', ' ', $s); return mb_substr(trim($s), 0, $max); }
function line($v, $max) { return preg_replace('/\s+/u', ' ', clean($v, $max)); }
function isMail($s) { return (bool)preg_match('/^[^\s@<>,;"]+@[^\s@<>,;"]+\.[^\s@<>,;"]{2,}$/u', $s); }
function uri($s) { return strtr(rawurlencode((string)$s), ['%21' => '!', '%2A' => '*', '%27' => "'", '%28' => '(', '%29' => ')']); }
function jsnum($v) { if (is_bool($v) || is_array($v) || $v === null) return NAN; $s = trim(str_replace(',', '.', (string)$v)); return preg_match('/^[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?/', $s, $m) ? (float)$m[0] : NAN; }
function isMobile() { return (bool)preg_match('/Mobi|Android|iPhone|iPod|Windows Phone|webOS|BlackBerry/i', $_SERVER['HTTP_USER_AGENT'] ?? ''); }
function nowMs() { return (int)floor(microtime(true) * 1000); }
function stamp() { return date('Y-m-d H:i'); }
function token() { return bin2hex(random_bytes(16)); }
function fail($msg) { throw new RuntimeException($msg); }

/* ---------------- Einstellungen ---------------- */
function defaults() { global $BOE; return $BOE['DEFAULTS']; }
function unmark($t) { $t = preg_replace('/^> ?/m', '', (string)$t); $t = preg_replace('/\*\*([^*\n]+)\*\*/', '$1', $t); return preg_replace('/\*([^*\n]+)\*/', '$1', $t); }
function merge($def, $inp) {
  $o = [];
  foreach ($def as $k => $d) {
    $v = is_array($inp) && array_key_exists($k, $inp) ? $inp[$k] : null;
    if (is_array($d)) $o[$k] = merge($d, is_array($v) ? $v : null);
    elseif ($v === null) $o[$k] = $d;
    elseif (is_int($d) || is_float($d)) { $n = jsnum($v); $o[$k] = is_finite($n) && $n >= 0 ? $n : $d; }
    elseif (is_bool($d)) $o[$k] = $v === true || $v === 'true';
    else $o[$k] = mb_substr(is_bool($v) ? ($v ? 'true' : 'false') : (is_array($v) ? '' : (string)$v), 0, 5000);
  }
  return $o;
}
function settings($raw) {
  $def = defaults(); $o = merge($def, $raw);
  if ($raw && isset($raw['templates']) && empty($raw['tplV'])) foreach ($def['templates'] as $k => $t) if ($o['templates'][$k]['body'] === unmark($t['body'])) $o['templates'][$k]['body'] = $t['body'];
  return $o;
}

/* ---------------- Kalkulation ---------------- */
function makeItems($lead, $s) {
  $p = $s['prices'][$lead['leistung']]; $f = ($s['factors'][$lead['objekt']] ?? 100) / 100; if (!$f) $f = 1; $items = [];
  $rate = round2($p['rate'] * $f); $work = $rate * $lead['flaeche'];
  if ($work < $p['min']) $items[] = ['text' => $p['label'] . ' (Mindestpauschale)', 'qty' => 1, 'unit' => 'pausch.', 'price' => $p['min']];
  else $items[] = ['text' => $p['label'] . ' – Arbeitsleistung', 'qty' => $lead['flaeche'], 'unit' => 'm²', 'price' => $rate];
  if ($p['disposal']) $items[] = ['text' => 'Entsorgung und Container', 'qty' => $lead['flaeche'], 'unit' => 'm²', 'price' => $p['disposal']];
  if ($s['setup']) $items[] = ['text' => 'Anfahrt und Baustelleneinrichtung', 'qty' => 1, 'unit' => 'pausch.', 'price' => $s['setup']];
  if ($lead['zeitraum'] === 'asap' && $s['asap']) {
    $sum = 0; foreach ($items as $i) $sum += $i['qty'] * $i['price'];
    $items[] = ['text' => 'Kurzfristige Ausführung (' . num($s['asap'], 0) . ' %)', 'qty' => 1, 'unit' => 'pausch.', 'price' => round2($sum * $s['asap'] / 100)];
  }
  return $items;
}
function totals($q) {
  $net = 0; foreach ($q['items'] as $i) $net += round2($i['qty'] * $i['price']); $net = round2($net);
  $vat = round2($net * $q['vat'] / 100); $gross = round2($net + $vat);
  $r = function ($n) { return jsround($n / 50) * 50; };
  return ['net' => $net, 'vat' => $vat, 'gross' => $gross, 'from' => $r($gross * (1 - $q['spread'] / 100)), 'to' => $r($gross * (1 + $q['spread'] / 100))];
}
function cleanQuote($q, $old) {
  $items = [];
  foreach (array_slice(is_array($q['items'] ?? null) ? array_values($q['items']) : [], 0, 12) as $i) {
    $f = function ($v) { $n = jsnum($v); return is_finite($n) ? round2(max(-1e7, min(1e7, $n))) : 0; };
    $it = ['text' => line($i['text'] ?? '', 120), 'qty' => $f($i['qty'] ?? 0), 'unit' => line($i['unit'] ?? '', 12), 'price' => $f($i['price'] ?? 0)];
    if ($it['text'] !== '') $items[] = $it;
  }
  return ['nr' => $old['nr'], 'date' => $old['date'], 'valid' => $old['valid'], 'vat' => $old['vat'], 'spread' => $old['spread'], 'items' => $items, 'note' => clean($q['note'] ?? '', 600)];
}

/* ---------------- E-Mails ---------------- */
function meetingUrl($lead, $s) { return $s['booking']['url'] ?: $s['siteUrl'] . 'termin.html?id=' . uri($lead['id']) . '&t=' . uri($lead['token']); }
function labels($lead, $s) { global $BOE; return ['leistung' => $s['prices'][$lead['leistung']]['label'], 'objekt' => $BOE['OBJEKT'][$lead['objekt']], 'zeitraum' => $BOE['ZEITRAUM'][$lead['zeitraum']]]; }
function fill($tpl, $lead, $s) {
  $l = labels($lead, $s); $t = !empty($lead['quote']) ? totals($lead['quote']) : ['from' => 0, 'to' => 0];
  $own = function ($x) { return str_replace('*', '', (string)$x); };
  $v = ['name' => $own($lead['name']), 'leistung' => $l['leistung'], 'objekt' => $l['objekt'], 'zeitraum' => $l['zeitraum'], 'flaeche' => num($lead['flaeche'], 0), 'ort' => $own($lead['ort']), 'telefon' => $s['company']['tel'],
    'nummer' => !empty($lead['quote']) ? $lead['quote']['nr'] : '', 'preis_von' => eur($t['from'], 0), 'preis_bis' => eur($t['to'], 0), 'termin' => dateDe($lead['termin'] ?? ''),
    'projekt' => 'Leistung: ' . $l['leistung'] . "\nObjekt: " . $l['objekt'] . "\nFläche: ca. " . num($lead['flaeche'], 0) . " m²\nStart: " . $l['zeitraum'] . "\nOrt: " . $own($lead['ort'])];
  return preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', function ($m) use ($v) { return array_key_exists($m[1], $v) ? $v[$m[1]] : $m[0]; }, (string)$tpl);
}
function compose($type, $lead, $s) {
  $t = $s['templates'][$type];
  return ['subject' => line(fill($t['subject'], $lead, $s), 200), 'title' => line(fill($t['title'], $lead, $s), 200), 'text' => fill($t['body'], $lead, $s)];
}
const EYEBROW = ['thanks' => 'Anfrage eingegangen', 'quote' => 'Kostenschätzung', 'booking' => 'Termin gebucht', 'followup' => 'Ihre Kostenschätzung'];
const FONT = 'font-family:Arial,Helvetica,sans-serif;';
const TAB = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"';
function button($url, $label, $dark = false) { return '<a href="' . esc($url) . '" style="display:inline-block;margin:0 10px 10px 0;padding:15px 30px;background:' . ($dark ? '#16181a' : '#fdb301') . ';border-radius:999px;' . FONT . 'font-size:16px;line-height:20px;font-weight:bold;color:' . ($dark ? '#ffffff' : '#16181a') . ';text-decoration:none">' . esc($label) . '</a>'; }
function mlink($href, $text, $color, $underline = false) { return '<a href="' . esc($href) . '" style="color:' . $color . ' !important;text-decoration:' . ($underline ? 'underline' : 'none') . '"><span style="color:' . $color . '">' . (preg_match('/^tel:/', $href) ? str_replace(' ', '&nbsp;', esc($text)) : esc($text)) . '</span></a>'; }
function tel($n) { return 'tel:' . preg_replace('/[^\d+]/', '', (string)$n); }
function maps($q) { return 'https://www.google.com/maps/search/?api=1&query=' . uri($q); }
function rows($list) {
  $h = TAB . ' style="margin:4px 0 26px;border-collapse:collapse">';
  foreach ($list as $i => $x) {
    $b = ($i ? '' : 'border-top:1px dotted #b9b3a7;') . 'border-bottom:1px dotted #b9b3a7;';
    $h .= '<tr><td width="92" valign="top" style="' . $b . 'padding:12px 12px 12px 0;' . FONT . 'font-size:14px;line-height:22px;color:#6b7074">' . esc($x[0]) . '</td><td valign="top" style="' . $b . 'padding:12px 0;' . FONT . 'font-size:16px;line-height:22px;font-weight:bold;color:#16181a;word-break:break-word">' . (!empty($x[2]) ? '<a href="' . esc($x[2]) . '" style="color:#16181a !important;text-decoration:underline;text-decoration-color:#fdb301"><span style="color:#16181a">' . esc($x[1]) . '</span></a>' : esc($x[1])) . '</td></tr>';
  }
  return $h . '</table>';
}
function inlineMd($t, $big = false) {
  $h = preg_replace('/\*\*([^*\n]+)\*\*/', '<strong style="color:#16181a' . ($big ? ';display:block;font-size:24px;line-height:32px' : '') . '">$1</strong>', esc($t));
  return preg_replace('/\*([^*\n]+)\*/', '<em>$1</em>', $h);
}
function bodyHtml($text, $btn) {
  $LABEL = '/^([^:\d*>]{2,28}): (\S.*)$/u'; $NUM = '/^(\d{1,2})\. (.+)$/u';
  $kind = function ($l) use ($LABEL, $NUM) { return preg_match('/^> ?/', $l) ? 'box' : (preg_match($NUM, $l) ? 'num' : (preg_match($LABEL, $l) ? 'row' : 'txt')); };
  $out = [];
  foreach (preg_split('/\n{2,}/', (string)$text) as $p) {
    $groups = [];
    foreach (explode("\n", $p) as $l) { $k = $kind($l); $n = count($groups); if ($n && $groups[$n - 1]['k'] === $k) $groups[$n - 1]['l'][] = $l; else $groups[] = ['k' => $k, 'l' => [$l]]; }
    foreach ($groups as &$g) if ($g['k'] === 'row' && count($g['l']) < 2) $g['k'] = 'txt'; unset($g);
    $parts = [];
    foreach ($groups as $i => $g) {
      if ($g['k'] === 'row') { $parts[] = rows(array_map(function ($l) use ($LABEL) { preg_match($LABEL, $l, $m); return [$m[1], $m[2]]; }, $g['l'])); continue; }
      if ($g['k'] === 'num') { $h = TAB . ' style="margin:0 0 20px">'; foreach ($g['l'] as $l) { preg_match($NUM, $l, $m); $h .= '<tr><td width="42" valign="top" style="padding:6px 0"><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td width="28" height="28" align="center" style="background:#fdb301;border-radius:14px;' . FONT . 'font-size:14px;line-height:28px;font-weight:bold;color:#16181a">' . $m[1] . '</td></tr></table></td><td valign="top" style="padding:7px 0;' . FONT . 'font-size:16px;line-height:26px;color:#3c4144">' . inlineMd($m[2]) . '</td></tr>'; } $parts[] = $h . '</table>'; continue; }
      if ($g['k'] === 'box') {
        $inner = implode('<br>', array_map(function ($l) { return inlineMd(preg_replace('/^> ?/', '', $l), true); }, $g['l']));
        $inner = str_replace('</strong><br>', '</strong>', $inner); $inner = preg_replace('/(<br>)?(<strong)/', '$1$2', $inner);
        $parts[] = TAB . ' style="margin:4px 0 24px"><tr><td style="background:#f6f3ec;border-left:5px solid #fdb301;padding:18px 22px;' . FONT . 'font-size:16px;line-height:26px;color:#3c4144">' . $inner . '</td></tr></table>'; continue;
      }
      $h = implode('<br>', array_map('inlineMd', $g['l']));
      if (preg_match('/^\{\{\s*termin_button\s*\}\}$/', trim(implode('', $g['l'])))) { $parts[] = '<div style="margin:4px 0 16px">' . $btn . '</div>'; continue; }
      $parts[] = '<p style="margin:0 0 ' . ($i < count($groups) - 1 ? 8 : 20) . 'px;' . FONT . 'font-size:16px;line-height:26px;color:#3c4144">' . preg_replace_callback('/\{\{\s*termin_button\s*\}\}/', function () use ($btn) { return $btn; }, $h) . '</p>';
    }
    $out[] = implode('', $parts);
  }
  return implode('', $out);
}
function shell($inner, $s, $logoSrc, $m, $footRight) {
  $c = $s['company']; $at = !empty($m['at']) ? explode(', ', dateDe($m['at'])) : [];
  return '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><meta name="format-detection" content="telephone=no,date=no,address=no,email=no"><title>' . esc(!empty($m['title']) ? $m['title'] : $c['name']) . '</title><style>a[x-apple-data-detectors]{color:inherit !important;text-decoration:none !important}.ft a,.ft a span{color:#d9d4ca !important;text-decoration:none !important}</style></head><body style="margin:0;padding:0;background:#e9e5dd">' .
    (!empty($m['pre']) ? '<div style="display:none;max-height:0;overflow:hidden;font-size:1px;line-height:1px;color:#e9e5dd">' . esc($m['pre']) . '</div>' : '') .
    TAB . ' style="background:#e9e5dd"><tr><td align="center" style="padding:28px 12px">' .
    TAB . ' style="max-width:620px;background:#ffffff"><tr><td height="6" style="height:6px;line-height:6px;font-size:1px;background:#fdb301">&nbsp;</td></tr>' .
    '<tr><td style="padding:26px 32px 0">' . TAB . '><tr><td valign="middle"><img src="' . esc($logoSrc) . '" width="132" alt="' . esc($c['name']) . '" style="display:block;border:0;' . FONT . 'font-size:18px;font-weight:bold;color:#16181a"></td><td align="right" valign="middle" style="' . FONT . 'font-size:13px;line-height:20px;color:#6b7074">' . esc($at[0] ?? '') . (!empty($at[1]) ? '<br>' . esc($at[1]) . ' Uhr' : '') . '</td></tr></table></td></tr>' .
    '<tr><td style="padding:20px 32px 0"><div style="height:1px;line-height:1px;font-size:1px;background:#e0dbd0">&nbsp;</div></td></tr>' .
    '<tr><td style="padding:28px 32px 14px">' .
    (!empty($m['eyebrow']) ? '<p style="margin:0 0 10px;' . FONT . 'font-size:13px;line-height:18px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;color:#8a5f00">' . esc($m['eyebrow']) . '</p>' : '') .
    (!empty($m['title']) ? '<h1 style="margin:0 0 22px;' . FONT . 'font-size:29px;line-height:36px;font-weight:bold;font-style:italic;color:#16181a">' . esc($m['title']) . '</h1>' : '') . $inner . '</td></tr>' .
    '<tr><td class="ft" style="background:#16181a;padding:24px 32px">' . TAB . '><tr><td valign="top" style="' . FONT . 'font-size:13px;line-height:21px;color:#d9d4ca"><strong style="color:#ffffff">' . esc($c['name']) . '</strong><br>' . mlink(maps($c['street'] . ', ' . $c['city']), $c['street'], '#d9d4ca') . '<br>' . mlink(maps($c['street'] . ', ' . $c['city']), $c['city'], '#d9d4ca') . '</td><td align="right" valign="top" style="' . FONT . 'font-size:13px;line-height:21px;color:#d9d4ca">' . $footRight . '</td></tr></table></td></tr></table></td></tr></table></body></html>';
}
function mailHtml($text, $s, $url, $logoSrc, $m) {
  $c = $s['company']; $paras = preg_split('/\n{2,}/', unmark($text)); $pre = $paras[1] ?? ''; $F = '#d9d4ca';
  $body = bodyHtml($text, button($url, 'Termin buchen'));
  foreach ([$c['tel'], $c['mobil']] as $n) if ($n) $body = str_replace(esc($n), mlink(tel($n), $n, '#16181a', true), $body);
  return shell($body, $s, $logoSrc, ['eyebrow' => EYEBROW[$m['type']] ?? '', 'title' => $m['title'] ?? '', 'at' => $m['at'] ?? '', 'pre' => str_replace("\n", ' ', $pre)],
    mlink(tel($c['tel']), 'Telefon ' . $c['tel'], $F) . '<br>' . mlink(tel($c['mobil']), 'Mobil ' . $c['mobil'], $F) . '<br>' . mlink($s['siteUrl'] . 'impressum.html', 'Impressum', $F) . ' | ' . mlink($s['siteUrl'] . 'datenschutz.html', 'Datenschutz', $F));
}
function adminHtml($lead, $s, $kind, $logoSrc, $at) {
  $l = labels($lead, $s); $t = totals($lead['quote']); $b = $kind === 'booking'; $list = [['Name', $lead['name']], ['E-Mail', $lead['email'], 'mailto:' . $lead['email']]];
  if ($lead['telefon']) $list[] = ['Telefon', $lead['telefon'], 'tel:' . preg_replace('/[^\d+]/', '', $lead['telefon'])];
  if ($b) $list[] = ['Termin', dateDe($lead['termin']) . ' Uhr'];
  array_push($list, ['Leistung', $l['leistung']], ['Objekt', $l['objekt'] . ', ca. ' . num($lead['flaeche'], 0) . ' m²'], ['Start', $l['zeitraum']], ['Ort', $lead['ort'], 'https://www.google.com/maps/search/?api=1&query=' . uri($lead['ort'])], ['Schätzung', eur($t['from'], 0) . ' bis ' . eur($t['to'], 0)]);
  $msg = $lead['nachricht'] ? TAB . ' style="margin:0 0 26px"><tr><td width="44" valign="top" style="font-family:Georgia,serif;font-size:56px;line-height:52px;color:#fdb301">&#8220;</td><td valign="top" style="padding-top:6px;' . FONT . 'font-size:16px;line-height:27px;font-style:italic;color:#3c4144;word-break:break-word">' . str_replace("\n", '<br>', esc($lead['nachricht'])) . '</td></tr></table>' : '';
  $intro = !DASHBOARD_AN ? ($b ? 'Der Termin wurde über die Website gebucht.' : 'Diese Anfrage kam über das Formular auf der Website.') : ($b ? 'Der Termin wurde über die Website gebucht und ist im Dashboard eingetragen.' : 'Diese Anfrage kam über das Formular auf der Website.' . (!empty($lead['quoteDue']) ? ' Die Kostenschätzung ' . $lead['quote']['nr'] . ' geht gleich <strong>automatisch</strong> an den Kunden.' : ' Die Kostenschätzung ' . $lead['quote']['nr'] . ' wartet im Dashboard auf Ihre <strong>Freigabe</strong>.'));
  $inner = '<p style="margin:0 0 20px;' . FONT . 'font-size:16px;line-height:26px;color:#3c4144">' . $intro . '</p>' . rows($list) . $msg .
    '<div style="margin:0 0 4px">' . button('mailto:' . $lead['email'] . '?subject=' . uri('Ihre Anfrage bei ' . $s['company']['name']), 'Antworten', true) . (DASHBOARD_AN ? button($s['siteUrl'] . 'dashboard.html#' . uri($lead['id']), 'Im Dashboard öffnen') : '') . '</div>' .
    '<p style="margin:0 0 20px;' . FONT . 'font-size:14px;line-height:22px;font-style:italic;color:#6b7074">oder einfach auf diese E-Mail antworten</p>';
  return shell($inner, $s, $logoSrc, ['eyebrow' => $b ? 'Termin gebucht' : 'Neue Anfrage', 'title' => $lead['name'] . ($b ? ' hat einen Termin gebucht.' : ' möchte eine Kostenschätzung.'), 'at' => $at, 'pre' => $l['leistung'] . ', ca. ' . num($lead['flaeche'], 0) . ' m², ' . $lead['ort']], 'Interne Benachrichtigung');
}
function plain($text, $url) { return preg_replace('/\{\{\s*termin_button\s*\}\}/', 'Termin buchen: ' . $url, unmark($text)); }

/* ---------------- PDF (ohne Fremdbibliothek), Bytes in WinAnsi ---------------- */
const CP = ['€' => 128, '‚' => 130, '„' => 132, '…' => 133, '‘' => 145, '’' => 146, '“' => 147, '”' => 148, '•' => 149, '–' => 150, '—' => 151, '™' => 153];
function win($s) {
  $o = '';
  foreach (preg_split('//u', (string)$s, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
    if (isset(CP[$ch])) { $o .= chr(CP[$ch]); continue; }
    $c = mb_ord($ch, 'UTF-8');
    $o .= ($c >= 32 && $c < 127) || ($c >= 160 && $c < 256) ? chr($c) : ($c < 32 ? ' ' : '?');
  }
  return $o;
}
function tw($s, $size, $bold) { global $BOE; $t = $bold ? $BOE['W']['b'] : $BOE['W']['n']; $w = 0; $s = win($s); $n = strlen($s); for ($i = 0; $i < $n; $i++) $w += $t[ord($s[$i]) - 32] ?? 0; return $w * $size / 1000; }
function wrapText($s, $size, $bold, $max) {
  $out = [];
  foreach (explode("\n", (string)$s) as $par) {
    $cur = '';
    foreach (explode(' ', $par) as $w) {
      while (tw($w, $size, $bold) > $max) { $k = mb_strlen($w); while ($k > 1 && tw(mb_substr($w, 0, $k), $size, $bold) > $max) $k--; if ($cur !== '') { $out[] = $cur; $cur = ''; } $out[] = mb_substr($w, 0, $k); $w = mb_substr($w, $k); }
      $t = $cur !== '' ? $cur . ' ' . $w : $w;
      if (tw($t, $size, $bold) > $max) { $out[] = $cur; $cur = $w; } else $cur = $t;
    }
    $out[] = $cur;
  }
  return $out;
}
function pdfStr($s) { return preg_replace('/[\\\\()]/', '\\\\$0', $s); }
function jsn($n) { if (is_int($n)) return (string)$n; if (floor($n) == $n && abs($n) < 1e15) return (string)(int)$n; return rtrim(rtrim(sprintf('%.15F', $n), '0'), '.') === '' ? '0' : (string)(0 + $n); }
function quotePdf($lead, $s) {
  global $BOE; $LOGO = $BOE['LOGO'];
  $q = $lead['quote']; $t = totals($q); $c = $s['company']; $l = labels($lead, $s); $H = 842; $L = 50; $R = 545;
  $pages = []; $pi = -1; $y = 0;
  $INK = '0.086 0.094 0.102'; $GOLD = '0.992 0.702 0.004'; $GREY = '0.29 0.31 0.325'; $LINE = '0.85 0.83 0.79'; $PALE = '0.957 0.945 0.922';
  $T = function ($x, $yy, $str, $o = []) use (&$pages, &$pi, $H, $INK) { $sz = $o['s'] ?? 10; $w = win($str); if (!empty($o['r'])) $x -= tw($str, $sz, !empty($o['b'])); $pages[$pi]['g'][] = 'BT ' . ($o['c'] ?? $INK) . ' rg /' . (!empty($o['b']) ? 'F2' : 'F1') . ' ' . jsn($sz) . ' Tf ' . fixed($x, 2) . ' ' . fixed($H - $yy, 2) . ' Td (' . pdfStr($w) . ') Tj ET'; };
  $box = function ($x, $yy, $w, $h, $col) use (&$pages, &$pi, $H) { $pages[$pi]['g'][] = $col . ' rg ' . jsn($x) . ' ' . fixed($H - $yy - $h, 2) . ' ' . (is_string($w) ? $w : jsn($w)) . ' ' . jsn($h) . ' re f'; };
  $foot = function () use ($T, $box, $L, $R, $LINE, $GREY, $c) { $box($L, 786, $R - $L, 0.7, $LINE); $T($L, 801, $c['name'] . ', ' . $c['street'] . ', ' . $c['city'], ['s' => 8, 'c' => $GREY]); $T($L, 812, 'Telefon ' . $c['tel'] . ', Mobil ' . $c['mobil'], ['s' => 8, 'c' => $GREY]); };
  $page = function () use (&$pages, &$pi, &$y, $box, $foot, $GOLD) { $pages[] = ['g' => [], 'link' => null]; $pi = count($pages) - 1; $box(0, 0, 595, 9, $GOLD); $foot(); $y = 50; };
  $need = function ($h) use (&$y, $page) { if ($y + $h > 772) $page(); };
  $page();
  $lw = 128; $lh = $lw * $LOGO['h'] / $LOGO['w'];
  $pages[$pi]['g'][] = 'q ' . $lw . ' 0 0 ' . fixed($lh, 2) . ' ' . $L . ' ' . fixed($H - 32 - $lh, 2) . ' cm /Im1 Do Q';
  foreach ([$c['street'], $c['city'], 'Telefon ' . $c['tel'], 'Mobil ' . $c['mobil']] as $i => $x) $T($R, 46 + $i * 13, $x, ['s' => 9, 'c' => $GREY, 'r' => true]);
  $y = 142;
  $T($L, $y, $lead['name'], ['s' => 11, 'b' => true]); foreach (array_slice(wrapText($lead['ort'], 10, false, 260), 0, 2) as $i => $x) $T($L, $y + 15 + $i * 13, $x, ['c' => $GREY]);
  foreach ([['Nummer', $q['nr']], ['Datum', dateDe($q['date'])], ['Gültig bis', dateDe($q['valid'])]] as $i => $r) { $T(400, $y + $i * 15, $r[0], ['c' => $GREY]); $T($R, $y + $i * 15, $r[1], ['b' => true, 'r' => true]); }
  $y = 214; $T($L, $y, 'Kostenschätzung', ['s' => 24, 'b' => true]); $y += 18; $T($L, $y, $l['leistung'] . ', ca. ' . num($lead['flaeche'], 0) . ' m²', ['s' => 11, 'c' => $GREY]);
  $y += 24; $box($L, $y, $R - $L, 44, $PALE);
  foreach ([['Objekt', $l['objekt'], 62], ['Gewünschter Start', $l['zeitraum'], 315]] as $r) { $T($r[2], $y + 17, $r[0], ['s' => 8.5, 'c' => $GREY]); $T($r[2], $y + 32, $r[1], ['b' => true]); }
  $y += 70;
  $head = function () use (&$y, $box, $T, $L, $R, $INK) { $box($L, $y, $R - $L, 24, $INK); $w = '1 1 1'; $T(62, $y + 16, 'Leistung', ['s' => 9, 'b' => true, 'c' => $w]); $T(362, $y + 16, 'Menge', ['s' => 9, 'b' => true, 'c' => $w, 'r' => true]); $T(450, $y + 16, 'Einzelpreis', ['s' => 9, 'b' => true, 'c' => $w, 'r' => true]); $T(533, $y + 16, 'Gesamt', ['s' => 9, 'b' => true, 'c' => $w, 'r' => true]); $y += 24; };
  $head();
  foreach ($q['items'] as $i) {
    $ls = wrapText($i['text'], 10, false, 235); $h = 14 + count($ls) * 13;
    if ($y + $h > 772) { $page(); $head(); }
    foreach ($ls as $k => $x) $T(62, $y + 18 + $k * 13, $x);
    $T(362, $y + 18, num($i['qty'], fmod($i['qty'], 1) ? 2 : 0) . ' ' . $i['unit'], ['r' => true]); $T(450, $y + 18, eur($i['price']), ['r' => true]); $T(533, $y + 18, eur(round2($i['qty'] * $i['price'])), ['r' => true]);
    $y += $h; $box($L, $y, $R - $L, 0.7, $LINE);
  }
  $need(150); $y += 20;
  foreach ([['Summe netto', $t['net']], ['zzgl. ' . num($q['vat'], fmod($q['vat'], 1) ? 1 : 0) . ' % MwSt.', $t['vat']], ['Summe brutto', $t['gross']]] as $i => $r) { $T(362, $y, $r[0], ['b' => $i === 2, 'c' => $i === 2 ? $INK : $GREY]); $T(533, $y, eur($r[1]), ['r' => true, 'b' => $i === 2]); $y += 16; }
  $y += 6; $box($L, $y, $R - $L, 54, $GOLD);
  $T(62, $y + 22, 'Voraussichtlicher Kostenrahmen', ['s' => 11, 'b' => true]); $T(62, $y + 38, 'inkl. MwSt.', ['s' => 9]); $T(533, $y + 34, eur($t['from'], 0) . ' bis ' . eur($t['to'], 0), ['s' => 18, 'b' => true, 'r' => true]);
  $y += 78;
  $para = function ($str, $o = null) use (&$y, $need, $T, $L, $R, $GREY) { foreach (wrapText($str, 9.5, false, $R - $L) as $x) { $need(14); $T($L, $y, $x, $o ?: ['s' => 9.5, 'c' => $GREY]); $y += 13.5; } $y += 5; };
  if ($q['note'] !== '') $para($q['note'], ['s' => 9.5]);
  $para('Diese Kostenschätzung ist unverbindlich und beruht allein auf Ihren Angaben. Zustand, Zugänglichkeit, Materialien und mögliche Schadstoffe prüfen wir bei einer Besichtigung. Danach erhalten Sie ein verbindliches Angebot.');
  if ($s['mail']['testMode']) $para('Testversion: Die Preise in diesem Dokument sind Beispielwerte.');
  $need(44); $y += 4;
  $bl = 'Besichtigungstermin buchen'; $bw = tw($bl, 10.5, true) + 36; $box($L, $y, fixed($bw, 2), 30, $INK); $T($L + 18, $y + 19, $bl, ['s' => 10.5, 'b' => true, 'c' => '1 1 1']);
  $pages[$pi]['link'] = [$L, $H - $y - 30, $L + $bw, $H - $y, meetingUrl($lead, $s)];
  $T($L + $bw + 16, $y + 19, 'oder anrufen: ' . $c['tel'], ['c' => $GREY]);
  if (count($pages) > 1) foreach ($pages as $i => $p) { $pi = $i; $T($R, 812, 'Seite ' . ($i + 1) . ' von ' . count($pages), ['s' => 8, 'c' => $GREY, 'r' => true]); }

  $objs = []; $kids = []; $img = base64_decode($LOGO['b64']);
  $objs[1] = '<</Type/Catalog/Pages 2 0 R/Lang(de-DE)>>';
  $objs[3] = '<</Type/Font/Subtype/Type1/BaseFont/Helvetica/Encoding/WinAnsiEncoding>>';
  $objs[4] = '<</Type/Font/Subtype/Type1/BaseFont/Helvetica-Bold/Encoding/WinAnsiEncoding>>';
  $objs[5] = '<</Type/XObject/Subtype/Image/Width ' . $LOGO['w'] . '/Height ' . $LOGO['h'] . '/ColorSpace/DeviceRGB/BitsPerComponent 8/Filter/DCTDecode/Length ' . strlen($img) . ">>\nstream\n" . $img . "\nendstream";
  $objs[6] = '<</Title(' . pdfStr(win('Kostenschätzung ' . $q['nr'])) . ')/Author(' . pdfStr(win($c['name'])) . ')>>';
  foreach ($pages as $p) {
    $n = max(array_keys($objs)) + 1; $st = implode("\n", $p['g']);
    $objs[$n] = '<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Resources<</Font<</F1 3 0 R/F2 4 0 R>>/XObject<</Im1 5 0 R>>>>/Contents ' . ($n + 1) . ' 0 R' .
      ($p['link'] ? '/Annots[<</Type/Annot/Subtype/Link/Border[0 0 0]/Rect[' . implode(' ', array_map(function ($v) { return fixed($v, 2); }, array_slice($p['link'], 0, 4))) . ']/A<</S/URI/URI(' . pdfStr(win($p['link'][4])) . ')>>>>]' : '') . '>>';
    $objs[$n + 1] = '<</Length ' . strlen($st) . ">>\nstream\n" . $st . "\nendstream"; $kids[] = $n . ' 0 R';
  }
  $objs[2] = '<</Type/Pages/Kids[' . implode(' ', $kids) . ']/Count ' . count($kids) . '>>';
  ksort($objs); $total = max(array_keys($objs)) + 1;
  $out = "%PDF-1.4\n%\xe2\xe3\xcf\xd3\n"; $off = [];
  for ($i = 1; $i < $total; $i++) { $off[$i] = strlen($out); $out .= $i . " 0 obj\n" . $objs[$i] . "\nendobj\n"; }
  $x = strlen($out); $out .= "xref\n0 " . $total . "\n0000000000 65535 f \n";
  for ($i = 1; $i < $total; $i++) $out .= str_pad((string)$off[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
  return $out . "trailer\n<</Size " . $total . "/Root 1 0 R/Info 6 0 R>>\nstartxref\n" . $x . "\n%%EOF";
}
function pdfName($lead) { return 'Kostenschaetzung_' . $lead['quote']['nr'] . '.pdf'; }

/* ---------------- Speicher (eine JSON-Datei, gesperrt während der ganzen Anfrage) ---------------- */
class Store {
  public $db; private $fh;
  function __construct() {
    if (!is_dir(DATA_DIR)) { @mkdir(DATA_DIR, 0750, true); }
    if (!file_exists(DATA_DIR . '/.htaccess')) @file_put_contents(DATA_DIR . '/.htaccess', "Require all denied\nDeny from all\n");
    if (!file_exists(DATA_DIR . '/index.html')) @file_put_contents(DATA_DIR . '/index.html', '');
    $this->fh = fopen(DATA_DIR . '/db.php', 'c+');
    if (!$this->fh) fail('Der Server kann gerade keine Daten speichern.');
    flock($this->fh, LOCK_EX);
    $raw = stream_get_contents($this->fh); $raw = preg_replace('/^<\?php exit; \?>\n/', '', (string)$raw);
    $this->db = $raw ? json_decode($raw, true) : null;
    if (!is_array($this->db)) $this->db = ['settings' => null, 'leads' => [], 'hits' => [], 'pw' => ''];
  }
  function save() { $j = json_encode($this->db, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION); ftruncate($this->fh, 0); rewind($this->fh); fwrite($this->fh, "<?php exit; ?>\n" . $j); fflush($this->fh); }
  function close() { if ($this->fh) { flock($this->fh, LOCK_UN); fclose($this->fh); $this->fh = null; } }
  function leads() { $l = array_values($this->db['leads']); usort($l, function ($a, $b) { return $a['ts'] <=> $b['ts']; }); return $l; }
  function saveLead($l) { $this->db['leads'][$l['id']] = $l; $this->save(); }
  function deleteLead($id) { unset($this->db['leads'][$id]); $this->save(); }
  function loadSettings() { return $this->db['settings']; }
  function saveSettings($s) { $this->db['settings'] = $s; $this->save(); }
  /* zählt Ereignisse je Schlüssel im Zeitfenster */
  function count($key, $windowMs, $add) {
    $now = nowMs(); $list = array_values(array_filter($this->db['hits'][$key] ?? [], function ($t) use ($now, $windowMs) { return $now - $t < $windowMs; }));
    if ($add) $list[] = $now;
    foreach ($this->db['hits'] as $k => $v) if (!$v || $now - max($v) > 86400000) unset($this->db['hits'][$k]);
    if ($list) $this->db['hits'][$key] = $list; else unset($this->db['hits'][$key]);
    $this->save(); return count($list);
  }
}

/* ---------------- Versand über STRATO (PHP mail) ---------------- */
function hdr($s) { return mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n", 9); }
function sendMail($m) {
  global $BOE;
  $to = $m['to']; $subject = $m['subject'];
  if (MAIL_LOCK !== '') { if (strtolower($to) !== strtolower(MAIL_LOCK)) $subject = '[an ' . $to . '] ' . $subject; $to = MAIL_LOCK; }
  if (!isMail($to)) fail('Ungültige Empfängeradresse.');
  $eol = "\r\n"; $b1 = 'b1_' . token(); $b2 = 'b2_' . token(); $b3 = 'b3_' . token();
  $html = $m['html'] ? $m['html']('cid:logo@boellinger') : null;
  $body = '--' . $b1 . $eol . 'Content-Type: multipart/alternative; boundary="' . $b2 . '"' . $eol . $eol;
  $body .= '--' . $b2 . $eol . 'Content-Type: text/plain; charset=UTF-8' . $eol . 'Content-Transfer-Encoding: base64' . $eol . $eol . chunk_split(base64_encode($m['text']), 76, $eol);
  if ($html) {
    $body .= '--' . $b2 . $eol . 'Content-Type: multipart/related; boundary="' . $b3 . '"' . $eol . $eol;
    $body .= '--' . $b3 . $eol . 'Content-Type: text/html; charset=UTF-8' . $eol . 'Content-Transfer-Encoding: base64' . $eol . $eol . chunk_split(base64_encode($html), 76, $eol);
    $body .= '--' . $b3 . $eol . 'Content-Type: image/jpeg; name="logo.jpg"' . $eol . 'Content-Transfer-Encoding: base64' . $eol . 'Content-ID: <logo@boellinger>' . $eol . 'Content-Disposition: inline; filename="logo.jpg"' . $eol . $eol . chunk_split($BOE['LOGO']['b64'], 76, $eol);
    $body .= '--' . $b3 . '--' . $eol;
  }
  $body .= '--' . $b2 . '--' . $eol;
  if (!empty($m['pdf'])) $body .= '--' . $b1 . $eol . 'Content-Type: application/pdf; name="' . $m['pdf']['name'] . '"' . $eol . 'Content-Transfer-Encoding: base64' . $eol . 'Content-Disposition: attachment; filename="' . $m['pdf']['name'] . '"' . $eol . $eol . chunk_split(base64_encode($m['pdf']['data']), 76, $eol);
  $body .= '--' . $b1 . '--' . $eol;
  $name = preg_replace('/[<>",\r\n]/', ' ', $m['name']);
  $h = 'From: ' . hdr($name) . ' <' . MAIL_FROM . '>' . $eol;
  if (!empty($m['replyTo']) && isMail($m['replyTo'])) $h .= 'Reply-To: ' . $m['replyTo'] . $eol;
  $h .= 'MIME-Version: 1.0' . $eol . 'Content-Type: multipart/mixed; boundary="' . $b1 . '"';
  if (!@mail($to, hdr($subject), $body, $h, '-f' . MAIL_FROM)) fail('Der Mailserver hat die E-Mail nicht angenommen.');
}

/* ---------------- Ablauf (wie engine in automation-core.js) ---------------- */
class Engine {
  public $st;
  function __construct($st) { $this->st = $st; }
  function S() { return settings($this->st->loadSettings()); }
  function get($id) { foreach ($this->st->leads() as $l) if ($l['id'] === $id) return $l; fail('Anfrage nicht gefunden.'); }
  function mail($type, &$lead, $s, $pdf = false) {
    $m = compose($type, $lead, $s); $url = meetingUrl($lead, $s); $to = $s['mail']['testMode'] ? $s['mail']['testEmail'] : $lead['email'];
    if ($s['mail']['testMode'] && strtolower($to) !== strtolower($lead['email'])) $m['subject'] = '[TEST] ' . $m['subject'];
    $log = ['type' => $type, 'to' => $to, 'subject' => $m['subject'], 'title' => $m['title'], 'text' => $m['text'], 'at' => stamp(), 'ok' => true];
    if (!KUNDEN_EMAILS) { $log['ok'] = false; $log['error'] = 'Kunden-E-Mails sind ausgeschaltet (api.php, KUNDEN_EMAILS).'; $lead['mails'] = array_slice(array_merge($lead['mails'] ?? [], [$log]), -15); return false; }
    try {
      sendMail(['to' => $to, 'subject' => $m['subject'], 'text' => plain($m['text'], $url), 'html' => function ($logo) use ($m, $s, $url, $log) { return mailHtml($m['text'], $s, $url, $logo, $log); }, 'replyTo' => $s['mail']['ownerEmail'], 'name' => $s['company']['name'],
        'pdf' => $pdf ? ['name' => pdfName($lead), 'data' => quotePdf($lead, $s)] : null]);
      if ($pdf) $log['pdf'] = pdfName($lead);
    } catch (Throwable $e) { $log['ok'] = false; $log['error'] = mb_substr($e->getMessage(), 0, 200); }
    $lead['mails'] = array_slice(array_merge($lead['mails'] ?? [], [$log]), -15);
    return $log['ok'];
  }
  function notify($lead, $s, $title, $kind) {
    global $BOE; $l = labels($lead, $s);
    $txt = $title . "\n\nName: " . $lead['name'] . "\nE-Mail: " . $lead['email'] . "\nTelefon: " . ($lead['telefon'] ?: 'nicht angegeben') . "\nLeistung: " . $l['leistung'] . "\nObjekt: " . $l['objekt'] . "\nFläche: " . num($lead['flaeche'], 0) . " m²\nZeitraum: " . $l['zeitraum'] . "\nOrt: " . $lead['ort'] . (!empty($lead['termin']) ? "\nTermin: " . dateDe($lead['termin']) : '') . "\n\n" . $lead['nachricht'];
    try { $at = stamp(); sendMail(['to' => BENACHRICHTIGUNG_AN !== '' ? BENACHRICHTIGUNG_AN : $s['mail']['ownerEmail'], 'subject' => line($title . ': ' . $lead['name'] . ', ' . $l['leistung'], 200), 'text' => $txt, 'html' => function ($logo) use ($lead, $s, $kind, $at) { return adminHtml($lead, $s, $kind, $logo, $at); }, 'replyTo' => $lead['email'], 'name' => $s['company']['name']]); } catch (Throwable $e) {}
  }
  function hist(&$lead, $t) { $lead['log'] = array_slice(array_merge($lead['log'] ?? [], [['at' => stamp(), 't' => mb_substr((string)$t, 0, 200)]]), -60); }
  function stName($k) { global $BOE; foreach ($BOE['STATUS'] as $x) if ($x[0] === $k) return $x[1]; return $k; }
  function sendQuote(&$lead, $s) {
    $ok = $this->mail('quote', $lead, $s, true);
    if ($ok) { $lead['quoteDue'] = 0; $lead['tries'] = 0; if ($lead['status'] === 'neu') { $lead['status'] = 'angebot'; $this->hist($lead, 'Status: Angebot gesendet'); } $lead['quoteSent'] = nowMs(); $lead['followDue'] = $s['auto']['followMail'] && $lead['email'] ? nowMs() + max(1, $s['auto']['followDays']) * 86400000 : 0; }
    else { $lead['tries'] = ($lead['tries'] ?? 0) + 1; $lead['quoteDue'] = $lead['tries'] < 3 ? nowMs() + 600000 : 0; }
    $this->st->saveLead($lead); return $ok;
  }
  function slots($s) {
    $today = substr(stamp(), 0, 10); $taken = []; $out = []; $d = $today; $n = min(30, $s['booking']['days'] ?: 10);
    foreach ($this->st->leads() as $l) if (!empty($l['termin']) && $l['status'] !== 'verloren') $taken[$l['termin']] = 1;
    $times = array_values(array_filter(array_map('trim', explode(',', $s['booking']['times'])), function ($x) { return preg_match('/^\d\d:\d\d$/', $x); }));
    while (count($out) < $n) { $d = addDays($d, 1); $w = weekday($d); if ($w === 0 || $w === 6 || holiday($d)) continue; $out[] = ['day' => $d, 'times' => array_values(array_filter($times, function ($t) use ($taken, $d) { return empty($taken[$d . ' ' . $t]); }))]; }
    return $out;
  }
  function pub($d) { $l = $this->get((string)($d['id'] ?? '')); if (empty($d['t']) || $l['token'] !== (string)$d['t']) fail('Dieser Link ist nicht gültig.'); return $l; }
  function newLead($d, $s) {
    global $BOE;
    return ['name' => line($d['name'] ?? '', 80), 'email' => line($d['email'] ?? '', 120), 'telefon' => line($d['telefon'] ?? '', 40), 'leistung' => (string)($d['leistung'] ?? ''), 'objekt' => (string)($d['objekt'] ?? ''), 'zeitraum' => (string)($d['zeitraum'] ?? ''),
      'flaeche' => (function ($v) { $n = jsnum($v); return is_finite($n) ? (int)jsround($n) : 0; })($d['flaeche'] ?? ''), 'ort' => line($d['ort'] ?? '', 100), 'nachricht' => clean($d['nachricht'] ?? '', 2000)];
  }
  function quoteFor($lead, $s, $date, $counter) { return ['nr' => 'KS-' . substr($date, 0, 4) . '-' . substr('000' . $counter, -4), 'date' => $date, 'valid' => addDays($date, (int)$s['auto']['validDays']), 'vat' => $s['auto']['vat'], 'spread' => $s['auto']['spread'], 'items' => makeItems($lead, $s), 'note' => '']; }

  function submit($d) {
    global $BOE;
    if (!empty($d['website'])) return ['ok' => true];
    $s = $this->S(); $lead = $this->newLead($d, $s);
    if (mb_strlen($lead['name']) < 2 || preg_match('/https?:|www\./i', $lead['name'] . $lead['ort'])) fail('Bitte prüfen Sie Name und Ort.');
    if (!isMail($lead['email'])) fail('Bitte geben Sie eine gültige E-Mail-Adresse an.');
    if (!has($s['prices'], $lead['leistung']) || !has($BOE['OBJEKT'], $lead['objekt']) || !has($BOE['ZEITRAUM'], $lead['zeitraum'])) fail('Bitte wählen Sie alle Antworten aus.');
    if (!($lead['flaeche'] > 0 && $lead['flaeche'] <= 1000000) || mb_strlen($lead['ort']) < 3) fail('Bitte prüfen Sie Fläche und Ort.');
    if (($d['einwilligung'] ?? null) !== true) fail('Bitte stimmen Sie der Verarbeitung Ihrer Angaben zu.');
    $now = nowMs(); $day = array_filter($this->st->leads(), function ($l) use ($now) { return $now - $l['ts'] < 86400000; });
    if (count($day) >= 30 || count(array_filter($day, function ($l) use ($lead) { return strtolower($l['email']) === strtolower($lead['email']); })) >= 5) fail('Gerade gehen sehr viele Anfragen ein. Bitte rufen Sie uns an: ' . $s['company']['tel']);
    $s['counter']++; $this->st->saveSettings($s);
    $st = stamp(); $date = substr($st, 0, 10);
    $lead['id'] = 'A' . $s['counter'] . '-' . substr(token(), 0, 6); $lead['token'] = token(); $lead['ts'] = $now; $lead['created'] = $st; $lead['status'] = 'neu'; $lead['notes'] = ''; $lead['termin'] = ''; $lead['mails'] = [];
    $lead['quote'] = $this->quoteFor($lead, $s, $date, $s['counter']);
    $lead['quoteDue'] = KUNDEN_EMAILS && $s['auto']['autoQuote'] ? $now + (int)($s['auto']['delayMin'] * 60000) : 0;
    $lead['unread'] = true; $lead['folder'] = ''; $lead['device'] = isMobile() ? 'mobil' : 'desktop'; $lead['page'] = line($d['page'] ?? '', 120);
    $this->hist($lead, 'Anfrage über das Website-Formular');
    $this->st->saveLead($lead);
    if (KUNDEN_EMAILS) { $this->mail('thanks', $lead, $s); $this->st->saveLead($lead); }
    $this->notify($lead, $s, 'Neue Anfrage', 'new');
    return KUNDEN_EMAILS ? ['ok' => true, 'termin' => meetingUrl($lead, $s), 'kunde' => true] : ['ok' => true, 'kunde' => false];
  }
  function slotsAction($d) { $l = $this->pub($d); $s = $this->S(); return ['name' => $l['name'], 'termin' => $l['termin'], 'slots' => $this->slots($s)]; }
  function book($d) {
    $l = $this->pub($d); $s = $this->S(); $want = (string)($d['slot'] ?? ''); $ok = false;
    foreach ($this->slots($s) as $x) foreach ($x['times'] as $t) if ($x['day'] . ' ' . $t === $want) $ok = true;
    if (!$ok) fail('Dieser Termin ist leider schon vergeben. Bitte wählen Sie einen anderen.');
    $l['termin'] = $want; $l['followDue'] = 0; if ($l['status'] === 'neu' || $l['status'] === 'angebot') $l['status'] = 'termin';
    $this->hist($l, 'Termin vom Kunden gebucht: ' . dateDe($want) . ' Uhr');
    $this->st->saveLead($l); $this->mail('booking', $l, $s); $this->st->saveLead($l); $this->notify($l, $s, 'Termin gebucht', 'booking');
    return ['ok' => true, 'termin' => $want];
  }
  function state() { return ['settings' => $this->S(), 'leads' => $this->st->leads(), 'stats' => (object)($this->st->db['stats'] ?? []), 'switches' => ['kundenEmails' => KUNDEN_EMAILS, 'benachrichtigung' => BENACHRICHTIGUNG_AN, 'mailLock' => MAIL_LOCK]]; }
  function saveSettings($d) {
    $cur = $this->S(); $n = merge($cur, $d['settings'] ?? []); $n['counter'] = $cur['counter'];
    if (!isMail($n['mail']['ownerEmail']) || !isMail($n['mail']['testEmail'])) fail('Bitte gültige E-Mail-Adressen eintragen.');
    if ($n['booking']['url'] && !preg_match('/^https:\/\//', $n['booking']['url'])) fail('Der Termin-Link muss mit https:// beginnen.');
    $this->st->saveSettings($n); return ['settings' => $n];
  }
  function updateLead($d) {
    global $BOE; $l = $this->get((string)($d['id'] ?? '')); $p = is_array($d['patch'] ?? null) ? $d['patch'] : [];
    $valid = false; foreach ($BOE['STATUS'] as $x) if ($x[0] === ($p['status'] ?? null)) $valid = true;
    if ($valid && $p['status'] !== $l['status']) { $this->hist($l, 'Status: ' . $this->stName($l['status']) . ' → ' . $this->stName($p['status'])); $l['status'] = $p['status']; }
    if (isset($p['notes']) && is_string($p['notes']) && clean($p['notes'], 3000) !== $l['notes']) { $l['notes'] = clean($p['notes'], 3000); $this->hist($l, 'Interne Notiz geändert'); }
    if (!empty($p['quote']) && is_array($p['quote'])) { $nq = cleanQuote($p['quote'], $l['quote']); if (json_encode($nq) !== json_encode($l['quote'])) { $l['quote'] = $nq; $this->hist($l, 'Kostenschätzung bearbeitet: ' . eur(totals($nq)['gross'], 0) . ' brutto'); } }
    if (isset($p['read']) && is_bool($p['read'])) $l['unread'] = !$p['read'];
    if (isset($p['folder']) && in_array($p['folder'], ['', 'spam', 'trash'], true) && $p['folder'] !== ($l['folder'] ?? '')) { $this->hist($l, ['' => 'Wiederhergestellt', 'spam' => 'Als Spam markiert', 'trash' => 'In den Papierkorb verschoben'][$p['folder']]); $l['folder'] = $p['folder']; }
    $this->st->saveLead($l); return ['lead' => $l];
  }
  /* mehrere Anfragen auf einmal: gelesen, ungelesen, Spam, Papierkorb, wiederherstellen, endgültig löschen */
  function bulk($d) {
    $op = (string)($d['op'] ?? ''); $ids = array_slice(array_values(array_filter(is_array($d['ids'] ?? null) ? $d['ids'] : [], 'is_string')), 0, 500); $n = 0;
    if (!in_array($op, ['read', 'unread', 'spam', 'trash', 'restore', 'delete'], true)) fail('Unbekannte Aktion.');
    foreach ($this->st->leads() as $l) {
      if (!in_array($l['id'], $ids, true)) continue;
      if ($op === 'delete') { if (($l['folder'] ?? '') !== 'trash') continue; unset($this->st->db['leads'][$l['id']]); $n++; continue; }
      if ($op === 'read' || $op === 'unread') $l['unread'] = $op === 'unread';
      else { $f = $op === 'restore' ? '' : $op; if ($f !== ($l['folder'] ?? '')) { $this->hist($l, ['' => 'Wiederhergestellt', 'spam' => 'Als Spam markiert', 'trash' => 'In den Papierkorb verschoben'][$f]); $l['folder'] = $f; } }
      $this->st->db['leads'][$l['id']] = $l; $n++;
    }
    $this->st->save(); return ['count' => $n, 'leads' => $this->st->leads()];
  }
  /* Klicks und Besuche zählen (ohne IP, ohne Cookie) */
  function track($d) {
    $k = (string)($d['k'] ?? ''); if (!in_array($k, ['visit', 'tel', 'mail', 'wa'], true)) return ['ok' => true];
    if (preg_match('/bot|crawl|spider|slurp|preview|monitor|curl|wget|python|headless/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) return ['ok' => true];
    $day = substr(stamp(), 0, 10); $dev = isMobile() ? 'm' : 'd';
    $st = &$this->st->db['stats']; if (!is_array($st)) $st = [];
    $st[$day][$k][$dev] = ($st[$day][$k][$dev] ?? 0) + 1;
    if (count($st) > 400) { ksort($st); $st = array_slice($st, -400, null, true); }
    $this->st->save(); return ['ok' => true];
  }
  function createLead($d) {
    global $BOE; $s = $this->S(); $Q = ['telefon', 'whatsapp', 'email', 'persoenlich', 'empfehlung', 'sonstiges'];
    $lead = $this->newLead($d, $s); $lead['quelle'] = in_array($d['quelle'] ?? '', $Q, true) ? $d['quelle'] : 'sonstiges';
    if (mb_strlen($lead['name']) < 2) fail('Bitte einen Namen eingeben.');
    if ($lead['email'] && !isMail($lead['email'])) fail('Die E-Mail-Adresse ist nicht gültig.');
    if (!$lead['email'] && !$lead['telefon']) fail('Bitte Telefon oder E-Mail eingeben.');
    if (!has($s['prices'], $lead['leistung']) || !has($BOE['OBJEKT'], $lead['objekt']) || !has($BOE['ZEITRAUM'], $lead['zeitraum'])) fail('Bitte Leistung, Objekt und Zeitraum wählen.');
    if (!($lead['flaeche'] > 0 && $lead['flaeche'] <= 1000000) || mb_strlen($lead['ort']) < 3) fail('Bitte Fläche und Ort prüfen.');
    $s['counter']++; $this->st->saveSettings($s);
    $now = nowMs(); $st = stamp(); $date = substr($st, 0, 10); $tell = KUNDEN_EMAILS && ($d['informieren'] ?? null) === true && $lead['email'] !== '';
    $lead['id'] = 'A' . $s['counter'] . '-' . substr(token(), 0, 6); $lead['token'] = token(); $lead['ts'] = $now; $lead['created'] = $st; $lead['status'] = 'neu'; $lead['notes'] = ''; $lead['termin'] = ''; $lead['mails'] = []; $lead['manual'] = true; $lead['unread'] = false; $lead['folder'] = '';
    $this->hist($lead, 'Von Hand angelegt, Quelle: ' . $BOE['QUELLE'][$lead['quelle']]);
    $lead['quote'] = $this->quoteFor($lead, $s, $date, $s['counter']);
    $lead['quoteDue'] = $tell && $s['auto']['autoQuote'] ? $now + (int)($s['auto']['delayMin'] * 60000) : 0;
    $this->st->saveLead($lead);
    if ($tell) { $this->mail('thanks', $lead, $s); $this->st->saveLead($lead); }
    return ['lead' => $lead];
  }
  function setTermin($d) {
    $l = $this->get((string)($d['id'] ?? '')); $s = $this->S(); $t = substr(str_replace('T', ' ', (string)($d['termin'] ?? '')), 0, 16); $old = $l['termin'];
    if ($t !== '' && !preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d$/', $t)) fail('Bitte Datum und Uhrzeit wählen.');
    if ($t === $old) return ['lead' => $l];
    if ($t !== '' && empty($d['force'])) foreach ($this->st->leads() as $x) if ($x['id'] !== $l['id'] && $x['termin'] === $t && $x['status'] !== 'verloren') fail('KONFLIKT:Um diese Zeit ist schon ' . $x['name'] . ' eingetragen.');
    $l['termin'] = $t;
    if ($t !== '') { $l['followDue'] = 0; if ($l['status'] === 'neu' || $l['status'] === 'angebot') $l['status'] = 'termin'; $this->hist($l, ($old ? 'Termin geändert: ' : 'Termin eingetragen: ') . dateDe($t) . ' Uhr'); }
    else { if ($l['status'] === 'termin') { $sent = false; foreach ($l['mails'] as $m) if ($m['type'] === 'quote' && $m['ok']) $sent = true; $l['status'] = $sent ? 'angebot' : 'neu'; } $this->hist($l, 'Termin entfernt (war ' . dateDe($old) . ' Uhr)'); }
    $this->st->saveLead($l);
    if ($t !== '' && ($d['notify'] ?? null) === true && $l['email']) { $this->mail('booking', $l, $s); $this->st->saveLead($l); }
    return ['lead' => $l];
  }
  function sendQuoteAction($d) {
    if (!KUNDEN_EMAILS) fail('Kunden-E-Mails sind ausgeschaltet. Die Kostenschätzung kann als PDF angesehen und selbst verschickt werden.');
    $l = $this->get((string)($d['id'] ?? '')); if (!$l['email']) fail('Für diese Anfrage ist keine E-Mail-Adresse eingetragen.'); if (!$l['quote']['items']) fail('Das Angebot hat keine Positionen.');
    if (!$this->sendQuote($l, $this->S())) { $last = end($l['mails']); fail('Versand fehlgeschlagen: ' . ($last['error'] ?? '')); }
    return ['lead' => $l];
  }
  function deleteLeadAction($d) { $l = $this->get((string)($d['id'] ?? '')); $this->st->deleteLead($l['id']); return ['ok' => true]; }

  const OPEN = ['submit' => 'submit', 'slots' => 'slotsAction', 'book' => 'book', 'track' => 'track'];
  const ADMIN = ['state' => 'state', 'saveSettings' => 'saveSettings', 'updateLead' => 'updateLead', 'createLead' => 'createLead', 'setTermin' => 'setTermin', 'sendQuote' => 'sendQuoteAction', 'deleteLead' => 'deleteLeadAction', 'bulk' => 'bulk'];
  function run($action, $data, $isAdmin) {
    if (isset(self::OPEN[$action])) return $this->{self::OPEN[$action]}($data);
    if (!isset(self::ADMIN[$action])) fail('Unbekannte Aktion.');
    if (!$isAdmin) fail('Bitte anmelden.');
    return $this->{self::ADMIN[$action]}($data);
  }
  /* fällige Angebote und Nachfragen senden; Rückgabe: ms bis zum nächsten, sonst 0 */
  function tick() {
    $s = $this->S(); $now = nowMs();
    foreach ($this->st->leads() as $l) if (!empty($l['quoteDue']) && $l['quoteDue'] <= $now) $this->sendQuote($l, $s);
    foreach ($this->st->leads() as $f) if (!empty($f['followDue']) && $f['followDue'] <= $now) { $f['followDue'] = 0; if ($f['status'] === 'angebot' && $s['auto']['followMail'] && $f['email']) { if ($this->mail('followup', $f, $s)) $this->hist($f, 'Automatische Nachfrage gesendet'); } $this->st->saveLead($f); }
    $nx = []; foreach ($this->st->leads() as $l) { if (!empty($l['quoteDue'])) $nx[] = $l['quoteDue']; if (!empty($l['followDue'])) $nx[] = $l['followDue']; }
    return $nx ? max(1000, min($nx) - nowMs()) : 0;
  }
}

/* ---------------- Anmeldung ---------------- */
function isAdmin($st, $pw) {
  if (!DASHBOARD_AN) fail('Das Dashboard ist zurzeit ausgeschaltet.');
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  if ($st->count('login:' . $ip, 900000, false) >= 10) fail('Zu viele Fehlversuche. Bitte in 15 Minuten erneut versuchen.');
  if ($pw === '') fail('Bitte anmelden.');
  if (empty($st->db['pw'])) {
    // Erste Anmeldung: das eingegebene Passwort wird das Dashboard-Passwort
    if (mb_strlen($pw) < 10) fail('Erste Anmeldung: Bitte ein neues Passwort mit mindestens 10 Zeichen festlegen.');
    $st->db['pw'] = password_hash($pw, PASSWORD_DEFAULT); $st->save(); return true;
  }
  if (password_verify($pw, $st->db['pw'])) return true;
  $st->count('login:' . $ip, 900000, true); fail('Passwort ist nicht richtig.');
}

/* ---------------- Einstieg ---------------- */
function respond($o) {
  header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
  echo json_encode($o, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
}
function finishResponse() {
  if (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); return true; }
  if (function_exists('litespeed_finish_request')) { litespeed_finish_request(); return true; }
  @ob_end_flush(); @flush(); return false;
}
function runTick() { $st = new Store(); try { $e = new Engine($st); return $e->tick(); } finally { $st->close(); } }

if (PHP_SAPI !== 'cli' || getenv('BOE_HTTP_TEST')) {
  if (($_GET['page'] ?? '') === 'termin') { header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-cache'); header('X-Robots-Tag: noindex'); echo <<<'TERMINHTML'
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="robots" content="noindex" />
<title>Besichtigungstermin buchen – Abbruch Böllinger</title>
<link rel="icon" href="assets/images/favicon.png" type="image/png" />
<style>
*{box-sizing:border-box}
body{margin:0;background:#efece6;color:#16181a;font:18px/1.6 Archivo,system-ui,sans-serif}
header{background:#fff;border-bottom:5px solid #fdb301;padding:16px 20px}
header img{display:block;height:64px;width:auto;margin:auto}
main{max-width:760px;margin:0 auto;padding:40px 20px 72px}
h1{font:400 clamp(2rem,6vw,2.9rem)/1.1 Anton,Impact,sans-serif;text-transform:uppercase;margin:0 0 12px}
p{margin:0 0 20px;max-width:58ch}
.day{display:grid;grid-template-columns:190px 1fr;gap:12px;align-items:center;padding:16px 0;border-top:1px solid #d9d4ca}
.day b{font-size:1rem}
.times{display:grid;grid-template-columns:repeat(auto-fill,minmax(92px,1fr));gap:8px}
button{font:inherit;font-weight:700;min-height:48px;border-radius:12px;border:2px solid #d9d4ca;background:#fff;color:inherit;cursor:pointer}
button:hover{border-color:#16181a}
button[aria-pressed=true]{background:#fdb301;border-color:#fdb301}
:focus-visible{outline:3px solid #16181a;outline-offset:2px}
.none{color:#4a4f53}
.bar{position:sticky;bottom:0;background:#16181a;color:#fff;border-radius:14px;padding:16px 20px;margin-top:20px;display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.bar button{background:#fdb301;border-color:#fdb301;color:#16181a;padding:0 24px}
.bar button:disabled{opacity:.6;cursor:default}
.err{color:#b3261e;font-weight:700}
[hidden]{display:none!important}
@media(max-width:560px){.day{grid-template-columns:1fr}.bar button{width:100%}}
</style>
<link rel="preload" href="assets/fonts/anton-400.woff2" as="font" type="font/woff2" crossorigin />
<link rel="preload" href="assets/fonts/archivo-400.woff2" as="font" type="font/woff2" crossorigin />
<link rel="stylesheet" href="assets/css/fonts.css?v=1" />
<link rel="stylesheet" href="assets/css/consent.css?v=1" />
</head>
<body>
<header><a href="/"><img src="assets/images/logo-abbruch-boellinger.webp" alt="Abbruch Böllinger, zur Startseite" /></a></header>
<main>
  <h1 id="h" tabindex="-1">Besichtigungstermin buchen</h1>
  <p id="intro">Freie Termine werden geladen …</p>
  <p class="err" id="err" role="alert" hidden></p>
  <div id="days"></div>
  <div class="bar" id="bar" hidden><span id="pick" aria-live="polite"></span><button type="button" id="go">Termin verbindlich buchen</button></div>
</main>
<script src="assets/js/automation-config.js?v=202612191200"></script>
<script src="assets/js/automation-core.js?v=202612191200"></script>
<script src="assets/js/automation-client.js?v=202612191200"></script>
<script>
(function(){
  var q=new URLSearchParams(location.search), me={id:q.get('id')||'',t:q.get('t')||''}, sel='', $=function(i){return document.getElementById(i);};
  var WD=['Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag'];
  function label(s){ return WD[BoeAuto.weekday(s.slice(0,10))]+', '+BoeAuto.dateDe(s)+(s.length>10?' Uhr':''); }
  function fail(m){ $('err').textContent=m+' Telefonisch erreichen Sie uns unter 06348 9848744.'; $('err').hidden=false; }
  function done(s){ $('h').textContent='Ihr Termin ist gebucht'; $('intro').textContent=label(s)+'. Wir kommen zur Besichtigung zu Ihnen. Möchten Sie den Termin ändern, rufen Sie uns bitte an: 06348 9848744.'; $('days').hidden=true; $('bar').hidden=true; $('err').hidden=true; $('h').focus(); }
  function load(){
    return BoeClient.call('slots',me).then(function(d){
      if(d.termin) return done(d.termin);
      $('intro').textContent='Guten Tag '+d.name+', wählen Sie einen Termin. Wir sehen uns das Objekt vor Ort an und nennen Ihnen danach einen verbindlichen Preis.';
      var box=$('days'); box.textContent='';
      d.slots.forEach(function(x){
        var r=document.createElement('div'), b=document.createElement('b'), t=document.createElement('div'); r.className='day'; t.className='times'; b.textContent=label(x.day); r.append(b,t);
        if(!x.times.length){ t.textContent='Keine Termine frei'; t.className='none'; }
        x.times.forEach(function(h){ var k=document.createElement('button'); k.type='button'; k.textContent=h; k.setAttribute('aria-pressed','false'); k.setAttribute('aria-label',label(x.day+' '+h));
          k.onclick=function(){ document.querySelectorAll('.times button').forEach(function(o){o.setAttribute('aria-pressed',o===k);}); sel=x.day+' '+h; $('pick').textContent=label(sel); $('bar').hidden=false; }; t.append(k); });
        box.append(r);
      });
    });
  }
  $('go').onclick=function(){ var b=this; b.disabled=true; $('err').hidden=true; BoeClient.call('book',{id:me.id,t:me.t,slot:sel}).then(function(r){ done(r.termin); },function(e){ fail(e.message); $('bar').hidden=true; return load(); }).catch(function(){}).then(function(){ b.disabled=false; }); };
  load().catch(function(e){ $('intro').hidden=true; fail(e.message); });
})();
</script>
<script src="assets/js/consent.js?v=1" defer></script>
</body>
</html>
TERMINHTML;
    exit; }
  // GET ?tick=1 : für einen externen Cronjob (z. B. jede Minute), sendet fällige Kostenschätzungen
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    if (isset($_GET['tick'])) { try { runTick(); respond(['ok' => true]); } catch (Throwable $e) { respond(['ok' => false]); } }
    else respond(['ok' => true, 'info' => 'Böllinger-Backend läuft.']);
    exit;
  }
  $raw = file_get_contents('php://input', false, null, 0, 60001);
  $q = strlen($raw) > 60000 ? null : json_decode($raw, true);
  if (!is_array($q)) { http_response_code(400); respond(['ok' => false, 'error' => 'Ungültige Anfrage.']); exit; }
  $action = (string)($q['action'] ?? ''); $data = is_array($q['data'] ?? null) ? $q['data'] : []; $pw = (string)($q['password'] ?? '');
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  $st = null; $out = null;
  try {
    $st = new Store(); $admin = false;
    if (isset(Engine::ADMIN[$action])) $admin = isAdmin($st, $pw);
    elseif ($action === 'submit' && $st->count('submit:' . $ip, 3600000, true) > 8) fail('Gerade gehen sehr viele Anfragen ein. Bitte rufen Sie uns an.');
    elseif ($action === 'track' && $st->count('t:' . substr(hash('sha256', $ip . date('Y-m-d')), 0, 16), 3600000, true) > 120) { $st->close(); respond(['ok' => true]); exit; }
    $engine = new Engine($st);
    $out = ['ok' => true, 'data' => $engine->run($action, $data, $admin)];
  } catch (RuntimeException $e) { $out = ['ok' => false, 'error' => $e->getMessage()]; }
  catch (Throwable $e) { error_log('boe: ' . $e); $out = ['ok' => false, 'error' => 'Interner Fehler. Bitte rufen Sie uns an: 06348 9848744.']; }
  if ($st) $st->close();
  ignore_user_abort(true);
  respond($out); $early = finishResponse();
  // Danach: fällige Kostenschätzungen senden. Nach einer neuen Anfrage auf den Versandzeitpunkt warten, solange das Skript laufen darf.
  try {
    $wait = runTick();
    $limit = (int)ini_get('max_execution_time'); if ($limit <= 0) $limit = 300;
    @set_time_limit($limit);
    $budget = $limit - 10; $start = microtime(true);
    while ($early && $wait > 0 && ($action === 'submit' || $action === 'createLead') && (microtime(true) - $start) * 1000 + $wait < $budget * 1000) { usleep(min($wait, 60000) * 1000); $wait = runTick(); }
  } catch (Throwable $e) { error_log('boe tick: ' . $e); }
}
