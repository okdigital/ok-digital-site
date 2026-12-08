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
- **Neue Seite:** Datei in `src/` anlegen, oben `layout: layouts/base.njk` und `title:` angeben

## Seitenoptionen (Front Matter)

| Feld | Wirkung |
| --- | --- |
| `title` | Seitentitel im Browser-Tab |
| `description` | Beschreibung für Suchmaschinen |
| `showNotice: true` | zeigt die Hinweisleiste über dem Header |
| `noindex: true` | Seite nicht in Suchmaschinen |
| `footerProducts` | eigene Produktliste im Copyright-Hinweis |

## Stand

Phase 2 von 6 (Seiten aus dem Entwurf). Nächste Phase: stage-Seiten, FAQ, Impressum, Datenschutz, AGB, vMix, ok-sampler-Preise.
Offen: Digistore24-Links (tongen, ok-sampler), Formular-Versand (Phase 4).
