const {chromium}=require('playwright');
const fs=require('fs');
const path=require('path');
const assert=require('assert');
const root=path.resolve(__dirname,'..');
const report={layouts:[],checks:[],errors:[],texts:{}};
const sample={email:'alex@example.com',first:'Sophie',last:'Beispiel',street:'Gartenweg 8',zip:'8010',city:'Graz',billfirst:'Alex',billlast:'Beispiel',billstreet:'Hauptstraße 12',billzip:'8054',billcity:'Graz',country:'Österreich',billcountry:'Österreich',payment:'card',sameBilling:false};
(async()=>{
 const browser=await chromium.launch({headless:true,executablePath:process.env.KG_CHROMIUM,args:['--no-sandbox','--disable-dev-shm-usage','--disable-gpu','--no-zygote']});
 const p=await browser.newPage({viewport:{width:1440,height:1000}});
 p.on('pageerror',e=>report.errors.push(e.message));
 await p.goto('file://'+root+'/Kastaniengold-Vorschau.html');
 for(const width of [320,390,768,1440]){
  await p.setViewportSize({width,height:1000});
  for(const route of ['home','about','product','gift','cart','checkout','review','success','empty','kastanien','system','flow']){
   await p.evaluate(({route,sample})=>{Object.assign(KG.state,{cart:['cart','checkout','review'].includes(route)?[{id:'geschenk',qty:2},{id:'kastanie',qty:1}]:[],friend:true,card:true,message:'Danke für deine Hilfe beim Umzug! Lass dir den Honig schmecken.',sender:'Alex',form:{...sample},product:'kastanie',qty:1});KG.go(route)}, {route,sample});
   await p.evaluate(async()=>{await document.fonts.ready;await Promise.all([...document.images].map(i=>i.decode().catch(()=>{})))});
   const result=await p.evaluate(()=>({w:innerWidth,sw:document.documentElement.scrollWidth,bad:[...document.querySelectorAll('#site *')].filter(e=>{const r=e.getBoundingClientRect(),s=getComputedStyle(e);return r.width&&r.height&&s.display!=='none'&&(r.right>innerWidth+1||r.left< -1)}).map(e=>({tag:e.tagName,cls:e.className,text:e.innerText?.slice(0,80)})).slice(0,12),broken:[...document.images].filter(i=>!i.complete||i.naturalWidth===0).length}));
   report.layouts.push({width,route,...result});
   if(width===1440){report.texts[route]=await p.locator('main').innerText();await p.locator('details').evaluateAll(es=>es.forEach(e=>e.open=true));report.texts[route+'-expanded']=await p.locator('main').innerText();}
  }
 }
 await p.setViewportSize({width:390,height:900});
 await p.reload();
 await p.locator('[data-action="product:kastanie"]').first().click();
 await p.locator('.buy-row [data-action="add:kastanie"]').click();
 assert.equal(await p.evaluate(()=>KG.totals().total),17.8);report.checks.push('Einzelglas: Preis und Versand 17,80 EUR');
 await p.locator('[data-action="checkout"]').click();
 await p.locator('[data-action="review"]').click();
 assert.equal(await p.evaluate(()=>KG.state.page),'checkout');
 assert(await p.locator('[aria-invalid="true"]').count()>=6);report.checks.push('Leere Pflichtfelder verhindern Weitergehen; Fehlermeldungen zugeordnet');
 for(const k of ['email','first','last','street','zip','city'])await p.locator('[data-form="'+k+'"]').fill(sample[k]);
 await p.locator('[data-form="zip"]').fill('801');await p.locator('[data-action="review"]').click();assert(await p.locator('[data-error="zip"]').isVisible());
 await p.locator('[data-form="zip"]').fill('8010');await p.locator('[data-form="email"]').fill('keinemail');await p.locator('[data-action="review"]').click();assert(await p.locator('[data-error="email"]').isVisible());
 await p.locator('[data-form="email"]').fill(sample.email);await p.locator('[data-form="payment"][value="card"]').check();await p.locator('[data-action="review"]').click();assert.equal(await p.evaluate(()=>KG.state.page),'review');
 report.checks.push('Gastbestellung für sich selbst, E-Mail- und PLZ-Fehler, Zahlungsauswahl');
 assert(await p.locator('[data-action="cart"]').count()>0);assert(await p.locator('[data-action="checkout"]').count()>=3);
 await p.locator('[data-action="finish"]').click();assert((await p.locator('main').innerText()).includes('nichts bestellt'));report.checks.push('Prüfansicht: Änderungen erreichbar; Abschluss bleibt eindeutig eine Demo');
 await p.locator('main [data-action="home"]').click();assert.equal(await p.evaluate(()=>KG.state.form.email),undefined);
 await p.locator('main [data-action="gift"]').first().click();assert.equal(await p.evaluate(()=>KG.state.friend),false);assert.equal(await p.evaluate(()=>KG.state.card),false);
 await p.locator('[data-action="recipient:friend"]').click();await p.locator('[data-state="card"]').check();
 const message='Danke, Nina! <script>alert("test")</script>';
 await p.locator('[data-state="message"]').fill(message);await p.locator('[data-state="sender"]').fill('Alois');
 await p.locator('[data-action="qty:geschenk:1"]').click();await p.locator('[data-action="add:geschenk"]').click();
 assert.equal(await p.evaluate(()=>KG.totals().total),58.5);assert.equal(await p.locator('[data-state="message"]').inputValue(),message);
 await p.locator('[data-action="checkout"]').click();for(const k of ['email','first','last','street','zip','city','billfirst','billlast','billstreet','billzip','billcity','billcountry'])await p.locator('[data-form="'+k+'"]').fill(sample[k]);
 await p.locator('[data-form="billcountry"]').fill('Deutschland');await p.locator('[data-form="billzip"]').fill('10115');await p.locator('[data-form="billcity"]').fill('Berlin');
 await p.locator('[data-form="payment"][value="bank"]').check();await p.locator('[data-action="review"]').click();assert.equal(await p.evaluate(()=>KG.state.page),'review');assert((await p.locator('main').innerText()).includes('Deutschland'));assert((await p.locator('main').innerText()).includes(message));assert.equal(await p.locator('#main script').count(),0);
 report.checks.push('Geschenk: zwei Boxen, 58,50 EUR, Karte, Absender, Empfänger und ausländische Rechnungsadresse bleiben erhalten');
 report.checks.push('HTML in der Grußkarte erscheint als Text; keine Ausführung');
 await p.locator('main [data-action="cart"]').first().click();await p.locator('[data-state="card"]').uncheck();await p.locator('[data-action="recipient:self"]').click();await p.locator('[data-action="checkout"]').click();await p.locator('[data-action="review"]').click();assert.equal(await p.locator('.quote-card').count(),0);report.checks.push('Karte abwählen entfernt sie aus der Prüfansicht');
 await p.evaluate(()=>{KG.state.qty=24;KG.act('add:kastanie');KG.state.qty=24;KG.act('add:kastanie')});assert.equal(await p.evaluate(()=>KG.state.cart.find(i=>i.id==='kastanie').qty),24);report.checks.push('Mengenlimit gilt auch beim wiederholten Hinzufügen');
 await p.evaluate(()=>{KG.state.cart=[];KG.go('cart')});assert((await p.locator('main').innerText()).includes('noch leer'));assert.equal(await p.evaluate(()=>KG.totals().total),0);
 await p.locator('.nav-menu').click();await p.locator('.menu-panel [data-action="shop"]').click();assert.equal(await p.locator('.menu-panel').count(),0);report.checks.push('Leerer Warenkorb ohne Versandkosten; Mobilmenü schließt bei Navigation');
 await p.locator('[data-action="filter:single"]').click();assert.equal(await p.locator('.product-grid .card').count(),2);assert.equal(await p.evaluate(()=>document.activeElement.dataset.action),'filter:single');report.checks.push('Produktfilter mit erhaltenem Tastaturfokus');
 await p.locator('[data-action="kastanien"]').first().click();assert(await p.locator('body').evaluate(e=>e.classList.contains('brown')));assert.equal(await p.locator('.nav-cart').count(),0);assert(!(await p.locator('main').innerText()).includes('Alois'));
 report.checks.push('Kastanien: braunes Thema, keine Verkaufsfunktion und keine Gründungsgeschichte');
 await p.locator('[data-action="harvest-notify"]').click();await p.locator('#harvest-form input').fill('test@example.com');await p.locator('#harvest-form button').click();assert(!(await p.locator('dialog').isVisible()));report.checks.push('Erntetermin-Vormerkung bleibt lokale Demo');
 await browser.close();
 fs.writeFileSync(path.join(root,'ux/Pruefprotokoll-V5-komplett.json'),JSON.stringify(report,null,2));
 console.log(JSON.stringify({checks:report.checks,errors:report.errors,layoutIssues:report.layouts.filter(x=>x.sw>x.w+1||x.bad.length||x.broken)},null,2));
})().catch(e=>{console.error(e);fs.writeFileSync(path.join(root,'ux/Pruefprotokoll-V5-unvollstaendig.json'),JSON.stringify(report,null,2));process.exit(1)});
