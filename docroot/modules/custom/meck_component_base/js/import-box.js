/**
 * @file
 * The shared "Import from Excel or CSV" file chooser (meck_component_base).
 *
 * The chosen file is read in the browser with SheetJS (bundled in
 * libraries/sheetjs, loaded only after a file is chosen). The text Excel
 * shows in each cell (formatted money and dates, the saved result of a
 * formula) is written, headings included, as tab-separated plain text into
 * the group's paste box ([data-meck-import-paste]). Preview and Import then
 * treat it like a paste: "First row is headings" and column matching happen
 * on the server, the same for every component. Nothing is uploaded.
 */
((Drupal, once) => {
  const MAX_BYTES = 5 * 1024 * 1024;
  let loader = null;

  const loadSheetJs = (src) => {
    if (window.XLSX) {
      return Promise.resolve(window.XLSX);
    }
    if (!loader) {
      loader = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = src;
        script.onload = () => (window.XLSX ? resolve(window.XLSX) : reject(new Error('SheetJS')));
        script.onerror = () => { loader = null; reject(new Error('SheetJS')); };
        document.head.appendChild(script);
      });
    }
    return loader;
  };

  // One cell: plain text on one line, quoted when it starts with a quote.
  const tsvCell = (value) => {
    const text = String(value ?? '').replace(/[\t\r\n\u2028\u2029]+/g, ' ').replace(/\s+/g, ' ').trim();
    return text.startsWith('"') ? `"${text.replace(/"/g, '""')}"` : text;
  };

  // Drop empty rows and trailing empty columns.
  const trimGrid = (rows) => {
    const grid = rows.map((r) => r.map((c) => String(c ?? '').trim())).filter((r) => r.some((c) => c !== ''));
    let width = 0;
    grid.forEach((r) => {
      for (let c = r.length - 1; c >= width; c--) {
        if (r[c] !== '') { width = c + 1; break; }
      }
    });
    return grid.map((r) => Array.from({ length: width }, (_, c) => r[c] ?? ''));
  };

  Drupal.behaviors.meckImportBox = {
    attach(context) {
      once('meck-import', '[data-meck-import]', context).forEach((box) => {
        const group = box.closest('details, fieldset') || box.parentElement;
        const area = group.querySelector('textarea[data-meck-import-paste]');
        const input = box.querySelector('[data-meck-import-file]');
        const sheetItem = box.querySelector('[data-meck-import-sheet-item]');
        const select = box.querySelector('[data-meck-import-sheet]');
        const status = box.querySelector('[data-meck-import-status]');
        const help = input.getAttribute('aria-describedby');
        const maxRows = Number(box.dataset.maxRows) || 200;
        let workbook = null;
        let fileName = '';
        if (!area) {
          return;
        }
        box.hidden = false;

        const say = (message, isError = false) => {
          status.textContent = '';
          status.classList.toggle('meck-import__status--error', isError);
          if (isError) {
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-describedby', `${status.id} ${help}`);
          }
          else {
            input.removeAttribute('aria-invalid');
            input.setAttribute('aria-describedby', help);
          }
          // A short delay makes screen readers announce repeated messages.
          window.setTimeout(() => {
            status.textContent = isError ? `${Drupal.t('Error:')} ${message}` : message;
          }, 50);
        };

        const load = () => {
          const name = select.value || workbook.SheetNames[0];
          const rows = window.XLSX.utils.sheet_to_json(workbook.Sheets[name], { header: 1, raw: false, rawNumbers: false, defval: '', blankrows: false });
          const grid = trimGrid(rows);
          if (!grid.length) {
            say(Drupal.t('Sheet "@sheet" is empty. Choose another sheet or file.', { '@sheet': name }), true);
            return;
          }
          if (grid.length > maxRows + 1) {
            say(Drupal.t('Sheet "@sheet" has @rows rows. A block holds up to @max. Split the rows into two sheets (one per block), then try again. Nothing was loaded.', {
              '@sheet': name, '@rows': grid.length, '@max': maxRows,
            }), true);
            return;
          }
          area.value = grid.map((r) => r.map(tsvCell).join('\t')).join('\n');
          area.dispatchEvent(new Event('input', { bubbles: true }));
          say(Drupal.formatPlural(grid.length, 'Loaded 1 row from sheet "@sheet" of "@name" into the paste box. Select "Preview" to check it.', 'Loaded @count rows from sheet "@sheet" of "@name" into the paste box. Select "Preview" to check them.', {
            '@sheet': name, '@name': fileName,
          }));
        };

        select.addEventListener('change', () => {
          if (workbook) {
            load();
          }
        });

        input.addEventListener('change', async () => {
          workbook = null;
          select.textContent = '';
          sheetItem.hidden = true;
          const file = input.files && input.files[0];
          if (!file) {
            status.textContent = '';
            return;
          }
          fileName = file.name;
          if (!/\.(xlsx|xls|csv)$/i.test(file.name)) {
            say(Drupal.t('"@name" is not an .xlsx, .xls or .csv file. Choose a spreadsheet file.', { '@name': file.name }), true);
            return;
          }
          if (file.size > MAX_BYTES) {
            say(Drupal.t('"@name" is larger than 5 MB. Save only the rows you need in a new file and try again.', { '@name': file.name }), true);
            return;
          }
          say(Drupal.t('Reading "@name"…', { '@name': file.name }));
          try {
            const XLSX = await loadSheetJs(box.dataset.sheetjsSrc);
            if (/\.csv$/i.test(file.name)) {
              const bytes = new Uint8Array(await file.arrayBuffer());
              let text;
              try { text = new TextDecoder('utf-8', { fatal: true }).decode(bytes); }
              catch (e) { text = new TextDecoder('windows-1252').decode(bytes); }
              workbook = XLSX.read(text.replace(/^\uFEFF/, ''), { type: 'string', raw: true });
            }
            else {
              workbook = XLSX.read(await file.arrayBuffer(), { type: 'array', cellFormula: false, cellHTML: false, cellStyles: false, cellText: true, cellDates: false });
            }
          }
          catch (e) {
            workbook = null;
            say(Drupal.t('"@name" could not be read. It may be damaged, password-protected or not a spreadsheet. Open it in Excel, save it as .xlsx or .csv, and try again.', { '@name': file.name }), true);
            return;
          }
          const hidden = (workbook.Workbook && workbook.Workbook.Sheets) || [];
          const names = workbook.SheetNames.filter((n, i) => !(hidden[i] && hidden[i].Hidden));
          if (!names.length) {
            workbook = null;
            say(Drupal.t('"@name" has no visible sheets.', { '@name': file.name }), true);
            return;
          }
          names.forEach((name) => {
            const option = document.createElement('option');
            option.value = name;
            option.textContent = name;
            select.appendChild(option);
          });
          sheetItem.hidden = names.length < 2;
          load();
        });
      });
    },
  };
})(Drupal, once);
