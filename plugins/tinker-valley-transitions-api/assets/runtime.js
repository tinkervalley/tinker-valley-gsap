(function (window, document) {
  'use strict';

  const configs = window.TVNTA_CONFIG || [];
  if (!configs.length) return;
  const KEY = 'tvnta:navigation';
  let selected = null;
  let currentConfig = null;
  let resolveGsapWait = null;
  let gsapWaitTimer = null;

  const readState = () => {
    try { return JSON.parse(sessionStorage.getItem(KEY) || 'null'); } catch (_) { return null; }
  };
  const className = (config) => `tvnta-transition-${config.id}`;
  const applyClass = (config) => {
    Array.from(document.documentElement.classList).forEach((name) => {
      if (name.startsWith('tvnta-transition-')) document.documentElement.classList.remove(name);
    });
    if (config) document.documentElement.classList.add(className(config));
  };

  // Run during head parsing so the destination has its animation selector before first paint.
  const initialState = readState();
  if (initialState && Date.now() - Number(initialState.time || 0) <= 30000) {
    currentConfig = configs.find((item) => String(item.id) === String(initialState.id)) || null;
    applyClass(currentConfig);
    if (currentConfig?.options?.waitForGsap !== false) {
      window.TVNativeTransitionFinished = new Promise((resolve) => { resolveGsapWait = resolve; });
      window.TVNativeTransitionWaitingForGSAP = true;
      const oldTime = Number(currentConfig.old?.duration || 0) + Number(currentConfig.old?.delay || 0);
      const newTime = Number(currentConfig.new?.duration || 0) + Number(currentConfig.new?.delay || 0);
      gsapWaitTimer = window.setTimeout(() => resolveGsapTransition(), Math.max(oldTime, newTime) * 1000 + 2000);
    }
  }

  function resolveGsapTransition() {
    window.clearTimeout(gsapWaitTimer);
    gsapWaitTimer = null;
    if (resolveGsapWait) resolveGsapWait();
    resolveGsapWait = null;
    window.TVNativeTransitionWaitingForGSAP = false;
  }

  const conditionMatches = (value) => !value || value === 'all' ||
    (value === 'desktop' && matchMedia('(min-width:992px)').matches) ||
    (value === 'aboveMobile' && matchMedia('(min-width:768px)').matches) ||
    (value === 'tabletDown' && matchMedia('(max-width:991px)').matches) ||
    (value === 'mobileDown' && matchMedia('(max-width:767px)').matches) ||
    (value === 'mobilePortrait' && matchMedia('(max-width:477px)').matches);

  function eligible(link, config) {
    if (!link?.href || link.origin !== location.origin || !['http:', 'https:'].includes(link.protocol)) return false;
    if (link.hasAttribute('download') || link.target === '_blank') return false;
    if (link.pathname === location.pathname && link.search === location.search && link.hash) return false;
    if (config.links?.destination && !link.href.includes(config.links.destination)) return false;
    try { if (config.links?.exclude && link.matches(config.links.exclude)) return false; } catch (_) {}
    try { return link.matches(config.links?.selector || 'a[href]'); } catch (_) { return false; }
  }

  function choose(link) {
    return configs.find((config) => config.enabled !== false && conditionMatches(config.condition) && eligible(link, config));
  }

  function saveSelection(config, url) {
    selected = config;
    applyClass(config);
    try {
      sessionStorage.setItem(KEY, JSON.stringify({id:config.id, type:config.type, url, time:Date.now()}));
    } catch (_) {}
  }

  document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button > 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[href]');
    const config = choose(link);
    if (config) saveSelection(config, link.href);
    else selected = null;
  }, {capture:true});

  window.addEventListener('pageswap', (event) => {
    if (!event.viewTransition) return;
    const isTraverse = event.activation?.navigationType === 'traverse';
    const config = selected || (isTraverse ? currentConfig : null);
    if (!config) {
      event.viewTransition.skipTransition();
      return;
    }
    if (config.options?.skipTraverse && isTraverse) {
      event.viewTransition.skipTransition();
      return;
    }
    if (config.options?.reducedMotion !== false && matchMedia('(prefers-reduced-motion: reduce)').matches) {
      event.viewTransition.skipTransition();
      return;
    }
  });

  window.addEventListener('pagereveal', (event) => {
    const state = readState();
    try { sessionStorage.removeItem(KEY); } catch (_) {}
    if (!event.viewTransition || !state || Date.now() - Number(state.time || 0) > 30000) {
      resolveGsapTransition();
      return;
    }
    const config = configs.find((item) => String(item.id) === String(state.id));
    if (!config) {
      resolveGsapTransition();
      return;
    }
    currentConfig = config;
    applyClass(config);
    if (config.options?.reducedMotion !== false && matchMedia('(prefers-reduced-motion: reduce)').matches) {
      event.viewTransition.skipTransition();
    }
    event.viewTransition.finished.then(resolveGsapTransition, resolveGsapTransition);
  });

  window.addEventListener('pageshow', (event) => {
    selected = null;
    if (event.persisted) try { sessionStorage.removeItem(KEY); } catch (_) {}
    if (event.persisted) resolveGsapTransition();
  });

  window.TVNativeTransitions = {
    get configs() { return configs; },
    get selected() { return selected; },
    get current() { return currentConfig; }
  };
})(window, document);
