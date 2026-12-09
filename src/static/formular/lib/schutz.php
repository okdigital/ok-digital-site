<?php
/*!
 * ok-digital.net – Spamschutz-Helfer (ALTCHA-Rechenrätsel, Zähler)
 * © ok-digital UG (haftungsbeschränkt)
 */
declare(strict_types=1);

function okdLoadConfig(): ?array
{
    $file = getenv('OKD_FORM_CONFIG') ?: dirname(__DIR__, 3) . '/formular-config.php';
    if (!is_file($file)) {
        return null;
    }
    $c = require $file;
    return is_array($c) ? $c : null;
}

/** Geheimer Schlüssel für die Signatur der Rätsel – aus der Config oder davon abgeleitet. */
function okdAltchaKey(array $config): string
{
    return (string) ($config['altcha_key'] ?? hash('sha256', 'okd-altcha|' . ($config['smtp_pass'] ?? '') . '|' . ($config['smtp_user'] ?? '')));
}

function okdTmp(string $name): string
{
    $dir = sys_get_temp_dir() . '/okd-schutz';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir . '/' . $name;
}

/** Neues Rätsel: der Browser muss die Zahl finden, deren SHA-256(salt+zahl) = challenge ergibt. */
function okdAltchaChallenge(string $key, int $max = 60000, int $ttl = 900): array
{
    $salt = bin2hex(random_bytes(12)) . '?expires=' . (time() + $ttl);
    $number = random_int(1000, $max);
    $challenge = hash('sha256', $salt . $number);
    return [
        'algorithm' => 'SHA-256',
        'challenge' => $challenge,
        'maxnumber' => $max,
        'salt'      => $salt,
        'signature' => hash_hmac('sha256', $challenge, $key),
    ];
}

/** Lösung prüfen: richtig gerechnet, von uns signiert, nicht abgelaufen, nicht schon benutzt. */
function okdAltchaVerify(string $payload, string $key): bool
{
    $data = json_decode((string) base64_decode($payload, true), true);
    if (!is_array($data) || ($data['algorithm'] ?? '') !== 'SHA-256') {
        return false;
    }
    $salt = (string) ($data['salt'] ?? '');
    $challenge = (string) ($data['challenge'] ?? '');
    $number = $data['number'] ?? null;
    if ($salt === '' || $challenge === '' || !is_int($number)) {
        return false;
    }
    if (!preg_match('/[?&]expires=(\d+)/', $salt, $m) || (int) $m[1] < time()) {
        return false;
    }
    if (!hash_equals(hash('sha256', $salt . $number), $challenge)) {
        return false;
    }
    if (!hash_equals(hash_hmac('sha256', $challenge, $key), (string) ($data['signature'] ?? ''))) {
        return false;
    }
    // Jede Lösung nur einmal (Schutz gegen Wiederverwendung)
    $used = okdTmp('used-' . substr($challenge, 0, 32));
    if (is_file($used)) {
        return false;
    }
    @file_put_contents($used, (string) time());
    foreach (glob(okdTmp('used-*')) ?: [] as $f) {   // alte Einträge aufräumen
        if (@filemtime($f) < time() - 3600) {
            @unlink($f);
        }
    }
    return true;
}

/** Zählt Ereignisse im gleitenden Zeitfenster. true = Grenze noch nicht erreicht (und mitgezählt). */
function okdBudget(string $name, int $limit, int $window): bool
{
    $file = okdTmp('budget-' . $name);
    $now = time();
    $fh = fopen($file, 'c+');
    if (!$fh) {
        return true;
    }
    flock($fh, LOCK_EX);
    $hits = array_filter(array_map('intval', explode(',', (string) stream_get_contents($fh))), fn ($t) => $t > $now - $window);
    $ok = count($hits) < $limit;
    if ($ok) {
        $hits[] = $now;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, implode(',', $hits));
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

/** Enthält der Text einen Link? (http, https, www., HTML- oder BBCode-Links) */
function okdHasLink(string $text): bool
{
    return (bool) preg_match('~(https?://|\bwww\.|<\s*a\s|href\s*=|\[url)~i', $text);
}
