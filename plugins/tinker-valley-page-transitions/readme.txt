=== Tinker Valley Page Transitions ===
Contributors: tinkervalley
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 0.4.11

GSAP page exit and entry animations for Tinker Valley GSAP Animator.

== Changelog ==
= 0.4.11 =
* Select the highest matching semantic version instead of trusting GitHub's release response order.
* Fix Page Transitions updates being hidden when an older release is returned first.

= 0.4.10 =
* Add tagged GitHub releases and automatic update checks.
* Add Enable automatic updates, Disable automatic updates, and Check for updates controls to the Plugins screen.

= 0.4.2 =
* Add a Bridge background color between pages checkbox to the transition editor.
* Add a custom fade background color that remains behind page content during exit and entry.
* Reveal the custom fade color through the Bricks page wrapper when header, content, and footer are animated separately.
* Animate the destination body from the custom fade color back to its normal background over the entrance duration.
* Animate the outgoing body to the custom fade color over the exit duration instead of changing it abruptly.
* Configure the exit background ease and its duration as a percentage of the exit timeline.
* Keep background bridging enabled by default while allowing it to be disabled per transition.

= 0.4.1 =
* Bridge no-overlay transitions with the outgoing page background color to prevent mobile white flashes.
* Apply the bridge color in the destination head before its body is painted, then remove it when entry begins.

= 0.4.0 =
* Add one-click Blur + fade + lift, Simple fade, Fade + slide, and Overlay wipe presets.
* Reorganize the editor around current-page exit and destination-page entry phases.
* Move overlay, native transition, and safety controls into an advanced section.
* Add a configurable page-content target used by quick presets.
* Optionally wait for the destination window load event before starting entry animations.
* Prevent destination content flashes for transitions that do not use an overlay.

= 0.3.0 =
* Add optional native cross-document shared-element transitions.
* Support directly assigned, matching view-transition-name CSS properties.
* Add configurable native duration and easing with GSAP fallback.

= 0.2.3 =
* Lock Safari browser theme color during overlay transitions and restore the destination theme color afterward.

= 0.2.2 =
* Add a Larger than mobile landscape condition for viewports 768px and wider.

= 0.2.1 =
* Fix deleted exit and entry animations being restored or duplicated from defaults.

= 0.2.0 =
* Add a detailed targeting and transition guide to the editor.
* Add an early destination-page cover to eliminate flashes between overlays.

= 0.1.3 =
* Fix reliable saving of overlay exclusion checkboxes.
* Exclude all transition overlay nodes and their descendants from animation targets.

= 0.1.2 =
* Revert exit animations and remove overlays when a page is restored through browser back/forward navigation.

= 0.1.1 =
* Add an animation checkbox to exclude the transition overlay from resolved targets.

= 0.1.0 =
* Initial developer preview.
