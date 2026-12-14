(function () {
  'use strict';

  const app = document.querySelector('#tv-gsap-app');
  if (!app) return;

  const properties = {
    backgroundColor: 'Background color', color: 'Text color', borderColor: 'Border color',
    opacity: 'Opacity', autoAlpha: 'Opacity and visibility', x: 'Move X', y: 'Move Y',
    xPercent: 'Move X (%)', yPercent: 'Move Y (%)', scale: 'Scale', scaleX: 'Scale X',
    scaleY: 'Scale Y', rotation: 'Rotate', transformOrigin: 'Transform origin',
    width: 'Width', height: 'Height', borderRadius: 'Corner radius', boxShadow: 'Box shadow',
    filter: 'Filter', clipPath: 'Clip path', letterSpacing: 'Letter spacing',
    duration: 'Duration', delay: 'Delay', ease: 'Ease', easeReverse: 'Reverse ease', stagger: 'Stagger'
  };
  const make = (tag, text) => {
    const el = document.createElement(tag);
    if (text) el.textContent = text;
    return el;
  };
  function attachPickers(app) {
  const document = app.ownerDocument;
  const list = document.createElement('datalist');
  list.id = 'tv-gsap-property-options';
  for (const [key, label] of Object.entries(properties)) {
    const option = make('option');
    option.value = key;
    option.label = label;
    list.append(option);
  }
  app.append(list);

  function installPickers() {
    app.querySelectorAll('textarea[data-field="fromVars"], textarea[data-field="toVars"]').forEach((textarea) => {
      const row = textarea.parentElement;
      if (row.parentElement.classList.contains('tv-property-group')) return;
      const picker = make('div');
      picker.className = 'tv-property-picker';
      const property = make('input');
      property.setAttribute('list', list.id);
      property.setAttribute('aria-label', 'Search or enter an animation property');
      property.placeholder = 'Search or enter property';
      const value = make('input');
      value.setAttribute('aria-label', 'Property value');
      value.placeholder = 'Value, e.g. var(--hover-bg)';
      const add = make('button', 'Set property');
      add.type = 'button';
      add.className = 'button';
      add.disabled = true;
      const propertyKey = () => {
        const name = property.value.trim();
        return Object.keys(properties).find((key) => properties[key].toLowerCase() === name.toLowerCase()) || name;
      };
      const valid = () => /^(?:--[\w-]+|[a-zA-Z][\w-]*)$/.test(propertyKey())
        && !['constructor', 'prototype'].includes(propertyKey()) && Boolean(value.value.trim());
      const update = () => { add.disabled = !valid(); };
      picker.addEventListener('input', update);
      picker.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
          event.preventDefault();
          if (event.target === value && valid()) add.click();
        }
      });
      add.addEventListener('click', () => {
        if (!valid()) return;
        const key = propertyKey();
        const lines = textarea.value.split('\n').filter((line) => line.split(':', 1)[0].trim() !== key);
        textarea.value = [...lines, `${key}: ${value.value.trim()}`].filter(Boolean).join('\n');
        textarea.dispatchEvent(new document.defaultView.Event('input', {bubbles: true}));
        property.value = '';
        value.value = '';
        update();
        property.focus();
      });
      picker.append(property, value, add);
      const group = make('div');
      group.className = `tv-property-group ${row.className}`;
      if (row.classList.contains('tv-from')) {
        group.style.display = row.style.display;
        row.style.display = '';
      }
      row.replaceWith(group);
      row.className = '';
      group.append(row, picker);
    });
  }
  const steps = app.querySelector('[data-step-list]');
  new MutationObserver(installPickers).observe(steps, {childList: true});
  installPickers();
  }
  attachPickers(app);

  const panel = app.querySelector('#tv-gsap-preview');
  const toggle = app.querySelector('[data-visual-toggle]');
  if (!toggle) return;
  const preview = setupPreview(panel, () => app.tvGsapEditor.read());
  toggle.addEventListener('click', () => {
    panel.hidden = !panel.hidden;
    toggle.setAttribute('aria-expanded', String(!panel.hidden));
    toggle.textContent = panel.hidden ? 'Open visual preview' : 'Close visual preview';
    app.classList.toggle('tv-preview-open', !panel.hidden);
    if (panel.hidden) preview.stop();
    else preview.load();
  });
  preview.bindEditor(app);

  let popup;
  app.querySelector('[data-preview-window]')?.addEventListener('click', () => {
    if (popup && !popup.closed) { popup.focus(); return; }
    const notice = app.querySelector('[data-preview-window-status]');
    popup = window.open('', '_blank', 'popup,width=1440,height=900');
    if (!popup) { notice.textContent = 'Allow popups and try again.'; return; }
    notice.textContent = '';
    openWorkspace(popup);
  });

  function openWorkspace(workspace) {
    const doc = workspace.document;
    doc.title = 'GSAP Animator · Visual workspace';
    doc.documentElement.lang = document.documentElement.lang;
    const viewport = doc.createElement('meta');
    viewport.name = 'viewport';
    viewport.content = 'width=device-width, initial-scale=1';
    doc.head.append(viewport);
    const styles = document.querySelector('#tv-gsap-admin-css');
    if (styles?.sheet) {
      const style = doc.createElement('style');
      style.textContent = Array.from(styles.sheet.cssRules, (rule) => rule.cssText).join('\n');
      doc.head.append(style);
    }
    doc.body.className = 'tv-gsap-workspace';
    const floating = doc.importNode(panel, true);
    floating.hidden = false;
    floating.querySelector('[data-preview-url]').value = panel.querySelector('[data-preview-url]').value;
    const site = floating.querySelector('.tv-preview-viewport');
    const ambient = doc.createElement('main');
    ambient.setAttribute('aria-label', 'Site preview');
    ambient.append(site);
    const bar = doc.createElement('details');
    bar.className = 'tv-workspace-bar';
    bar.open = true;
    const summary = doc.createElement('summary');
    summary.textContent = 'GSAP Animator';
    bar.append(summary, floating);
    floating.insertAdjacentHTML('afterbegin', '<div class="tv-workspace-actions"><label>Timeline<select data-workspace-timelines></select></label><button type="button" data-workspace-new>Add timeline</button></div><p data-workspace-state role="status"></p>');
    const manager = doc.createElement('div');
    manager.className = 'tv-workspace-manager';
    const editorPanel = doc.createElement('details');
    editorPanel.className = 'tv-workspace-editor';
    const editorSummary = doc.createElement('summary');
    editorSummary.textContent = 'Timeline editor';
    editorPanel.append(editorSummary, manager);
    doc.body.append(ambient, bar, editorPanel);

    const state = floating.querySelector('[data-workspace-state]');
    const parentEditor = app.tvGsapEditor;
    let currentEditor = null;
    let activeId = Number(panel.dataset.postId);
    let savedConfig = parentEditor.read();
    let savedTitle = document.querySelector('#title')?.value || '';
    let pending = false;
    let lastShared = parentEditor.read();
    let sameTimeline = true;
    const preview = setupPreview(floating, () => (currentEditor || parentEditor).read(), site);
    preview.bindEditor(app);
    preview.load();

    function syncEditors() {
      if (!currentEditor || !sameTimeline) return;
      const parentValue = parentEditor.read();
      const workspaceValue = currentEditor.read();
      if (workspaceValue === parentValue) { lastShared = parentValue; return; }
      if (workspaceValue === lastShared) currentEditor.write(parentValue);
      else parentEditor.write(workspaceValue);
      lastShared = parentEditor.read();
    }
    const syncTimer = workspace.setInterval(syncEditors, 250);
    workspace.addEventListener('pagehide', () => {
      syncEditors();
      workspace.clearInterval(syncTimer);
      preview.unbindEditor(app);
    }, {once: true});
    const credentials = app.querySelector('[data-workspace-api]').dataset;
    const timelineList = floating.querySelector('[data-workspace-timelines]');
    const editor = doc.importNode(app, true);
    editor.querySelectorAll('[data-visual-toggle], [data-preview-window], [data-preview-window-status], #tv-gsap-preview, .tv-selector-help, .tv-property-picker, #tv-gsap-property-options').forEach(el => el.remove());
    editor.querySelector('[data-step-list]').replaceChildren();
    editor.dataset.config = parentEditor.read();
    editor.insertAdjacentHTML('afterbegin', '<div class="tv-workspace-save"><label><span>Timeline name</span><input data-workspace-title required></label><div class="tv-workspace-actions"><button type="button" data-save>Save</button><button type="button" data-publish>Publish</button><button type="button" data-trash>Move to Trash</button></div></div>');
    manager.append(editor);
    const title = editor.querySelector('[data-workspace-title]');
    title.id = 'title';
    title.value = savedTitle;
    const request = async (mode, fields = {}) => {
      const response = await fetch(credentials.workspaceApi, {
        method: 'POST',
        credentials: 'same-origin',
        body: new URLSearchParams({action: 'tv_gsap_workspace', nonce: credentials.workspaceNonce, mode, ...fields})
      });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(typeof result.data === 'string' ? result.data : 'WordPress could not complete the request.');
      return result.data;
    };
    async function refreshList() {
      const items = await request('list');
      timelineList.replaceChildren();
      if (!items.some(item => item.id === activeId)) timelineList.add(new workspace.Option(activeId ? title.value || 'Current timeline' : 'Unsaved timeline', activeId));
      items.forEach(item => timelineList.add(new workspace.Option(`${item.title || 'Untitled'} · ${item.status}`, item.id)));
      timelineList.value = String(activeId);
    }
    function useTimeline(item) {
      activeId = item.id;
      savedTitle = item.title;
      sameTimeline = activeId === Number(panel.dataset.postId);
      title.value = item.title;
      currentEditor.write(JSON.stringify(item.config));
      savedConfig = currentEditor.read();
      if (sameTimeline) lastShared = savedConfig;
      editor.querySelector('[data-trash]').disabled = !activeId;
      editor.querySelector('[data-publish]').hidden = item.status === 'publish';
      preview.clearSelection();
    }
    async function run(action) {
      if (pending || !currentEditor) return;
      pending = true;
      editor.setAttribute('aria-busy', 'true');
      try { await action(); }
      catch (error) { state.textContent = error.message; }
      finally { pending = false; editor.removeAttribute('aria-busy'); timelineList.value = String(activeId); }
    }
    const switchTimeline = (id) => run(async () => {
      if (!sameTimeline && (savedConfig !== currentEditor.read() || title.value !== savedTitle)
        && !workspace.confirm('Discard unsaved changes to this timeline?')) return;
      syncEditors();
      const item = await request(id ? 'get' : 'new', {id});
      if (id === Number(panel.dataset.postId)) {
        item.config = JSON.parse(parentEditor.read());
        item.title = document.querySelector('#title')?.value || item.title;
      }
      useTimeline(item);
      await refreshList();
      editorPanel.open = true;
      state.textContent = sameTimeline ? 'Settings sync with the original editor.' : 'Save or publish this timeline in the panel.';
    });
    timelineList.addEventListener('change', () => switchTimeline(Number(timelineList.value)));
    floating.querySelector('[data-workspace-new]').addEventListener('click', () => switchTimeline(0));
    [false, true].forEach(publish => editor.querySelector(publish ? '[data-publish]' : '[data-save]').addEventListener('click', () => run(async () => {
      if (!title.value.trim()) { title.focus(); throw new Error('Enter a timeline name before saving.'); }
      syncEditors();
      const item = await request('save', {id: activeId, title: title.value, config: currentEditor.read(), publish: publish ? '1' : ''});
      if (sameTimeline) {
        const originalTitle = document.querySelector('#title');
        if (originalTitle) originalTitle.value = item.title;
      }
      useTimeline(item);
      if (sameTimeline) { parentEditor.write(savedConfig); lastShared = savedConfig; }
      await refreshList();
      state.textContent = publish ? 'Timeline published.' : 'Timeline saved.';
    })));
    editor.querySelector('[data-trash]').addEventListener('click', () => run(async () => {
      if (!activeId || !workspace.confirm(`Move “${title.value || 'Untitled'}” to Trash?`)) return;
      const blank = await request('new');
      await request('trash', {id: activeId});
      useTimeline(blank);
      await refreshList();
      state.textContent = 'Timeline moved to Trash.';
    }));
    editor.addEventListener('input', (event) => {
      if (event.target === title && sameTimeline) {
        const originalTitle = document.querySelector('#title');
        if (originalTitle) originalTitle.value = title.value;
      }
    });
    Promise.resolve().then(async () => {
      window.TVGSAPInitializeEditor(editor);
      attachPickers(editor);
      currentEditor = editor.tvGsapEditor;
      currentEditor.write(parentEditor.read());
      savedConfig = currentEditor.read();
      preview.bindEditor(editor);
      editorPanel.open = true;
      const items = await request('list');
      const original = items.find(item => item.id === activeId);
      editor.querySelector('[data-publish]').hidden = original?.status === 'publish';
      await refreshList();
      state.textContent = 'Settings sync with the original editor.';
    }).catch(error => { state.textContent = error.message; });
  }

  function setupPreview(panel, read, site = panel.querySelector('.tv-preview-viewport')) {
  const frame = site.querySelector('iframe');
  const url = panel.querySelector('[data-preview-url]');
  const selector = panel.querySelector('[data-preview-selector]');
  const status = panel.querySelector('[data-preview-status]');
  const results = panel.querySelector('[data-preview-matches]');
  const readConfig = () => JSON.parse(read());
  let selection = null;
  let refreshTimer;
  let frameWindow;
  let observer;
  const highlights = site.querySelector('[data-preview-highlights]');
  let matches = [];
  let paintRequest;

  function paint() {
    if (!frameWindow) return;
    highlights.replaceChildren();
    for (const el of matches.slice(0, 250)) {
      const {left, top, width, height} = el.getBoundingClientRect();
      if (!width || !height || left + width < 0 || top + height < 0 || left > frameWindow.innerWidth || top > frameWindow.innerHeight) continue;
      const box = make('span');
      Object.assign(box.style, {left: `${left}px`, top: `${top}px`, width: `${width}px`, height: `${height}px`});
      highlights.append(box);
    }
  }

  function schedulePaint() {
    cancelAnimationFrame(paintRequest);
    paintRequest = requestAnimationFrame(paint);
  }

  function inspect() {
    if (panel.hidden || !frameWindow) return;
    results.replaceChildren();
    matches = [];
    try {
      if (selection && !selection.isConnected) selection = null;
      if (selector.value.trim()) {
        if (selection?.matches('[data-field="targets"], [data-path="trigger.reverseSelector"]')) {
          const api = frameWindow.TVGSAPPreview;
          if (!api) throw new Error('Reload the preview page to inspect scoped targets.');
          const step = selection.closest('[data-step]');
          matches = api.inspect(readConfig(), Number(step?.dataset.step), selection.dataset.path);
        } else {
          matches = Array.from(frame.contentDocument.querySelectorAll(selector.value.trim()));
        }
      }
      status.textContent = selector.value.trim() ? `${matches.length} ${matches.length === 1 ? 'match' : 'matches'}` : 'Enter a selector or focus a selector field in the editor.';
      if (matches.length > 250) status.textContent += ' · Highlighting the first 250';
      if (matches.length > 20) status.textContent += ' · Showing details for the first 20';
      for (const el of matches.slice(0, 20)) {
        const item = make('div');
        item.className = 'tv-preview-match';
        item.append(make('code', el.localName + (el.id ? `#${el.id}` : '') + [...el.classList].slice(0, 3).map((name) => `.${name}`).join('')));
        const data = Array.from(el.attributes).filter((attr) => attr.name.startsWith('data-'));
        if (!data.length) item.append(make('span', 'No data attributes'));
        data.forEach(({name, value}) => item.append(make('code', `${name}="${value}"`)));
        results.append(item);
      }
    } catch (error) {
      status.textContent = error.name === 'SyntaxError' ? 'Invalid CSS selector.' : error.message;
    }
    schedulePaint();
  }

  function detach() {
    clearTimeout(refreshTimer);
    cancelAnimationFrame(paintRequest);
    observer?.disconnect();
    frameWindow?.removeEventListener('scroll', schedulePaint, true);
    frameWindow?.removeEventListener('resize', inspect);
    highlights.replaceChildren();
    frameWindow = null;
    matches = [];
    results.replaceChildren();
  }

  function load() {
    try {
      const page = new URL(url.value.trim(), panel.dataset.home);
      if (page.origin !== location.origin || page.username || page.password || !/^https?:$/.test(page.protocol)) {
        status.textContent = 'Enter a page URL on the same origin as WordPress admin.';
        return;
      }
      page.searchParams.set('tv_gsap_preview', panel.dataset.nonce);
      detach();
      status.textContent = 'Loading preview…';
      frame.src = page.href;
    } catch (_) { status.textContent = 'Enter a valid page URL.'; }
  }

  frame.addEventListener('load', () => {
    if (panel.hidden) return;
    detach();
    const doc = frame.contentDocument;
    if (!doc?.body || doc.URL === 'about:blank') {
      status.textContent = 'This page cannot be inspected in the frame. Try another same-origin page.';
      return;
    }
    frameWindow = frame.contentWindow;
    frameWindow.addEventListener('scroll', schedulePaint, true);
    frameWindow.addEventListener('resize', inspect);
    observer = new MutationObserver(() => {
      clearTimeout(refreshTimer);
      refreshTimer = setTimeout(inspect, 120);
    });
    observer.observe(doc.body, {childList: true, subtree: true});
    inspect();
  });

  panel.querySelector('[data-preview-load]').addEventListener('click', load);
  url.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') { event.preventDefault(); load(); }
  });
  selector.addEventListener('input', () => { selection = null; inspect(); });
  selector.addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
  function mirrorSelector(event) {
    if (panel.hidden || !event.target.matches('[data-field="targets"], [data-path="trigger.selector"], [data-path="trigger.reverseSelector"], [data-path="foucSelector"]')) return;
    selection = event.target;
    selector.value = selection.value.replace(/\s*\n\s*/g, ' ⏎ ');
    clearTimeout(refreshTimer);
    refreshTimer = setTimeout(inspect, 100);
  }
  ['play', 'reverse', 'reset'].forEach((action) => {
    panel.querySelector(`[data-preview-${action}]`).addEventListener('click', () => {
      try {
        const api = frameWindow?.TVGSAPPreview;
        if (!api) throw new Error('Preview playback is unavailable. Load a same-origin site page and check that it allows framing.');
        const message = api[action](readConfig());
        inspect();
        if (message) status.textContent = message;
      } catch (error) { status.textContent = error.message; }
    });
  });
  return {
    load,
    clearSelection() { selection = null; selector.value = ''; inspect(); },
    stop() { detach(); frame.removeAttribute('src'); },
    bindEditor(editor) {
      editor.addEventListener('focusin', mirrorSelector);
      editor.addEventListener('input', mirrorSelector);
    },
    unbindEditor(editor) {
      editor.removeEventListener('focusin', mirrorSelector);
      editor.removeEventListener('input', mirrorSelector);
    }
  };
  }
})();
