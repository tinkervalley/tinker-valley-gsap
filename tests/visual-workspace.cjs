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
    await page.evaluate(()=>document.body.insertAdjacentHTML('afterbegin',`
      <div class="bricks-toolbar toolbar-left"></div>
      <div class="bricks-toolbar toolbar-top" style="position:fixed;inset:0 0 auto;height:46px;display:flex"><ul class="group-wrapper start"></ul></div>
      <div id="bricks-panel" style="position:fixed;left:0;top:46px;bottom:0;width:285px"></div>`));
    const launcher=page.locator('.bricks-toolbar.toolbar-top .group-wrapper.start > li > button.toolbar-control[data-act=open]');
    await launcher.click();
    const sidebar=page.locator('tv-gsap-visual aside');
    assert.deepEqual(await sidebar.boundingBox(),await page.locator('#bricks-panel').boundingBox());
    await page.evaluate(()=>{
      document.querySelector('#bricks-panel').style.width='315px';
      document.querySelector('.toolbar-top').innerHTML='<ul class="group-wrapper start"></ul>';
    });
    await page.waitForFunction(()=>document.querySelector('tv-gsap-visual').shadowRoot.querySelector('aside').offsetWidth===315);
    assert.equal(await page.locator('.tv-gsap-launcher').count(),1);
    assert.equal(await launcher.getAttribute('aria-pressed'),'true');
    await launcher.click();
    assert.equal(await sidebar.count(),0);
    await act('open');await act('new');await input('item.title','Hero reveal');
    await input('t.selector','.hero');await act('add');
    await input('s.name','Fade');
    await page.locator('[data-vars=toVars]').fill('opacity: 0');
    const select=(path,value)=>page.locator('select[data-path="'+path+'"]').selectOption(value);
    const choice=(key,value)=>page.locator('select[data-choice="'+key+'"]').selectOption(value);
    assert.equal(await page.locator('datalist').count(),0);
    await choice('ease','none');
    const live=page.getByRole('switch',{name:'Live animations in editor'});
    assert.equal(await live.isChecked(),false);
    await act('back');
    await select('t.type','hover');
    await live.check();
    await frame.dispatchEvent('.hero','mouseenter');
    await frame.waitForFunction(()=>Number(getComputedStyle(document.querySelector('.hero')).opacity)<0.5);
    await live.uncheck();
    const restored=()=>frame.locator('.hero').evaluate(el=>getComputedStyle(el).opacity);
    assert.equal(await restored(),'1');
    await frame.dispatchEvent('.hero','mouseenter');
    await page.waitForTimeout(100);
    assert.equal(await restored(),'1');
    await live.check();
    await page.locator('.lane button').click();
    assert.equal(await live.isChecked(),true);
    await page.locator('.ruler').click({position:{x:60,y:10}});
    assert.equal(await live.isChecked(),false);
    const opacity=()=>frame.locator('.hero').evaluate(el=>getComputedStyle(el).opacity);
    assert.ok(Math.abs(Number(await opacity())-0.5)<0.01);
    await act('reset');assert.equal(await opacity(),'1');
    await act('back');
    await select('t.type','click');
    await live.check();
    await frame.dispatchEvent('.hero','click');
    await frame.waitForFunction(()=>Number(getComputedStyle(document.querySelector('.hero')).opacity)<0.8);
    await select('t.type','load');
    assert.equal(await opacity(),'1');
    await frame.waitForFunction(()=>Number(getComputedStyle(document.querySelector('.hero')).opacity)<0.8);
    await live.uncheck();
    assert.equal(await opacity(),'1');
    await page.locator('.lane button').click();
    const bar=await page.locator('.bar').boundingBox();
    await page.mouse.move(bar.x+20,bar.y+10);await page.mouse.down();
    await page.mouse.move(bar.x+95,bar.y+10);await page.mouse.up();
    assert.equal(await page.locator('[data-path="s.position"]').inputValue(),'0.5');
    const split=page.locator('[data-path="s.splitText.enabled"]');
    const animate=page.locator('[data-path="s.splitText.target"]');
    assert.equal(await animate.count(),0);
    await split.check();
    await select('s.splitText.target','words');
    await select('s.splitText.mask','lines');
    assert.equal(await page.locator('[data-path="s.splitText.type"]').count(),0);
    await split.uncheck();
    assert.equal(await animate.count(),0);
    await act('target');
    await select('s.targets.1.scope','siblings');
    await input('s.targets.1.selector','.product-type-card >> span, h3');
    await page.locator('.guide summary').click();
    assert.match(await page.locator('.guide').innerText(),/data-menu-back/);
    await choice('property','__custom');
    await page.locator('#key').fill('--brand');
    await page.locator('#val').fill('var(--hover-bg)');
    await act('prop');
    await choice('ease','__custom');
    await input('s.toVars.ease','back.out(1.2)');
    await act('save');
    await live.check();
    await frame.waitForFunction(()=>Number(getComputedStyle(document.querySelector('.hero')).opacity)<0.8);
    await act('close');
    assert.equal(await opacity(),'1');
    await act('open');
    assert.equal(await live.isChecked(),false);
    assert.match(await page.locator('.row').textContent(),/Hero reveal/);
    await page.locator('.row').click();
    await page.locator('.lane button').click();
    assert.equal(await page.locator('.target').count(),2);
    assert.equal(await page.locator('[data-path="s.targets.1.scope"]').inputValue(),'siblings');
    assert.equal(await page.locator('#key').isVisible(),false);
    assert.equal(await page.locator('[data-path="s.toVars.ease"]').inputValue(),'back.out(1.2)');
    assert.match(await page.locator('[data-vars=toVars]').inputValue(),/var\(--hover-bg\)/);
    await split.check();
    assert.equal(await animate.inputValue(),'words');
    assert.equal(await page.locator('[data-path="s.splitText.mask"]').inputValue(),'lines');
    await act('back');await act('back');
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
    const nav=await browser.newPage();
    nav.on('pageerror',e=>errors.push(e.message));
    await nav.setContent(`<button data-target-menu="products">Products</button>
      <section data-menu="products"><button data-menu-back="products">Back</button>
      <button data-target-menu="windows">Windows</button>
      <section data-menu="windows"><button data-menu-back="windows">Back</button></section></section>`);
    await nav.evaluate(()=>{
      window.TVGSAP_CONFIG=[{id:1,trigger:{type:'click',selector:'[data-target-menu]',separate:true,
        reverseSelector:'[data-menu-back="{trigger.targetMenu}"]'},steps:[{method:'to',
        targets:[{scope:'document',selector:'[data-menu="{trigger.targetMenu}"]'}],
        toVars:{duration:0.05,opacity:0.5}}]}];
    });
    for(const file of ['vendor/gsap/gsap.min.js','assets/runtime.js'])await nav.addScriptTag({path:base+file});
    const states=()=>nav.locator('section').evaluateAll(nodes=>nodes.map(node=>getComputedStyle(node).opacity));
    for(const [selector,expected] of [
      ['[data-target-menu=products]',['0.5','1']],
      ['[data-target-menu=windows]',['0.5','0.5']],
      ['[data-menu-back=windows]',['0.5','1']],
      ['[data-menu-back=products]',['1','1']]
    ]) {
      await nav.click(selector);
      await nav.waitForTimeout(150);
      assert.deepEqual(await states(),expected);
    }
    assert.deepEqual(errors,[]);
    console.log('Workspace checks passed');
  }finally{await browser.close();}
})();
