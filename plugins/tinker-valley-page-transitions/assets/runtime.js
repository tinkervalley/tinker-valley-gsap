(function (window, document) {
  'use strict';
  const gsap = window.gsap;
  const configs = window.TVPT_CONFIG || [];
  if (!gsap || !configs.length) return;
  const KEY = 'tvpt:navigation';
  let navigating = false;
  let activeExitTimeline = null;
  let originalBodyBackground = null;

  const condition = (value) => !value || value === 'all' ||
    (value === 'desktop' && matchMedia('(min-width:992px)').matches) ||
    (value === 'aboveMobile' && matchMedia('(min-width:768px)').matches) ||
    (value === 'tabletDown' && matchMedia('(max-width:991px)').matches) ||
    (value === 'mobileDown' && matchMedia('(max-width:767px)').matches) ||
    (value === 'mobilePortrait' && matchMedia('(max-width:477px)').matches);

  const pageColor = () => {
    const html = getComputedStyle(document.documentElement).backgroundColor;
    const body = getComputedStyle(document.body).backgroundColor;
    const isOpaque = (color) => Boolean(color) && color !== 'transparent' && !/^rgba\([^)]*,\s*0(?:\.0+)?\)$/.test(color);
    return isOpaque(html) ? html : isOpaque(body) ? body : '#ffffff';
  };
  const themeColor = () => document.querySelector('meta[name="theme-color"]')?.content || pageColor();
  const releaseThemeColor = () => {
    window.__tvptThemeObserver?.disconnect();
    window.__tvptThemeObserver = null;
    document.querySelectorAll('meta[data-tvpt-original-theme]').forEach((meta) => {
      meta.content = meta.getAttribute('data-tvpt-original-theme') || '';
      meta.removeAttribute('data-tvpt-original-theme');
    });
    document.querySelectorAll('meta[data-tvpt-theme-lock]').forEach((meta) => meta.remove());
  };
  const clearEntryGuard = (keepTransitionBackground = false) => {
    document.documentElement.classList.remove('tvpt-entering', 'tvpt-has-cover', 'tvpt-bridge-background');
    document.documentElement.style.removeProperty('--tvpt-entry-color');
    if (!keepTransitionBackground) {
      document.documentElement.classList.remove('tvpt-transition-background');
      document.documentElement.style.removeProperty('--tvpt-transition-color');
    }
  };
  const clearTransitionBackground = () => {
    document.documentElement.classList.remove('tvpt-transition-background');
    document.documentElement.style.removeProperty('--tvpt-transition-color');
  };
  const customTransitionColor = (config) => config.navigation?.transitionBackground
    ? (config.navigation?.backgroundColor || '#111111')
    : '';
  const addExitBackgroundAnimation = (timeline, config) => {
    const color = customTransitionColor(config);
    if (!color) return;
    originalBodyBackground = document.body.style.backgroundColor;
    const exitDuration = timeline.duration();
    const exitEase = config.navigation?.backgroundExitEase || 'expo.out';
    const durationPercent = Math.min(100, Math.max(1, Number(config.navigation?.backgroundExitDuration) || 100));
    const backgroundDuration = exitDuration * durationPercent / 100;
    if (exitDuration > 0) {
      timeline.to(document.body, {backgroundColor: color, duration: backgroundDuration, ease: exitEase}, 0);
    } else {
      gsap.set(document.body, {backgroundColor: color});
    }
  };
  const restoreSourceBodyBackground = () => {
    if (originalBodyBackground === null) return;
    document.body.style.backgroundColor = originalBodyBackground;
    originalBodyBackground = null;
  };
  const overlay = (config) => {
    let element = document.querySelector('.tvpt-overlay');
    if (!element) {
      element = document.createElement('div');
      element.className = `tvpt-overlay ${config.overlay?.className || ''}`;
      document.body.appendChild(element);
    }
    element.style.background = config.overlay?.color || '#111';
    return element;
  };
  const query = (selector, root = document) => {
    try { return Array.from(root.querySelectorAll(selector)); }
    catch (_) { console.warn('[TV Page Transitions] Invalid selector', selector); return []; }
  };

  function targets(specification, context, excludeOverlay) {
    const divider = String(specification || '').indexOf('|');
    const scope = (divider < 0 ? 'document' : specification.slice(0, divider)).trim();
    const selector = (divider < 0 ? specification : specification.slice(divider + 1)).trim();
    let result;
    if (scope === 'overlay') return [context.overlay].filter(Boolean);
    if (scope === 'clicked' || scope === 'trigger') result = !selector || selector === '&' ? [context.clicked] : query(selector, context.clicked);
    else result = query(selector);
    return excludeOverlay !== false ? result.filter((element) => !element.matches?.('.tvpt-overlay') && !element.closest?.('.tvpt-overlay')) : result;
  }

  function add(timeline, animation, context) {
    const resolved = targets(animation.target, context, animation.excludeOverlay);
    if (!resolved.length) return;
    const position = animation.position === '' ? '>' : animation.position;
    const vars = {...(animation.vars || {})};
    const fromVars = {...(animation.fromVars || {})};
    if (animation.method === 'fromTo') timeline.fromTo(resolved, fromVars, vars, position);
    else if (animation.method === 'from') timeline.from(resolved, vars, position);
    else if (animation.method === 'set') timeline.set(resolved, vars, position);
    else timeline.to(resolved, vars, position);
  }

  function eligible(link, config) {
    if (!link?.href || link.hasAttribute('download') || link.target === '_blank') return false;
    if (config.links?.sameOrigin !== false && link.origin !== location.origin) return false;
    if (link.protocol !== 'http:' && link.protocol !== 'https:') return false;
    if (link.pathname === location.pathname && link.search === location.search && link.hash) return false;
    if (config.links?.destination && !link.href.includes(config.links.destination)) return false;
    try { if (config.links?.exclude && link.matches(config.links.exclude)) return false; } catch (_) {}
    return true;
  }
  function chosen(link) {
    return configs.find((config) => config.enabled !== false && condition(config.condition) && eligible(link, config) && (() => {
      try { return link.matches(config.links?.selector || 'a[href]'); } catch (_) { return false; }
    })());
  }

  document.addEventListener('click', (event) => {
    if (navigating || event.defaultPrevented || event.button > 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[href]');
    const config = chosen(link);
    if (!config) return;
    const nativeSupported = config.native?.enabled && CSS.supports?.('view-transition-name: tvpt-test') && 'onpageswap' in window && 'onpagereveal' in window;
    if (nativeSupported) {
      try {
        sessionStorage.setItem(KEY, JSON.stringify({id:config.id,url:link.href,native:true,nativeDuration:Number(config.native.duration)||0.8,nativeEasing:config.native.easing||'cubic-bezier(.16,1,.3,1)',cover:false,bridgeBackground:config.navigation?.bridgeBackground!==false,pageColor:pageColor(),themeColor:themeColor(),time:Date.now()}));
      } catch (_) {}
      document.documentElement.style.setProperty('--tvpt-native-duration', `${Number(config.native.duration) || 0.8}s`);
      document.documentElement.style.setProperty('--tvpt-native-easing', config.native.easing || 'cubic-bezier(.16,1,.3,1)');
      return;
    }

    event.preventDefault();
    navigating = true;
    const outgoingPageColor = pageColor();
    const outgoingThemeColor = themeColor();
    const transitionColor = customTransitionColor(config);
    const transitionOverlay = config.overlay?.enabled !== false ? overlay(config) : null;
    const context = {clicked: link, overlay: transitionOverlay};
    try {
      sessionStorage.setItem(KEY, JSON.stringify({id:config.id,url:link.href,cover:config.overlay?.enabled!==false,color:config.overlay?.color||'#111111',bridgeBackground:config.navigation?.bridgeBackground!==false,transitionColor,pageColor:outgoingPageColor,themeColor:outgoingThemeColor,time:Date.now()}));
    } catch (_) {}
    const navigate = () => location.assign(link.href);
    const timer = setTimeout(navigate, Number(config.navigation?.timeout) || 2500);
    const timeline = activeExitTimeline = gsap.timeline({onComplete: () => { clearTimeout(timer); navigate(); }});
    (config.exit || []).forEach((animation) => add(timeline, animation, context));
    addExitBackgroundAnimation(timeline, config);
    if (!timeline.duration()) { clearTimeout(timer); navigate(); }
  }, {capture: true});

  function runEntry(config) {
    const transitionOverlay = config.overlay?.enabled !== false ? overlay(config) : null;
    const context = {clicked: document.documentElement, overlay: transitionOverlay};
    let restoreDestinationBody = null;
    const timeline = gsap.timeline({onComplete: () => {
      restoreDestinationBody?.();
      transitionOverlay?.remove();
      clearEntryGuard();
      releaseThemeColor();
    }});
    if (transitionOverlay) gsap.set(transitionOverlay, {scaleY: 1});
    if (config.navigation?.scrollTop) scrollTo(0, 0);
    (config.enter || []).forEach((animation) => add(timeline, animation, context));
    if (customTransitionColor(config)) {
      const body = document.body;
      const transitionColor = customTransitionColor(config);
      const originalInlineBackground = body.style.backgroundColor;
      document.documentElement.classList.remove('tvpt-transition-background');
      const destinationBackground = getComputedStyle(body).backgroundColor;
      body.style.backgroundColor = transitionColor;
      document.documentElement.style.removeProperty('--tvpt-transition-color');
      const entranceDuration = timeline.duration();
      const entranceEase = config.enter?.[0]?.vars?.ease || 'power1.out';
      restoreDestinationBody = () => { body.style.backgroundColor = originalInlineBackground; };
      if (entranceDuration > 0) {
        timeline.to(body, {backgroundColor: destinationBackground, duration: entranceDuration, ease: entranceEase}, 0);
      } else {
        restoreDestinationBody();
        restoreDestinationBody = null;
      }
    } else {
      clearTransitionBackground();
    }
    requestAnimationFrame(() => clearEntryGuard(true));
    if (!timeline.duration()) { transitionOverlay?.remove(); clearEntryGuard(); releaseThemeColor(); }
  }

  function enter() {
    let state;
    try { state = JSON.parse(sessionStorage.getItem(KEY) || 'null'); sessionStorage.removeItem(KEY); } catch (_) {}
    if (!state) { clearEntryGuard(); releaseThemeColor(); return; }
    if (state.native) { clearEntryGuard(); setTimeout(releaseThemeColor, (Number(state.nativeDuration) || 0.8) * 1000 + 150); return; }
    const config = configs.find((item) => String(item.id) === String(state.id));
    if (!config) { clearEntryGuard(); releaseThemeColor(); return; }
    if (config.navigation?.waitForLoad && document.readyState !== 'complete') window.addEventListener('load', () => runEntry(config), {once: true});
    else runEntry(config);
  }

  window.addEventListener('pageshow', (event) => {
    if (!event.persisted && !navigating) return;
    navigating = false;
    try { sessionStorage.removeItem(KEY); } catch (_) {}
    clearEntryGuard();
    restoreSourceBodyBackground();
    releaseThemeColor();
    if (activeExitTimeline) {
      activeExitTimeline.revert();
      activeExitTimeline.kill();
      activeExitTimeline = null;
    }
    document.querySelectorAll('.tvpt-overlay').forEach((element) => element.remove());
  });

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enter, {once: true});
  else enter();
  window.TVPageTransitions = {
    get configs() { return configs; },
    cancel() { navigating = false; try { sessionStorage.removeItem(KEY); } catch (_) {} }
  };
})(window, document);
