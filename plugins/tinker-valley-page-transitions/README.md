# Tinker Valley Page Transitions

Current version: 0.4.2

Requires Tinker Valley GSAP Animator 0.4.2 or newer.

Create and publish transitions under **GSAP Timelines → Page Transitions**. Each transition can filter links by selector and destination URL, exclude selectors, use Bricks screen conditions, and define ordered exit and entry animations.

The editor starts with complete one-click presets. **Blur + fade + lift** animates the current page to a blurred, transparent, slightly raised state; after the destination finishes loading, the new page resolves from blurred, transparent, and slightly lower to its natural position. Overlays are optional and live under advanced options.

Enable **Use custom fade background** to select the color revealed behind page content during the exit and loading gap. By default, the destination’s real background is restored while the page is still hidden, before its entrance begins. **Keep custom color behind new-page entrance** can retain it through the entrance when desired. While the custom color is active, the plugin makes the Bricks `.brx-body` wrapper transparent so independently animated header, content, and footer regions reveal it.

The extension uses normal WordPress navigation. It stores the selected transition in `sessionStorage`, plays exit animations, follows the link, and plays entry animations on the destination. A timeout guarantees navigation even if an animation or script fails.

Target formats:

```text
clicked | &
trigger | .card-image
document | main
overlay | &
```

Each animation includes an **Exclude transition overlay from this animation** checkbox, enabled by default. Add `.no-transition` to any link that should navigate immediately.
