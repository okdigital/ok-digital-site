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
├─ index.njk           Startseite (Platzhalter bis Phase 2)
└─ styleguide.njk      alle Bausteine auf einer Seite (/styleguide/, nicht indexiert)
```

## Häufige Änderungen

- **Menüpunkt ändern:** `src/_data/menu.json`
- **Hinweisleiste (z. B. „Neu: tongen“) ändern oder ausblenden:** `src/_data/site.json` → `notice`
- **Farben anpassen:** oben in `src/assets/css/style.css` unter „Tokens“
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

Phase 1 von 6 (Grundgerüst). Nächste Phase: alle Seiten aus dem Entwurf.
Offen: Favicon fehlt noch.
