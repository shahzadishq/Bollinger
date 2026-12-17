/* Verbindet die Website mit dem Backend oder, ohne Adresse, mit der Demo im Browser */
var BoeClient = (function () {
  'use strict';
  var url = String(window.BOELLINGER_BACKEND || '').trim(), demo = !url, KEY = 'boellinger-demo', mem = null;
  var base = location.href.replace(/[?#].*$/, '').replace(/[^/]*$/, '');
  function read() { try { var v = localStorage.getItem(KEY); if (v) return JSON.parse(v); } catch (e) {} return mem || {settings:null,leads:[]}; }
  function write(d) { mem = d; try { localStorage.setItem(KEY, JSON.stringify(d)); } catch (e) {} }
  function stamp() {
    var p = {}; new Intl.DateTimeFormat('en-GB', {timeZone:'Europe/Berlin',year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',hourCycle:'h23'}).formatToParts(new Date()).forEach(function (x) { p[x.type] = x.value; });
    return p.year + '-' + p.month + '-' + p.day + ' ' + p.hour + ':' + p.minute;
  }
  var eng = demo ? BoeAuto.engine({
    baseUrl: base, delayMs: 10000,
    loadSettings: function () { return read().settings; },
    saveSettings: function (s) { var d = read(); d.settings = s; write(d); },
    leads: function () { return read().leads; },
    saveLead: function (l) { var d = read(), i = d.leads.findIndex(function (x) { return x.id === l.id; }); if (i < 0) d.leads.push(l); else d.leads[i] = l; write(d); },
    deleteLead: function (id) { var d = read(); d.leads = d.leads.filter(function (x) { return x.id !== id; }); write(d); },
    sendMail: function () {}, now: function () { return Date.now(); }, stamp: stamp, schedule: function () {},
    token: function () { var b = crypto.getRandomValues(new Uint8Array(16)); return Array.prototype.map.call(b, function (x) { return ('0' + x.toString(16)).slice(-2); }).join(''); }
  }) : null;
  if (demo) setInterval(function () { eng.tick(); }, 1000);
  function call(action, data, password) {
    if (demo) return new Promise(function (ok) { ok(JSON.parse(JSON.stringify(eng.run(action, data, true)))); });
    /* text/plain: vermeidet die CORS-Vorabfrage, die Apps Script nicht beantwortet */
    return fetch(url, {method:'POST',headers:{'Content-Type':'text/plain;charset=utf-8'},body:JSON.stringify({action:action,data:data || {},password:password || ''})})
      .then(function (r) { return r.json(); }, function () { throw new Error('Keine Verbindung zum Server. Bitte versuchen Sie es erneut.'); })
      .then(function (r) { if (!r.ok) throw new Error(r.error); return r.data; });
  }
  return {demo:demo,base:base,call:call,reset:function () { write({settings:null,leads:[]}); }};
})();
