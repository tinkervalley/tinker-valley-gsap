=== Tinker Valley GSAP Animator ===
Contributors: tinkervalley
Tags: gsap, animation, bricks, scrolltrigger, splittext
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.8.12
License: GPLv2 or later

Visual GSAP timelines with scoped selector arrays, independent triggers, ScrollTrigger and SplitText.

== Installation ==

Upload and activate the plugin, then create and publish timelines under GSAP Timelines in wp-admin.

== Changelog ==

= 0.8.12 =
* Search inside scoped animation targets with >> in the editor and on the frontend.

= 0.8.11 =
* Replaced grid-specific fields with Flip using CSS in To properties. Recreate old grid steps before upgrading.

= 0.8.10 =
* Added Flip grid-column span animations for a target and its siblings.

= 0.8.9 =
* Manage timelines in the visual workspace using a dedicated interface.

= 0.8.8 =
* Open a full-width site preview with a collapsible toolbar.
* Access the WordPress timeline list and editor from the preview window and sync unsaved settings for the original timeline.

= 0.8.7 =
* Add a side-by-side site preview with selector highlighting and data attribute inspection.
* Preview, reverse, and reset unsaved timelines on same-origin pages.
* Add a searchable property picker with support for custom properties and CSS variable values.

= 0.8.6 =
* Add Enable automatic updates and Disable automatic updates controls to the Plugins screen.

= 0.8.5 =
* Add tagged GitHub releases and automatic update checks.
* Add a Check for updates action to the WordPress Plugins screen.

= 0.8.4 =
* Assign one or more existing colored labels to each timeline during the pre-import review.
* Preserve per-file label choices when creating imported timeline drafts.

= 0.8.3 =
* Import up to 50 single-timeline JSON files in one batch.
* Preview and edit the name of every selected timeline before importing.
* Prefill names from JSON and fall back to readable names derived from filenames.
* Return to the timeline list with a success notice after multi-file imports.

= 0.8.2 =
* Allow any numeric timeline delay, repeat, and repeat-delay values in the editor.
* Prevent browser validation from blocking saves when imported timing values do not match the old display increments.

= 0.8.1 =
* Replace the folder-oriented workflow with colored timeline labels while preserving the existing taxonomy and assignments.
* Add tag-style label creation and assignment on the timeline edit screen.
* Show colored label pills beside timeline titles and add pill filters above the timeline list.
* Add editable label colors with automatic colors for labels created inline.

= 0.8.0 =
* Add a top-level Import screen that creates and opens a draft timeline directly from JSON.
* Include the timeline name in single-timeline JSON exports.
* Keep older unnamed imports compatible by naming them New Timeline.

= 0.7.4 =
* Add in-editor instructions for generating import JSON with an AI agent.
* Explain how AI can select existing animation hooks or propose semantic gsap-* classes and data attributes.
* Add a one-click button for copying the complete AI generation prompt.

= 0.7.3 =
* Add a comprehensive selector reference and practical recipes inside the timeline editor.
* Document dynamic main-trigger variables in animated targets and reverse selectors.
* Add contextual help beneath the Reverse selector field.

= 0.7.2 =
* Automatically include the selected SplitText animation target and mask in the split type.
* Keep SplitText Type, Animate, and Mask controls synchronized in the editor.

= 0.7.1 =
* Add Restart on every click for repeatable independent open and close timelines.
* Make restart and second-click reversal mutually exclusive in the editor.

= 0.7.0 =
* Change Click triggers to play-only by default instead of reversing on a second click.
* Add a Second click reverses option for Click and hover click/tap fallback triggers.

= 0.6.3 =
* Build page-load timelines completely before playback to prevent zero-delay flicker.

= 0.6.2 =
* Reorganize trigger checkboxes into compact Trigger options and Playback safeguards groups.
* Restore Reverse on leave for all Hover triggers.
* Support pointer-leave reversal for Click triggers when enabled.

= 0.6.1 =
* Make click-outside reversal use the resolved animation targets as its boundary.
* Exempt the activation trigger click when it sits outside the animated target.

= 0.6.0 =
* Show reverse controls only for click-capable triggers.
* Add a reverse selector that reverses a timeline when matching elements are clicked.
* Add click-outside-to-reverse behavior for Click and mobile/touch fallback triggers.

= 0.5.0 =
* Add an early JavaScript-only visibility guard to prevent animation FOUC.
* Add an optional FOUC selector with trigger-selector fallback.

= 0.4.4 =
* Add the timeline delay setting to the visual editor.

= 0.4.3 =
* Add a Larger than mobile landscape condition for viewports 768px and wider.

= 0.4.2 =
* Show the hover fallback control only when Hover is the selected trigger.

= 0.4.1 =
* Add hover-to-click/tap fallback options for mobile, tablet, and touch devices.
* Support play-before-navigation when a hover trigger uses its click fallback.

= 0.4.0 =
* Automatically initialize hover, click, and ScrollTrigger timelines for dynamically loaded query-loop content.
* Add an option to play click animations before continuing to a link destination.
* Add the public TVGSAP.scan() method and tv-gsap:rescanned event.

= 0.3.0 =
* Add Bricks default screen-size conditions to timelines and individual animations.
* Rebuild and clean up responsive animations automatically when breakpoints change.

= 0.2.1 =
* Add persistent collapse and expand controls to animations.
* Add a complete JSON export for all timelines and folder assignments.

= 0.2.0 =
* Rename tweens to animations throughout the editor.
* Add custom animation names, duplication, and reordering controls.
* Add hierarchical folders for organizing timelines.

= 0.1.4 =
* Add dynamic selectors using trigger dataset or attribute values.
* Add detailed scope and selector help to the timeline editor.

= 0.1.3 =
* Add visual ease and reverse-ease selectors to every tween.

= 0.1.2 =
* Support Bricksforge-style quoted string values in tween properties.

= 0.1.1 =
* Fix timeline tween settings not reappearing after save.
* Recover timelines saved by version 0.1.0.

= 0.1.0 =
* Initial developer preview.
