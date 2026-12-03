# SwapSpot Campus

Kleinanzeigenportal für Studierende: Bücher, Technik, Möbel und Fahrräder anbieten, finden und den Anbieter kontaktieren.
Das Projekt besteht aus **zwei Varianten**, die denselben Kernprozess abbilden:

| Variante | Ordner | Zweck |
|---|---|---|
| Statische Website | `site/` | Lauffähiger Prototyp in HTML, CSS und JavaScript (ohne Server, ohne Datenbank) |
| WordPress-Variante | `wordpress-plugin/` | Setup-Plugin für die Installation mit **AWP Classifieds** (Abgabe-Variante) |

**Kernprozess:** Anzeige anlegen → Bild + Kategorie → veröffentlichen → suchen / Detail → Kontakt (+ Moderation)

## Projektstruktur
```
swapspot-campus/
├── site/                      statische Website
│   ├── index.html, anzeigen.html, anzeige-erstellen.html,
│   │   kontakt.html, abgabe.html, impressum.html, datenschutz.html
│   ├── css/style.css          Layout, Rahmen-Buttons, Animationen
│   ├── js/anzeigen.js         Suche, Kategorie-Filter, Detail-Dialog, Leerzustand
│   ├── js/formular.js         Validierung, Foto-Prüfung, Doppelklick-Schutz
│   ├── assets/logo.svg
│   └── evidenz/               Screenshots der automatischen Tests
├── wordpress-plugin/swapspot-setup/   Setup-Plugin (Seiten, Menü, Header, Footer, Logo, Test-Status)
├── testdaten/                 Testanzeigen (Texte, Bilder), Testprotokoll-Anleitung, Ergebnisse
├── docs/wordpress-evidenz/    Screenshots der WordPress-Tests (Moderation, T-04)
├── tools/                     run_tests.py (Playwright), update_abgabe.py
└── .github/workflows/         optional: GitHub Pages
```

## Statische Website starten
**Visual Studio Code:** Ordner öffnen, Erweiterung *Live Server* installieren, `site/index.html` öffnen, Rechtsklick → *Open with Live Server*.
**Terminal:** `cd site && python3 -m http.server 8000` → http://localhost:8000

## Automatische Tests (statische Version)
```
pip install playwright
playwright install chromium
python3 tools/run_tests.py        # führt die Tests aus, Screenshots nach testdaten/evidenz
python3 tools/update_abgabe.py    # trägt Ergebnisse in site/abgabe.html ein
```
Geprüft werden Anzeige anlegen, Suche und Leerzustand, Detail/Kontakt, Pflichtfeld-Validierung, Doppelklick, ungültiger Dateityp, Responsive (375 px), Tastaturfokus, Semantik (h1, Labels, alt), Privacy (keine Cookies, keine Fremd-Requests) und Links.
Die Tests laufen nur gegen die statische Version und nur in Chromium.

## WordPress-Variante
1. WordPress mit HTTPS einrichten, Plugins **AWP Classifieds** und **Simple History** installieren.
2. `wordpress-plugin/swapspot-setup` als ZIP packen (`cd wordpress-plugin && zip -r swapspot-setup.zip swapspot-setup`) und unter *Plugins → Installieren → Plugin hochladen* aktivieren.
3. *SwapSpot Setup → Setup jetzt ausführen*: legt die Seiten Start, Kontakt, Abgabe, Impressum, Datenschutz an, erstellt Menü, Header (Logo, Titel, umrandete Navigation) und Footer und setzt den Website-Titel.
4. **Kategorien in AWPCP selbst anlegen** (*Classifieds → Categories*): Fahrrad, Bücher, Technik, Möbel, Sonstiges.
5. In *Classifieds → Settings → Moderation* „Disable listings until administrator approves“ aktivieren.
6. Testanzeigen aus `testdaten/testanzeigen.md` anlegen, Tests nach `testdaten/testprotokoll-anleitung.md` durchführen.
7. Ergebnisse, Screenshot-URLs und Status unter *SwapSpot Setup → Test-Status* eintragen. Die Abgabe-Seite aktualisiert sich automatisch.

## Anforderungen und Teststand (statische Version)
| ID | Thema | Status |
|---|---|---|
| USE-01 | Anzeigen erstellen | umgesetzt |
| USE-02 | Anzeigen finden | umgesetzt |
| USE-03 | Detail & Kontakt | teilweise (E-Mail-Link, kein Formular-Backend) |
| USE-04 | Moderation & Zustände | nicht umgesetzt (statisch); in der WordPress-Variante über AWP Classifieds |
| GEN-01 | Responsive Layout | umgesetzt |
| GEN-02 | Navigation & Orientierung | offen |
| GEN-03 | Tastatur & Fokus | teilweise |
| GEN-04 | Screenreader & Semantik | teilweise |
| GEN-05 | Formulare & Validierung | umgesetzt |
| GEN-06 | Impressum & Datenschutz | umgesetzt |
| GEN-07 | Privacy & Consent | umgesetzt |
| GEN-08 | Technische Qualität & Sicherheit | offen |
| GEN-09 | Browser, Touch & Performance | teilweise (nur Chromium) |
| GEN-10 | Inhalte, Fehler & Recovery | teilweise (keine eigene 404-Seite) |

Details, Begründungen und Screenshot-Links stehen auf `site/abgabe.html`.
Der Teststand der **WordPress-Installation** ist davon unabhängig und steht auf deren Abgabe-Seite.

## Bekannte Einschränkungen
- Die statische Version speichert keine Anzeigen und hat kein Admin-Backend. Sie ist ein Prototyp.
- Die Bilder in `testdaten/bilder/` sind Illustrationen, keine echten Fotos.
- Das WordPress-Plugin ändert Header und Footer des aktiven Block-Themes. Bei anderen Themes kann die Darstellung abweichen.
- Zugänge und Passwörter gehören nicht in dieses Repository.

## Autor
Hektor Stuja · Lehrprojekt „Kleinanzeigenportal“
