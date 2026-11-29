"use strict";
const f = document.getElementById("ad-form");
const btn = document.getElementById("submit");
const field = (id) => document.getElementById(id);

function setErr(id, msg) {
  field("e-" + id).textContent = msg;
  field(id).setAttribute("aria-invalid", msg ? "true" : "false");
  return !msg;
}

function validate() {
  let ok = true, first = null;
  const check = (id, msg) => {
    const valid = setErr(id, msg);
    if (!valid && !first) first = field(id);
    ok = ok && valid;
  };
  check("title", field("title").value.trim().length < 3 ? "Bitte einen Titel mit mindestens 3 Zeichen eingeben." : "");
  check("category", field("category").value ? "" : "Bitte eine Kategorie wählen.");
  const price = field("price").value;
  check("price", price === "" || Number(price) < 0 || Number(price) > 100000 ? "Bitte einen Preis zwischen 0 und 100000 € eingeben." : "");
  check("desc", field("desc").value.trim().length < 10 ? "Bitte eine Beschreibung mit mindestens 10 Zeichen eingeben." : "");
  const file = field("photo").files[0];
  let photoMsg = "";
  if (!file) photoMsg = "Bitte mindestens ein Foto hochladen.";
  else if (!/^image\/(jpeg|png)$/.test(file.type)) photoMsg = "Nur JPG oder PNG erlaubt.";
  else if (file.size > 5 * 1024 * 1024) photoMsg = "Das Foto ist größer als 5 MB.";
  check("photo", photoMsg);
  if (first) first.focus();
  return ok;
}

f.addEventListener("submit", (e) => {
  e.preventDefault();
  if (btn.disabled) return; // Schutz gegen Doppelklick
  if (!validate()) return;
  btn.disabled = true;
  f.hidden = true;
  document.getElementById("ok").hidden = false;
});
