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
