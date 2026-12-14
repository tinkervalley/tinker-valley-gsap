const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const root = 'plugins/tinker-valley-gsap/';
(async () => {
  const browser = await chromium.launch();
  try {
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    await page.setContent('<style>main{display:grid;width:960px;grid-template-columns:repeat(16,1fr)}article{grid-column:span 4;height:100px}</style><main>' + '<article class="product-type-card"></article>'.repeat(4) + '</main>');
    await page.evaluate(config => {
      config.steps[0].toVars.ease = 'none';
      config.steps[0].toVars.duration = 0.4;
      window.TVGSAP_CONFIG = [{...config,id:1}, {id:2,trigger:{type:'manual',selector:'aside'},
        steps:[{method:'flip',targets:[{scope:'trigger',selector:'&'}],toVars:{width:'var(--expanded)',marginLeft:'40px',duration:1,ease:'none'}}]}];
      document.body.insertAdjacentHTML('beforeend','<aside style="width:100px;height:20px;margin-left:10px;--expanded:300px"></aside>');
    }, require('../examples/product-card-flip.json'));
    for (const path of ['vendor/gsap/gsap.min.js','vendor/gsap/Flip.min.js','assets/runtime.js']) await page.addScriptTag({path:root+path});
    const widths = () => page.locator('article').evaluateAll(items => items.map(item => Math.round(item.getBoundingClientRect().width)));
    const sizes = await page.evaluate(async () => {
      const timeline = TVGSAP.get(2);
      const target = document.querySelector('aside');
      const result = [];
      for (const progress of [0,0.5,1,0]) {
        timeline.progress(progress);
        await new Promise(requestAnimationFrame);
        if (progress === 1 && target.style.width !== 'var(--expanded)') throw Error('Responsive width lost');
        result.push(Math.round(target.getBoundingClientRect().width));
      }
      return result;
    });
    assert.deepEqual(sizes,[100,200,300,100]);
    assert.equal(await page.locator('aside').evaluate(el => el.style.marginLeft),'10px');
    const normal = [240,240,240,240];
    assert.deepEqual(await widths(), normal);
    await page.mouse.move(40,50);
    await page.waitForTimeout(155);
    const middle = await widths();
    assert.ok(middle[0]>240 && middle[0]<420 && middle[1]<240 && middle[1]>180, JSON.stringify({middle,errors}));
    await page.mouse.move(920,50);
    await page.waitForTimeout(550);
    assert.deepEqual(await widths(), [180,180,180,420]);
    await page.mouse.move(920,200);
    await page.waitForTimeout(550);
    assert.deepEqual(await widths(), normal);
    await page.mouse.move(40,50);
    await page.waitForTimeout(550);
    assert.deepEqual(await widths(), [420,180,180,180]);
    await page.evaluate(() => window.TVGSAP.destroy());
    assert.deepEqual(await widths(), normal);
    assert.deepEqual(errors, []);
    console.log('Flip grid checks passed');
  } finally { await browser.close(); }
})();
