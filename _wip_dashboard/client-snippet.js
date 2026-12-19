
/* STRATO (api.php): fällige Kostenschätzungen anstoßen; ohne Kunden-E-Mails den Danke-Text anpassen */
(function () {
  if (BoeClient.demo) return;
  function tick() { try { fetch('/api.php?tick=1', {cache:'no-store', keepalive:true}); } catch (e) {} }
  tick();
  var call = BoeClient.call;
  BoeClient.call = function (a, d, p) {
    if (a === 'submit' && d && typeof d === 'object') { try { d.page = location.pathname; } catch (e) {} }
    var r = call(a, d, p);
    if (a === 'submit') r.then(function (res) {
      if (res && res.kunde === false) {
        var t = document.getElementById('done-termin'); if (t) t.style.display = 'none';
        var dn = document.getElementById('done'), p0 = dn && dn.querySelector('p');
        if (p0) p0.textContent = 'Wir haben Ihre Anfrage erhalten und melden uns so schnell wie möglich bei Ihnen.';
      } else { setTimeout(tick, 130000); setTimeout(tick, 360000); }
    }, function () {});
    return r;
  };
})();
