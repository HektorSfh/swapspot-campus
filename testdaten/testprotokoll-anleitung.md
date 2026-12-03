# Testprotokoll: Schritt für Schritt

Führe die Tests selbst durch. Nur echte Ergebnisse und echte Screenshots zählen als Evidenz.
Benenne Screenshots nach dem Schema `T-xx_thema_browser_viewport.png`, z. B. `T-01_anzeige-erstellen_chrome_375px.png`.

| Test | Req | Was tun | Erwartet | Screenshot |
|------|-----|---------|----------|------------|
| T-01 | USE-01 | Anzeige 1 mit Titel, Kategorie, Beschreibung, Bild anlegen | Anzeige erscheint im vorgesehenen Zustand (wartend/freigegeben) | Formular ausgefüllt + Bestätigung |
| T-02 | USE-02 | In „Anzeigen“ nach Kategorie „Technik“ und Suchwort „Monitor“ filtern; dann „xyzxyz“ suchen | Passende Treffer; bei Unsinn verständliche „Keine Treffer“-Meldung | Treffer und Leerzustand |
| T-03 | USE-03 | Anzeige öffnen, Kontaktformular absenden | Bestätigung, Nachricht kommt an | Detailseite + Bestätigung |
| T-04 | USE-04 | Anzeige im Admin freigeben, danach entfernen, alte URL öffnen | Nicht mehr in Suche, URL sinnvoll behandelt | Admin-Liste + 404/Hinweis |
| T-05 | GEN-05 | Pflichtfeld leer lassen, absenden | Verständliche Fehlermeldung am Feld | Fehlermeldung |

## Eigene Tests (Abgabe verlangt fünf)
1. **Grenzfall:** 5.000 Zeichen Titel, 15-MB-Bild einreichen
2. **Berechtigung:** Als Nutzer B die Bearbeiten-URL von Nutzer A öffnen
3. **Tastatur:** Kernprozess nur mit Tab, Shift+Tab, Enter, Escape
4. **Recovery:** Absenden doppelt klicken, danach neu laden
5. **Direkt-URL:** Anzeige entfernen, alte URL aufrufen

## Zusatzprüfungen (für GEN-01 bis GEN-10)
375 px / Tablet / Desktop · zwei Browser · Impressum/Datenschutz verlinkt · keine Broken Links · HTTPS · Consent/Cookies

## Ergebnisse eintragen
In WordPress: **SwapSpot Setup → Test-Status**. Dort Status, „Tatsächlich“ und die Screenshot-URL (aus *Medien → Datei hochladen → URL kopieren*; mehrere URLs mit Komma trennen) eintragen und speichern. Die Abgabe-Seite wird automatisch aktualisiert.
