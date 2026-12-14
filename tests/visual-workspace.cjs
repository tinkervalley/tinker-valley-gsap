const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const base='plugins/gsap-visual/';
(async()=>{
  const browser=await chromium.launch();
  try{
    const page=await browser.newPage({viewport:{width:1440,height:850}});
    page.setDefaultTimeout(2500);
    const errors=[];
    page.on('pageerror',e=>errors.push(e.message));
    await page.setContent('<iframe style="margin-left:400px;width:700px;height:520px"></iframe>');
    const frame=page.frames()[1];
    await frame.setContent('<div class="hero" style="width:200px;height:100px;background:red">Title</div>');
    await frame.evaluate(()=>window.TVGSAP_VISUAL_PREVIEW=true);
    await page.evaluate(css=>{
      window.TVGV={css:'data:text/css,'+encodeURIComponent(css),ajax:'/ajax',nonce:'test'};
      let library={revision:0,items:[]};
      window.fetch=async (url,{body})=>{
        if(body.has('payload')) {library=JSON.parse(body.get('payload'));library.revision++;}
        return {json:async()=>({success:true,data:structuredClone(library)})};
      };
    },fs.readFileSync(base+'assets/editor.css','utf8'));
    for(const target of [frame,page]) await target.addScriptTag({path:base+'vendor/gsap/gsap.min.js'});
    await frame.addScriptTag({path:base+'assets/runtime.js'});
    await page.addScriptTag({path:base+'assets/editor.js'});
    const act=k=>page.locator('[data-act='+k+']').click();
    const input=(k,v)=>page.locator('[data-path="'+k+'"]').fill(v);
    await act('open');await act('new');await input('item.title','Hero reveal');
    await input('t.selector','.hero');await act('add');
    await input('s.name','Fade');
    await page.locator('[data-vars=toVars]').fill('opacity: 0');
    await input('s.toVars.ease','none');
    await page.locator('.ruler').click({position:{x:60,y:10}});
    const opacity=()=>frame.locator('.hero').evaluate(el=>getComputedStyle(el).opacity);
    assert.ok(Math.abs(Number(await opacity())-0.5)<0.01);
    await act('reset');assert.equal(await opacity(),'1');
    const bar=await page.locator('.bar').boundingBox();
    await page.mouse.move(bar.x+20,bar.y+10);await page.mouse.down();
    await page.mouse.move(bar.x+95,bar.y+10);await page.mouse.up();
    assert.equal(await page.locator('[data-path="s.position"]').inputValue(),'0.5');
    await act('save');await act('close');await act('open');
    assert.match(await page.locator('.row').textContent(),/Hero reveal/);
    await page.locator('input[type=file]').setInputFiles('examples/product-card-flip.json');
    await page.waitForFunction(()=>document.querySelector('tv-gsap-visual').shadowRoot.querySelectorAll('.row').length===2);
    await page.locator('.row').first().click();
    assert.equal(await page.locator('.bar').count(),2);
    await page.locator('[data-path="item.status"]').selectOption('publish');
    await act('back');
    const bundle={timelines:[{title:'Bulk example',config:require('../examples/product-card-flip.json')}]};
    await page.locator('input[type=file]').setInputFiles({name:'bundle.json',mimeType:'application/json',buffer:Buffer.from(JSON.stringify(bundle))});
    await page.waitForFunction(()=>document.querySelector('tv-gsap-visual').shadowRoot.querySelectorAll('.row').length===3);
    await act('save');await act('close');await act('open');
    assert.equal(await page.locator('.row .live').count(),1);
    assert.match(await page.locator('.row').first().textContent(),/Bulk example/);
    assert.deepEqual(errors,[]);
    console.log('Workspace checks passed');
  }finally{await browser.close();}
})();
