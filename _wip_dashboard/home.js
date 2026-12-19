/* ---- Übersicht (Anfragen-Center) ---- */
var hPeriod='all', hTab='inbox', hQuery='', hSel={}, hFrom='', hTo='', hMore=50;
function ymdAdd(ymd,n){ var p=ymd.split('-'), d=new Date(Date.UTC(+p[0],p[1]-1,+p[2]+n)); return d.toISOString().slice(0,10); }
function hRange(){
  var t=today(), m=t.slice(0,8);
  switch(hPeriod){
    case 'today': return [t,t];
    case 'yesterday': var y=ymdAdd(t,-1); return [y,y];
    case '7': return [ymdAdd(t,-6),t];
    case '30': return [ymdAdd(t,-29),t];
    case 'month': return [m+'01',t];
    case 'lastmonth': var e0=ymdAdd(m+'01',-1); return [e0.slice(0,8)+'01',e0];
    case 'custom': return [hFrom||'0000-00-00',hTo||t];
  }
  return null;
}
function inRange(ymd,r){ return !r||(ymd>=r[0]&&ymd<=r[1]); }
function folderOf(l){ return l.folder||''; }
function statSum(k,r,dev){ var n=0; Object.keys(ST||{}).forEach(function(day){ if(!inRange(day,r)) return; var x=(ST[day]||{})[k]||{}; n+=dev?(x[dev]||0):(x.m||0)+(x.d||0); }); return n; }
function initials(n){ var p=String(n||'?').trim().split(/\s+/); return ((p[0]||'?')[0]+(p.length>1?p[p.length-1][0]:'')).toUpperCase(); }
function vHome(){
  var r=hRange(), t=today(), inbox=ALL.filter(function(l){ return !folderOf(l); });
  var inP=inbox.filter(function(l){ return inRange(String(l.created).slice(0,10),r); });
  var last7=inbox.filter(function(l){ return String(l.created).slice(0,10)>=ymdAdd(t,-6); }).length;
  var unread=inbox.filter(function(l){ return l.unread; }).length;
  var tel=statSum('tel',r), telM=statSum('tel',r,'m'), mail=statSum('mail',r), mailM=statSum('mail',r,'m'), vis=statSum('visit',r), visM=statSum('visit',r,'m');
  var pct=function(a,b){ return b?Math.round(a*100/b)+' %':'–'; };
  var P=[['all','Gesamt'],['today','Heute'],['yesterday','Gestern'],['7','Letzte 7 Tage'],['30','Letzte 30 Tage'],['month','Dieser Monat'],['lastmonth','Letzter Monat'],['custom','Eigener Zeitraum']];
  var ICON={inbox:'<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',bell:'<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',tel:'<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',mail:'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',eye:'<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>'};
  var ic=function(k){ return '<span class="lc-ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'+ICON[k]+'</svg></span>'; };
  var perLabel=r?(r[0]===r[1]?A.dateDe(r[0]):A.dateDe(r[0])+' – '+A.dateDe(r[1])):'seit Beginn';
  var cards=[
    ['lc-main','Anfragen gesamt',inP.length,last7+' in den letzten 7 Tagen','inbox'],
    ['','Ungelesen',unread,'<button type="button" class="lc-link" id="hUnread">Neue Anfragen ansehen →</button>','bell'],
    ['','Telefon-Klicks',tel,telM+' davon mobil ('+pct(telM,tel)+')','tel'],
    ['','E-Mail-Klicks',mail,mailM+' davon mobil ('+pct(mailM,mail)+')','mail'],
    ['','Besuche',vis,pct(visM,vis)+' mobil','eye']];
  /* Diagramm: Anfragen je Tag */
  var c0=r?r[0]:ymdAdd(t,-29), c1=r?r[1]:t; if(c0<'2000') c0=ymdAdd(c1,-29); var days=[], d=c0; while(d<=c1&&days.length<92){ days.push(d); d=ymdAdd(d,1); } if(days.length&&days[days.length-1]!==c1) c0=days[0];
  var cnt={}; inbox.forEach(function(l){ var k=String(l.created).slice(0,10); cnt[k]=(cnt[k]||0)+1; });
  var max=Math.max(1,Math.max.apply(null,days.map(function(x){ return cnt[x]||0; }))), inChart=days.reduce(function(a,x){ return a+(cnt[x]||0); },0);
  var bw=100/Math.max(1,days.length);
  var bars=days.map(function(x,i){ var v=cnt[x]||0, h=v?Math.max(4,v/max*100):0; return v?'<rect x="'+(i*bw+bw*.18).toFixed(2)+'" y="'+(100-h).toFixed(2)+'" width="'+(bw*.64).toFixed(2)+'" height="'+h.toFixed(2)+'" rx="0.6"><title>'+A.dateDe(x)+': '+v+' Anfrage'+(v===1?'':'n')+'</title></rect>':''; }).join('');
  var byL={}; inP.forEach(function(l){ var k=A.labels(l,S).leistung; byL[k]=(byL[k]||0)+1; });
  var mob=inP.filter(function(l){ return l.device==='mobil'; }).length;
  /* Posteingang */
  var tabs=[['inbox','Posteingang',inbox.length],['unread','Ungelesen',unread],['spam','Spam',ALL.filter(function(l){return folderOf(l)==='spam';}).length],['trash','Papierkorb',ALL.filter(function(l){return folderOf(l)==='trash';}).length]];
  var q=hQuery.trim().toLowerCase();
  var rows=ALL.filter(function(l){ var f=folderOf(l); return (hTab==='inbox'?!f:hTab==='unread'?(!f&&l.unread):f===hTab)&&inRange(String(l.created).slice(0,10),r)&&(!q||[l.name,l.email,l.telefon,l.ort,l.nachricht].join(' ').toLowerCase().indexOf(q)>-1); });
  var sel=Object.keys(hSel).filter(function(id){ return rows.some(function(l){ return l.id===id; }); });
  var B={inbox:[['read','Als gelesen'],['unread','Als ungelesen'],['spam','Spam'],['trash','Papierkorb']],unread:[['read','Als gelesen'],['spam','Spam'],['trash','Papierkorb']],spam:[['restore','Kein Spam'],['trash','Papierkorb']],trash:[['restore','Wiederherstellen'],['delete','Endgültig löschen']]}[hTab];
  app.innerHTML='<div class="lc">'+
   '<section class="lc-hero"><div class="lc-logo"><img src="assets/images/logo-abbruch-boellinger.webp" alt="Abbruch Böllinger"></div><div class="lc-ht"><span>Abbruch Böllinger · Anfragen-Center</span><h1>Anfragen</h1><p>Alle Formular-Anfragen Ihrer Website an einem Ort.</p></div><div class="lc-ha"><button type="button" class="btn lc-gh" id="hNew">+ Anfrage von Hand</button><button type="button" class="btn lc-gh" id="hCsv">CSV exportieren</button></div></section>'+
   '<section class="lc-box lc-per"><b class="lc-pl">Zeitraum</b><div class="lc-chips">'+P.map(function(p){ return '<button type="button" class="lc-chip" data-p="'+p[0]+'" aria-pressed="'+(hPeriod===p[0])+'">'+e(p[1])+'</button>'; }).join('')+'</div>'+(hPeriod==='custom'?'<div class="lc-cust"><label>von <input type="date" id="hFrom" value="'+e(hFrom)+'"></label><label>bis <input type="date" id="hTo" value="'+e(hTo)+'"></label></div>':'')+'</section>'+
   '<section class="lc-cards">'+cards.map(function(c){ return '<div class="lc-card '+c[0]+'">'+ic(c[4])+'<span class="lc-cl">'+e(c[1])+'</span><b class="lc-cv">'+e(c[2])+'</b><small>'+(c[3].indexOf('<button')===0?c[3]:e(c[3]))+'</small></div>'; }).join('')+'</section>'+
   '<section class="lc-box lc-chart"><div class="lc-ch"><div><h2>Anfragen · '+e(perLabel)+'</h2><small>'+inChart+' Anfrage'+(inChart===1?'':'n')+' im Diagramm, '+mob+' davon vom Handy</small></div><div class="lc-tags">'+Object.keys(byL).sort(function(a,b){return byL[b]-byL[a];}).map(function(k){ return '<span class="lc-tag">'+e(k)+' <b>'+byL[k]+'</b></span>'; }).join('')+'</div></div>'+
   '<svg class="lc-svg" viewBox="0 0 100 100" preserveAspectRatio="none" role="img" aria-label="Anfragen pro Tag">'+bars+'</svg><div class="lc-ax"><span>'+e(A.dateDe(days[0]||t))+'</span><span>'+(days[days.length-1]===t?'Heute':e(A.dateDe(days[days.length-1]||t)))+'</span></div></section>'+
   '<section class="lc-box lc-inbox"><div class="lc-ih"><div class="lc-tabs" role="tablist">'+tabs.map(function(x){ return '<button type="button" role="tab" data-t="'+x[0]+'" aria-selected="'+(hTab===x[0])+'">'+e(x[1])+' <b>'+x[2]+'</b></button>'; }).join('')+'</div><input type="search" class="search lc-q" id="hQ" placeholder="Name, E-Mail, Telefon, Nachricht …" aria-label="Anfragen durchsuchen" value="'+e(hQuery)+'"></div>'+
   (sel.length?'<div class="lc-bulk"><b>'+sel.length+' ausgewählt</b>'+B.map(function(x){ return '<button type="button" class="btn'+(x[0]==='delete'?' x':'')+'" data-op="'+x[0]+'">'+e(x[1])+'</button>'; }).join('')+'</div>':'')+
   (rows.length?'<table class="lc-t"><thead><tr><th class="lc-cb"><input type="checkbox" id="hAll" aria-label="Alle auswählen"'+(sel.length&&sel.length===rows.length?' checked':'')+'></th><th>Kontakt</th><th>Leistung</th><th>Nachricht</th><th>Status</th><th class="lc-r">Eingang</th></tr></thead><tbody>'+rows.slice(0,hMore).map(function(l){ var b=A.labels(l,S), msg=String(l.nachricht||'').replace(/\s+/g,' '); return '<tr class="'+(l.unread?'un':'')+'" data-id="'+e(l.id)+'"><td class="lc-cb"><input type="checkbox" data-sel="'+e(l.id)+'" aria-label="'+e(l.name)+' auswählen"'+(hSel[l.id]?' checked':'')+'></td><td><div class="lc-who"><span class="lc-av">'+e(initials(l.name))+'</span><span><b>'+e(l.name)+'</b><small>'+e([l.email,l.telefon].filter(Boolean).join(' · '))+'</small></span></div></td><td><span class="lc-tag">'+e(b.leistung)+'</span>'+(l.device==='mobil'?' <span class="lc-dev" title="Vom Handy gesendet">📱</span>':'')+'</td><td class="lc-msg">'+e(msg.length>110?msg.slice(0,110)+' …':msg||'–')+'</td><td><span class="st '+e(l.status)+'">'+e(stName(l.status))+'</span></td><td class="lc-r">'+e(A.dateDe(l.created).slice(0,10))+'</td></tr>'; }).join('')+'</tbody></table>'+(rows.length>hMore?'<div class="lc-more"><button type="button" class="btn" id="hMore">Weitere '+Math.min(50,rows.length-hMore)+' anzeigen</button></div>':''):'<div class="empty">'+(q?'Keine Treffer.':'Hier ist nichts.')+'</div>')+
   '</section></div>';
  $$('.lc-chip').forEach(function(b){ b.onclick=function(){ hPeriod=b.dataset.p; hMore=50; if(hPeriod==='custom'&&!hFrom){ hFrom=ymdAdd(today(),-29); hTo=today(); } vHome(); }; });
  if($('#hFrom')){ $('#hFrom').onchange=function(){ hFrom=this.value; vHome(); }; $('#hTo').onchange=function(){ hTo=this.value; vHome(); }; }
  $('#hUnread').onclick=function(){ hTab='unread'; hSel={}; vHome(); $('.lc-inbox').scrollIntoView({behavior:'smooth'}); };
  $('#hNew').onclick=newLead; $('#hCsv').onclick=csv;
  $$('.lc-tabs button').forEach(function(b){ b.onclick=function(){ hTab=b.dataset.t; hSel={}; hMore=50; vHome(); }; });
  var hq=$('#hQ'); hq.oninput=function(){ hQuery=hq.value; var p=hq.selectionStart; vHome(); var n=$('#hQ'); n.focus(); n.setSelectionRange(p,p); };
  if($('#hAll')) $('#hAll').onchange=function(){ var on=this.checked; hSel={}; if(on) rows.forEach(function(l){ hSel[l.id]=1; }); vHome(); };
  if($('#hMore')) $('#hMore').onclick=function(){ hMore+=50; vHome(); };
  $$('[data-sel]').forEach(function(c){ c.onclick=function(x){ x.stopPropagation(); }; c.onchange=function(){ if(c.checked) hSel[c.dataset.sel]=1; else delete hSel[c.dataset.sel]; vHome(); }; });
  $$('.lc-t tbody tr').forEach(function(tr){ tr.onclick=function(x){ if(x.target.closest('input,a,button')) return; openLead(tr.dataset.id); }; });
  $$('.lc-bulk [data-op]').forEach(function(b){ b.onclick=function(){ var op=b.dataset.op;
    if(op==='delete'&&!b.dataset.ok){ b.dataset.ok=1; b.textContent='Wirklich endgültig löschen?'; return; }
    call('bulk',{op:op,ids:sel},b).then(function(res){ setLeads(res.leads); hSel={}; vHome(); toast(res.count+' Anfrage'+(res.count===1?'':'n')+' geändert'); },quiet); }; });
}
function openLead(id){ var l=lead(id)||ALL.filter(function(x){ return x.id===id; })[0]; if(!l) return;
  if(l.unread){ call('updateLead',{id:id,patch:{read:true}}).then(function(r){ setLeads(ALL.map(function(x){ return x.id===id?r.lead:x; })); },quiet); l.unread=false; }
  if(folderOf(l)){ toast('Diese Anfrage liegt im '+(folderOf(l)==='spam'?'Spam':'Papierkorb')+'. Bitte zuerst wiederherstellen.',true); return; }
  view='leads'; cur=id; render(); scrollTo(0,0); }
