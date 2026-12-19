# Stand 19.12.2026 – Dashboard pausiert

## Live auf STRATO (/home/www/public)
- api.php = api3 mit Live-Schaltern (Kopie im Repo: /api.php):
  - `MAIL_LOCK = 'info@xn--abbruch-bllinger-uwb.de'` → alle Anfrage-Benachrichtigungen gehen an info@
  - `MAIL_FROM = 'info@xn--abbruch-bllinger-uwb.de'` (Postfach info@ bei STRATO angelegt)
  - `KUNDEN_EMAILS = false` → Kunden bekommen keine E-Mail
  - `DASHBOARD_AN = false` → Dashboard-Login gesperrt, kein Dashboard-Link in Mails
- assets/js/automation-client.js = matze client + client-snippet.js (Hash 585461baaf68)
  → Danke-Text ohne PDF-/Bestätigungs-Versprechen
- dashboard.html = alte matze-Version (Login wird vom Backend abgelehnt)
- consent.js: Tracker (track.js) NICHT eingebaut

## Dashboard später wieder einschalten (ca. 1 Minute)
1. api.php: `const DASHBOARD_AN = true;`
2. dashboard.html durch dash3.html ersetzen (oder dpatch.b64 anwenden, Paare [i1,i2,neu] rückwärts)
3. Optional Klick-Tracking: track.js an assets/js/consent.js anhängen (Ziel-Hash 902619db3c3c)
4. Kunden-Mails: `KUNDEN_EMAILS = true` – nur nach schriftlicher Freigabe

## Dateien hier
- dash3.html: neues Dashboard mit "Übersicht"-Lead-Center (home.js/home.css eingebaut)
- apatch.b64: gzip+base64 JSON, 17 [alt,neu]-Paare: altes api.php → api3
- dpatch.b64: Offset-Patch dashboard.html → dash3.html
- api.php im Repo-Root = genau der Live-Stand (Testadressen entfernt)

## Weitere Änderungen 19.12.2026 (live)
- Danke-Text ohne PDF/Bestätigung, Termin-Button ausgeblendet (index.html, kontakt.html)
- Header-Button "Angebot anfragen": kein Unterstrich beim Hover
- Zahlen-Leiste mobil: 2 Spalten, dritte Zahl zentriert darunter
- Mobil-Menü: "Leistungen" als Akkordeon (standardmäßig zu)
- Neues Hero-Bild: assets/images/abbruch-boellinger-bagger-baustelle.webp
