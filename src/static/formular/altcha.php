<?php
/*!
 * ok-digital.net – Rechenrätsel für den Spamschutz (ALTCHA, selbst gehostet)
 * © ok-digital UG (haftungsbeschränkt)
 * Liefert ein signiertes Rätsel. Keine Cookies, keine Daten an Dritte.
 */
declare(strict_types=1);
require __DIR__ . '/lib/schutz.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$config = okdLoadConfig();
if ($config === null) {
    http_response_code(503);
    echo json_encode(['error' => 'not configured']);
    exit;
}
echo json_encode(okdAltchaChallenge(okdAltchaKey($config)));
