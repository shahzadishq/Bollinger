/* Abbruch Böllinger – Datenschutz-Einstellungen (Cookie-Banner)
   - Vor der Einwilligung wird nichts von Drittanbietern geladen.
   - Einziger optionaler Dienst: Google Maps (externe Medien, Kontaktseite).
   - Die Auswahl wird 12 Monate im Local Storage ("boe-consent") gespeichert
     (technisch notwendig, § 25 Abs. 2 Nr. 2 TDDDG).
   - Jederzeit wieder aufrufbar über [data-consent-open] (Fußzeile) oder den
     runden Cookie-Button unten links, der nach einer Auswahl erscheint. */
(function () {
  "use strict";
  var KEY = "boe-consent", VERSION = 1, MAX_AGE = 365 * 24 * 60 * 60 * 1000;

  function read() {
    try {
      var c = JSON.parse(localStorage.getItem(KEY) || "null");
      if (!c || c.v !== VERSION || (Date.now() - c.ts) > MAX_AGE) return null;
      return c;
    } catch (e) { return null; }
  }
  function save(maps) {
    var c = { v: VERSION, ts: Date.now(), necessary: true, maps: !!maps };
    try { localStorage.setItem(KEY, JSON.stringify(c)); } catch (e) {}
    apply(c);
    document.dispatchEvent(new CustomEvent("boe:consent", { detail: c }));
    return c;
  }

  /* Google Maps: Platzhalter erst nach Einwilligung durch die Karte ersetzen */
  function loadMap(box) {
    if (!box || box.classList.contains("is-live")) return;
    var f = document.createElement("iframe");
    f.src = box.getAttribute("data-map-src");
    f.title = box.getAttribute("data-map-title") || "Karte";
    f.loading = "lazy";
    f.referrerPolicy = "no-referrer-when-downgrade";
    f.setAttribute("allowfullscreen", "");
    box.innerHTML = "";
    box.appendChild(f);
    box.classList.add("is-live");
  }
  function apply(c) {
    if (!c || !c.maps) return;
    document.querySelectorAll(".boe-map:not(.is-live)").forEach(loadMap);
  }
  window.boeConsent = { get: read, set: save, open: function () { open(true); } };

  var el, panel, chk, lastFocus, rv;
  function revisit() {
    if (rv) return rv;
    rv = document.createElement("button");
    rv.type = "button";
    rv.className = "cc-revisit";
    rv.setAttribute("data-consent-open", "");
    rv.setAttribute("aria-label", "Cookie-Einstellungen öffnen");
    rv.innerHTML =
      '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21.6 12.3a9.6 9.6 0 1 1-9.9-9.9 3.4 3.4 0 0 0 4.2 4.2 3.4 3.4 0 0 0 5.7 5.7Z"/>' +
      '<circle cx="8.6" cy="9.4" r="1.2"/><circle cx="7.9" cy="14.6" r="1.2"/><circle cx="12.6" cy="12.6" r="1"/><circle cx="15.6" cy="16.4" r="1.2"/><circle cx="11.4" cy="17.6" r=".8"/></svg>' +
      '<span class="cc-revisit-label">Cookie-Einstellungen</span>';
    document.body.appendChild(rv);
    return rv;
  }
  function showRevisit(on) {
    var b = revisit();
    b.classList.toggle("is-visible", !!on);
    b.tabIndex = on ? 0 : -1;
    b.setAttribute("aria-hidden", on ? "false" : "true");
  }
  function build() {
    el = document.createElement("div");
    el.className = "cc";
    el.setAttribute("role", "dialog");
    el.setAttribute("aria-modal", "false");
    el.setAttribute("aria-labelledby", "ccTitle");
    el.setAttribute("aria-describedby", "ccText");
    el.innerHTML =
      '<div class="cc-box" data-lenis-prevent>' +
        '<p class="cc-kicker">Datenschutz</p>' +
        '<h2 class="cc-title" id="ccTitle">Ihre Privatsphäre ist uns wichtig.</h2>' +
        '<p class="cc-text" id="ccText">Wir verwenden keine Tracking- oder Werbe-Cookies. Technisch notwendig ist nur das Speichern Ihrer Auswahl. ' +
        'Optional können Sie externe Medien (Google Maps) zulassen. Dabei werden Daten, z.&nbsp;B. Ihre IP-Adresse, an Google übertragen, ggf. auch in die USA. ' +
        'Ihre Auswahl können Sie jederzeit über „Cookie-Einstellungen“ ändern. ' +
        '<a href="datenschutz.html">Datenschutzerklärung</a> · <a href="impressum.html">Impressum</a></p>' +
        '<div class="cc-panel" hidden>' +
          '<label class="cc-opt is-locked"><input type="checkbox" checked disabled /><span><b>Notwendig</b>Speichert Ihre Datenschutz-Auswahl (Local Storage, 12 Monate). Immer aktiv.</span></label>' +
          '<label class="cc-opt"><input type="checkbox" id="ccMaps" /><span><b>Externe Medien: Google Maps</b>Interaktive Karte auf der Kontaktseite. Anbieter: Google Ireland Limited. Datenübertragung an Google, ggf. in die USA.</span></label>' +
        '</div>' +
        '<div class="cc-actions">' +
          '<button type="button" class="cc-btn" data-cc="necessary">Nur notwendige</button>' +
          '<button type="button" class="cc-btn" data-cc="settings">Einstellungen</button>' +
          '<button type="button" class="cc-btn cc-primary" data-cc="all">Alle akzeptieren</button>' +
        '</div>' +
      '</div>';
    document.body.appendChild(el);
    panel = el.querySelector(".cc-panel");
    chk = el.querySelector("#ccMaps");
    el.addEventListener("click", function (e) {
      var b = e.target.closest("[data-cc]");
      if (!b) return;
      var a = b.getAttribute("data-cc");
      if (a === "all") { save(true); close(); }
      else if (a === "necessary") { save(false); close(); }
      else if (a === "settings") {
        panel.hidden = false; b.textContent = "Auswahl speichern"; b.setAttribute("data-cc", "save"); chk.focus();
      } else if (a === "save") { save(chk.checked); close(); }
    });
    el.addEventListener("keydown", function (e) { if (e.key === "Escape" && read()) close(); });
  }
  function open(withSettings) {
    if (!el) build();
    var c = read();
    chk.checked = !!(c && c.maps);
    var sb = el.querySelector('[data-cc="settings"],[data-cc="save"]');
    if (withSettings) { panel.hidden = false; sb.textContent = "Auswahl speichern"; sb.setAttribute("data-cc", "save"); }
    else { panel.hidden = true; sb.textContent = "Einstellungen"; sb.setAttribute("data-cc", "settings"); }
    lastFocus = document.activeElement;
    showRevisit(false);
    el.classList.add("is-open");
    setTimeout(function () { (el.querySelector(".cc-primary") || el).focus({ preventScroll: true }); }, 50);
  }
  function close() {
    if (!el) return;
    el.classList.remove("is-open");
    showRevisit(!!read());
    if (lastFocus && lastFocus.focus) lastFocus.focus({ preventScroll: true });
  }

  function init() {
    document.addEventListener("click", function (e) {
      var t = e.target.closest("[data-consent-open]");
      if (t) { e.preventDefault(); open(true); return; }
      var m = e.target.closest(".boe-map-btn");
      if (m) {
        e.preventDefault();
        save(true);
        if (el) close(); else showRevisit(true);
      }
    });
    var c = read();
    if (c) { apply(c); showRevisit(true); } else open(false);
    /* runden Button ausblenden, solange die Fußzeile (mit eigenem Link) sichtbar ist */
    var fb = document.querySelector("footer .legal");
    if (fb && "IntersectionObserver" in window) {
      new IntersectionObserver(function (en) { revisit().classList.toggle("is-at-footer", en[0].isIntersecting); }).observe(fb);
    }
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init); else init();
})();
