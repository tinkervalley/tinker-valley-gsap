(function () {
  'use strict';

  function initialize(app) {
  if (!app) return;
  const document = app.ownerDocument;
  const window = document.defaultView;

  let config;
  try { config = JSON.parse(app.dataset.config || '{}'); } catch (_) { config = {}; }
  config.steps = Array.isArray(config.steps) ? config.steps : [];

  const get = (path) => path.split('.').reduce((value, key) => value == null ? value : value[key], config);
  const set = (path, value) => {
    const keys = path.split('.');
    let cursor = config;
    keys.slice(0, -1).forEach((key) => cursor = cursor[key] || (cursor[key] = {}));
    cursor[keys[keys.length - 1]] = value;
    sync();
  };
  const typedValue = (input) => {
    if (input.type === 'checkbox') return input.checked;
    if (input.type === 'number') return input.value === '' ? 0 : Number(input.value);
    if (input.dataset.path === 'scrollTrigger.scrub') {
      if (input.value === 'true') return true;
      if (input.value === 'false' || input.value === '') return false;
      return Number(input.value) || false;
    }
    return input.value;
  };
  const escapeHtml = (value) => String(value == null ? '' : value).replace(/[&<>'"]/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[char]));
  const sync = () => { app.querySelector('[data-config-input]').value = JSON.stringify(config); };
  app.tvGsapEditor = {
    read: () => app.querySelector('[data-config-input]').value,
    write(serialized) {
      if (serialized === this.read()) return;
      config = JSON.parse(serialized);
      app.querySelectorAll('[data-path]').forEach((input) => {
        const value = get(input.dataset.path);
        if (input.type === 'checkbox') input.checked = Boolean(value);
        else input.value = value == null ? '' : String(value);
      });
      updateConditionalControls();
      render();
    }
  };
  const updateConditionalControls = () => {
    const triggerType = get('trigger.type');
    const clickCapable = triggerType === 'click' || (triggerType === 'hover' && get('trigger.hoverFallback') !== 'none');
    const hoverFallback = app.querySelector('[data-hover-fallback]');
    if (hoverFallback) hoverFallback.hidden = triggerType !== 'hover';
    app.querySelectorAll('[data-reverse-on-leave]').forEach((control) => control.hidden = !['hover', 'click'].includes(triggerType));
    app.querySelectorAll('[data-click-reverse], [data-click-capable]').forEach((control) => control.hidden = !clickCapable);
    const foucSelector = app.querySelector('[data-fouc-selector]');
    if (foucSelector) foucSelector.hidden = !get('preventFouc');
  };
  const eases = [
    'none',
    'power1.in', 'power1.out', 'power1.inOut',
    'power2.in', 'power2.out', 'power2.inOut',
    'power3.in', 'power3.out', 'power3.inOut',
    'power4.in', 'power4.out', 'power4.inOut',
    'back.in', 'back.out', 'back.inOut',
    'bounce.in', 'bounce.out', 'bounce.inOut',
    'circ.in', 'circ.out', 'circ.inOut',
    'elastic.in', 'elastic.out', 'elastic.inOut',
    'expo.in', 'expo.out', 'expo.inOut',
    'sine.in', 'sine.out', 'sine.inOut'
  ];
  const conditionOptions = (selected) => [
    ['all', 'All screen sizes'], ['desktop', 'Desktop (992px+)'], ['aboveMobile', 'Larger than mobile landscape (768px+)'],
    ['tablet', 'Tablet portrait only (768–991px)'], ['tabletDown', 'Tablet portrait & smaller (<992px)'],
    ['mobileLandscape', 'Mobile landscape only (478–767px)'], ['mobileDown', 'Mobile landscape & smaller (<768px)'],
    ['mobilePortrait', 'Mobile portrait (<478px)']
  ].map(([value, label]) => `<option value="${value}" ${value === (selected || 'all') ? 'selected' : ''}>${label}</option>`).join('');
  const easeOptions = (selected) => {
    const isPreset = eases.includes(selected);
    return `<option value="">GSAP default</option>${eases.map((ease) => `<option value="${ease}" ${ease === selected ? 'selected' : ''}>${ease}</option>`).join('')}<option value="__custom" ${selected && !isPreset ? 'selected' : ''}>Custom (use properties below)</option>`;
  };

  app.querySelectorAll('[data-path]').forEach((input) => {
    const value = get(input.dataset.path);
    if (input.type === 'checkbox') input.checked = Boolean(value);
    else input.value = value == null ? '' : String(value);
    input.addEventListener('input', () => {
      set(input.dataset.path, typedValue(input));
      if (input.checked && input.dataset.path === 'trigger.clickRestart') {
        set('trigger.clickToggleReverse', false);
        const toggle = app.querySelector('[data-path="trigger.clickToggleReverse"]');
        if (toggle) toggle.checked = false;
      } else if (input.checked && input.dataset.path === 'trigger.clickToggleReverse') {
        set('trigger.clickRestart', false);
        const restart = app.querySelector('[data-path="trigger.clickRestart"]');
        if (restart) restart.checked = false;
      }
      if (input.dataset.path === 'trigger.type' || input.dataset.path === 'trigger.hoverFallback' || input.dataset.path === 'preventFouc') updateConditionalControls();
    });
  });
  updateConditionalControls();

  const newStep = () => ({
    name: '', condition: 'all', method: 'to', position: '>', targets: [{scope: 'document', selector: ''}],
    fromVars: {}, toVars: {duration: 1, ease: 'power2.out', easeReverse: 'power2.in'},
    splitText: {enabled: false, type: 'words,chars', target: 'chars', autoSplit: false, mask: ''}
  });

  function varsToText(vars) {
    return Object.entries(vars || {}).map(([key, value]) => `${key}: ${typeof value === 'object' ? JSON.stringify(value) : value}`).join('\n');
  }

  function parseScalar(raw) {
    const value = raw.trim();
    if (value === 'true') return true;
    if (value === 'false') return false;
    if (value === 'null') return null;
    if (value !== '' && !Number.isNaN(Number(value))) return Number(value);
    // Bricksforge-compatible quoted strings: aspectRatio: "1 / 1".
    if (value.startsWith('"') && value.endsWith('"')) {
      try { return JSON.parse(value); } catch (_) { return value.slice(1, -1); }
    }
    if (value.startsWith("'") && value.endsWith("'")) return value.slice(1, -1);
    if ((value.startsWith('{') && value.endsWith('}')) || (value.startsWith('[') && value.endsWith(']'))) {
      try { return JSON.parse(value); } catch (_) { return value; }
    }
    return value;
  }

  function parseVars(text) {
    return String(text).split('\n').reduce((result, line) => {
      const divider = line.indexOf(':');
      if (divider > 0) result[line.slice(0, divider).trim()] = parseScalar(line.slice(divider + 1));
      return result;
    }, {});
  }

  function targetsToText(targets) {
    return (targets || []).map((target) => `${target.scope || 'document'} | ${target.selector || ''}${target.exclude ? ` | exclude: ${target.exclude}` : ''}`).join('\n');
  }

  function parseTargets(text) {
    return String(text).split('\n').map((line) => line.trim()).filter(Boolean).map((line) => {
      const parts = line.split('|').map((part) => part.trim());
      const target = {scope: parts.length > 1 ? parts[0] : 'document', selector: parts.length > 1 ? parts[1] : parts[0]};
      if (parts[2] && parts[2].startsWith('exclude:')) target.exclude = parts[2].slice(8).trim();
      return target;
    });
  }

  function render() {
    const list = app.querySelector('[data-step-list]');
    if (!config.steps.length) list.innerHTML = '<div class="tv-empty">Add your first animation to begin the timeline.</div>';
    else list.innerHTML = config.steps.map((step, index) => `
      <article class="tv-step ${step.collapsed ? 'is-collapsed' : ''}" data-step="${index}">
        <header><span class="tv-number">${index + 1}</span><strong>${escapeHtml(step.name || `Animation ${index + 1}`)}</strong><span class="tv-step-actions"><button type="button" class="button button-small" data-collapse>${step.collapsed ? 'Expand' : 'Collapse'}</button><button type="button" class="button button-small" data-up title="Move up">↑</button><button type="button" class="button button-small" data-down title="Move down">↓</button><button type="button" class="button button-small" data-duplicate>Duplicate</button><button type="button" class="button-link-delete" data-remove>Remove</button></span></header>
        <div data-step-body>
        <div class="tv-step-grid">
          <label class="tv-wide"><span>Animation name</span><input data-field="name" value="${escapeHtml(step.name || '')}" placeholder="For example: Reveal menu panel"></label>
          <label><span>Screen condition</span><select data-field="condition">${conditionOptions(step.condition)}</select></label>
          <label><span>Method</span><select data-field="method"><option value="to" ${step.method === 'to' ? 'selected' : ''}>.to()</option><option value="from" ${step.method === 'from' ? 'selected' : ''}>.from()</option><option value="fromTo" ${step.method === 'fromTo' ? 'selected' : ''}>.fromTo()</option><option value="set" ${step.method === 'set' ? 'selected' : ''}>.set()</option><option value="flipGrid" ${step.method === 'flipGrid' ? 'selected' : ''}>Flip — Grid</option></select></label>
          <label data-grid-option><span>Target column span</span><input type="number" min="1" data-field="flipSpan" value="${escapeHtml(String(step.flipSpan ?? 7))}"></label>
          <label data-grid-option><span>Sibling column span</span><input type="number" min="1" data-field="flipSiblingSpan" value="${escapeHtml(String(step.flipSiblingSpan ?? 3))}"></label>
          <label class="tv-wide" data-grid-option><span>Sibling CSS selector (optional)</span><input data-field="flipSiblings" value="${escapeHtml(step.flipSiblings || '')}" placeholder=".product-type-card"><small>Use trigger | &amp; below with separate hover triggers. Leave this selector blank to keep other spans unchanged.</small></label>
          <label><span>Timeline position</span><input data-field="position" value="${escapeHtml(step.position == null ? '>' : step.position)}" placeholder=">, <, +=0.2, label"></label>
          <label><span>Ease</span><select data-field="ease">${easeOptions(step.toVars?.ease || '')}</select></label>
          <label><span>Reverse ease</span><select data-field="easeReverse">${easeOptions(step.toVars?.easeReverse || '')}</select></label>
          <label class="tv-wide"><span>Targets — one flexible selector per line</span><textarea rows="4" data-field="targets">${escapeHtml(targetsToText(step.targets))}</textarea></label>
          <label class="tv-wide tv-from"><span>From properties — one <code>property: value</code> per line</span><textarea rows="6" data-field="fromVars">${escapeHtml(varsToText(step.fromVars))}</textarea></label>
          <label class="tv-wide"><span>${step.method === 'from' ? 'From' : 'To'} properties — duration, ease, easeReverse, stagger, transforms, CSS…</span><textarea rows="8" data-field="toVars">${escapeHtml(varsToText(step.toVars))}</textarea></label>
        </div>
        <details class="tv-split"><summary>SplitText</summary><div class="tv-grid">
          <label class="tv-check"><input type="checkbox" data-field="splitEnabled" ${step.splitText && step.splitText.enabled ? 'checked' : ''}> Enable SplitText</label>
          <label><span>Split type</span><input data-field="splitType" value="${escapeHtml(step.splitText?.type || 'words,chars')}"></label>
          <label><span>Animate</span><select data-field="splitTarget"><option value="chars">Characters</option><option value="words">Words</option><option value="lines">Lines</option></select></label>
          <label><span>Mask</span><select data-field="splitMask"><option value="">None</option><option value="chars">Characters</option><option value="words">Words</option><option value="lines">Lines</option></select></label>
          <label class="tv-check"><input type="checkbox" data-field="splitAuto" ${step.splitText && step.splitText.autoSplit ? 'checked' : ''}> Responsive auto-split</label>
        </div></details></div>
      </article>`).join('');

    list.querySelectorAll('.tv-step').forEach((element) => bindStep(element, Number(element.dataset.step)));
    sync();
  }

  function bindStep(element, index) {
    const step = config.steps[index];
    const updateMethod = () => {
      const grid = step.method === 'flipGrid';
      element.querySelectorAll('[data-grid-option]').forEach((label) => {
        label.style.display = grid ? '' : 'none';
        label.querySelector('input').disabled = !grid;
      });
      element.querySelectorAll('.tv-from, .tv-split').forEach((item) => item.style.display = grid ? 'none' : '');
      element.querySelector('[data-field="toVars"]').closest('label').querySelector('span').textContent = grid
        ? 'Flip timing — duration, delay, ease, easeReverse'
        : (step.method === 'from' ? 'From' : 'To') + ' properties — duration, ease, easeReverse, stagger, transforms, CSS…';
    };
    updateMethod();
    element.querySelector('[data-field="splitTarget"]').value = step.splitText?.target || 'chars';
    element.querySelector('[data-field="splitMask"]').value = step.splitText?.mask || '';
    element.querySelector('[data-remove]').addEventListener('click', () => { config.steps.splice(index, 1); render(); });
    element.querySelector('[data-collapse]').addEventListener('click', () => {
      step.collapsed = !step.collapsed;
      element.classList.toggle('is-collapsed', step.collapsed);
      element.querySelector('[data-collapse]').textContent = step.collapsed ? 'Expand' : 'Collapse';
      sync();
    });
    element.querySelector('[data-duplicate]').addEventListener('click', () => {
      const copy = JSON.parse(JSON.stringify(step));
      copy.name = copy.name ? `${copy.name} copy` : `Animation ${index + 2}`;
      config.steps.splice(index + 1, 0, copy);
      render();
    });
    element.querySelector('[data-up]').disabled = index === 0;
    element.querySelector('[data-down]').disabled = index === config.steps.length - 1;
    element.querySelector('[data-up]').addEventListener('click', () => { [config.steps[index - 1], config.steps[index]] = [config.steps[index], config.steps[index - 1]]; render(); });
    element.querySelector('[data-down]').addEventListener('click', () => { [config.steps[index + 1], config.steps[index]] = [config.steps[index], config.steps[index + 1]]; render(); });
    element.querySelectorAll('[data-field]').forEach((input) => input.addEventListener('input', () => {
      const field = input.dataset.field;
      if (field === 'targets') step.targets = parseTargets(input.value);
      else if (field === 'fromVars' || field === 'toVars') step[field] = parseVars(input.value);
      else if (field === 'ease' || field === 'easeReverse') {
        step.toVars ||= {};
        if (input.value === '__custom') return;
        if (input.value) step.toVars[field] = input.value;
        else delete step.toVars[field];
        const properties = element.querySelector('[data-field="toVars"]');
        properties.value = varsToText(step.toVars);
      }
      else if (field === 'splitEnabled') (step.splitText ||= {}).enabled = input.checked;
      else if (field === 'splitType') (step.splitText ||= {}).type = input.value;
      else if (field === 'splitTarget' || field === 'splitMask') {
        const split = step.splitText ||= {};
        split[field === 'splitTarget' ? 'target' : 'mask'] = input.value;
        if (input.value) {
          const types = new Set(String(split.type || '').split(',').map((type) => type.trim()).filter(Boolean));
          types.add(input.value);
          split.type = Array.from(types).join(',');
          element.querySelector('[data-field="splitType"]').value = split.type;
        }
      }
      else if (field === 'splitAuto') (step.splitText ||= {}).autoSplit = input.checked;
      else {
        step[field] = input.value;
        if (field === 'method') {
          if (step.method === 'flipGrid') {
            step.flipSpan ??= 7;
            step.flipSiblingSpan ??= 3;
            if (!step.targets?.some((target) => target.selector)) {
              step.targets = [{scope: 'trigger', selector: '&'}];
              element.querySelector('[data-field="targets"]').value = targetsToText(step.targets);
            }
          }
          updateMethod();
        }
        if (field === 'name') element.querySelector('header strong').textContent = input.value || `Animation ${index + 1}`;
      }
      sync();
    }));
  }

  app.querySelector('[data-add-step]').addEventListener('click', () => { config.steps.push(newStep()); render(); });
  app.querySelector('[data-export]').addEventListener('click', () => {
    const title = document.querySelector('#title');
    const exported = Object.assign({}, config, {name: (title && title.value.trim()) || config.name || 'New Timeline'});
    const orderedExport = Object.assign({name: exported.name}, exported);
    const blob = new Blob([JSON.stringify(orderedExport, null, 2)], {type: 'application/json'});
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'tv-gsap-timeline.json';
    link.click();
    URL.revokeObjectURL(link.href);
  });
  const importFile = app.querySelector('[data-import-file]');
  app.querySelector('[data-import]').addEventListener('click', () => importFile.click());
  importFile.addEventListener('change', async () => {
    if (!importFile.files[0]) return;
    try {
      const imported = JSON.parse(await importFile.files[0].text());
      if (!imported || !Array.isArray(imported.steps)) throw new Error('This is not a Tinker Valley timeline export.');
      config = imported;
      const title = document.querySelector('#title');
      if (title && imported.name) title.value = imported.name;
      app.querySelectorAll('[data-path]').forEach((input) => {
        const value = get(input.dataset.path);
        if (input.type === 'checkbox') input.checked = Boolean(value);
        else input.value = value == null ? '' : String(value);
      });
      render();
    } catch (error) { window.alert(error.message || 'Could not import this JSON file.'); }
    importFile.value = '';
  });
  const copyAiButton = app.querySelector('[data-copy-ai-instructions]');
  if (copyAiButton) copyAiButton.addEventListener('click', async () => {
    const instructions = app.querySelector('[data-ai-instructions]');
    const status = app.querySelector('[data-copy-ai-status]');
    if (!instructions) return;
    try {
      await navigator.clipboard.writeText(instructions.value);
      if (status) status.textContent = 'Copied.';
    } catch (_) {
      instructions.focus();
      instructions.select();
      document.execCommand('copy');
      if (status) status.textContent = 'Copied.';
    }
    window.setTimeout(() => { if (status) status.textContent = ''; }, 2000);
  });
  render();
  }
  window.TVGSAPInitializeEditor = initialize;
  initialize(document.querySelector('#tv-gsap-app'));
})();
