//
// table.js
// Search, sorting and export for `.datatable` tables, on top of List.js
//

import List from 'list.js';

const collator = new Intl.Collator('es', { numeric: true, sensitivity: 'base' });

const text = (cell) => cell.textContent.replace(/\s+/g, ' ').trim();
const sortValue = (cell) => cell.dataset.order ?? cell.dataset.sort ?? text(cell);
const exportValue = (cell) => cell.dataset.exportData ?? text(cell);

function downloadCsv(title, rows) {
  const csv = rows.map((row) => row.map((value) => `"${value.replace(/"/g, '""')}"`).join(',')).join('\r\n');
  const link = document.createElement('a');

  // The BOM makes Excel read the file as UTF-8
  link.href = URL.createObjectURL(new Blob(['﻿', csv], { type: 'text/csv;charset=utf-8' }));
  link.download = `${title}.csv`;
  link.click();
  URL.revokeObjectURL(link.href);
}

function print(title, rows) {
  const win = window.open('', '_blank');
  if (!win) return;

  const doc = win.document;
  const style = doc.createElement('style');
  const heading = doc.createElement('h1');
  const table = doc.createElement('table');

  style.textContent =
    'body { font-family: sans-serif } table { border-collapse: collapse; width: 100% } ' +
    'td { border: 1px solid #ccc; padding: 4px 8px } tr:first-child { font-weight: bold }';
  doc.title = heading.textContent = title;

  rows.forEach((row) => {
    const tr = table.insertRow();
    row.forEach((value) => (tr.insertCell().textContent = value));
  });

  doc.head.append(style);
  doc.body.append(heading, table);
  win.focus();
  win.print();
}

function init(table) {
  const body = table.tBodies[0];
  const headerRow = table.tHead?.rows[table.tHead.rows.length - 1];
  const rows = [...(body?.rows ?? [])];

  if (!headerRow || !rows.length) return;

  // Columns without a heading hold checkboxes or action menus
  const columns = [...headerRow.cells]
    .map((th, index) => ({ th, index, name: `column-${index}` }))
    .filter(({ th }) => text(th));

  const sortValues = new Map(rows.map((row) => [row, [...row.cells].map(sortValue)]));

  rows.forEach((row) => {
    columns.forEach(({ index, name }) => {
      const cell = row.cells[index];
      if (!cell) return;

      cell.classList.add(name);
      cell.dataset.search ??= text(cell);
    });
  });

  columns.forEach(({ th, name }) => {
    const link = document.createElement('a');

    link.href = '#';
    link.className = 'list-sort text-reset';
    link.dataset.sort = name;
    link.append(...th.childNodes);
    link.addEventListener('click', (e) => e.preventDefault());
    th.append(link);
  });

  body.classList.add('list');

  const list = new List(table, {
    page: rows.length,
    sortClass: 'list-sort',
    valueNames: columns.map(({ name }) => ({ name, attr: 'data-search' })),
    sortFunction: (a, b, { valueName }) => {
      const index = Number(valueName.replace('column-', ''));

      return collator.compare(sortValues.get(a.elm)[index] ?? '', sortValues.get(b.elm)[index] ?? '');
    },
  });

  list.on('sortComplete', () => {
    columns.forEach(({ th }) => {
      const { classList } = th.querySelector('.list-sort');

      th.ariaSort = classList.contains('asc') ? 'ascending' : classList.contains('desc') ? 'descending' : 'none';
    });
  });

  list.on('updated', () => {
    if (list.matchingItems.length) return;

    const cell = body.insertRow().insertCell();

    cell.colSpan = headerRow.cells.length;
    cell.className = 'text-center text-muted';
    cell.textContent = 'No se encontraron resultados';
  });

  // Initial order, e.g. data-column-order="5:desc"
  const [column, order = 'asc'] = (table.dataset.columnOrder ?? '0').split(':');

  if (columns.some(({ index }) => index === Number(column))) {
    list.sort(`column-${column}`, { order });
  }

  // Tools
  const tool = (id) => table.closest('.card')?.querySelector(`#${id}`) ?? document.getElementById(id);
  const search = document.createElement('input');

  search.type = 'search';
  search.className = 'form-control form-control-flush search';
  search.placeholder = search.ariaLabel = 'Buscar';
  search.addEventListener('input', () => list.search(search.value));
  tool('table-search-filter')?.append(search);

  const title = table.dataset.exportTitle ?? document.title;
  const exportRows = () =>
    [headerRow, ...list.matchingItems.map(({ elm }) => elm), ...(table.tFoot?.rows ?? [])].map((row) =>
      columns.map(({ index }) => (row.cells[index] ? exportValue(row.cells[index]) : ''))
    );

  const buttons = document.createElement('div');
  const actions = { CSV: downloadCsv, Imprimir: print };

  buttons.className = 'btn-group';
  Object.entries(actions).forEach(([label, action]) => {
    const button = document.createElement('button');

    button.type = 'button';
    button.className = 'btn btn-sm btn-white px-3';
    button.textContent = label;
    button.addEventListener('click', () => action(title, exportRows()));
    buttons.append(button);
  });
  tool('table-export-buttons')?.append(buttons);
}

// `.dataTable` marks tables a host app already handed to DataTables itself
document.querySelectorAll('table.datatable:not(.dataTable)').forEach(init);
