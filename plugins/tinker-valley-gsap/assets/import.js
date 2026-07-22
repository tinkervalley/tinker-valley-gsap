(function () {
  'use strict';

  const form = document.querySelector('#tv-gsap-bulk-import');
  if (!form) return;
  const input = form.querySelector('#tv-gsap-import-files');
  const review = form.querySelector('[data-import-review]');
  const rows = form.querySelector('[data-import-rows]');
  const submit = form.querySelector('[data-import-submit]');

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
        <label><span>Timeline name</span><input type="text" name="tv_gsap_import_names[${index}]" value="${escapeHtml(result.name)}" ${result.valid ? '' : 'disabled'}></label>
      </div>`).join('');
    submit.disabled = results.some((result) => !result.valid);
  });
})();
