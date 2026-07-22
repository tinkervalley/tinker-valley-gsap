(function () {
  'use strict';

  const app = document.querySelector('#tvnta-app');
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
  const escapeHtml = (value) => String(value ?? '').replace(/[&<>'"]/g, (character) => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[character]));
  const sync = () => { app.querySelector('[data-output]').value = JSON.stringify(config); };

  app.querySelectorAll('[data-path]').forEach((input) => {
    const value = get(input.dataset.path);
    if (input.type === 'checkbox') input.checked = Boolean(value);
    else input.value = value ?? '';
    input.addEventListener(input.type === 'checkbox' ? 'change' : 'input', () => {
      const next = input.type === 'checkbox' ? input.checked : input.type === 'number' ? Number(input.value) : input.value;
      set(input.dataset.path, next);
    });
  });

  const phaseFields = [
    ['opacity', 'Opacity', 0.05, 0, 1],
    ['x', 'Move X (px)', 1],
    ['y', 'Move Y (px)', 1],
    ['scale', 'Scale', 0.01],
    ['blur', 'Blur (px)', 1, 0],
    ['duration', 'Duration (seconds)', 0.05, 0],
    ['delay', 'Delay (seconds)', 0.05, 0],
  ];

  function renderPhase(type) {
    const phase = config[type] || (config[type] = {});
    const container = app.querySelector(`[data-phase="${type}"]`);
    container.innerHTML = `<div class="tvnta-phase-grid">${phaseFields.map(([key, label, step, min, max]) => `
      <label><span>${label}</span><input type="number" data-phase-field="${key}" value="${escapeHtml(phase[key])}" step="${step}" ${min !== undefined ? `min="${min}"` : ''} ${max !== undefined ? `max="${max}"` : ''}></label>`).join('')}
      <label class="wide"><span>Easing</span><input data-phase-field="easing" value="${escapeHtml(phase.easing)}"><small>CSS easing such as <code>ease</code> or <code>cubic-bezier(0.16, 1, 0.3, 1)</code>.</small></label>
      <label><span>Transform origin</span><input data-phase-field="origin" value="${escapeHtml(phase.origin)}"></label>
      <label><span>Mix blend mode</span><select data-phase-field="mixBlendMode">
        <option value="" ${!phase.mixBlendMode ? 'selected' : ''}>Browser default</option>
        ${['normal','plus-lighter','multiply','screen','overlay','darken','lighten'].map((mode) => `<option value="${mode}" ${phase.mixBlendMode === mode ? 'selected' : ''}>${mode}</option>`).join('')}
      </select><small>Use <code>normal</code> to prevent Safari's default snapshot blending.</small></label>
      <label class="wide"><span>Clip path</span><input data-phase-field="clipPath" value="${escapeHtml(phase.clipPath)}" placeholder="Optional: inset(0 0 100% 0)"></label>
    </div>`;
    container.querySelectorAll('[data-phase-field]').forEach((input) => input.addEventListener('input', () => {
      phase[input.dataset.phaseField] = input.type === 'number' ? Number(input.value) : input.value;
      sync();
    }));
  }

  function renderShared() {
    const list = app.querySelector('[data-shared-list]');
    const items = config.shared || (config.shared = []);
    list.innerHTML = items.length ? items.map((item, index) => `
      <div class="tvnta-shared" data-index="${index}">
        <label><span>Element selector</span><input data-field="selector" value="${escapeHtml(item.selector)}" placeholder="#brx-header"></label>
        <label><span>Transition name</span><input data-field="name" value="${escapeHtml(item.name)}" placeholder="site-header"></label>
        <button type="button" class="button-link-delete" data-remove>Remove</button>
      </div>`).join('') : '<p class="tvnta-empty">No shared elements. The complete page will still transition.</p>';
    list.querySelectorAll('.tvnta-shared').forEach((row) => {
      const index = Number(row.dataset.index);
      row.querySelector('[data-remove]').onclick = () => { items.splice(index, 1); renderShared(); sync(); };
      row.querySelectorAll('[data-field]').forEach((input) => input.addEventListener('input', () => {
        items[index][input.dataset.field] = input.value;
        sync();
      }));
    });
  }

  const presets = {
    blurLift: {
      old: {opacity:0,x:0,y:-18,scale:1,blur:10,duration:0.4,delay:0,easing:'cubic-bezier(0.4, 0, 1, 1)',origin:'center center',clipPath:'',mixBlendMode:''},
      new: {opacity:0,x:0,y:18,scale:1,blur:10,duration:0.65,delay:0,easing:'cubic-bezier(0.16, 1, 0.3, 1)',origin:'center center',clipPath:'',mixBlendMode:''}
    },
    fade: {
      old: {opacity:0,x:0,y:0,scale:1,blur:0,duration:0.3,delay:0,easing:'ease-in',origin:'center center',clipPath:'',mixBlendMode:''},
      new: {opacity:0,x:0,y:0,scale:1,blur:0,duration:0.45,delay:0,easing:'ease-out',origin:'center center',clipPath:'',mixBlendMode:''}
    },
    slide: {
      old: {opacity:0,x:-30,y:0,scale:1,blur:0,duration:0.38,delay:0,easing:'cubic-bezier(0.4, 0, 1, 1)',origin:'center center',clipPath:'',mixBlendMode:'normal'},
      new: {opacity:0,x:30,y:0,scale:1,blur:0,duration:0.6,delay:0,easing:'cubic-bezier(0.16, 1, 0.3, 1)',origin:'center center',clipPath:'',mixBlendMode:'normal'}
    },
    zoom: {
      old: {opacity:0,x:0,y:0,scale:0.985,blur:4,duration:0.38,delay:0,easing:'ease-in',origin:'center center',clipPath:'',mixBlendMode:''},
      new: {opacity:0,x:0,y:0,scale:1.025,blur:4,duration:0.62,delay:0,easing:'cubic-bezier(0.16, 1, 0.3, 1)',origin:'center center',clipPath:'',mixBlendMode:''}
    }
  };

  app.querySelectorAll('[data-preset]').forEach((button) => button.addEventListener('click', () => {
    const preset = presets[button.dataset.preset];
    if (!preset) return;
    config.old = {...preset.old};
    config.new = {...preset.new};
    renderPhase('old');
    renderPhase('new');
    sync();
  }));

  app.querySelector('[data-add-shared]').onclick = () => {
    config.shared.push({selector:'', name:''});
    renderShared();
    sync();
  };

  renderPhase('old');
  renderPhase('new');
  renderShared();
  sync();
})();
