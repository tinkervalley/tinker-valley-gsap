# GSAP Visual 0.1.0 — staging preview

A standalone Bricks workspace by Tinker Valley. No GSAP Animator dependency or custom post type. Requires PHP 7.4+, Bricks and an administrator with manage_options and unfiltered_html. Only import trusted animation files.

1. On staging, export your Animator library before deactivating Animator. Do not uninstall it. If both plugins are enabled, Visual pauses itself.
2. Install and activate GSAP Visual. Open Edit with Bricks, then **GSAP Visual** at bottom right. The drawer and dock float above the existing canvas.
3. Import single Animator JSON files or an Export All bundle. Imported timelines start as drafts. Save writes the entire library to the site's tvgv_library_v1 option, separately from Bricks Save. Refreshing before saving discards changes.
4. Choose a timeline to edit settings. Click + Animation or a track to inspect it. Pick from canvas replaces the current selector. For scoped targets, type one line per selector, e.g. siblings | .card >> span, h3. Use property: value per line for raw CSS/GSAP settings.
5. Drag a bar to set an absolute position, drag its right edge to change duration. Click or drag the ruler to seek. Reset restores the canvas. Preview is manual; verify scroll, hover and click behavior on the frontend. Bars represent base durations; stagger, repeats and responsive conditions can make the actual sequence longer or shorter.
6. Change On save to publish, keep Enabled checked, then Save. Published timelines are site-wide, so scope selectors to the intended pages. Draft or disable and save to stop playback. Delete takes effect on Save. Export all for a backup.
7. To roll back, deactivate Visual and reactivate Animator. Visual does not read, migrate, or remove previous timeline posts.

This first version does not include automatic updates, a standalone WordPress editor, or native Bricks undo history. Test with your installed Bricks version before production use.
