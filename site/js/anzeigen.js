"use strict";
const ADS = [
  { id: 1, title: "City Bike", price: 120, cat: "Fahrrad", icon: "🚲", desc: "Guter Zustand, 28 Zoll, 7 Gänge. Abholung Campus." },
  { id: 2, title: "Analysis 1 (Forster), 10. Auflage", price: 15, cat: "Bücher", icon: "📚", desc: "Wenige Anmerkungen mit Bleistift." },
  { id: 3, title: "Monitor 24 Zoll Full-HD", price: 60, cat: "Technik", icon: "💻", desc: "Inklusive HDMI-Kabel, keine Pixelfehler." },
  { id: 4, title: "Schreibtischlampe LED", price: 8, cat: "Möbel", icon: "💡", desc: "Dimmbar, kalt- und warmweiß." },
  { id: 5, title: "Mikrowelle 800 W", price: 25, cat: "Sonstiges", icon: "📦", desc: "Funktioniert einwandfrei, Abholung Mensa." },
  { id: 6, title: "USB-C Dockingstation", price: 35, cat: "Technik", icon: "🔌", desc: "4 Ports mit HDMI, kaum benutzt." },
];

const $ = (id) => document.getElementById(id);
const list = $("list"), empty = $("empty"), count = $("count"), dlg = $("detail");

function render() {
  const q = $("q").value.trim().toLowerCase();
  const cat = $("cat").value;
  const hits = ADS.filter((a) => (!cat || a.cat === cat) && (!q || (a.title + " " + a.desc).toLowerCase().includes(q)));
  list.replaceChildren();
  hits.forEach((a) => {
    const card = document.createElement("article");
    card.className = "card";
    const h = document.createElement("strong");
    h.textContent = a.icon + " " + a.title;
    const p = document.createElement("span");
    p.textContent = a.cat + " · " + a.desc;
    const price = document.createElement("p");
    const badge = document.createElement("span");
    badge.className = "price";
    badge.textContent = "€ " + a.price;
    price.append(badge);
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "btn dark";
    btn.textContent = "Anzeige ansehen";
    btn.addEventListener("click", () => openDetail(a));
    card.append(h, p, price, btn);
    list.append(card);
  });
  empty.hidden = hits.length > 0;
  count.textContent = hits.length + (hits.length === 1 ? " Anzeige gefunden" : " Anzeigen gefunden");
}

function openDetail(a) {
  $("dt").textContent = a.icon + " " + a.title;
  $("dp").textContent = "€ " + a.price;
  $("dc").textContent = a.cat;
  $("dd").textContent = a.desc;
  $("dmail").href = "mailto:kontakt@example.at?subject=" + encodeURIComponent("Anfrage: " + a.title);
  dlg.showModal();
}

$("q").addEventListener("input", render);
$("cat").addEventListener("change", render);
$("dclose").addEventListener("click", () => dlg.close());
render();
