
/* Seitenaufrufe und Klicks auf Telefon, E-Mail und WhatsApp zählen (ohne Cookies, ohne IP-Speicherung) */
(function () {
  if (!navigator.sendBeacon || /dashboard\.html/.test(location.pathname)) return;
  function send(k) { try { navigator.sendBeacon('/api.php', JSON.stringify({action: 'track', data: {k: k}})); } catch (e) {} }
  send('visit');
  document.addEventListener('click', function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a[href]') : null; if (!a) return;
    var h = a.getAttribute('href') || '';
    if (/^tel:/i.test(h)) send('tel'); else if (/^mailto:/i.test(h)) send('mail'); else if (/wa\.me|whatsapp/i.test(h)) send('wa');
  }, true);
})();
