{{--
    Module-wide list ordering, included once by layouts/app:
    - Every <select> lists its options A → Z (placeholder options with an empty value stay on top;
      option groups are sorted too). Options added later by scripts are re-sorted.
    - Every table header gets sort arrows (▲▼) that sort the rows on the page.
    Opt out with data-no-sort on a <select>, <table> or <th>. Tables that already sort themselves
    (DataTables, or headers with their own sort links) are left alone.
--}}
<style>
    th.hr-sortable { cursor: pointer; user-select: none; white-space: nowrap; }
    th.hr-sortable .hr-sort-icon { opacity: .35; margin-left: .35rem; font-size: .8em; }
    th.hr-sortable.hr-sort-asc .hr-sort-icon, th.hr-sortable.hr-sort-desc .hr-sort-icon { opacity: 1; }
</style>
<script>
(function () {
    const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: 'base' });

    /* ---------- Select boxes: A → Z ---------- */

    function sortChildren(parent) {
        const items = Array.from(parent.children).filter(el => el.tagName === 'OPTION' || el.tagName === 'OPTGROUP');
        const pinned = items.filter(el => el.tagName === 'OPTION' && el.value === '');
        const rest = items.filter(el => !pinned.includes(el));
        rest.sort((a, b) => collator.compare(
            (a.tagName === 'OPTGROUP' ? a.label : a.textContent).trim(),
            (b.tagName === 'OPTGROUP' ? b.label : b.textContent).trim()
        ));
        rest.forEach(el => { if (el.tagName === 'OPTGROUP') sortChildren(el); });
        const ordered = [...pinned, ...rest];
        // Only touch the DOM when the order actually changes.
        if (ordered.some((el, i) => el !== items[i])) {
            ordered.forEach(el => parent.appendChild(el));
        }
    }

    function sortSelect(select) {
        if (select.hasAttribute('data-no-sort')) return;
        const chosen = Array.from(select.options).filter(o => o.selected);
        sortChildren(select);
        if (select.multiple) {
            chosen.forEach(o => { o.selected = true; });
        } else if (chosen.length) {
            chosen[0].selected = true;
        }
    }

    const watcher = new MutationObserver(records => {
        new Set(records.map(r => r.target.closest('select'))).forEach(select => {
            if (select) sortSelect(select);
        });
        watcher.takeRecords(); // drop the moves made by sorting itself
    });

    function prepareSelect(select) {
        if (select._hrPrepared) return;
        select._hrPrepared = true;
        sortSelect(select);
        watcher.observe(select, { childList: true, subtree: true });
    }

    document.querySelectorAll('select').forEach(prepareSelect);
    // Selects added to the page later (modals, dynamic rows)
    new MutationObserver(records => records.forEach(r => r.addedNodes.forEach(node => {
        if (node.nodeType !== 1) return;
        if (node.tagName === 'SELECT') prepareSelect(node);
        node.querySelectorAll && node.querySelectorAll('select').forEach(prepareSelect);
    }))).observe(document.body, { childList: true, subtree: true });

    /* ---------- Tables: sort arrows ---------- */

    function cellValue(row, index) {
        const cell = row.cells[index];
        if (!cell) return '';
        return (cell.getAttribute('data-sort') ?? cell.textContent).replace(/\s+/g, ' ').trim();
    }

    function asNumber(text) {
        const m = text.replace(/,/g, '').match(/^[^\d\-+.]{0,4}\s*([-+]?\d*\.?\d+)\s*(%|days?|day\(s\)|hrs?|hours?|[A-Za-z]{0,3})?$/i);
        return m ? parseFloat(m[1]) : null;
    }

    function asDate(text) {
        if (!/\d{4}/.test(text) || !/^(\d{4}-\d{2}-\d{2}|\d{1,2}[\/.-]\d{1,2}[\/.-]\d{4}|[A-Za-z]{3,9} \d{1,2},? \d{4})/.test(text)) return null;
        const time = Date.parse(text.replace(/(\d{4})\s+(\d{1,2}:\d{2})/, '$1 $2'));
        return isNaN(time) ? null : time;
    }

    function compareColumn(rows, index) {
        const values = rows.map(r => cellValue(r, index));
        const filled = values.filter(v => v !== '' && v !== '-' && v !== 'N/A');
        const kind = filled.length && filled.every(v => asDate(v) !== null) ? 'date'
            : (filled.length && filled.every(v => asNumber(v) !== null) ? 'number' : 'text');
        const key = v => {
            if (v === '' || v === '-' || v === 'N/A') return null;
            return kind === 'date' ? asDate(v) : (kind === 'number' ? asNumber(v) : v);
        };
        return (a, b) => {
            const x = key(cellValue(a, index)), y = key(cellValue(b, index));
            if (x === null || y === null) return x === y ? 0 : (x === null ? 1 : -1); // blanks last
            return kind === 'text' ? collator.compare(x, y) : x - y;
        };
    }

    function prepareTable(table) {
        if (table._hrPrepared || table.hasAttribute('data-no-sort') || table.classList.contains('dataTable')) return;
        const headRow = table.tHead ? table.tHead.rows[table.tHead.rows.length - 1] : null;
        const body = table.tBodies[0];
        if (!headRow || !body) return;
        if (Array.from(headRow.cells).some(th => th.colSpan > 1)) return;
        if (headRow.querySelector('a[href*="sort="], .fa-sort, .fa-sort-up, .fa-sort-down')) return; // sorts on the server
        table._hrPrepared = true;

        Array.from(headRow.cells).forEach((th, index) => {
            const label = th.textContent.trim();
            if (!label || /^actions?$|^الإجراءات$/i.test(label) || th.hasAttribute('data-no-sort') || th.querySelector('input, select, button')) return;
            th.classList.add('hr-sortable');
            th.insertAdjacentHTML('beforeend', '<i class="fas fa-sort hr-sort-icon"></i>');
            th.title = th.title || 'Sort';
            th.addEventListener('click', () => {
                const ascending = !th.classList.contains('hr-sort-asc');
                headRow.querySelectorAll('th.hr-sortable').forEach(other => {
                    other.classList.remove('hr-sort-asc', 'hr-sort-desc');
                    other.querySelector('.hr-sort-icon').className = 'fas fa-sort hr-sort-icon';
                });
                th.classList.add(ascending ? 'hr-sort-asc' : 'hr-sort-desc');
                th.querySelector('.hr-sort-icon').className = 'fas hr-sort-icon ' + (ascending ? 'fa-sort-up' : 'fa-sort-down');

                // Rows spanning the whole table ("No records found") stay at the bottom.
                const rows = Array.from(body.rows);
                const dataRows = rows.filter(r => !(r.cells.length === 1 && r.cells[0].colSpan > 1));
                const compare = compareColumn(dataRows, index);
                dataRows.sort((a, b) => ascending ? compare(a, b) : compare(b, a));
                [...dataRows, ...rows.filter(r => !dataRows.includes(r))].forEach(r => body.appendChild(r));
            });
        });
    }

    // After page scripts (e.g. DataTables) have set themselves up.
    window.addEventListener('load', () => document.querySelectorAll('table').forEach(prepareTable));
})();
</script>
