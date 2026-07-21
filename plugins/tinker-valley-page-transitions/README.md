# Tinker Valley Page Transitions

Requires Tinker Valley GSAP Animator 0.4.2 or newer.

Create and publish transitions under **GSAP Timelines → Page Transitions**. Each transition can filter links by selector and destination URL, exclude selectors, use Bricks screen conditions, and define ordered exit and entry animations.

The extension uses normal WordPress navigation. It stores the selected transition in `sessionStorage`, plays exit animations, follows the link, and plays entry animations on the destination. A timeout guarantees navigation even if an animation or script fails.

Target formats:

```text
clicked | &
trigger | .card-image
document | main
overlay | &
```

Each animation includes an **Exclude transition overlay from this animation** checkbox, enabled by default. Add `.no-transition` to any link that should navigate immediately.
