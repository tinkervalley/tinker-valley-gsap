# GSAP Visual 0.1.5 — staging preview

A standalone Bricks workspace by Tinker Valley. No GSAP Animator dependency or custom post type. Requires PHP 7.4+, Bricks and an administrator with manage_options and unfiltered_html. Only import trusted animation files.

1. On staging, export your Animator library before deactivating Animator. Do not uninstall it. If both plugins are enabled, Visual pauses itself.
2. Install and activate GSAP Visual. Open Edit with Bricks, then choose the **GSAP Visual** timeline icon in the top toolbar. The sidebar covers the Bricks panel and follows its width. The timeline floats over the bottom of the canvas.
3. Import single Animator JSON files or an Export All bundle. Imported timelines start as drafts. Save writes the entire library to the site's tvgv_library_v1 option, separately from Bricks Save. Refreshing before saving discards changes.
4. Choose a timeline to edit settings. Click + Animation or a track to inspect it. Choose a scope for each target, e.g. siblings with selector .card >> span, h3. Pick from canvas changes that row to document scope. Open Scopes & data selectors for a nested menu walkthrough. Use Custom for unlisted properties or eases. SplitText derives its types from Animate and Mask.
5. Drag a bar to set an absolute position, drag its right edge to change duration. Click or drag the ruler to seek. Reset restores the canvas. Preview is manual; verify scroll, hover and click behavior on the frontend. Bars represent base durations; stagger, repeats and responsive conditions can make the actual sequence longer or shorter.
6. Change On save to publish, keep Enabled checked, then Save. Published timelines are site-wide, so scope selectors to the intended pages. Draft or disable and save to stop playback. Delete takes effect on Save. Export all for a backup.
7. To roll back, deactivate Visual and reactivate Animator. Visual does not read, migrate, or remove previous timeline posts.

The title-bar **Live** switch runs enabled published timelines plus the selected timeline (including unsaved drafts) in the builder canvas. It starts off on each open. Edits restart the preview after a short pause. Links do not navigate in live mode. Turn it off, close the workspace, pick an element, reset, play or scrub to leave live mode. The switch never publishes edits.

Manual hover previews animate the first matching trigger to simulate a single pointer. Only enable SplitText on text animations: enabling it on a layout animation applies the layout properties to generated text fragments instead of the original card.

## Updates

Install 0.1.4 manually over older versions. With Visual active, open Plugins, click Check for updates and use WordPress's Enable auto-updates control if desired. No GitHub token is required. Visual only reads stable visual-vX.Y.Z releases containing gsap-visual.zip, independently of Animator and Page Transitions.

To release, update the plugin header and VERSION constant, then push a matching visual-vX.Y.Z tag from the gsap-visual branch. The release workflow packages this plugin only.

This version does not include a standalone WordPress editor or native Bricks undo history. Test with your installed Bricks version before production use.
