// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Tracking table: follow the levels being changed and send only those.
 *
 * @module     local_competencycert/grid
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const part = (root, name) => root.querySelector(`[data-cc="${name}"]`);

/**
 * Does the row meet the rule of the pathway? Also updates the number of competencies mastered.
 *
 * @param {HTMLElement} row
 * @param {Number} needed
 * @returns {Boolean}
 */
const updateRow = (row, needed) => {
    let achieved = 0;
    let missing = 0;
    row.querySelectorAll('select[data-name]').forEach((select) => {
        const ok = 'ok' in select.selectedOptions[0].dataset;
        select.classList.toggle('border-success', ok);
        select.classList.toggle('bg-success-subtle', ok);
        achieved += ok ? 1 : 0;
        missing += !ok && select.dataset.required === '1' ? 1 : 0;
    });
    part(row, 'achieved').textContent = achieved;
    const eligible = missing === 0 && needed > 0 && achieved >= needed;
    part(row, 'eligible')?.classList.toggle('d-none', !eligible);
    part(row, 'inprogress')?.classList.toggle('d-none', eligible);
    return eligible;
};

/**
 * Start.
 */
export const init = () => {
    const form = document.getElementById('cc-grid');
    const table = document.querySelector('#cc-levels table');
    if (!form || !table) {
        return;
    }
    const needed = Number(table.dataset.needed);
    const issue = part(form, 'issueall');
    let dirty = false;

    table.addEventListener('change', (e) => {
        const select = e.target.closest('select[data-name]');
        if (!select) {
            return;
        }
        if (select.value === select.dataset.value) {
            select.removeAttribute('name');
        } else {
            select.name = select.dataset.name;
        }
        const row = select.closest('tr');
        const status = part(row, 'eligible');
        const before = status && !status.classList.contains('d-none');
        const after = updateRow(row, needed);
        if (issue && status && row.dataset.group === '1' && before !== after) {
            const ready = part(issue, 'ready');
            ready.textContent = Number(ready.textContent) + (after ? 1 : -1);
            issue.disabled = ready.textContent === '0';
        }
        dirty = table.querySelector('select[name]') !== null;
        part(form, 'save').disabled = !dirty;
        part(form, 'unsaved').classList.toggle('d-none', !dirty);
    });

    form.addEventListener('submit', () => {
        dirty = false;
    });
    window.addEventListener('beforeunload', (e) => {
        if (dirty) {
            e.preventDefault();
        }
    });
};
