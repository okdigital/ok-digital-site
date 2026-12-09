<?php
/*!
 * ok-digital.net – Formularversand
 * © ok-digital UG (haftungsbeschränkt). Alle Rechte vorbehalten.
 *
 * Nimmt die Formulare der Website entgegen und verschickt sie per SMTP (PHPMailer).
 * Zugangsdaten liegen NICHT hier, sondern in formular-config.php außerhalb des
 * Webverzeichnisses (Vorlage: formular-config.example.php im Repository).
 */

declare(strict_types=1);

date_default_timezone_set('Europe/Berlin');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require __DIR__ . '/lib/PHPMailer/Exception.php';
require __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require __DIR__ . '/lib/PHPMailer/SMTP.php';
require __DIR__ . '/lib/schutz.php';

// ── Formulare: welche Felder es gibt, welche Pflicht sind ────────────────
const FORMS = [
    'kontakt' => [
        'betreff' => 'Kontaktanfrage',
        'tag'     => 'Kontakt',
        'felder'  => ['name' => 'Name', 'email' => 'E-Mail', 'telefon' => 'Telefon', 'betreff' => 'Betreff', 'nachricht' => 'Nachricht'],
        'pflicht' => ['name', 'email', 'betreff', 'nachricht', 'datenschutz'],
    ],
    'minute-service' => [
        'betreff' => '[minute|service] Anfrage',
        'tag'     => '[minute|service]',
        'felder'  => ['vorname' => 'Vorname', 'nachname' => 'Nachname', 'email' => 'E-Mail', 'telefon' => 'Telefon', 'termin' => 'Wunschtermin', 'kontaktart' => 'Kontaktart', 'thema' => 'Thema', 'frage' => 'Frage/Problem', 'preis' => 'Minutenpreis akzeptiert'],
        'pflicht' => ['vorname', 'nachname', 'email', 'termin', 'kontaktart', 'thema', 'frage', 'preis', 'datenschutz'],
    ],
    'setup-stage' => [
        'betreff' => '[stage] Set-up Anfrage',
        'tag'     => '[stage] Set-up',
        'felder'  => ['paket' => 'Paket', 'name' => 'Name/Firma', 'email' => 'E-Mail', 'telefon' => 'Telefon', 'module' => 'Gewünschte Module', 'wuensche' => 'Weitere Wünsche'],
        'pflicht' => ['paket', 'name', 'email', 'datenschutz'],
    ],
    'registration' => [
        'betreff' => '[stage] Anmeldung Veranstaltung',
        'tag'     => '[stage] Anmeldung',
        'felder'  => ['veranstaltung' => 'Veranstaltung', 'name' => 'Name', 'email' => 'E-Mail', 'telefon' => 'Telefon', 'status' => 'Status', 'anmerkungen' => 'Fragen/Anmerkungen'],
        'pflicht' => ['veranstaltung', 'name', 'email', 'status', 'datenschutz'],
    ],
];

const MAX_LEN       = 5000;  // Zeichen pro Feld
const MIN_SECONDS   = 3;     // schneller ausgefüllt = vermutlich Bot
const RATE_LIMIT    = 5;     // Anfragen …
const RATE_WINDOW   = 600;   // … pro 10 Minuten und IP

