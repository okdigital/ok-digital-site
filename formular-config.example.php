<?php
/*
 * Vorlage für die Zugangsdaten des Formularversands.
 *
 * 1. Datei kopieren und umbenennen in: formular-config.php
 * 2. Werte eintragen
 * 3. Per FTP EINE EBENE ÜBER dem Webverzeichnis ablegen, also neben dem
 *    Ordner, in dem index.html liegt – nicht darin. So ist sie aus dem
 *    Internet nicht abrufbar.
 *
 * Diese Datei (die echte, mit Passwort) gehört NICHT in GitHub.
 */
return [
    'smtp_host'    => 'SMTP-SERVER-VON-ALFAHOSTING',   // aus dem Alfahosting-Kundenbereich
    'smtp_port'    => 465,                             // 465 (SSL) oder 587 (STARTTLS)
    'smtp_user'    => 'formular@ok-digital.net',       // Postfach, über das gesendet wird
    'smtp_pass'    => 'PASSWORT',
    'from_address' => 'formular@ok-digital.net',       // muss zum Postfach passen
    'from_name'    => 'ok-digital.net',
    'to_address'   => 'webseite@ok-digital.net',       // hier landen die Anfragen
];
