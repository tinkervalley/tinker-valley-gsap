# Tinker Valley Page Transitions

Current version: 0.4.2

Requires Tinker Valley GSAP Animator 0.4.2 or newer.

Create and publish transitions under **GSAP Timelines → Page Transitions**. Each transition can filter links by selector and destination URL, exclude selectors, use Bricks screen conditions, and define ordered exit and entry animations.

The editor starts with complete one-click presets. **Blur + fade + lift** animates the current page to a blurred, transparent, slightly raised state; after the destination finishes loading, the new page resolves from blurred, transparent, and slightly lower to its natural position. Overlays are optional and live under advanced options.

Enable **Use custom fade background** to add automatic body-background animations at position `0` in both timelines. The exit uses its own configurable ease and duration percentage; `expo.out` at `100%` reaches the chosen color early without an abrupt change, while a value such as `40%` physically completes it sooner. The entrance animates from that color back to the destination’s computed background using the entrance duration and ease, then restores the destination’s original inline body style.

## Updates and releases

Tags matching `page-transitions-v{version}` automatically create a GitHub release with an installable `tinker-valley-page-transitions.zip` asset. The tag version must match `TVPT_VERSION`. The Plugins screen includes a **Check for updates** action, matching the Tinker Valley Content Dashboard updater workflow.

Because the GitHub repository is private, add a read-only GitHub token to `wp-config.php` on sites that should receive automatic updates:

```php
define( 'TV_GITHUB_TOKEN', 'github_pat_your_read_only_token' );
```

The token needs read access to repository contents. It is used only for GitHub release checks and release-asset downloads. It can alternatively be supplied with the `tv_github_updater_token` WordPress filter.

The extension uses normal WordPress navigation. It stores the selected transition in `sessionStorage`, plays exit animations, follows the link, and plays entry animations on the destination. A timeout guarantees navigation even if an animation or script fails.

Target formats:

```text
clicked | &
trigger | .card-image
document | main
overlay | &
```

Each animation includes an **Exclude transition overlay from this animation** checkbox, enabled by default. Add `.no-transition` to any link that should navigate immediately.
