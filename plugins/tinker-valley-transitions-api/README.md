# Tinker Valley Transitions API

Current version: 0.1.2

A native cross-document View Transitions companion for Tinker Valley's WordPress animation tools. It appears under **GSAP Timelines → Transitions API** and does not require GSAP on the frontend.

The plugin uses `@view-transition { navigation: auto; }`, early document classes, `pageswap`, and `pagereveal`. It never prevents a normal link click. Browsers without cross-document View Transitions simply navigate without animation.

The optional GSAP coordination setting publishes `window.TVNativeTransitionFinished` during destination head parsing. Tinker Valley GSAP Animator uses it to construct load-triggered timelines only after the native transition settles.

## Shared elements

Add a selector and a unique transition name in the editor, or apply `view-transition-name` directly in Bricks. The same name on the outgoing and destination pages connects the captured elements.

For query loops, use a dynamic unique value such as:

```css
view-transition-name: project-{post_id};
```

## Eligibility

Native cross-document transitions require same-origin navigation, opt-in on both pages, and no cross-origin redirect. Downloads, external URLs, reloads and unsupported browsers use ordinary navigation.
