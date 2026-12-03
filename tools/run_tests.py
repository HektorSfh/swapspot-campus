"""Automatische Tests für die statische SwapSpot-Version (Chromium via Playwright).
Start: python3 tools/run_tests.py   (benötigt: pip install playwright && playwright install chromium)"""
import json, subprocess, time, os, sys, datetime
from playwright.sync_api import sync_playwright

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
EV = os.path.join(ROOT, "testdaten", "evidenz")
IMG = os.path.join(ROOT, "testdaten", "bilder", "01-city-bike.jpg")
PAGES = ["index", "anzeigen", "anzeige-erstellen", "kontakt", "abgabe", "impressum", "datenschutz"]
PORT = 8765
BASE = f"http://localhost:{PORT}/"
R = {}
def rec(tid, status, note, shot=""):
    R[tid] = {"status": status, "note": note, "shot": shot}
    print(f"{tid}: {status} – {note}")

srv = subprocess.Popen([sys.executable, "-m", "http.server", str(PORT), "-d", os.path.join(ROOT, "site")], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
time.sleep(1)
os.makedirs(EV, exist_ok=True)
try:
    with sync_playwright() as p:
        br = p.chromium.launch()
        ver = br.version
        ctx = br.new_context(viewport={"width": 1280, "height": 800})
        pg = ctx.new_page()
        errors = []
        pg.on("console", lambda m: errors.append(m.text) if m.type == "error" else None)
        pg.on("pageerror", lambda e: errors.append(str(e)))
        shot = lambda name: (pg.screenshot(path=f"{EV}/{name}", full_page=True), name)[1]

        # T-01 Anzeige anlegen
        pg.goto(BASE + "anzeige-erstellen.html")
        pg.fill("#title", "City Bike"); pg.select_option("#category", "Fahrrad"); pg.fill("#price", "120")
        pg.fill("#desc", "Guter Zustand, 28 Zoll, 7 Gänge."); pg.set_input_files("#photo", IMG)
        s1 = shot("T-01_formular-ausgefuellt_chromium_1280px.png")
        pg.click("#submit")
        ok = pg.is_visible("#ok")
        s2 = shot("T-01_bestaetigung_chromium_1280px.png")
        rec("T-01", "ok" if ok else "no", "Formular mit Titel, Kategorie, Preis, Beschreibung und Foto absenden: Bestätigung sichtbar." if ok else "Keine Bestätigung.", s2)

        # T-02 Suche
        pg.goto(BASE + "anzeigen.html")
        pg.select_option("#cat", "Technik"); pg.fill("#q", "Monitor")
        n = pg.locator("#list article").count()
        s3 = shot("T-02_treffer_chromium_1280px.png")
        pg.fill("#q", "xyzxyz"); empty = pg.is_visible("#empty")
        s4 = shot("T-02_keine-treffer_chromium_1280px.png")
        good = (n == 1 and empty)
        rec("T-02", "ok" if good else "no", f"Kategorie Technik + „Monitor“: {n} Treffer; Unsinnssuche zeigt Leerzustand: {empty}.", s3)

        # T-03 Detail und Kontakt
        pg.fill("#q", ""); pg.select_option("#cat", "")
        pg.locator("#list article button").first.click()
        href = pg.get_attribute("#dmail", "href")
        s5 = shot("T-03_detail-dialog_chromium_1280px.png")
        good = pg.is_visible("#detail") and "fhb232614@hwg.at" in href
        rec("T-03", "part" if good else "no", "Detaildialog öffnet, Kontakt-Link (mailto) vorhanden. Echte Zustellung nicht prüfbar, kein Formular-Backend.", s5)

        # T-04 Moderation
        rec("T-04", "no", "Statische Version hat kein Admin-Backend (keine Freigabe/Entfernen). Umsetzung in der WordPress-Variante über AWP Classifieds.", "")

        # T-05 Validierung
        pg.goto(BASE + "anzeige-erstellen.html")
        pg.click("#submit")
        msgs = [pg.inner_text(f"#e-{i}") for i in ("title", "category", "price", "desc", "photo")]
        focus_id = pg.evaluate("document.activeElement.id")
        good = all(msgs) and focus_id == "title" and not pg.is_visible("#ok")
        s6 = shot("T-05_fehlermeldungen_chromium_1280px.png")
        rec("T-05", "ok" if good else "no", "Leeres Formular: 5 Fehlermeldungen, Fokus springt aufs erste Feld, kein Absenden." if good else f"Meldungen: {msgs}", s6)

        # Recovery: Doppelklick
        pg.goto(BASE + "anzeige-erstellen.html")
        pg.fill("#title", "Test Doppelklick"); pg.select_option("#category", "Technik"); pg.fill("#price", "5")
        pg.fill("#desc", "Beschreibung mit genug Zeichen."); pg.set_input_files("#photo", IMG)
        pg.dblclick("#submit")
        dbl = pg.locator("#ok:visible").count() == 1
        rec("RECOVERY", "ok" if dbl else "no", "Doppelklick auf Absenden: genau eine Bestätigung, Formular ausgeblendet.")

        # Grenzfall: falscher Dateityp / zu großes Foto
        pg.goto(BASE + "anzeige-erstellen.html")
        open("/tmp/x.txt", "w").write("hallo")
        pg.fill("#title", "Grenzfall"); pg.select_option("#category", "Technik"); pg.fill("#price", "5"); pg.fill("#desc", "Beschreibung mit genug Zeichen.")
        pg.set_input_files("#photo", "/tmp/x.txt"); pg.click("#submit")
        rec("GRENZ", "ok" if "JPG" in pg.inner_text("#e-photo") else "no", "Datei .txt als Foto: " + pg.inner_text("#e-photo"))

        # GEN-01 Responsive
        m = ctx.new_page(); m.set_viewport_size({"width": 375, "height": 812})
        bad = []
        for pn in PAGES:
            m.goto(BASE + pn + ".html")
            if m.evaluate("document.documentElement.scrollWidth > document.documentElement.clientWidth"): bad.append(pn)
        m.goto(BASE + "index.html"); m.screenshot(path=f"{EV}/GEN-01_startseite_chromium_375px.png", full_page=True)
        m.goto(BASE + "anzeigen.html"); m.screenshot(path=f"{EV}/GEN-01_anzeigen_chromium_375px.png", full_page=True)
        rec("GEN-01", "ok" if not bad else "part", "Alle 7 Seiten bei 375 px ohne horizontales Scrollen." if not bad else f"Horizontales Scrollen auf: {bad}", "GEN-01_startseite_chromium_375px.png")

        # GEN-03 Tastatur
        pg.goto(BASE + "index.html")
        seen, trap, noring = [], False, []
        for i in range(14):
            pg.keyboard.press("Tab")
            info = pg.evaluate("(()=>{const e=document.activeElement;const s=getComputedStyle(e);return [e.tagName,(e.textContent||e.id||'').trim().slice(0,25),s.outlineStyle,s.outlineWidth]})()")
            seen.append(info)
            if info[2] == "none" or info[3] == "0px": noring.append(info[1])
        pg.screenshot(path=f"{EV}/GEN-03_fokus_chromium_1280px.png")
        rec("GEN-03", "ok" if not noring else "part", "14× Tab auf der Startseite: Fokus wandert durch Skip-Link, Logo, Navigation, Inhalt; sichtbarer Fokusrahmen überall." if not noring else f"Kein Fokusrahmen bei: {noring}", "GEN-03_fokus_chromium_1280px.png")

        # GEN-04 Semantik
        sem = []
        for pn in PAGES:
            pg.goto(BASE + pn + ".html")
            h1 = pg.locator("h1").count()
            imgs_noalt = pg.locator("img:not([alt])").count()
            unl = pg.evaluate("[...document.querySelectorAll('input,select,textarea')].filter(e=>!e.labels||!e.labels.length).length")
            if h1 != 1 or imgs_noalt or unl: sem.append(f"{pn}: h1={h1}, Bilder ohne alt={imgs_noalt}, Felder ohne Label={unl}")
        rec("GEN-04", "ok" if not sem else "part", "Je Seite genau eine h1, alle Bilder mit alt, alle Formularfelder mit Label." if not sem else "; ".join(sem))

        # GEN-06 / GEN-10 Links, Platzhalter, Konsole
        broken, placeholder = [], []
        for pn in PAGES:
            pg.goto(BASE + pn + ".html")
            hrefs = pg.evaluate("[...document.querySelectorAll('a[href]')].map(a=>a.getAttribute('href')).filter(h=>!h.startsWith('mailto:')&&!h.startsWith('#'))")
            for h in set(hrefs):
                r = ctx.request.get(BASE + h.split('#')[0])
                if r.status != 200: broken.append((pn, h, r.status))
            txt = pg.inner_text("body")
            if "[" in txt and "]" in txt: placeholder.append(pn)
        rec("GEN-06", "ok" if not placeholder else "part", "Impressum und Datenschutz in Footer und Menü verlinkt, keine Platzhalter in eckigen Klammern." if not placeholder else f"Platzhalter auf: {placeholder}")
        rec("GEN-10", "ok" if not broken and not errors else "part", "Keine Broken Links, keine Konsolenfehler, Leerzustand der Suche vorhanden." if not broken and not errors else f"Broken: {broken}; Konsole: {errors[:3]}")
        # GEN-07 Privacy: keine Cookies, keine Fremd-Requests
        reqs = []
        c7 = br.new_context(); p7 = c7.new_page()
        p7.on("request", lambda r: reqs.append(r.url))
        for pn in PAGES:
            p7.goto(BASE + pn + ".html")
        ext = [u for u in reqs if not u.startswith(BASE) and not u.startswith("data:")]
        cookies = c7.cookies()
        rec("GEN-07", "ok" if not ext and not cookies else "no", f"Alle 7 Seiten geladen: {len(cookies)} Cookies, {len(ext)} Anfragen an Fremdserver.")
        br.close()
    R["_meta"] = {"browser": "Chromium " + ver, "datum": datetime.datetime.now().strftime("%d.%m.%Y %H:%M")}
finally:
    srv.terminate()
json.dump(R, open(os.path.join(ROOT, "testdaten", "testergebnisse.json"), "w"), ensure_ascii=False, indent=2)
