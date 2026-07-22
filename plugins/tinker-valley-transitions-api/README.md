# Tinker Valley Transitions API

Current version: 0.1.5

A native cross-document View Transitions companion for Tinker Valley's WordPress animation tools. It appears under **GSAP Timelines → Transitions API** and does not require GSAP on the frontend.

The plugin uses `@view-transition { navigation: auto; }`, early document classes, `pageswap`, and `pagereveal`. It never prevents a normal link click. Browsers without cross-document View Transitions simply navigate without animation.

Published transitions are checked from highest to lowest numeric priority. The first matching transition wins and matching stops, so a specific high-priority CTA does not need to be excluded from a general low-priority link transition.

Shared-element mappings are scoped to the winning transition. A shared element configured on a specific CTA transition is not assigned a transition name when another transition handles the link.

Outgoing and incoming snapshots have independent mix-blend-mode controls. Choose **normal** to disable Safari's default snapshot blending, or retain **Browser default** for the browser-managed crossfade appearance.

## Shared elements

Add a selector and a unique transition name in the editor, or apply `view-transition-name` directly in Bricks. The same name on the outgoing and destination pages connects the captured elements.

For query loops, use a dynamic unique value such as:

```css
view-transition-name: project-{post_id};
```

## Eligibility

Native cross-document transitions require same-origin navigation, opt-in on both pages, and no cross-origin redirect. Downloads, external URLs, reloads and unsupported browsers use ordinary navigation.
