# SwapSpot Campus

Kleinanzeigenportal für Studierende (Bücher, Technik, Möbel, Fahrräder).

## Inhalt
- `site/` – statische Website (HTML, CSS, JavaScript), läuft ohne Server
- `wordpress-plugin/` – Setup-Plugin für die WordPress-Variante (AWP Classifieds)

## Starten in Visual Studio Code
1. Ordner öffnen: *Datei → Ordner öffnen…*
2. Empfohlene Erweiterung **Live Server** installieren (wird vorgeschlagen).
3. `site/index.html` öffnen, Rechtsklick → **Open with Live Server**.

Alternativ im Terminal: `cd site && python3 -m http.server 8000` → http://localhost:8000

## WordPress-Variante
`wordpress-plugin/swapspot-setup` als ZIP packen (`zip -r swapspot-setup.zip swapspot-setup`),
in WordPress unter *Plugins → Installieren → Plugin hochladen* hochladen, aktivieren und unter *SwapSpot Setup* ausführen.

## Manuelle Schritte vor der Abgabe
- Platzhalter `[Adresse]`, `[E-Mail]` in Impressum, Datenschutz, Kontakt ersetzen
- Tests durchführen, Status in `site/abgabe.html` bzw. auf der WordPress-Seite „Abgabe“ eintragen
- Screenshots als Testevidenz sammeln

## Testdaten und Testprotokoll
- `testdaten/testanzeigen.md` und `testdaten/bilder/` – 6 Testanzeigen
- `testdaten/testprotokoll-anleitung.md` – Tests Schritt für Schritt
- WordPress: **SwapSpot Setup → Test-Status** trägt Status, Ergebnisse und Screenshot-Links in die Abgabe-Seite ein

## Automatische Tests (statische Version)
```
pip install playwright && playwright install chromium
python3 tools/run_tests.py       # führt die Tests aus, speichert Screenshots in testdaten/evidenz
python3 tools/update_abgabe.py   # trägt Ergebnisse und Status-Badges in site/abgabe.html ein
```
Die Tests laufen nur gegen die statische Version. Die WordPress-Variante muss separat getestet werden (siehe `testdaten/testprotokoll-anleitung.md`).
