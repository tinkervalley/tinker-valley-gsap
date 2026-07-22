(function () {
  'use strict';

  const app = document.querySelector('#tvpt-app');
  if (!app) return;
  let config = JSON.parse(app.dataset.config || '{}');
  const get = (path) => path.split('.').reduce((value, key) => value?.[key], config);
  const set = (path, value) => {
    const keys = path.split('.');
    let cursor = config;
    keys.slice(0, -1).forEach((key) => cursor = cursor[key] || (cursor[key] = {}));
    cursor[keys.at(-1)] = value;
    sync();
  };
  const escapeHtml = (value) => String(value ?? '').replace(/[&<>'"]/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[char]));
  const scalar = (raw) => {
    const value = raw.trim();
    if (value === 'true' || value === 'false') return value === 'true';
    if (value !== '' && !Number.isNaN(Number(value))) return Number(value);
    if ((value[0] === '{' && value.at(-1) === '}') || (value[0] === '[' && value.at(-1) === ']') || (value[0] === '"' && value.at(-1) === '"')) {
      try { return JSON.parse(value); } catch (_) {}
    }
    return value;
  };
  const parseVars = (text) => String(text).split('\n').reduce((result, line) => {
    const divider = line.indexOf(':');
    if (divider > 0) result[line.slice(0, divider).trim()] = scalar(line.slice(divider + 1));
    return result;
  }, {});
  const varsText = (vars) => Object.entries(vars || {}).map(([key, value]) => `${key}: ${typeof value === 'object' ? JSON.stringify(value) : value}`).join('\n');
  const sync = () => { app.querySelector('[data-output]').value = JSON.stringify(config); };
  const pageTarget = () => String(config.pageTarget || 'document | body > *').trim() || 'document | body > *';

  function updateOverlayControls() {
    const enabled = Boolean(get('overlay.enabled'));
    app.querySelectorAll('[data-overlay-only], [data-overlay-animation]').forEach((element) => { element.hidden = !enabled; });
  }

  app.querySelectorAll('[data-path]').forEach((input) => {
    const value = get(input.dataset.path);
    if (input.type === 'checkbox') input.checked = Boolean(value);
    else input.value = value ?? '';
    input.addEventListener(input.type === 'checkbox' ? 'change' : 'input', () => {
      set(input.dataset.path, input.type === 'checkbox' ? input.checked : input.type === 'number' ? Number(input.value) : input.value);
      if (input.dataset.path === 'overlay.enabled') updateOverlayControls();
    });
  });

  const fresh = () => ({
    name: '', method: 'to', target: pageTarget(), excludeOverlay: true, position: '>',
    fromVars: {}, vars: {opacity: 0, duration: 0.5, ease: 'power2.inOut'}, collapsed: false
  });

  function render(type) {
    const list = app.querySelector(`[data-list="${type}"]`);
    const items = config[type] || (config[type] = []);
    list.innerHTML = items.length ? items.map((animation, index) => `
      <article class="animation ${animation.collapsed ? 'collapsed' : ''}" data-i="${index}">
        <header><strong>${escapeHtml(animation.name || `Animation ${index + 1}`)}</strong><button type="button" class="button button-small" data-collapse>${animation.collapsed ? 'Expand' : 'Collapse'}</button><button type="button" class="button-link-delete" data-remove>Remove</button></header>
        <div class="body">
          <label><span>Name</span><input data-field="name" value="${escapeHtml(animation.name)}"></label>
          <div class="row"><label><span>Method</span><select data-field="method"><option ${animation.method === 'to' ? 'selected' : ''}>to</option><option ${animation.method === 'from' ? 'selected' : ''}>from</option><option value="fromTo" ${animation.method === 'fromTo' ? 'selected' : ''}>fromTo</option><option ${animation.method === 'set' ? 'selected' : ''}>set</option></select></label><label><span>Position</span><input data-field="position" value="${escapeHtml(animation.position ?? '>')}"></label></div>
          <label><span>Target</span><input data-field="target" value="${escapeHtml(animation.target)}"></label>
          <label class="check" data-overlay-animation><input type="checkbox" data-field="excludeOverlay" ${animation.excludeOverlay !== false ? 'checked' : ''}> Keep transition overlay out of this animation</label>
          <label class="from"><span>From properties</span><textarea data-field="fromVars" rows="5">${escapeHtml(varsText(animation.fromVars))}</textarea></label>
          <label><span>${animation.method === 'fromTo' ? 'To properties' : 'Properties'}</span><textarea data-field="vars" rows="8">${escapeHtml(varsText(animation.vars))}</textarea></label>
        </div>
      </article>`).join('') : '<p class="empty">No animations yet.</p>';

    list.querySelectorAll('.animation').forEach((element) => {
      const index = Number(element.dataset.i);
      const animation = items[index];
      element.querySelector('[data-remove]').onclick = () => { items.splice(index, 1); render(type); sync(); };
      element.querySelector('[data-collapse]').onclick = () => { animation.collapsed = !animation.collapsed; render(type); sync(); };
      element.querySelectorAll('[data-field]').forEach((input) => input.addEventListener(input.type === 'checkbox' ? 'change' : 'input', () => {
        const field = input.dataset.field;
        animation[field] = field === 'vars' || field === 'fromVars' ? parseVars(input.value) : input.type === 'checkbox' ? input.checked : input.value;
        if (field === 'name') element.querySelector('header strong').textContent = input.value || `Animation ${index + 1}`;
        sync();
      }));
    });
    updateOverlayControls();
    sync();
  }

  const presets = {
    blur(target) {
      return {
        overlay: false,
        waitForLoad: true,
        exit: [{name:'Blur, fade and lift current page',method:'to',target,excludeOverlay:true,position:0,fromVars:{},vars:{filter:'blur(12px)',autoAlpha:0,y:-24,duration:0.45,ease:'power2.in'},collapsed:false}],
        enter: [{name:'Unblur, fade and lift new page',method:'fromTo',target,excludeOverlay:true,position:0,fromVars:{filter:'blur(12px)',autoAlpha:0,y:24},vars:{filter:'blur(0px)',autoAlpha:1,y:0,duration:0.65,ease:'expo.out',clearProps:'filter,opacity,visibility,transform'},collapsed:false}]
      };
    },
    fade(target) {
      return {
        overlay: false,
        waitForLoad: false,
        exit: [{name:'Fade out current page',method:'to',target,excludeOverlay:true,position:0,fromVars:{},vars:{autoAlpha:0,duration:0.35,ease:'power2.in'},collapsed:false}],
        enter: [{name:'Fade in new page',method:'fromTo',target,excludeOverlay:true,position:0,fromVars:{autoAlpha:0},vars:{autoAlpha:1,duration:0.5,ease:'power2.out',clearProps:'opacity,visibility'},collapsed:false}]
      };
    },
    slide(target) {
      return {
        overlay: false,
        waitForLoad: false,
        exit: [{name:'Fade and lift current page',method:'to',target,excludeOverlay:true,position:0,fromVars:{},vars:{autoAlpha:0,y:-32,duration:0.4,ease:'power2.in'},collapsed:false}],
        enter: [{name:'Fade and lift new page',method:'fromTo',target,excludeOverlay:true,position:0,fromVars:{autoAlpha:0,y:32},vars:{autoAlpha:1,y:0,duration:0.6,ease:'expo.out',clearProps:'opacity,visibility,transform'},collapsed:false}]
      };
    },
    overlay(target) {
      return {
        overlay: true,
        waitForLoad: false,
        exit: [
          {name:'Fade current page',method:'to',target,excludeOverlay:true,position:0,fromVars:{},vars:{autoAlpha:0,duration:0.35,ease:'power2.in'},collapsed:false},
          {name:'Cover with overlay',method:'fromTo',target:'overlay | &',excludeOverlay:false,position:0,fromVars:{scaleY:0,transformOrigin:'bottom'},vars:{scaleY:1,duration:0.45,ease:'power3.inOut'},collapsed:false}
        ],
        enter: [
          {name:'Reveal new page',method:'fromTo',target,excludeOverlay:true,position:0,fromVars:{autoAlpha:0},vars:{autoAlpha:1,duration:0.4,ease:'power2.out',clearProps:'opacity,visibility'},collapsed:false},
          {name:'Remove overlay',method:'to',target:'overlay | &',excludeOverlay:false,position:0,fromVars:{},vars:{scaleY:0,transformOrigin:'top',duration:0.55,ease:'power3.inOut'},collapsed:false}
        ]
      };
    }
  };

  app.querySelectorAll('[data-preset]').forEach((button) => button.addEventListener('click', () => {
    const create = presets[button.dataset.preset];
    if (!create) return;
    if ((config.exit?.length || config.enter?.length) && !window.confirm('Replace the current exit and entry animations with this preset?')) return;
    const preset = create(pageTarget());
    config.exit = preset.exit;
    config.enter = preset.enter;
    set('overlay.enabled', preset.overlay);
    set('native.enabled', false);
    set('navigation.waitForLoad', preset.waitForLoad);
    app.querySelector('[data-path="overlay.enabled"]').checked = preset.overlay;
    app.querySelector('[data-path="native.enabled"]').checked = false;
    app.querySelector('[data-path="navigation.waitForLoad"]').checked = preset.waitForLoad;
    render('exit');
    render('enter');
    updateOverlayControls();
  }));

  app.querySelectorAll('[data-add]').forEach((button) => { button.onclick = () => { config[button.dataset.add].push(fresh()); render(button.dataset.add); }; });
  render('exit');
  render('enter');
  updateOverlayControls();
})();
