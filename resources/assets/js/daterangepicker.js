//
// daterangepicker.js
// Date range inputs, for pages that include the misc/scripts/daterangepicker view
//

import flatpickr from 'flatpickr';
import { Spanish } from 'flatpickr/dist/l10n/es.js';

const SEPARATOR = ' - ';

function presets() {
  const now = new Date();
  const [year, month, day] = [now.getFullYear(), now.getMonth(), now.getDate()];
  const start = (y, m, d) => new Date(y, m, d);
  const end = (y, m, d) => new Date(y, m, d, 23, 59, 59);

  return {
    Hoy: [start(year, month, day), end(year, month, day)],
    Ayer: [start(year, month, day - 1), end(year, month, day - 1)],
    'Últimos 7 Días': [start(year, month, day - 6), end(year, month, day)],
    'Últimos 30 Días': [start(year, month, day - 29), end(year, month, day)],
    'Este mes': [start(year, month, 1), end(year, month + 1, 0)],
    'Mes Anterior': [start(year, month - 1, 1), end(year, month, 0)],
    'Este Año': [start(year, 0, 1), end(year, 11, 31)],
  };
}

function init(input, options) {
  // flatpickr prints a one-day range as a single date, but these inputs always submit both ends
  const writeBothEnds = (dates, value, instance) => {
    if (!dates.length) return;

    const [from, to = from] = dates.map((date) => instance.formatDate(date, instance.config.dateFormat));
    instance.input.value = from + SEPARATOR + to;
  };

  flatpickr(input, {
    ...options,
    mode: 'range',
    locale: { ...Spanish, firstDayOfWeek: 0, rangeSeparator: SEPARATOR },
    defaultDate: input.value ? input.value.split(SEPARATOR) : presets().Hoy,
    onValueUpdate: writeBothEnds,
    onReady: (dates, value, instance) => {
      const list = document.createElement('div');

      list.className = 'd-flex flex-wrap gap-1 p-2';
      Object.entries(presets()).forEach(([label, range]) => {
        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'btn btn-sm btn-white';
        button.textContent = label;
        button.addEventListener('click', () => {
          instance.setDate(range, true);
          instance.close();
        });
        list.append(button);
      });

      instance.calendarContainer.append(list);
      writeBothEnds(dates, value, instance);
    },
  });
}

if (window.nexusDateRange) {
  document
    .querySelectorAll('input[data-toggle="daterangepicker"]')
    .forEach((input) => init(input, window.nexusDateRange));
}
