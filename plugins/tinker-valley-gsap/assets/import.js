(function () {
  'use strict';

  const form = document.querySelector('#tv-gsap-bulk-import');
  if (!form) return;
  const input = form.querySelector('#tv-gsap-import-files');
  const review = form.querySelector('[data-import-review]');
  const rows = form.querySelector('[data-import-rows]');
  const submit = form.querySelector('[data-import-submit]');
  const labels = Array.isArray(window.TVGSAP_IMPORT?.labels) ? window.TVGSAP_IMPORT.labels : [];

  const escapeHtml = (value) => String(value == null ? '' : value).replace(/[&<>'"]/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[char]));
  const filenameTitle = (filename) => filename.replace(/\.json$/i, '').replace(/[-_]+/g, ' ').replace(/\s+/g, ' ').trim().replace(/\b\w/g, (letter) => letter.toUpperCase()) || 'New Timeline';

  input.addEventListener('change', async () => {
    const files = Array.from(input.files || []);
    rows.innerHTML = '';
    review.hidden = !files.length;
    submit.disabled = true;
    if (!files.length) return;

    const results = await Promise.all(files.map(async (file) => {
      try {
        const decoded = JSON.parse(await file.text());
        if (!decoded || !Array.isArray(decoded.steps)) throw new Error('Not a single-timeline export');
        return {file, valid: true, name: typeof decoded.name === 'string' && decoded.name.trim() ? decoded.name.trim() : filenameTitle(file.name)};
      } catch (_) {
        return {file, valid: false, name: filenameTitle(file.name)};
      }
    }));

    rows.innerHTML = results.map((result, index) => `
      <div class="tv-import-row ${result.valid ? '' : 'has-error'}">
        <div><strong>${escapeHtml(result.file.name)}</strong><span>${result.valid ? 'Ready to import' : 'Invalid timeline JSON'}</span></div>
        <div class="tv-import-fields">
          <label><span>Timeline name</span><input type="text" name="tv_gsap_import_names[${index}]" value="${escapeHtml(result.name)}" ${result.valid ? '' : 'disabled'}></label>
          <fieldset class="tv-import-labels" ${result.valid ? '' : 'disabled'}>
            <legend>Labels</legend>
            ${labels.length ? labels.map((label) => `<label class="tv-import-label-pill" style="--tv-label-color:${escapeHtml(label.color)};--tv-label-text:${escapeHtml(label.textColor)}"><input type="checkbox" name="tv_gsap_import_labels[${index}][]" value="${Number(label.id)}"><span>${escapeHtml(label.name)}</span></label>`).join('') : '<span class="tv-import-no-labels">No labels have been created yet.</span>'}
          </fieldset>
        </div>
      </div>`).join('');
    submit.disabled = results.some((result) => !result.valid);
  });
})();
