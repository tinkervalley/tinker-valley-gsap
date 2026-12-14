const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const root = 'plugins/tinker-valley-gsap/';
(async () => {
  const browser = await chromium.launch();
  try {
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    await page.setContent('<style>main{display:grid;width:960px;grid-template-columns:repeat(16,1fr)}article{grid-column:span 4;height:100px}</style><main>' + '<article></article>'.repeat(4) + '</main>');
    await page.evaluate(() => {
      window.TVGSAP_CONFIG = [{id:1, trigger:{type:'hover',selector:'article',separate:true,reverseOnLeave:true},
        steps:[{method:'flipGrid',targets:[{scope:'trigger',selector:'&'}],flipSpan:7,flipSiblings:'article',flipSiblingSpan:3,toVars:{duration:0.4,ease:'none'}}]}];
    });
    for (const path of ['vendor/gsap/gsap.min.js','vendor/gsap/Flip.min.js','assets/runtime.js']) await page.addScriptTag({path:root+path});
    const widths = () => page.locator('article').evaluateAll(items => items.map(item => Math.round(item.getBoundingClientRect().width)));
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
