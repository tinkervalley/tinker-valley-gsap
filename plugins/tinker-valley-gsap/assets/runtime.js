(function (window, document) {
  'use strict';

  const gsap = window.gsap;
  if (!gsap) return;

  const ScrollTrigger = window.ScrollTrigger;
  const SplitText = window.SplitText;
  const Flip = window.Flip;
  if (Flip) gsap.registerPlugin(Flip);
  if (ScrollTrigger) gsap.registerPlugin(ScrollTrigger);
  if (SplitText) gsap.registerPlugin(SplitText);

  const registry = new Map();
  const cleanups = [];
  const mediaContexts = [];
  let mutationObserver = null;
  let scanTimer = null;
  let rebuilding = false;
  const configs = Array.isArray(window.TVGSAP_CONFIG) ? window.TVGSAP_CONFIG : [];
  const scopes = new Set(['document', 'trigger', 'eventTarget', 'children', 'directChildren', 'parent', 'closest', 'siblings']);

  function safeQuery(root, selector, all = true) {
    if (!root || !selector) return [];
    try { return all ? Array.from(root.querySelectorAll(selector)) : [root.querySelector(selector)].filter(Boolean); }
    catch (error) { console.warn('[TV GSAP] Invalid selector:', selector, error); return []; }
  }

  function unique(items) { return Array.from(new Set(items.filter(Boolean))); }

  function contextValue(source, property, context) {
    const element = source === 'eventTarget' ? (context.event?.target || context.trigger) : context.trigger;
    if (!element) return '';
    if (property.startsWith('attr:')) return element.getAttribute(property.slice(5)) || '';
    return element.dataset?.[property] ?? element.getAttribute(property) ?? '';
  }

  function expandSelector(selector, context) {
    if (typeof selector !== 'string') return selector;
    let expanded = selector.replace(/\{(trigger|eventTarget)\.([^}]+)\}/g, (_, source, property) => CSS.escape(String(contextValue(source, property, context))));
    expanded = expanded.replace(/(["'])((?:trigger|eventTarget))\.([A-Za-z][\w-]*)\1/g, (_, quote, source, property) => `${quote}${CSS.escape(String(contextValue(source, property, context)))}${quote}`);
    return expanded;
  }

  function resolveDefinition(definition, context) {
    if (typeof definition === 'string') definition = {scope: 'document', selector: definition};
    const scope = scopes.has(definition.scope) ? definition.scope : 'document';
    const selector = expandSelector(definition.selector || '*', context);
    const trigger = context.trigger;
    let targets = [];

    switch (scope) {
      case 'trigger':
        targets = !definition.selector || selector === '&' ? [trigger] : safeQuery(trigger, selector);
        break;
      case 'eventTarget': {
        const target = context.event?.target || trigger;
        targets = !definition.selector || selector === '&' ? [target] : (target.matches?.(selector) ? [target] : safeQuery(target, selector));
        break;
      }
      case 'children': targets = safeQuery(trigger, selector); break;
      case 'directChildren': targets = Array.from(trigger?.children || []).filter((item) => selector === '*' || item.matches(selector)); break;
      case 'parent': {
        const parent = trigger?.parentElement;
        targets = parent && (selector === '*' || parent.matches(selector)) ? [parent] : [];
        break;
      }
      case 'closest': targets = trigger?.closest ? [trigger.closest(selector)].filter(Boolean) : []; break;
      case 'siblings': targets = Array.from(trigger?.parentElement?.children || []).filter((item) => item !== trigger && (selector === '*' || item.matches(selector))); break;
      default: targets = safeQuery(document, selector, definition.all !== false); break;
    }

    if (definition.exclude) {
      const exclude = expandSelector(definition.exclude, context);
      targets = targets.filter((item) => !item.matches(exclude));
    }
    return targets;
  }

  function resolveTargets(definitions, context) {
    const list = Array.isArray(definitions) ? definitions : [definitions || {scope: 'trigger', selector: '&'}];
    return unique(list.flatMap((definition) => resolveDefinition(definition, context)));
  }

  function splitTargets(targets, options, context) {
    if (!options?.enabled || !SplitText) return targets;
    const property = ['chars', 'words', 'lines'].includes(options.target) ? options.target : 'chars';
    const types = new Set(String(options.type || 'words,chars').split(',').map((type) => type.trim()).filter(Boolean));
    // Keep exported configurations resilient when Animate or Mask requests a
    // collection omitted from Split type (for example target lines + words,chars).
    types.add(property);
    if (['chars', 'words', 'lines'].includes(options.mask)) types.add(options.mask);
    const type = Array.from(types).join(',');
    const instances = targets.map((target) => SplitText.create(target, {
      type,
      autoSplit: Boolean(options.autoSplit),
      mask: options.mask || undefined,
      aria: options.aria || 'auto'
    }));
    context.splits.push(...instances);
    return instances.flatMap((instance) => instance[property] || []);
  }

  function normalizeVars(vars) {
    const output = Object.assign({}, vars || {});
    if (output.stagger && typeof output.stagger === 'string' && output.stagger.trim().startsWith('{')) {
      try { output.stagger = JSON.parse(output.stagger); } catch (_) {}
    }
    return output;
  }

  function conditionMatches(condition, matches) {
    return !condition || condition === 'all' || Boolean(matches?.[condition]);
  }

  // One layout owner per grid. Capture the current visual positions before
  // releasing a previous hover, even when its reverse is still running.
  const gridOwners = new WeakMap();
  function addGridFlip(timeline, targets, step, context, position) {
    if (!Flip) { console.warn('[TV GSAP] Flip is unavailable.'); return; }
    const span = Number(step.flipSpan ?? 7);
    const other = Number(step.flipSiblingSpan ?? 3);
    const selector = expandSelector(step.flipSiblings || '', context).trim();
    if (![span, ...(selector ? [other] : [])].every(n => Number.isInteger(n) && n > 0)) return;
    const grids = unique(targets.map(item => item.parentElement));
    const players = grids.map(grid => {
      let animation, saved, previous = 0;
      const release = () => {
        if (gridOwners.get(grid) !== release) return;
        animation.progress(1).kill();
        saved.forEach(([style, key, value, priority]) => style.setProperty(key, value, priority));
        gridOwners.delete(grid);
        animation = saved = null;
      };
      context.gridCleanups.push(release);
      return progress => {
        const reversing = progress < previous;
        previous = progress;
        if (progress <= 0) return release();
        if (!animation) {
          if (reversing) return;
          const items = Array.from(grid.children).filter(item => item instanceof HTMLElement);
          const siblings = selector ? safeQuery(grid, selector) : [];
          const state = Flip.getState(items, {kill: false});
          gridOwners.get(grid)?.();
          saved = [];
          items.forEach(item => {
            const columns = targets.includes(item) ? span : siblings.includes(item) ? other : 0;
            if (!columns) return;
            const style = item.style;
            for (const key of ['grid-column-start', 'grid-column-end']) {
              saved.push([style, key, style.getPropertyValue(key), style.getPropertyPriority(key)]);
            }
            style.gridColumn = 'span ' + columns;
          });
          animation = Flip.from(state, {paused: true, scale: true, duration: 1, ease: 'none'});
          gridOwners.set(grid, release);
        }
        animation.progress(progress);
      };
    });
    const {duration = 0.6, delay = 0, ease = 'power2.out', easeReverse} = step.toVars || {};
    // Drive Flip from the parent playhead, including scrub, seeks and reverse.
    const proxy = {get amount() { return 0; }, set amount(value) {
      players.forEach(render => render(value));
    }};
    timeline.to(proxy, {amount: 1, duration, delay, ease, easeReverse, lazy: false}, position);
  }

  function buildTimeline(config, trigger, event, matches) {
    const context = {trigger, event, splits: [], animationTargets: [], gridCleanups: []};
    const timelineOptions = Object.assign({}, config.timeline || {});
    // Always construct non-scroll timelines while paused so all immediateRender
    // states exist before playback begins. This prevents zero-delay load flicker.
    timelineOptions.paused = config.trigger?.type !== 'scroll';

    if (config.trigger?.type === 'scroll' && ScrollTrigger) {
      timelineOptions.paused = false;
      timelineOptions.scrollTrigger = Object.assign({}, config.scrollTrigger || {}, {
        trigger: (config.scrollTrigger?.triggerSelector ? safeQuery(trigger || document, config.scrollTrigger.triggerSelector, false)[0] : trigger) || config.trigger.selector
      });
    }

    const timeline = gsap.timeline(timelineOptions);
    (config.steps || []).filter((step) => conditionMatches(step.condition, matches)).forEach((step) => {
      let targets = resolveTargets(step.targets, context);
      context.animationTargets.push(...targets);
      const position = step.position === '' || step.position == null ? '>' : step.position;
      if (step.method === 'flipGrid') {
        if (targets.length) addGridFlip(timeline, targets, step, context, position);
        return;
      }
      targets = splitTargets(targets, step.splitText, context);
      if (!targets.length) return;
      const fromVars = normalizeVars(step.fromVars);
      const toVars = normalizeVars(step.toVars);
      if (step.method === 'fromTo') timeline.fromTo(targets, fromVars, toVars, position);
      else if (step.method === 'from') timeline.from(targets, toVars, position);
      else if (step.method === 'set') timeline.set(targets, toVars, position);
      else timeline.to(targets, toVars, position);
    });
    timeline.data = Object.assign({}, timeline.data, {tvGsap: true, configId: config.id, trigger, splits: context.splits, animationTargets: unique(context.animationTargets)});
    timeline.data.releaseGrids = () => context.gridCleanups.forEach(cleanup => cleanup());
    if (config.trigger?.type === 'load') timeline.play();
    return timeline;
  }

  function triggerElements(config) {
    const selector = config.trigger?.selector;
    return selector ? safeQuery(document, selector) : [document.documentElement];
  }

  function bindInteractive(config, trigger, timeline) {
    const type = config.trigger.type;
    const reverse = () => config.trigger.reverseOnLeave && timeline.reverse();
    const play = (event) => { timeline.data.event = event; timeline.play(); };
    const toggle = (event) => { timeline.data.event = event; timeline.reversed() || timeline.progress() === 0 ? timeline.play() : timeline.reverse(); };
    const playThenFollowLink = (event) => {
      if (event.defaultPrevented || event.button > 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      const link = event.target?.closest?.('a[href]') || trigger.closest?.('a[href]') || trigger.querySelector?.('a[href]');
      if (!link || !link.href) { play(event); return; }
      event.preventDefault();
      timeline.data.event = event;
      const destination = link.href;
      const target = link.getAttribute('target') || '_self';
      timeline.eventCallback('onComplete', () => {
        timeline.eventCallback('onComplete', null);
        if (target === '_self') window.location.assign(destination);
        else window.open(destination, target);
      });
      timeline.restart();
    };
    const listeners = [];
    const on = (eventName, handler, options) => { trigger.addEventListener(eventName, handler, options); listeners.push(() => trigger.removeEventListener(eventName, handler, options)); };
    const onElement = (element, eventName, handler, options) => { element.addEventListener(eventName, handler, options); listeners.push(() => element.removeEventListener(eventName, handler, options)); };

    const useHoverClickFallback = () => {
      const fallback = config.trigger.hoverFallback || 'none';
      if (fallback === 'mobileDown') return window.matchMedia('(max-width: 767px)').matches;
      if (fallback === 'tabletDown') return window.matchMedia('(max-width: 991px)').matches;
      if (fallback === 'touch') return window.matchMedia('(hover: none), (pointer: coarse)').matches;
      return false;
    };

    const restart = (event) => { timeline.data.event = event; timeline.restart(); };
    const clickHandler = config.trigger.continueLink ? playThenFollowLink : (config.trigger.clickToggleReverse ? toggle : (config.trigger.clickRestart ? restart : play));
    if (type === 'hover') {
      if (useHoverClickFallback()) on('click', clickHandler);
      else { on('mouseenter', play); on('mouseleave', reverse); }
    }
    else if (type === 'click') { on('click', clickHandler); if (config.trigger.reverseOnLeave) on('mouseleave', reverse); }
    else if (type === 'dblclick') on('dblclick', play);
    else if (type === 'focus') { on('focusin', play); on('focusout', reverse); }
    else if (type === 'custom') on(config.trigger.eventName || 'tv-gsap:play', play);

    const clickCapable = type === 'click' || (type === 'hover' && useHoverClickFallback());
    if (clickCapable && config.trigger.reverseSelector) {
      const reverseSelector = expandSelector(config.trigger.reverseSelector, {trigger, event: null});
      safeQuery(document, reverseSelector).forEach((element) => onElement(element, 'click', (event) => {
        event.preventDefault();
        timeline.reverse();
      }));
    }
    if (clickCapable && config.trigger.clickOutsideReverse) {
      onElement(document, 'click', (event) => {
        // Ignore the activation click even when the trigger sits outside the animated panel.
        if (trigger.contains(event.target)) return;
        const animatedTargets = timeline.data?.animationTargets || [];
        const clickedInsideAnimation = animatedTargets.some((target) => target === event.target || target.contains?.(event.target));
        if (!clickedInsideAnimation) timeline.reverse();
      });
    }
    cleanups.push(...listeners);
    return listeners;
  }

  function register(config) {
    if (config.respectReducedMotion !== false && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
    const media = gsap.matchMedia();
    mediaContexts.push(media);
    media.add({
      desktop: '(min-width: 992px)', aboveMobile: '(min-width: 768px)', tablet: '(min-width: 768px) and (max-width: 991px)',
      tabletDown: '(max-width: 991px)', mobileLandscape: '(min-width: 478px) and (max-width: 767px)',
      mobileDown: '(max-width: 767px)', mobilePortrait: '(max-width: 477px)'
    }, (mediaContext) => {
      const matches = mediaContext.conditions;
      if (!conditionMatches(config.condition, matches)) return;
      const triggers = triggerElements(config);
      if (!triggers.length) { console.warn(`[TV GSAP] No trigger found for “${config.name || config.id}”.`); return; }
      const separate = Boolean(config.trigger?.separate);
      const instances = [];
      const localCleanups = [];

      if (separate) {
        triggers.forEach((trigger) => {
          const timeline = buildTimeline(config, trigger, null, matches);
          instances.push(timeline);
          if (!['load', 'scroll', 'manual'].includes(config.trigger.type)) localCleanups.push(...bindInteractive(config, trigger, timeline));
        });
      } else {
        const timeline = buildTimeline(config, triggers[0], null, matches);
        instances.push(timeline);
        if (!['load', 'scroll', 'manual'].includes(config.trigger.type)) triggers.forEach((trigger) => localCleanups.push(...bindInteractive(config, trigger, timeline)));
      }

      registry.set(String(config.id), instances);
      if (config.name) registry.set(config.name, instances);
      return () => {
        instances.forEach(instance => instance.data.releaseGrids());
        localCleanups.forEach((cleanup) => cleanup());
        registry.delete(String(config.id));
        if (config.name) registry.delete(config.name);
      };
    });
  }

  function init() {
    // Reveal guarded roots and create GSAP's immediateRender states in the same task,
    // before the browser has an opportunity to paint the unanimated state.
    document.documentElement.classList.remove('tv-gsap-loading');
    configs.filter((config) => config && config.enabled !== false).forEach(register);
    startObserver();
    document.dispatchEvent(new CustomEvent('tv-gsap:ready', {detail: {registry}}));
  }

  function nodeContainsTrigger(node) {
    if (!(node instanceof Element)) return false;
    return configs.some((config) => {
      const selector = config.trigger?.selector;
      if (!selector) return false;
      try { return node.matches(selector) || Boolean(node.querySelector(selector)); }
      catch (_) { return false; }
    });
  }

  function startObserver() {
    mutationObserver?.disconnect();
    mutationObserver = new MutationObserver((records) => {
      if (rebuilding || !records.some((record) => Array.from(record.addedNodes).some(nodeContainsTrigger))) return;
      window.clearTimeout(scanTimer);
      scanTimer = window.setTimeout(() => window.TVGSAP.scan(), 120);
    });
    mutationObserver.observe(document.body, {childList: true, subtree: true});
  }

  window.TVGSAP = {
    get(nameOrId, index = 0) { return registry.get(String(nameOrId))?.[index] || null; },
    getAll(nameOrId) { return registry.get(String(nameOrId)) || []; },
    play(nameOrId) { this.getAll(nameOrId).forEach((timeline) => timeline.play()); },
    reverse(nameOrId) { this.getAll(nameOrId).forEach((timeline) => timeline.reverse()); },
    restart(nameOrId) { this.getAll(nameOrId).forEach((timeline) => timeline.restart()); },
    refresh() { if (ScrollTrigger) ScrollTrigger.refresh(); },
    scan() {
      if (rebuilding) return;
      rebuilding = true;
      mutationObserver?.disconnect();
      this.destroy();
      window.requestAnimationFrame(() => {
        init();
        if (ScrollTrigger) ScrollTrigger.refresh();
        rebuilding = false;
        document.dispatchEvent(new CustomEvent('tv-gsap:rescanned'));
      });
    },
    destroy() {
      mutationObserver?.disconnect();
      mutationObserver = null;
      window.clearTimeout(scanTimer);
      mediaContexts.splice(0).forEach((media) => media.revert());
      cleanups.splice(0).forEach((cleanup) => cleanup());
      new Set(registry.values()).forEach((timelines) => timelines.forEach((timeline) => {
        (timeline.data?.splits || []).forEach((split) => split.revert());
        timeline.revert ? timeline.revert() : timeline.kill();
      }));
      registry.clear();
    }
  };

  if (window.TVGSAP_VISUAL_PREVIEW && window.parent !== window) {
    let timelines = [];
    const reset = () => {
      timelines.reverse().forEach((timeline) => {
        timeline.revert();
        timeline.data.releaseGrids();
        timeline.data.splits.forEach((split) => split.revert());
      });
      timelines = [];
    };
    window.TVGSAPPreview = {
      inspect(config, stepIndex, field) {
        const triggers = triggerElements(config);
        const contexts = config.trigger?.separate ? triggers : triggers.slice(0, 1);
        if (field === 'trigger.selector') return triggers;
        if (field === 'trigger.reverseSelector') {
          return unique(contexts.flatMap((trigger) => safeQuery(document, expandSelector(config.trigger.reverseSelector, {trigger}))));
        }
        const step = config.steps?.[stepIndex];
        return step ? unique(contexts.flatMap((trigger) => resolveTargets(step.targets, {trigger}))) : [];
      },
      play(config) {
        reset();
        const triggers = triggerElements(config);
        const matches = {
          desktop: matchMedia('(min-width: 992px)').matches,
          aboveMobile: matchMedia('(min-width: 768px)').matches,
          tablet: matchMedia('(min-width: 768px) and (max-width: 991px)').matches,
          tabletDown: matchMedia('(max-width: 991px)').matches,
          mobileLandscape: matchMedia('(min-width: 478px) and (max-width: 767px)').matches,
          mobileDown: matchMedia('(max-width: 767px)').matches,
          mobilePortrait: matchMedia('(max-width: 477px)').matches
        };
        if (!conditionMatches(config.condition, matches)) return 'The timeline is outside its configured screen size.';
        if (!triggers.length) return 'No trigger matches this page.';
        const manual = {...config, trigger: {...config.trigger, type: 'manual'}};
        const previewTriggers = config.trigger?.separate ? triggers : triggers.slice(0, 1);
        const seenGrids = new Set();
        previewTriggers.forEach((trigger) => {
          if (config.steps?.some(step => step.method === 'flipGrid')) {
            if (seenGrids.has(trigger.parentElement)) return;
            seenGrids.add(trigger.parentElement);
          }
          const timeline = buildTimeline(manual, trigger, null, matches);
          timelines.push(timeline);
          timeline.play();
        });
        return timelines.some((timeline) => timeline.getChildren().length) ? 'Playing unsaved timeline.' : 'No animations match this page and screen size.';
      },
      reverse() { timelines.forEach((timeline) => timeline.reverse()); },
      reset
    };
    return;
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
  else init();
})(window, document);
