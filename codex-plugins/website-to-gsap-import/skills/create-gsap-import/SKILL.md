---
name: create-gsap-import
description: Inspect a live website's markup and rendered visual design, then create one or more strict single-timeline JSON import files for the WordPress plugin Tinker Valley GSAP Animator. Use when a user supplies a website address and asks for GSAP animation ideas, animation imports, timeline JSON, hero or section reveals, scroll effects, menus, hovers, or other motion based on the page.
---

# Create GSAP Import

Turn a website address into restrained, design-aware animation imports that are ready for Tinker Valley GSAP Animator.

## Required input

Require a page URL. Infer the desired animation area from the request. If no area is named, inspect the full page and create a small coherent set of timelines for the most meaningful interactions; keep every output file to one timeline.

## Inspect the live page

Use the installed Browser capability and follow its own skill instructions before controlling a browser. A rendered visual inspection is mandatory; source HTML or a text-only fetch is not sufficient.

1. Open the exact URL and wait for the principal page content, fonts, and images to settle.
2. Inspect at a representative desktop viewport and a narrow mobile viewport.
3. Capture screenshots of the initial viewport and relevant lower sections.
4. Inspect the DOM around proposed triggers and targets. Record tag names, classes, IDs, `data-*` attributes, hierarchy, repeated instances, and interactive state attributes such as `aria-expanded`.
5. Check whether the page already loads GSAP or has meaningful motion. Avoid duplicating or conflicting with existing animation.
6. Note the visual language: layout rhythm, typography, image treatment, contrast, density, breakpoint changes, and interaction cues.

Do not infer selectors from screenshots. Confirm every selector against the live DOM and confirm how many elements it matches in each relevant viewport or state.

## Design the motion

Make the motion feel native to the page. Prefer a few purposeful effects over animating everything.

- Use reveal direction and distance that follow the layout's visual flow.
- Keep common reveals around 0.5-1.2 seconds and stagger related items subtly.
- Use `expo.out`, `power2.out`, or similarly restrained eases unless the brand clearly calls for something more expressive.
- Preserve readability and interaction. Do not animate essential controls into unusable states.
- Avoid large parallax, excessive pinning, layout-thrashing properties, and simultaneous effects without a clear design reason.
- Keep `respectReducedMotion` true.
- Use SplitText only when it materially supports the typography. Use `autoSplit` for responsive line splitting.
- Use `preventFouc` only when the initial hidden state would otherwise flash, and provide the narrowest suitable `foucSelector`.

## Choose selectors

Prefer, in order:

1. Existing semantic `gsap-*` classes.
2. Stable relationship-oriented `data-*` attributes.
3. Stable semantic classes or IDs verified in the DOM.
4. Short structural selectors only when they are demonstrably durable.

Never base imports on generated-looking IDs, hashed utility classes, deep descendant chains, `nth-child`, visible text, or styling-only classes likely to change.

If durable hooks are missing, create a companion selector plan named `<page-slug>-selector-plan.md`. Specify each semantic `gsap-*` class or `data-*` attribute, the exact element receiving it, and why it is needed. Generate JSON with those proposed selectors only when the user asked the plugin to decide the implementation or to create the files directly; otherwise stop after the plan and ask for confirmation.

For repeated triggers or dynamic attribute relationships, use placeholders such as `{trigger.menuOpen}` and set `trigger.separate` to true.

## Create files

Save outputs in the user's current workspace unless they request another location. Name each import `<page-slug>-<interaction>-timeline.json`. Never combine multiple timelines in one file. Do not overwrite an existing file without preserving the existing work or receiving confirmation.

Each JSON file must use the canonical schema in [timeline-schema.md](references/timeline-schema.md). Treat that reference as authoritative.

When creating several files, keep their motion vocabulary consistent. Common file divisions include page load, section scroll reveal, menu interaction, accordion interaction, and hover interaction.

## Validate before delivery

For every JSON file:

1. Parse it with a real JSON parser.
2. Confirm the root is an object, `name` is a non-empty string and the first field, and `steps` is a non-empty array.
3. Confirm every required root, trigger, timeline, scrollTrigger, step, target, and SplitText field exists.
4. Confirm all condition, trigger type, method, scope, hover fallback, and SplitText enum values are allowed.
5. Confirm every selector is a string and each selector matches the intended live element, unless it is explicitly listed as a proposed hook in the selector plan.
6. Confirm numbers and booleans are JSON primitives, not strings.
7. Confirm there are no comments, functions, `undefined`, `NaN`, Markdown fences, or trailing commas.
8. Confirm `clickToggleReverse` and `clickRestart` are not both true.
9. Confirm `set` steps omit duration and `from` steps keep `fromVars` empty.

Report the created files, the visual rationale in a few sentences, and any required markup hooks. If the user explicitly asks for raw JSON only, return exactly one JSON object and no surrounding text.
