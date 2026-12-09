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

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require __DIR__ . '/lib/PHPMailer/Exception.php';
require __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require __DIR__ . '/lib/PHPMailer/SMTP.php';

// ── Formulare: welche Felder es gibt, welche Pflicht sind ────────────────
const FORMS = [
    'kontakt' => [
        'betreff' => 'Kontaktanfrage',
        'felder'  => ['name' => 'Name', 'email' => 'E-Mail', 'telefon' => 'Telefon', 'betreff' => 'Betreff', 'nachricht' => 'Nachricht'],
        'pflicht' => ['name', 'email', 'betreff', 'nachricht', 'datenschutz'],
    ],
    'minute-service' => [
        'betreff' => '[minute|service] Anfrage',
        'felder'  => ['vorname' => 'Vorname', 'nachname' => 'Nachname', 'email' => 'E-Mail', 'telefon' => 'Telefon', 'termin' => 'Wunschtermin', 'kontaktart' => 'Kontaktart', 'thema' => 'Thema', 'frage' => 'Frage/Problem', 'preis' => 'Minutenpreis akzeptiert'],
        'pflicht' => ['vorname', 'nachname', 'email', 'termin', 'kontaktart', 'thema', 'frage', 'preis', 'datenschutz'],
    ],
    'setup-stage' => [
        'betreff' => '[stage] Set-up Anfrage',
        'felder'  => ['paket' => 'Paket', 'name' => 'Name/Firma', 'email' => 'E-Mail', 'telefon' => 'Telefon', 'module' => 'Gewünschte Module', 'wuensche' => 'Weitere Wünsche'],
        'pflicht' => ['paket', 'name', 'email', 'datenschutz'],
    ],
    'registration' => [
        'betreff' => '[stage] Anmeldung Veranstaltung',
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

function finish(bool $ok, string $form = '', string $message = ''): never
{
    if (wantsJson()) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($ok ? 200 : 400);
        echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $prefix = (($_POST['anrede'] ?? '') === 'sie') ? '/sie' : '';
    $target = $prefix . ($ok ? '/danke/' . ($form ? '?formular=' . rawurlencode($form) : '') : '/formular-fehler/');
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
    finish(false, '', 'Unbekanntes Formular.');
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
    finish(false, $formId, 'Zu viele Anfragen. Bitte versuch es in ein paar Minuten noch einmal.');
}

// Pflichtfelder und E-Mail prüfen
foreach ($form['pflicht'] as $field) {
    if (clean($_POST[$field] ?? '') === '') {
        finish(false, $formId, 'Bitte fülle alle Pflichtfelder aus.');
    }
}
$email = clean($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    finish(false, $formId, 'Bitte gib eine gültige E-Mail-Adresse an.');
}

// Konfiguration laden (außerhalb des Webverzeichnisses)
$configFile = getenv('OKD_FORM_CONFIG') ?: dirname(__DIR__, 2) . '/formular-config.php';
if (!is_file($configFile)) {
    error_log('Formular: Konfiguration fehlt: ' . $configFile);
    finish(false, $formId, 'Der Versand ist gerade nicht möglich.');
}
$config = require $configFile;

// Nachricht zusammenbauen
$lines = [];
foreach ($form['felder'] as $key => $label) {
    $value = clean($_POST[$key] ?? '');
    if ($value !== '') {
        $lines[] = $label . ":\n" . $value . "\n";
    }
}
$lines[] = '—';
$lines[] = 'Datenschutz akzeptiert: ' . (clean($_POST['datenschutz'] ?? '') !== '' ? 'ja' : 'nein');
$lines[] = 'Gesendet: ' . date('d.m.Y H:i') . ' über ' . ($_SERVER['HTTP_HOST'] ?? 'ok-digital.net') . '/' . $formId . '/';
$body = implode("\n", $lines);

$name = clean($_POST['name'] ?? trim(clean($_POST['vorname'] ?? '') . ' ' . clean($_POST['nachname'] ?? '')));

try {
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
    $mail->setFrom($config['from_address'], $config['from_name'] ?? 'ok-digital.net');
    $mail->addAddress($config['to_address']);
    $mail->addReplyTo($email, $name);
    $mail->Subject = $form['betreff'] . ($name !== '' ? ' – ' . $name : '');
    $mail->Body    = $body;
    $mail->send();
} catch (MailException $e) {
    error_log('Formular: Versand fehlgeschlagen: ' . $e->getMessage());
    finish(false, $formId, 'Der Versand hat leider nicht geklappt.');
}

finish(true, $formId, 'Danke! Deine Nachricht ist bei uns angekommen.');
