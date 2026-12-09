# ok-digital.net

Website der ok-digital UG (haftungsbeschränkt), gebaut mit [Eleventy](https://www.11ty.dev/).
© ok-digital UG (haftungsbeschränkt). Alle Rechte vorbehalten.

## Lokal starten

```bash
npm install
npm start        # Vorschau mit Live-Reload auf http://localhost:8080
npm run build    # fertiges HTML landet in _site/
```

Benötigt Node.js 18 oder neuer.

## Aufbau

```
src/
├─ _data/
│  ├─ site.json        Name, Firma, Hinweisleiste, Footer-Links, Produktliste
│  └─ menu.json        Menüpunkte im Header
├─ _includes/
│  ├─ layouts/base.njk Grundgerüst jeder Seite
│  └─ partials/        header.njk, footer.njk, notice.njk
├─ assets/
│  ├─ css/style.css    gesamtes Design (Farben, Karten, Buttons, Formulare …)
│  ├─ js/main.js       Hinweisleiste schließen, Galerie blättern
│  └─ img/             Logo (weiß für dunkle Flächen, schwarz für helle)
├─ spiele/            ein Spiel = eine .md-Datei (Texte, Preise, Spiel-Adresse)
├─ index.njk           Startseite
├─ microk.njk          [micr|ok]-Übersicht
├─ hosting.njk, tongen.njk, ok-sampler.njk, bits.njk
├─ kontakt.njk, minute-service.njk
├─ main-stage.njk, setup-stage.njk, registration.njk, faq.njk
├─ impressum.md, datenschutz.md, agb.md   reine Textseiten (Markdown)
├─ ok-sampler-preise.njk, v-mix.njk
└─ styleguide.njk      alle Bausteine auf einer Seite (/styleguide/, nicht indexiert)
```

## Häufige Änderungen

- **Menüpunkt ändern:** `src/_data/menu.json`
- **Hinweisleiste (z. B. „Neu: tongen“) ändern oder ausblenden:** `src/_data/site.json` → `notice`
- **Farben anpassen:** oben in `src/assets/css/style.css` unter „Tokens“
- **Produktkarten der Startseite:** `src/_data/products.json`
- **Neues Spiel:** Kopie von `src/spiele/memok.md` anlegen, Felder anpassen – erscheint automatisch auf Startseite, Übersicht und unter „Weitere Microgames“
- **„Bald mehr“-Spiele (z. B. Herzensspiele) und Kosten der Übersicht:** `src/_data/microk.json`
- **Bestell- und Download-Links:** oben in `tongen.njk` (`orderApp`, `orderEditor`) und `ok-sampler.njk` (`downloadWin`, `downloadMac`)
- **FAQ-Fragen:** `src/_data/faq.json` – jede Frage ist unter `/faq/#<id>` direkt verlinkbar
- **stage-Termine:** `src/_data/stage.json` → `events` (vergangene Termine blendet die Seite beim Bauen automatisch aus)
- **ok-sampler-Preise und Digistore24-Links:** oben in `src/ok-sampler-preise.njk`
- **Spiele-Server:** `appsBase` in `src/_data/site.json`
- **Neue Seite:** Datei in `src/` anlegen, oben `layout: layouts/base.njk` und `title:` angeben

## Seitenoptionen (Front Matter)

| Feld | Wirkung |
| --- | --- |
| `title` | Seitentitel im Browser-Tab |
| `description` | Beschreibung für Suchmaschinen |
| `showNotice: true` | zeigt die Hinweisleiste über dem Header |
| `noindex: true` | Seite nicht in Suchmaschinen |
| `footerProducts` | eigene Produktliste im Copyright-Hinweis |

## Formulare (Kontakt, Minute-Service, stage)

Alle Formulare senden an `/formular/senden.php` (PHPMailer, SMTP).
Die Zugangsdaten stehen in `formular-config.php`, die **eine Ebene über dem
Webverzeichnis** liegen muss (nicht im Webverzeichnis, nicht in GitHub).
Vorlage: `formular-config.example.php`. Spam-Schutz: unsichtbares Feld,
Mindest-Ausfüllzeit, max. 5 Anfragen pro 10 Minuten und IP.

## Server (Alfahosting)

- `src/static/.htaccess` → wird nach `_site/.htaccess` kopiert: HTTPS, 301-Weiterleitungen
  der alten WordPress-Adressen, 404-Seite, Sicherheits-Header, Caching.
- Der Ordner `/apps/` (Spiele) auf dem Server bleibt unberührt.
- `sitemap.xml` und `robots.txt` werden beim Bauen erzeugt.

## Editor im Browser (/admin/)

Unter `https://ok-digital.net/admin/` (lokal: `http://localhost:8080/admin/`) läuft Sveltia CMS.
Bearbeitbar: Spiele, Produktkarten, Menü, FAQ, Hinweisleiste, Footer, micr|ok-Kosten,
stage-Termine und -Module, Preise von ok-sampler/bits, tongen, Impressum, Datenschutz, AGB.
Seitenaufbau und Layout bleiben in den `.njk`-Dateien.

Anmeldung: „Sign In with Token“ → GitHub-Token (Fine-grained, nur dieses Repository,
Recht „Contents: Read and write“). Jedes Speichern ist ein Commit auf `main`.

## Automatisch hochladen (GitHub Action)

`.github/workflows/deploy.yml` baut bei jedem Push auf `main` und lädt `_site/` per FTPS
zu Alfahosting – nur geänderte Dateien. Einmalig in GitHub unter
*Settings → Secrets and variables → Actions* anlegen:

| Secret | Beispiel |
| --- | --- |
| `FTP_SERVER` | FTP-Server aus dem Alfahosting-Kundenbereich |
| `FTP_USERNAME` | FTP-Benutzer |
| `FTP_PASSWORD` | FTP-Passwort |
| `FTP_SERVER_DIR` | erst Vorschau-Ordner (z. B. `/neu/`), nach Abnahme das Webverzeichnis |

Unterstützt der Tarif kein FTPS, unter *Variables* `FTP_PROTOCOL = ftp` setzen.
Die Action löscht nur Dateien, die sie selbst hochgeladen hat (`/apps/` bleibt).

## Stand

Phase 5 von 6 (Editor + automatisches Hochladen). Nächste Phase: Vorschau testen, Abnahme, Umschalten.
Offen: Digistore24-Links (tongen, Visualizer-Modul), Download-Links ok-sampler, AGB-PDF lokal ablegen.

## Anrede: Moin | Guten Tag (Du / Sie)

Seiten mit `sie: true` im Kopf werden zweimal gebaut: `/pfad/` (norddeutsch, per Du) und `/sie/pfad/` (per Sie).
Der Pfad steht dann unter `path:` statt `permalink:`.

- Text im Template: `{% du %}Lass uns schnacken{% enddu %}{% sie %}Sprechen Sie uns an{% endsie %}`
- Text aus Daten: `{{ produkt | tx("text") }}` nimmt `text_sie`, falls vorhanden (im CMS: Felder „Sie-Fassung“).
- Seitentitel/Beschreibung: `title_sie:` / `description_sie:` im Kopf der Seite.
- Links in Sie-Seiten zeigen automatisch auf Sie-Seiten, sofern es sie gibt (eleventy.config.js, nach dem Bauen).
- Der Umschalter erscheint nur, wo es beide Fassungen gibt. Die Wahl merkt sich der Browser (localStorage, kein Cookie).
- Google: Sie-Seiten verweisen per canonical auf die Du-Seite, in der Sitemap steht nur die Du-Fassung.
- Formulare schicken `anrede` mit, `senden.php` leitet dann auf `/sie/danke/` bzw. `/sie/formular-fehler/`.
