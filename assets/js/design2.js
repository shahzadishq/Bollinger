/* Abbruch Böllinger – Design 2 – gemeinsames Script für die Unterseiten */
(function(){
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function(s,c){return (c||document).querySelector(s)}, $$ = function(s,c){return Array.prototype.slice.call((c||document).querySelectorAll(s))};

  /* Header, Scroll-Fortschritt, Zeitleiste */
  var nav=$('#nav'), prog=$('#prog'), ticking=false;
  var tl=$('#tl'), tlFill=$('#tlFill'), steps=$$('.tl-step');
  function tlUpdate(){ if(!tl||!tlFill) return; var r=tl.getBoundingClientRect(), mid=innerHeight*.6, p=Math.max(0,Math.min(1,(mid-r.top)/r.height));
    tlFill.style.transform='scaleY('+(reduce?1:p)+')';
    steps.forEach(function(s){ var sr=s.getBoundingClientRect(); s.classList.toggle('is-on', reduce || sr.top+sr.height/2<mid); }); }
  function onScroll(){
    var y=window.scrollY||0, h=document.documentElement.scrollHeight-innerHeight;
    if(prog) prog.style.transform='scaleX('+(h>0?y/h:0)+')';
    if(nav) nav.classList.toggle('is-stuck', y>40);
    tlUpdate(); ticking=false;
  }
  addEventListener('scroll',function(){ if(!ticking){ticking=true;requestAnimationFrame(onScroll);} },{passive:true});

  /* Mobiles Menü */
  var burger=$('#burger'), mn=$('#mainnav');
  if(burger&&mn){
    burger.addEventListener('click',function(){ var o=mn.classList.toggle('open'); burger.setAttribute('aria-expanded',o); burger.setAttribute('aria-label',o?'Menü schließen':'Menü öffnen'); });
    $$('a',mn).forEach(function(a){a.addEventListener('click',function(){mn.classList.remove('open');burger.setAttribute('aria-expanded','false');});});
  }

  function addRvEarly(sel,cls){ Array.prototype.forEach.call(document.querySelectorAll(sel),function(e){ e.classList.add('rv',cls); e.setAttribute('data-keep','1'); }); }
  /* Einblenden: nur Texte, Buttons und Karten – keine Bilder, keine ganzen Abschnitte */
  $$('.area .radar, .sign-pic').forEach(function(e){ e.classList.remove('rv','rv-l','rv-r'); });
  addRvEarly('.split .duo, .about-media','rv-l'); addRvEarly('.split .wrap > div.rv:not(.duo), .about .wrap > div:not(.about-media)','rv-r');
  function addRv(sel,cls){ $$(sel).forEach(function(e){ e.classList.add('rv'); if(cls) e.classList.add(cls); }); }
  function explode(sel,cls,step){ $$(sel).forEach(function(box){ box.classList.remove('rv','rv-l','rv-r','rv-z'); var i=0;
    Array.prototype.forEach.call(box.children,function(c){ if(c.matches('canvas,.bgfx,.stripe,.hp,noscript,form')) return; c.classList.add('rv'); if(cls) c.classList.add(cls); c.style.setProperty('--d',(i*(step||0.1)).toFixed(2)+'s'); i++; }); }); }
  explode('.sec-head');
  explode('.area .wrap > div:not(.radar):not(.area-bg)','rv-r');
  explode('.faq-aside','rv-l'); explode('.contact .fcard','rv-r');
  $$('.contact .sign, .faq-aside .sign').forEach(function(s){ s.classList.remove('rv','rv-l'); });
  explode('.sign .cl','rv-l',0.08); explode('.sign .in > h3','');
  addRv('.band h2','rv-l'); addRv('.band .cta','rv-r');
  addRv('.stat','rv-z'); addRv('.cards > .card, .why > div, .jobs > .job','rv-u');
  addRv('.tl-step','rv-r');
  addRv('footer .wrap > div, footer .legal, details.qa, .svc-nav a, .filters button, .mgrid > button, .qcards > *');
  [['.cards',3],['.why',4],['.jobs',3],['.mgrid',3],['.qgroup',12],['.svc-nav',12],['footer .wrap',4],['.filters',12],['.stats .wrap',3]].forEach(function(g){
    $$(g[0]).forEach(function(par){ var i=0; Array.prototype.forEach.call(par.children,function(c){ if(!c.classList.contains('rv')) return; c.style.setProperty('--d',((i%g[1])*0.12).toFixed(2)+'s'); i++; }); });
  });
  $$('.tl-step').forEach(function(s,i){ s.style.setProperty('--d',(i*0.12).toFixed(2)+'s'); });
  function count(el){ var to=+el.getAttribute('data-count'); if(reduce){el.textContent=to;return;} var t0=null;
    (function step(t){ if(!t0)t0=t; var p=Math.min((t-t0)/1400,1), e=1-Math.pow(1-p,3); el.textContent=Math.round(to*e); if(p<1)requestAnimationFrame(step); })(performance.now()); }
  function settle(el){ var d=parseFloat(el.style.getPropertyValue('--d'))||0; setTimeout(function(){ el.classList.remove('rv','rv-l','rv-r','rv-z','rv-u'); }, (d+1.1)*1000); }
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function(es){
    es.forEach(function(e){ if(e.isIntersecting){ e.target.classList.add('shown'); $$('[data-count]',e.target).forEach(count); io.unobserve(e.target); settle(e.target); } });
  },{threshold:.08}) : null;
  $$('.rv').forEach(function(el){ io?io.observe(el):el.classList.add('shown'); });
  if(!io) $$('[data-count]').forEach(function(el){el.textContent=el.getAttribute('data-count');});

  /* Lightbox für alle Bild-Buttons mit data-src */
  var lb=$('#lb'), lbImg=$('#lbImg'), items=[], cur=0;
  function visible(){ return $$('button[data-src]').filter(function(b){ return !b.hidden; }); }
  function show(i){ cur=(i+items.length)%items.length; var im=$('img',items[cur]); lbImg.src=items[cur].getAttribute('data-src'); lbImg.alt=im?im.alt:''; }
  function close(){ lb.classList.remove('on'); if(items[cur]) items[cur].focus(); }
  if(lb){
    $$('button[data-src]').forEach(function(b){ b.addEventListener('click',function(){ items=visible(); show(items.indexOf(b)); lb.classList.add('on'); $('#lbX').focus(); }); });
    $('#lbX').addEventListener('click',close); $('#lbP').addEventListener('click',function(){show(cur-1)}); $('#lbN').addEventListener('click',function(){show(cur+1)});
    lb.addEventListener('click',function(e){ if(e.target===lb) close(); });
    addEventListener('keydown',function(e){ if(!lb.classList.contains('on'))return; if(e.key==='Escape')close(); if(e.key==='ArrowLeft')show(cur-1); if(e.key==='ArrowRight')show(cur+1); });
  }

  /* Projekt-Filter */
  $$('.filters button').forEach(function(f,_,all){ f.addEventListener('click',function(){
    var k=f.getAttribute('data-f'); all.forEach(function(x){ x.setAttribute('aria-pressed', x===f ? 'true':'false'); });
    $$('.mgrid button').forEach(function(b){ b.hidden = k!=='alle' && (' '+b.getAttribute('data-cat')+' ').indexOf(' '+k+' ')<0; });
  }); });

  /* FAQ: immer nur eine Antwort offen */
  $$('details.qa').forEach(function(d,_,all){ d.addEventListener('toggle',function(){ if(d.open) all.forEach(function(o){ if(o!==d) o.open=false; }); }); });

  /* ===== Anfrage-Funnel (nur Kontaktseite) ===== */
  if($('#funnel')){
  var IC={
    demontage:'<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18v3h3l6.3-6.3a4 4 0 0 0 5.4-5.4l-2.3 2.3-2-2 2.3-2.3Z"/>',
    abbruch:'<path d="M3 21h18"/><path d="M5 21V8l5-3v16"/><path d="M14 21v-7l5-2v9"/>',
    entruempelung:'<path d="M3 7h18l-2 13H5z"/><path d="M8 7V4h8v3"/><path d="M10 11v5M14 11v5"/>',
    entkernung:'<path d="M3 10 12 3l9 7v11H3z"/><path d="M9 21v-6h6v6"/>',
    industriedemontage:'<path d="M2 20h20"/><path d="M4 20V9l4 3V9l4 3V9l4 3V4h4v16"/>',
    schadstoffdemontage:'<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
    haus:'<path d="M3 10 12 3l9 7v11H3z"/><path d="M9 21v-6h6v6"/>',
    wohnung:'<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M8 15h2M14 15h2"/>',
    gewerbe:'<path d="M3 9l1.5-5h15L21 9"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/>',
    nebengebaeude:'<path d="M3 9 12 4l9 5v11H3Z"/><path d="M7 20v-7h10v7"/>',
    sonstiges:'<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .8-1 1.5"/><path d="M12 17v.01"/>',
    asap:'<path d="M13 2 4 14h7l-1 8 9-12h-7Z"/>',
    monate:'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    spaeter:'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    info:'<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/>'
  };
  var DATA={
    leistung:[['demontage','Demontage','Individuell abgestimmt'],['abbruch','Abbruch','Nach den Gegebenheiten geplant'],['entruempelung','Entrümpelung','Besenrein, Container bis 40 m³'],['entkernung','Entkernung & Entsorgung','Rückbau im Gebäudeinneren'],['industriedemontage','Industriedemontage','Stahl, Anlagen, Einbauten'],['schadstoffdemontage','Schadstoffdemontage','KMF, Glaswolle, Asbest']],
    objekt:[['haus','Haus / Einfamilienhaus'],['wohnung','Wohnung'],['gewerbe','Gewerbe- oder Industriefläche'],['nebengebaeude','Garage oder Nebengebäude'],['sonstiges','Sonstiges / weiß ich nicht']],
    zeitraum:[['asap','So schnell wie möglich'],['monate','In den nächsten 1–3 Monaten'],['spaeter','Später'],['info','Ich möchte mich erst informieren']]
  };
  var CHECK='<svg viewBox="0 0 24 24" fill="none" stroke="#16181a" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4.5 4.5L19 7"/></svg>';
  Object.keys(DATA).forEach(function(k){ var box=$('#o-'+k); DATA[k].forEach(function(o,i){
    var d=document.createElement('div'); d.className='opt'; var id='f-'+k+'-'+i;
    d.innerHTML='<input type="radio" name="'+k+'" id="'+id+'" value="'+o[0]+'" data-text="'+o[1].replace(/&/g,'&amp;')+'"><label for="'+id+'"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+IC[o[0]]+'</svg></span><span class="t">'+o[1].replace(/&/g,'&amp;')+'</span><span class="ck">'+CHECK+'</span></label>';
    box.appendChild(d); }); });

  var f=$('#funnel'), fs=$$('.fs',f), cur2=0, N=fs.length, err=$('#ferr'), back=$('#back'), next=$('#next');
  var sign={leistung:$('#s-leistung'),objekt:$('#s-objekt'),zeitraum:$('#s-zeitraum'),ort:$('#s-ort')};
  function setSign(k,v){ var el=sign[k]; if(!el)return; el.textContent=v||'—'; el.classList.remove('set'); if(v){ void el.offsetWidth; el.classList.add('set'); } }
  function checked(st){ return st.querySelector('input[type=radio]:checked'); }
  function showStep(focus){
    fs.forEach(function(s,i){ s.hidden = i!==cur2; });
    var p=cur2/N; $('#rail').style.width=(p*100)+'%'; $('#spct').innerHTML=Math.round(p*100)+'&nbsp;%';
    var trackW=$('.track').clientWidth-58; $('#dig').style.left=Math.max(0,p*trackW)+'px';
    $('#slabel').textContent='Schritt '+(cur2+1)+' von '+N; back.hidden=cur2===0;
    $('span',next).textContent = cur2===N-1 ? 'Anfrage senden' : 'Weiter';
    err.hidden=true;
    if(focus){ var q=$('.fq',fs[cur2]); if(q) q.focus({preventScroll:true}); var c=$('#fcard'); var top=c.getBoundingClientRect().top; if(top<0||top>innerHeight*.5) c.scrollIntoView({behavior:reduce?'auto':'smooth',block:'start'}); }
  }
  function fail(msg,el){ err.textContent=msg; err.hidden=false; if(el){ el.setAttribute('aria-invalid','true'); el.focus(); } }
  function valid(){
    var st=fs[cur2], key=st.getAttribute('data-key');
    if(['leistung','objekt','zeitraum'].indexOf(key)>-1){ if(!checked(st)){ fail('Bitte wählen Sie eine Antwort aus.'); return false; } }
    if(key==='flaeche'){ var fl=$('#f-flaeche'), fv=parseFloat(String(fl.value).replace(',','.')); if(!(fv>0)){ fail('Bitte geben Sie die ungefähre Größe in m² an.',fl); return false; } }
    if(key==='ort'){ var o=$('#f-ort'); if(o.value.trim().length<3){ fail('Bitte geben Sie PLZ und Ort an.',o); return false; } }
    if(key==='kontakt'){
      var n=$('#f-name'), m=$('#f-mail'), t=$('#f-msg'), ok=$('#f-ok');
      if(n.value.trim().length<2){ fail('Bitte geben Sie Ihren Namen an.',n); return false; }
      if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(m.value.trim())){ fail('Bitte geben Sie eine gültige E-Mail-Adresse an.',m); return false; }
      if(t.value.trim().length<5){ fail('Bitte beschreiben Sie kurz Ihr Vorhaben.',t); return false; }
      if(!ok.checked){ fail('Bitte stimmen Sie der Verarbeitung Ihrer Angaben zu.',ok); return false; }
    }
    return true;
  }
  f.addEventListener('change',function(e){ var t=e.target; if(t.type==='radio'){ setSign(t.name,t.getAttribute('data-text')); err.hidden=true; var st=fs[cur2]; if(st.contains(t) && cur2<N-1){ setTimeout(function(){ if(fs[cur2]===st && checked(st)){ cur2++; showStep(true); } },350); } } });
  f.addEventListener('input',function(e){ var t=e.target; t.removeAttribute('aria-invalid'); if(t.id==='f-flaeche') err.hidden=true; if(t.id==='f-ort') setSign('ort',t.value.trim()); });
  back.addEventListener('click',function(){ if(cur2>0){ cur2--; showStep(true); } });
  f.addEventListener('submit',function(e){ e.preventDefault(); if(!valid()) return; if(cur2<N-1){ cur2++; showStep(true); } else send(); });

  /* Vorauswahl aus Leistungs-Karten */
  $$('[data-pick]').forEach(function(a){ a.addEventListener('click',function(){ var r=$('input[name=leistung][value="'+a.getAttribute('data-pick')+'"]'); if(r){ r.checked=true; setSign('leistung',r.getAttribute('data-text')); cur2=1; showStep(false); } }); });
  $$('[data-note]').forEach(function(a){ a.addEventListener('click',function(){ cur2=cur2; }); });

  function send(){
    var v=f.elements; if(v.website.value.trim()) return;
    function val(k){ var r=f.querySelector('input[name='+k+']:checked'); return r?r.value:''; }
    var label=$('span',next), old=label.textContent; next.disabled=true; label.textContent='Wird gesendet …'; err.hidden=true;
    BoeClient.call('submit',{name:v.name.value,email:v.email.value,telefon:v.telefon.value,leistung:val('leistung'),objekt:val('objekt'),flaeche:v.flaeche.value,zeitraum:val('zeitraum'),ort:v.ort.value,nachricht:v.nachricht.value,einwilligung:v.einwilligung.checked,website:v.website.value})
      .then(function(r){
        $('#done-t').textContent='Vielen Dank, '+v.name.value.trim()+'!';
        if(r.termin) $('#done-termin').href=r.termin;
        $('#fcard').classList.add('is-done'); $('#rail').style.width='100%'; var dn=$('#done'); dn.hidden=false; dn.focus({preventScroll:true}); $('#fcard').scrollIntoView({behavior:reduce?'auto':'smooth',block:'start'});
      },function(x){ fail(x.message+' Telefonisch erreichen Sie uns unter 06348 9848744.'); })
      .then(function(){ next.disabled=false; label.textContent=old; });
  }
  var pre=(location.search.match(/[?&]leistung=([a-z]+)/)||[])[1];
  if(pre){ var pr=$('input[name=leistung][value="'+pre+'"]'); if(pr){ pr.checked=true; cur2=1; } }
  showStep(false);
  addEventListener('resize',function(){ showStep(false); });

  }

  /* Staub-Partikel */
  $$('canvas.dust').forEach(function(cv){
    if(reduce) return; var ctx=cv.getContext('2d'), W,H,P=[],vis=true,raf;
    function size(){ var r=cv.parentNode.getBoundingClientRect(); W=cv.width=r.width; H=cv.height=r.height; var n=Math.round(Math.min(60,W/22)); P=[]; for(var i=0;i<n;i++) P.push(mk(true)); }
    function mk(init){ return {x:Math.random()*W,y:init?Math.random()*H:H+10,r:Math.random()*2.6+1,vy:Math.random()*.35+.12,vx:(Math.random()-.5)*.25,a:Math.random()*.4+.25,g:Math.random()<.55,ph:Math.random()*6.28}; }
    function tick(t){ if(!vis){raf=0;return;} ctx.clearRect(0,0,W,H);
      P.forEach(function(p){ p.y-=p.vy; p.x+=p.vx+Math.sin(t/1800+p.ph)*.15; if(p.y<-10) Object.assign(p,mk(false),{x:Math.random()*W});
        ctx.beginPath(); ctx.arc(p.x,p.y,p.r,0,6.283); ctx.fillStyle=p.g?'rgba(253,179,1,'+p.a+')':'rgba(90,95,100,'+(p.a*.7)+')'; ctx.fill(); });
      raf=requestAnimationFrame(tick); }
    size(); addEventListener('resize',size);
    if('IntersectionObserver' in window) new IntersectionObserver(function(e){ vis=e[0].isIntersecting; if(vis&&!raf) raf=requestAnimationFrame(tick); }).observe(cv.parentNode);
    raf=requestAnimationFrame(tick);
  });

  addEventListener('resize',onScroll);
  onScroll();
})();

/* 19.12.2026: Mobil-Menü – Leistungen auf-/zuklappen */
(function(){
  var dd=document.querySelector('#mainnav .dd'); if(!dd||dd.querySelector('.dd-tog')) return;
  var b=document.createElement('button'); b.type='button'; b.className='dd-tog';
  b.setAttribute('aria-expanded','false'); b.setAttribute('aria-label','Leistungen aufklappen');
  b.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
  var a=dd.querySelector(':scope>a'); a.insertAdjacentElement('afterend',b);
  b.addEventListener('click',function(e){ e.preventDefault(); e.stopPropagation(); var o=dd.classList.toggle('is-open'); b.setAttribute('aria-expanded',o); b.setAttribute('aria-label',o?'Leistungen zuklappen':'Leistungen aufklappen'); });
})();
