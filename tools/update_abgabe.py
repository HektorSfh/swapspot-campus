"""Trägt die Ergebnisse aus testdaten/testergebnisse.json in site/abgabe.html ein."""
import json, re, os, html
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
R = json.load(open(os.path.join(ROOT, "testdaten", "testergebnisse.json")))
meta = R.pop("_meta")
LAB = {"open": "offen", "part": "teilweise", "ok": "umgesetzt", "no": "nicht umgesetzt"}
# Requirement-Status aus den Tests; Begründung für alles, was nicht 'umgesetzt' ist
REQ = {
 "USE-01": (R["T-01"]["status"], ""),
 "USE-02": (R["T-02"]["status"], ""),
 "USE-03": (R["T-03"]["status"], "Nur mailto-Link, kein Formular-Backend."),
 "USE-04": (R["T-04"]["status"], "In der statischen Version nicht vorhanden; Umsetzung in der WordPress-Variante."),
 "GEN-01": (R["GEN-01"]["status"], ""),
 "GEN-02": ("open", "Noch nicht formal getestet."),
 "GEN-03": ("part", "Tab-Reihenfolge und Fokusrahmen automatisch geprüft; Formular ohne Maus noch nicht manuell durchgespielt."),
 "GEN-04": ("part", "Struktur automatisch geprüft (h1, Labels, alt); Screenreader noch nicht getestet."),
 "GEN-05": (R["T-05"]["status"], ""),
 "GEN-06": (R["GEN-06"]["status"], ""),
 "GEN-07": (R["GEN-07"]["status"], ""),
 "GEN-08": ("open", "HTTPS und Live-Server erst nach Veröffentlichung prüfbar."),
 "GEN-09": ("part", "Nur Chromium getestet, zweiter Browser fehlt."),
 "GEN-10": ("part", "Keine Broken Links, Doppelklick geprüft; eigene 404-Seite fehlt."),
}
p = os.path.join(ROOT, "site", "abgabe.html")
t = open(p, encoding="utf-8").read()
OV = {
 "USE-01": ('<a href="anzeige-erstellen.html">Anzeige erstellen</a>', "Formular mit Titel, Kategorie, Preis, Beschreibung und Foto; Validierung in js/formular.js."),
 "USE-02": ('<a href="anzeigen.html">Anzeigen</a>', "Übersicht mit Suche, Kategorie-Filter und Leerzustand (js/anzeigen.js)."),
 "USE-03": ('<a href="anzeigen.html">Anzeigen (Detaildialog)</a>', "Detaildialog mit Preis, Beschreibung und Kontakt per E-Mail-Link."),
 "USE-04": ("–", "Freigabe und Entfernen von Anzeigen."),
 "GEN-05": ('<a href="anzeige-erstellen.html">Anzeige erstellen</a>', "Pflichtfelder, Foto-Typ und -Größe, Fehlermeldungen am Feld."),
}
CELL = r'(?:[^<]|<a [^>]*>[^<]*</a>|<small>[^<]*</small>)*'
for rid, (st, why) in REQ.items():
    pat = re.compile(r'(<td><strong>%s</strong></td><td>[^<]*</td><td>)<span class="badge [a-z]+">[^<]*</span></td><td>(%s)</td><td>(%s)</td></tr>' % (re.escape(rid), CELL, CELL))
    def fn(m, rid=rid, st=st, why=why):
        ort, real = OV.get(rid, (m.group(2), re.sub(r' ?<small>.*?</small>', '', m.group(3))))
        if why: real += ' <small>%s</small>' % html.escape(why)
        return m.group(1) + '<span class="badge %s">%s</span></td><td>%s</td><td>%s</td></tr>' % (st, LAB[st], ort, real)
    t = pat.sub(fn, t)
for tid in ["T-01", "T-02", "T-03", "T-04", "T-05"]:
    r = R[tid]
    ev = '<a href="evidenz/%s">Screenshot</a>' % r["shot"] if r["shot"] else "keine (nicht umgesetzt)"
    pat = re.compile(r'(<td>%s</td>(?:<td>[^<]*</td>){3})<td>[^<]*</td><td><span class="badge [a-z]+">[^<]*</span></td><td>(?:[^<]|<a [^>]*>[^<]*</a>)*</td>' % tid)
    t = pat.sub(lambda m: m.group(1) + '<td>%s</td><td><span class="badge %s">%s</span></td><td>%s</td>' % (html.escape(r["note"]), r["status"], LAB[r["status"]], ev), t)
note = '<div class="note">🧪 <strong>Testlauf (statische Version):</strong> automatisiert mit <code>tools/run_tests.py</code> in %s am %s. Screenshots liegen unter <code>evidenz/</code>. Die WordPress-Variante muss separat getestet werden.</div>\n' % (meta["browser"], meta["datum"])
t = re.sub(r'<div class="note">🧪 .*?</div>\n', '', t, flags=re.S)
t = t.replace('<h2 id="matrix">', note + '<h2 id="matrix">', 1)
open(p, "w", encoding="utf-8").write(t)
print("abgabe.html aktualisiert")
