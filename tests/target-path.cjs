const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const root = 'plugins/tinker-valley-gsap/';

(async () => {
  const browser = await chromium.launch();
  try {
    const page = await browser.newPage();
    const markup = '<section><main>' + ['a','b','c','d'].map(id =>
      `<article class="product-type-card" id="${id}" data-row="${id < 'c' ? 'top' : 'bottom'}"><div><span id="${id}1"></span><h3 id="${id}2" class="muted"></h3></div></article>`
    ).join('') + '<aside data-text="a>>b"><span id="extra"></span></aside></main></section>';
    const config = {id:1, trigger:{type:'hover',selector:'.product-type-card',separate:true,reverseOnLeave:true},
      steps:[{method:'to',targets:[{scope:'siblings',selector:'.product-type-card >> span, h3'}],toVars:{duration:0.1,opacity:0.25}}]};
    const load = async frame => {
      await frame.setContent(markup);
      await frame.evaluate(c => { window.TVGSAP_CONFIG = [c]; window.TVGSAP_VISUAL_PREVIEW = window.parent !== window; }, config);
      for (const path of ['vendor/gsap/gsap.min.js','assets/runtime.js']) await frame.addScriptTag({path:root+path});
    };
    await load(page);
    const opacity = () => page.locator('span,h3').evaluateAll(items => items.map(el => getComputedStyle(el).opacity));
    await page.dispatchEvent('#a','mouseenter');
    await page.waitForTimeout(250);
    assert.deepEqual(await opacity(), ['1','1',...Array(6).fill('0.25'),'1']);
    await page.dispatchEvent('#a','mouseleave');
    await page.waitForTimeout(250);
    assert.deepEqual(await opacity(),Array(9).fill('1'));
    await page.evaluate(() => document.body.append(document.createElement('iframe')));
    const frame = page.frames()[1];
    await load(frame);
    const inspect = (scope,selector,exclude='') => frame.evaluate(({scope,selector,exclude}) =>
      TVGSAPPreview.inspect({trigger:{selector:'#a'},steps:[{targets:[{scope,selector,exclude}]}]},0).map(el=>el.id),
      {scope,selector,exclude});
    assert.deepEqual(await inspect('siblings','.product-type-card >> span, h3'),['b1','b2','c1','c2','d1','d2']);
    assert.deepEqual(await inspect('siblings','[data-row="{trigger.row}"] >> span, h3','.muted'),['b1']);
    assert.deepEqual(await inspect('parent','main >> :scope > #b'),['b']);
    assert.deepEqual(await inspect('closest','section >> #d >> span'),['d1']);
    assert.deepEqual(await inspect('siblings','[data-text="a>>b"] >> span'),['extra']);
    assert.deepEqual(await inspect('siblings','.product-type-card >>'),[]);
    assert.deepEqual(await inspect('siblings','.product-type-card'),['b','c','d']);
    console.log('Scoped descendant targets passed');
  } finally { await browser.close(); }
})();