// ── Hilfsfunktionen ─────────────────────────────────────────────────────
function wantsJson(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function finish(bool $ok, string $form = '', string $message = '', string $code = ''): never
{
    if (wantsJson()) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($ok ? 200 : 400);
        echo json_encode(['ok' => $ok, 'message' => $message, 'code' => $code], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $prefix = (($_POST['anrede'] ?? '') === 'sie') ? '/sie' : '';
    // Fehlercode (z. B. K1) – nur ein Kürzel, keine Pfade, Server oder Passwörter
    $target = $prefix . ($ok ? '/danke/' . ($form ? '?formular=' . rawurlencode($form) : '') : '/formular-fehler/' . ($code !== '' ? '?code=' . rawurlencode($code) : ''));
    header('Location: ' . $target, true, 303);
    exit;
}

function clean(mixed $value): string
{
    if (is_array($value)) {
        $value = implode(', ', array_map('strval', $value));
    }
    $value = trim(str_replace("\0", '', (string) $value));
    return mb_substr($value, 0, MAX_LEN);
}

function rateLimited(): bool
{
    $ip   = $_SERVER['REMOTE_ADDR'] ?? 'unbekannt';
    $file = sys_get_temp_dir() . '/okd-form-' . hash('sha256', $ip . __FILE__);
    $now  = time();
    $hits = [];
    if (is_file($file)) {
        $hits = array_filter(array_map('intval', explode(',', (string) file_get_contents($file))), fn ($t) => $t > $now - RATE_WINDOW);
    }
    if (count($hits) >= RATE_LIMIT) {
        return true;
    }
    $hits[] = $now;
    file_put_contents($file, implode(',', $hits), LOCK_EX);
    return false;
}

// ── Ablauf ──────────────────────────────────────────────────────────────
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST', true, 405);
    exit('Nur POST erlaubt.');
}

$formId = clean($_POST['formular'] ?? '');
$form   = FORMS[$formId] ?? null;
if ($form === null) {
    finish(false, '', 'Unbekanntes Formular.', 'U1');
}

// Spam-Schutz: Honeypot muss leer sein, Formular nicht zu schnell abgeschickt
if (clean($_POST['website'] ?? '') !== '') {
    finish(true, $formId); // Bots bekommen kein Signal
}
$started = (int) ($_POST['ts'] ?? 0);
if ($started > 0 && (time() - intdiv($started, 1000)) < MIN_SECONDS) {
    finish(true, $formId);
}
if (rateLimited()) {
    finish(false, $formId, 'Zu viele Anfragen. Bitte versuch es in ein paar Minuten noch einmal.', 'R1');
}

// Pflichtfelder und E-Mail prüfen
foreach ($form['pflicht'] as $field) {
    if (clean($_POST[$field] ?? '') === '') {
        finish(false, $formId, 'Bitte fülle alle Pflichtfelder aus.', 'P1');
    }
}
$email = clean($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    finish(false, $formId, 'Bitte gib eine gültige E-Mail-Adresse an.', 'E1');
}

// Konfiguration laden (außerhalb des Webverzeichnisses)
$configFile = getenv('OKD_FORM_CONFIG') ?: dirname(__DIR__, 2) . '/formular-config.php';
if (!is_file($configFile)) {
    error_log('Formular: Konfiguration fehlt: ' . $configFile);
    finish(false, $formId, 'Der Versand ist gerade nicht möglich.', 'K1');
}
$config = require $configFile;
foreach (['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'from_address', 'to_address'] as $key) {
    if (!is_array($config) || empty($config[$key])) {
        error_log('Formular: Konfiguration unvollständig, es fehlt: ' . $key);
        finish(false, $formId, 'Der Versand ist gerade nicht möglich.', 'K2');
    }
}

// Spamschutz 1: keine Links in den Textfeldern
foreach ($form['felder'] as $key => $label) {
    if ($key !== 'email' && okdHasLink(clean($_POST[$key] ?? ''))) {
        finish(false, $formId, 'Bitte schick uns deine Nachricht ohne Links.', 'L1');
    }
}

// Spamschutz 2: gelöstes Rechenrätsel (ALTCHA, selbst gehostet)
if (!okdAltchaVerify((string) ($_POST['altcha'] ?? ''), okdAltchaKey($config))) {
    finish(false, $formId, 'Die Sicherheitsprüfung hat nicht geklappt. Bitte lade die Seite neu.', 'A1');
}

// ── Mail-Gestaltung ─────────────────────────────────────────────────────
const C_NAVY = '#151F33'; const C_ORANGE = '#FF9F3F'; const C_SAND = '#F3F1EA'; const C_INK = '#1f2633'; const C_SOFT = '#55677F';

// Pflichtangaben für geschäftliche E-Mails (§ 35a GmbHG i. V. m. UG)
const FIRMA_FUSS = [
    'ok-digital UG (haftungsbeschränkt) · Waldweg 7 · 23747 Dahme',
    'Geschäftsführerin: Kathrin Mack · Sitz: Dahme · Amtsgericht Lübeck, HRB 20694',
    'USt-IdNr.: DE339813289',
    'Tel. +49 4364 5759998 · webseite@ok-digital.net · ok-digital.net',
];

function h(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** Gemeinsamer Rahmen: Logo-Kopf, Inhalt, Pflicht-Fuß. Tabellen + Inline-Styles für alle Mailprogramme. */
function mailHtml(string $preheader, string $inner, bool $logo): string
{
    $fuss = implode('<br>', array_map('h', FIRMA_FUSS))
        . '<br><a href="https://ok-digital.net/impressum/" style="color:' . C_SOFT . '">Impressum</a> · '
        . '<a href="https://ok-digital.net/datenschutz/" style="color:' . C_SOFT . '">Datenschutz</a>';
    $kopf = $logo
        ? '<img src="cid:logo" width="180" height="32" alt="ok-digital" style="display:block;border:0;width:180px;height:auto">'
        : '<span style="color:#fff;font-size:22px;font-family:Courier New,monospace">ok-digital</span>';
    return '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="color-scheme" content="light"><title>ok-digital</title></head>'
        . '<body style="margin:0;padding:0;background:' . C_SAND . '">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0">' . h($preheader) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . C_SAND . ';padding:24px 12px"><tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:6px 28px 6px 6px;overflow:hidden;font-family:Verdana,Geneva,sans-serif;color:' . C_INK . '">'
        . '<tr><td style="background:' . C_NAVY . ';padding:22px 28px;border-bottom:3px solid ' . C_ORANGE . '">' . $kopf . '</td></tr>'
        . '<tr><td style="padding:28px;font-size:15px;line-height:1.6">' . $inner . '</td></tr>'
        . '<tr><td style="padding:18px 28px 24px;background:#f7f7f5;font-size:11px;line-height:1.6;color:' . C_SOFT . '">' . $fuss . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

function firmaText(): string
{
    return "\n\n—\n" . implode("\n", FIRMA_FUSS) . "\nImpressum: https://ok-digital.net/impressum/\nDatenschutz: https://ok-digital.net/datenschutz/";
}

function newMailer(array $config): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $config['smtp_host'];
    $mail->Port       = (int) $config['smtp_port'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $config['smtp_user'];
    $mail->Password   = $config['smtp_pass'];
    // Verschlüsselung: 465 = SSL, sonst STARTTLS; mit 'smtp_secure' => '' abschaltbar (nur zum Testen)
    $mail->SMTPSecure = $config['smtp_secure'] ?? (((int) $config['smtp_port'] === 465) ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS);
    $mail->SMTPAutoTLS = ($mail->SMTPSecure !== '');
    $mail->CharSet    = 'UTF-8';
    $mail->Encoding   = 'base64';
    $mail->isHTML(true);
    $mail->setFrom($config['from_address'], $config['from_name'] ?? 'ok-digital.net');
    return $mail;
}

function addLogo(PHPMailer $mail): bool
{
    $logo = dirname(__DIR__) . '/assets/img/logo-weiss.png';
    if (!is_file($logo)) {
        return false;
    }
    $mail->addEmbeddedImage($logo, 'logo', 'ok-digital.png', PHPMailer::ENCODING_BASE64, 'image/png');
    return true;
}

// ── Angaben einsammeln ──────────────────────────────────────────────────
$sie     = clean($_POST['anrede'] ?? '') === 'sie';
$vorname = clean($_POST['vorname'] ?? '');
$name    = clean($_POST['name'] ?? trim($vorname . ' ' . clean($_POST['nachname'] ?? '')));
$telefon = clean($_POST['telefon'] ?? '');
$betreffFeld = clean($_POST['betreff'] ?? ($_POST['thema'] ?? ($_POST['veranstaltung'] ?? ($_POST['paket'] ?? ''))));

$rows = ''; $text = [];
foreach ($form['felder'] as $key => $label) {
    $value = clean($_POST[$key] ?? '');
    if ($value === '') {
        continue;
    }
    $text[] = $label . ":\n" . $value . "\n";
    $cell = nl2br(h($value));
    if ($key === 'email') {
        $cell = '<a href="mailto:' . h($value) . '" style="color:' . C_NAVY . '">' . h($value) . '</a>';
    } elseif ($key === 'telefon') {
        $cell = '<a href="tel:' . h(preg_replace('/[^0-9+]/', '', $value)) . '" style="color:' . C_NAVY . '">' . h($value) . '</a>';
    }
    $rows .= '<tr><td style="padding:10px 12px 10px 0;vertical-align:top;color:' . C_SOFT . ';font-size:13px;white-space:nowrap;border-bottom:1px solid #e6e8ec">' . h($label) . '</td>'
        . '<td style="padding:10px 0;vertical-align:top;border-bottom:1px solid #e6e8ec">' . $cell . '</td></tr>';
}
$meta = 'Formular: ' . $formId . ' · Fassung: ' . ($sie ? 'Guten Tag (Sie)' : 'Moin (Du)')
    . ' · Datenschutz akzeptiert: ' . (clean($_POST['datenschutz'] ?? '') !== '' ? 'ja' : 'nein')
    . ' · ' . date('d.m.Y, H:i') . ' Uhr';

// ── 1. Mail an uns ──────────────────────────────────────────────────────
$subject = (str_starts_with($form['tag'], '[') ? $form['tag'] : '[' . $form['tag'] . ']') . ' ' . ($betreffFeld !== '' ? mb_substr($betreffFeld, 0, 80) . ' – ' : '') . $name;
$antwortLink = 'mailto:' . rawurlencode($email) . '?subject=' . rawurlencode('Re: ' . ($betreffFeld !== '' ? $betreffFeld : $form['betreff']));
$inner = '<p style="margin:0 0 4px;font-size:12px;font-weight:bold;color:' . C_SOFT . ';text-transform:uppercase;letter-spacing:.5px">' . h($form['betreff']) . '</p>'
    . '<h1 style="margin:0 0 18px;font-size:22px;font-weight:normal;color:' . C_NAVY . '">' . h($name !== '' ? $name : $email) . '</h1>'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px;line-height:1.5">' . $rows . '</table>'
    . '<p style="margin:24px 0 0"><a href="' . h($antwortLink) . '" style="display:inline-block;background:' . C_ORANGE . ';color:' . C_NAVY . ';font-weight:bold;text-decoration:none;padding:12px 22px;border-radius:6px 16px 6px 6px">Antworten</a></p>'
    . '<p style="margin:20px 0 0;font-size:11px;color:' . C_SOFT . '">' . h($meta) . '</p>';

try {
    $mail = newMailer($config);
    $mail->addAddress($config['to_address']);
    $mail->addReplyTo($email, $name);
    $mail->Subject = $subject;
    $mail->Body    = mailHtml($form['betreff'] . ' von ' . $name, $inner, addLogo($mail));
    $mail->AltBody = $form['betreff'] . "\n\n" . implode("\n", $text) . "\n" . $meta . firmaText();
    $mail->send();
} catch (MailException $e) {
    $msg = $e->getMessage();
    error_log('Formular: Versand fehlgeschlagen: ' . $msg);
    $code = match (true) {
        stripos($msg, 'authenticate') !== false            => 'S2', // Benutzer/Passwort
        stripos($msg, 'connect') !== false                 => 'S1', // Host/Port nicht erreichbar
        stripos($msg, 'from address') !== false,
        stripos($msg, 'sender') !== false                  => 'S3', // Absender abgelehnt
        stripos($msg, 'recipient') !== false               => 'S4', // Empfänger abgelehnt
        default                                            => 'S9',
    };
    finish(false, $formId, 'Der Versand hat leider nicht geklappt.', $code);
}

// ── 2. Bestätigung an den Absender (bewusst ohne Kopie der Nachricht) ──
// Spamschutz 3: höchstens 30 Bestätigungen pro Stunde insgesamt
if (!okdBudget('bestaetigung', 30, 3600)) {
    error_log('Formular: Bestätigungs-Obergrenze erreicht, keine Bestätigung an ' . $email);
    finish(true, $formId);
}
$anrede = $sie
    ? 'Guten Tag ' . ($name !== '' ? $name : '') . ','
    : 'Moin ' . ($vorname !== '' ? $vorname : (explode(' ', $name)[0] ?? '')) . ',';
$anrede = preg_replace('/\s+,$/', ',', $anrede);
$absatz = $sie
    ? 'vielen Dank für Ihre Nachricht – sie ist bei uns eingegangen. Wir melden uns so schnell wie möglich, in der Regel innerhalb eines Werktags.'
    : 'danke für deine Nachricht – sie ist gut bei uns angekommen. Wir melden uns so schnell wie möglich, meist innerhalb eines Werktags.';
$gruss  = 'Mit frischen Grüßen von der Küste';
$team   = $sie ? 'Ihr Team von ok-digital' : 'Dein Team von ok-digital';
$web    = $sie ? 'https://ok-digital.net/sie/' : 'https://ok-digital.net/';
$inner2 = '<h1 style="margin:0 0 16px;font-size:22px;font-weight:normal;color:' . C_NAVY . '">' . h($anrede) . '</h1>'
    . '<p style="margin:0 0 20px">' . h($absatz) . '</p>'
    . '<p style="margin:0 0 24px">' . h($gruss) . '<br><strong style="color:' . C_NAVY . '">' . h($team) . '</strong></p>'
    . '<p style="margin:0"><a href="' . $web . '" style="display:inline-block;background:' . C_NAVY . ';color:#ffffff;font-weight:bold;text-decoration:none;padding:12px 22px;border-radius:6px 16px 6px 6px">ok-digital.net</a></p>';
try {
    $conf = newMailer($config);
    $conf->addAddress($email, $name);
    $conf->addReplyTo($config['to_address'], $config['from_name'] ?? 'ok-digital');
    $conf->Subject = $sie ? 'Vielen Dank für Ihre Nachricht – ok-digital' : 'Danke für deine Nachricht – ok-digital';
    $conf->Body    = mailHtml($absatz, $inner2, addLogo($conf));
    $conf->AltBody = $anrede . "\n\n" . $absatz . "\n\n" . $gruss . "\n" . $team . "\n" . $web . firmaText();
    $conf->send();
} catch (MailException $e) {
    // Unsere Mail ist angekommen – Fehler nur protokollieren
    error_log('Formular: Bestätigung fehlgeschlagen: ' . $e->getMessage());
}

finish(true, $formId, 'Danke! Deine Nachricht ist bei uns angekommen.');
