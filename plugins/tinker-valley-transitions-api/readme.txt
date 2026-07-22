=== Tinker Valley Transitions API ===
Contributors: tinkervalley
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 0.1.5

Native cross-document View Transitions for WordPress and Bricks.

== Description ==

Create browser-native page transitions under GSAP Timelines > Transitions API. Match links by selector, destination and screen size; customize outgoing and incoming page snapshots; and map shared elements without intercepting normal navigation.

Supported browsers animate eligible same-origin navigation. Unsupported browsers and ineligible navigation continue normally without animation.

== Changelog ==

= 0.1.5 =
* Add a priority field to every native transition.
* Check transitions from highest to lowest priority and stop at the first matching post.
* Scope shared-element mappings to the transition that won the clicked link.

= 0.1.4 =
* Allow any valid numeric value in opacity, movement, scale, blur, duration, and delay fields.
* Prevent browser step validation from rejecting values such as scale 1.1.

= 0.1.3 =
* Move outgoing and incoming snapshot blend controls into the always-visible main settings panel.

= 0.1.2 =
* Add separate mix-blend-mode controls for outgoing and incoming root snapshots.
* Use normal snapshot blending by default in the Slide preset to avoid Safari's grey blended appearance.

= 0.1.1 =
* Use early root classes for transition selection instead of dynamically modified View Transition Types.
* Improve custom animation compatibility across Safari and iOS Safari versions.

= 0.1.0 =
* Initial release.
* Add blur, fade, slide, and zoom presets.
* Configure opacity, movement, scale, blur, duration, delay, easing, transform origin, and clip path for old and new snapshots.
* Match transitions by link selector, excluded selectors, destination URL, and Bricks-style screen conditions.
* Add shared-element selector and transition-name mappings.
* Support reduced-motion and optional Back/Forward exclusions.
* Optionally wait for a critical destination element using render blocking.
