# Tinker Valley GSAP Animator

## Updates and releases

Tags matching `gsap-v{version}` automatically create a GitHub release containing an installable `tinker-valley-gsap.zip`. The tag version must match `TV_GSAP_VERSION`.

The WordPress Plugins screen includes **Enable automatic updates**, **Disable automatic updates**, and **Check for updates** actions. Each plugin stores its own automatic-update preference. The public repository requires no token or additional configuration.

Current version: 0.8.12

## Flip

For flip, use toVars for destination CSS (camelCase or kebab-case, include units) and duration, delay, ease, easeReverse. Flip animates layout position and size, not colors. Adjacent flip steps joined with < share the first step’s timing and one layout measurement. Example: trigger | & with gridColumn: span 7, then siblings | .product-type-card with gridColumn: span 3 at <.

Use separate hover triggers and reverse on leave for a 16-column grid with four cards initially spanning four columns each. Only use this example at breakpoints with that layout. Flip scales content during motion. Use a separate .to() for color or opacity. Old grid-only steps must be recreated.

A WordPress animation builder for GSAP 3.15+, designed around Bricks workflows but usable with any frontend markup.

## Features

- `.to()`, `.from()`, `.fromTo()`, and `.set()` timeline steps
- `easeReverse`, duration, delay, repeat, yoyo, stagger, labels, and GSAP timeline positions
- Page-load, hover, click, double-click, focus, custom-event, manual, and ScrollTrigger timelines
- Independent timelines for repeated triggers (“Handle triggers separately”)
- Flexible selector arrays with document, trigger, event-target, child, parent, closest, and sibling scopes
- ScrollTrigger start/end, toggle actions, scrub, pin, and markers
- SplitText characters, words, lines, masks, and responsive auto-splitting
- Bricks nestable **TV GSAP Anchor** element
- Top-level JSON import that creates a named draft timeline, editor import/export, and reduced-motion preference handling
- Automatic initialization for AJAX and query-loop content
- `[tv_gsap_anchor]` shortcode and public JavaScript control API
- Colored timeline labels with quick pill filters for organizing large animation libraries

## Installation

1. Zip this directory or use the included release ZIP.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**.
3. Activate **Tinker Valley GSAP Animator**.
4. Open **GSAP Timelines → Add Timeline**.
5. Configure the trigger, add one or more tweens, then publish the timeline.

To create timelines directly from JSON files, open **GSAP Timelines → Import**. Select one or many files, review or override each timeline name, assign one or more colored labels per file, and import them as separate drafts. Names are prefilled from the root `name` field; unnamed imports receive a readable name based on their filename. A single import opens immediately for editing, while batch imports return to the timeline list.

Only published timelines load on the frontend. GSAP, ScrollTrigger, and SplitText 3.15.0 are bundled, so the frontend does not depend on a third-party CDN.

## Flexible selector format

Add one target per line in a tween:

```text
trigger | &
children | .card__icon
closest | .card
document | .site-decoration
siblings | .card | exclude: .is-disabled
siblings | .product-type-card >> span, h3
closest | .section >> .card >> h3 | exclude: .muted
```

Available scopes:

- `document`: matches from the document root
- `trigger`: the bound trigger itself (`&`) or descendants
- `eventTarget`: the event target itself (`&`) or descendants
- `children`: any matching descendant of the bound trigger
- `directChildren`: matching immediate children
- `parent`: the trigger's parent when it matches
- `closest`: closest matching ancestor, including the trigger
- `siblings`: matching siblings other than the trigger

Use `>>` in any animation target to search inside each match. Both `span` and `h3` in the example are limited to the matched sibling cards. Chain searches if needed. Exclusions apply to final matches. Trigger and reverse selectors still use plain CSS.

When **Handle triggers separately** is enabled, every matching trigger receives its own timeline and local selector context.

Dynamic trigger values work in both animation targets and the **Reverse selector**. For example, a trigger with `data-menu-open="products"` can use:

```text
document | [data-menu="{trigger.menuOpen}"]
```

and this reverse selector:

```text
[data-menu-close="{trigger.menuOpen}"]
```

## Tween properties

Properties use one `name: value` per line. Numbers, booleans, JSON arrays, and JSON objects are converted automatically.

```text
x: 80
autoAlpha: 0
duration: 0.8
ease: power3.out
easeReverse: power2.in
stagger: {"each":0.06,"from":"center"}
```

## Manual API

Use the timeline's WordPress title or numeric post ID:

```js
TVGSAP.play('Menu animation');
TVGSAP.reverse('Menu animation');
TVGSAP.restart('Menu animation');

const first = TVGSAP.get('Menu animation');
const allIndependentInstances = TVGSAP.getAll('Card hover');
```

The document emits `tv-gsap:ready` after timeline registration.

## Shortcode

```text
[tv_gsap_anchor name="hero" tag="section" class="hero-animation"]Content[/tv_gsap_anchor]
```

This renders a `data-tv-gsap="hero"` attribute that can be selected with `[data-tv-gsap="hero"]`.

## Accessibility

SplitText uses GSAP's automatic ARIA handling. For motion-sensitive experiences, create a reduced-motion alternative in CSS or conditionally disable the timeline before publishing. A visual breakpoint/condition editor is planned for a later release.
