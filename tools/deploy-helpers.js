window.tmZip = async function(sha){
 const tree = await (await fetch('https://api.github.com/repos/vitalirazin/taximarkt/git/trees/'+sha+'?recursive=1')).json();
 const pre='wp-content/themes/'; const items = tree.tree.filter(t=>t.path.startsWith(pre+'taximarkt/'));
 const crcT=new Uint32Array(256);for(let n=0;n<256;n++){let c=n;for(let k=0;k<8;k++)c=c&1?0xEDB88320^(c>>>1):c>>>1;crcT[n]=c>>>0;}
 const crc=b=>{let c=0xFFFFFFFF;for(let i=0;i<b.length;i++)c=crcT[(c^b[i])&255]^(c>>>8);return (c^0xFFFFFFFF)>>>0;};
 const enc=new TextEncoder(); const parts=[]; const cen=[]; let off=0; const entries=[{p:'taximarkt/',d:new Uint8Array(0)}];
 await Promise.all(items.map(async t=>{const rel=t.path.slice(pre.length); if(t.type==='tree'){entries.push({p:rel+'/',d:new Uint8Array(0)});return;}
   const r=await fetch('https://raw.githubusercontent.com/vitalirazin/taximarkt/'+sha+'/'+t.path); if(!r.ok) throw new Error('fetch '+t.path); entries.push({p:rel,d:new Uint8Array(await r.arrayBuffer())});}));
 entries.sort((a,b)=>a.p.localeCompare(b.p));
 for(const e of entries){ const nm=enc.encode(e.p); const c=crc(e.d); const h=new DataView(new ArrayBuffer(30));
  h.setUint32(0,0x04034b50,true);h.setUint16(4,10,true);h.setUint16(6,0x0800,true);h.setUint32(14,c,true);h.setUint32(18,e.d.length,true);h.setUint32(22,e.d.length,true);h.setUint16(26,nm.length,true);
  parts.push(new Uint8Array(h.buffer),nm,e.d);
  const ch=new DataView(new ArrayBuffer(46)); ch.setUint32(0,0x02014b50,true);ch.setUint16(4,20,true);ch.setUint16(6,10,true);ch.setUint16(8,0x0800,true);ch.setUint32(16,c,true);ch.setUint32(20,e.d.length,true);ch.setUint32(24,e.d.length,true);ch.setUint16(28,nm.length,true);ch.setUint32(38,e.p.endsWith('/')?0x10:0,true);ch.setUint32(42,off,true);
  cen.push(new Uint8Array(ch.buffer),nm); off+=30+nm.length+e.d.length; }
 const cs=cen.reduce((a,b)=>a+b.length,0); const end=new DataView(new ArrayBuffer(22)); end.setUint32(0,0x06054b50,true);end.setUint16(8,entries.length,true);end.setUint16(10,entries.length,true);end.setUint32(12,cs,true);end.setUint32(16,off,true);
 return new Blob([...parts,...cen,new Uint8Array(end.buffer)],{type:'application/zip'});
};
window.tmUp = async function(base, zip){
 zip = zip || window.tmZ;
 const adm=base+'/wp-admin/';
 const pg=new DOMParser().parseFromString(await (await fetch(adm+'theme-install.php?browse=popular')).text(),'text/html');
 const f=pg.querySelector('form.wp-upload-form'); if(!f) return 'kein Upload-Formular (angemeldet?)'; const fd=new FormData();
 f.querySelectorAll('input[type=hidden]').forEach(i=>fd.append(i.name,i.value));
 fd.append('themezip', zip, 'taximarkt.zip'); fd.append('install-theme-submit','Jetzt installieren');
 const r1=await (await fetch(new URL(f.getAttribute('action'),adm).href,{method:'POST',body:fd})).text();
 const a=new DOMParser().parseFromString(r1,'text/html').querySelector('a.update-from-upload-overwrite');
 if(!a) return 'kein Ersetzen-Link';
 const r2=await (await fetch(new URL(a.getAttribute('href'),adm).href)).text();
 return /erfolgreich aktualisiert/.test(r2)?'theme ok':'??';
};
window.tmDeploy = async function(base, sha){ const z = await tmZip(sha); return tmUp(base, z); };
/* Gezielt erneuern statt alles löschen: tmRefresh(base, ['/', '/werben/']) oder tmRefresh(base, 'all'|'listings') */
window.tmRefresh = async function(base, what){
 const nonce = await (await fetch(base+'/wp-admin/admin-ajax.php?action=rest-nonce')).text();
 const call = body => fetch(base+'/wp-json/tm/v1/cache',{method:'POST',headers:{'Content-Type':'application/json','X-WP-Nonce':nonce},body:JSON.stringify(body)}).then(r=>r.json());
 if (Array.isArray(what)) return call({paths: what});
 let off = 0, done = [], total = 0;
 while (off !== null) { const r = await call({scope: what, offset: off, size: 15}); if (!r.done) return r; total = r.total; done = done.concat(r.done); off = r.next; }
 const ms = done.map(d=>d.ms).sort((a,b)=>a-b);
 return {total, ok: done.filter(d=>d.code===200).length, fehler: done.filter(d=>d.code!==200), medianMs: ms[Math.floor(ms.length/2)], maxMs: ms[ms.length-1]};
};
/* Fehlende WebP-Bildgrößen nachrechnen (in Stapeln). */
window.tmImages = async function(base){
 const nonce = await (await fetch(base+'/wp-admin/admin-ajax.php?action=rest-nonce')).text();
 let off = 0, made = {}, total = 0;
 while (off !== null) { const r = await (await fetch(base+'/wp-json/tm/v1/images',{method:'POST',headers:{'Content-Type':'application/json','X-WP-Nonce':nonce},body:JSON.stringify({offset:off,size:5})})).json(); if (r.total === undefined) return r; total = r.total; Object.assign(made, Array.isArray(r.made) ? {} : r.made); off = r.next; }
 return {total, made};
};
/* Welche Seiten ein Theme-Deploy ändert (aus den geänderten Dateien zwischen zwei Commits). */
window.tmScope = async function(from, to){
 const c = await (await fetch('https://api.github.com/repos/vitalirazin/taximarkt/compare/'+from+'...'+to)).json();
 const t = c.files.map(f=>f.filename).filter(f=>f.startsWith('wp-content/themes/taximarkt/')).map(f=>f.slice('wp-content/themes/taximarkt/'.length));
 if (!t.length) return [];
 const map = {'front-page.php':['/'], 'single-rtcl_listing.php':'listings', 'archive-rtcl_listing.php':['/alle-anzeigen/'], 'tm-ping.php':[], 'inc/diagnose.php':[], 'inc/cache.php':[], 'inc/top.php':[]};
 let paths = [], scope = null;
 for (const f of t) {
  const m = f.match(/^page-([a-z0-9-]+)\.php$/);
  const v = m ? ['/'+m[1]+'/'] : map[f];
  if (v === undefined) return 'all';
  if (v === 'listings') scope = 'listings'; else paths = paths.concat(v);
 }
 return scope && !paths.length ? scope : (scope ? 'all' : paths);
};
/* WP Fastest Cache Einstellungen setzen: tmWpfc(base, {wpFastestCacheMinifyCss:false, wpFastestCachePreload_number:'8'}, rulesOrNull) */
window.tmWpfc = async function(base, set, rules){
 const adm=base+'/wp-admin/';
 const html=await (await fetch(adm+'admin.php?page=wpfastestcacheoptions')).text();
 const d=new DOMParser().parseFromString(html,'text/html');
 const out={};
 if (set) {
  const f=[...d.querySelectorAll('form')].find(x=>x.querySelector('input[name=wpFastestCachePage][value=options]'));
  if(!f) return 'kein Einstellungsformular';
  const fd=new FormData(f);
  for (const [k,v] of Object.entries(set)) {
   const el=f.querySelector('[name="'+k+'"]');
   if (el && el.type==='checkbox') { fd.delete(k); if (v) fd.append(k, el.value||'on'); }
   else { fd.set(k, v); }
  }
  const r=await fetch(new URL(f.getAttribute('action')||'',adm).href,{method:'POST',body:fd});
  out.options=r.status;
 }
 if (rules) {
  const sec=(html.match(/wpfc_save_exclude_pages", "rules" : rules, security: '([^']+)'/)||[])[1];
  const fd=new URLSearchParams(); fd.append('action','wpfc_save_exclude_pages'); fd.append('security',sec||'');
  rules.forEach((r,i)=>{ for (const k of ['prefix','content','type']) fd.append('rules['+i+']['+k+']', r[k]); });
  out.rules=await (await fetch(adm+'admin-ajax.php',{method:'POST',body:fd})).text();
 }
 return out;
};
/* Deploy in einem Schritt: Theme hochladen, nur betroffene Seiten erneuern (löschen + sofort neu laden).
   tmShip(base, vorherigerCommit, neuerCommit) */
window.tmShip = async function(base, from, to){
 const up = await tmDeploy(base, to);
 if (up !== 'theme ok') return {up};
 const scope = await tmScope(from, to);
 const refresh = Array.isArray(scope) ? (scope.length ? await tmRefresh(base, scope) : 'nichts zu erneuern') : await tmRefresh(base, scope);
 return {up, scope, refresh};
};
/* Nur im Notfall: kompletten Cache leeren. */
window.tmCache = async function(base){
 const adm=base+'/wp-admin/';
 const d=new DOMParser().parseFromString(await (await fetch(adm+'admin.php?page=wpfastestcacheoptions')).text(),'text/html');
 const f=[...d.querySelectorAll('form')].find(x=>x.querySelector('input[name=wpFastestCachePage][value=deleteCache]'));
 if(!f) return 'kein Cache-Formular';
 const t=await (await fetch(new URL(f.getAttribute('action')||'',adm).href,{method:'POST',body:new FormData(f)})).text();
 return /All cache files have been deleted|gelöscht/i.test(t)?'cache cleared':'cache ?';
};
