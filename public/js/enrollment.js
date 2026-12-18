import { autocomplete } from './autocomplete.js';

const select = document.querySelector('.enrollment-form #student_id');

if (select && !select.disabled) {
    const normalize = text => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
    const students = Array.from(select.options).filter(option => option.value).map(option => {
        const label = option.text.trim();
        const lrn = label.match(/ \((\d{12})\)$/);
        const name = lrn ? label.slice(0, lrn.index) : label;
        const detail = lrn ? 'LRN ' + lrn[1] : 'Student #' + option.value;
        return { id: option.value, name, detail, search: normalize(name + ' ' + detail) };
    });

    const input = document.createElement('input');
    input.type = 'search';
    input.id = 'student-search';
    input.placeholder = 'Search by name or LRN';
    input.autocomplete = 'off';
    input.required = true;
    input.className = 'form-control';
    const initial = students.find(student => student.id === select.value);
    input.value = initial?.name ?? '';
    input.setAttribute('aria-describedby', 'student-search-info');
    if (select.hasAttribute('aria-invalid')) {
        input.classList.add('is-invalid');
        input.setAttribute('aria-invalid', 'true');
        input.setAttribute('aria-describedby', 'student_id-error student-search-info');
    }
    select.before(input);
    select.labels[0].htmlFor = input.id;

    const message = document.createElement('div');
    message.id = 'student-search-info';
    message.className = 'form-text';
    message.setAttribute('role', 'status');
    message.textContent = initial?.detail ?? '';
    select.after(message);

    // Only a confirmed match can supply the ID, including after changing a preselected student.
    input.addEventListener('input', () => {
        select.value = '';
        input.setCustomValidity(input.value ? 'Choose a student from the suggestions.' : '');
    });
    autocomplete(input, value => {
        const terms = normalize(value).split(/[\s,]+/).filter(Boolean);
        const matches = select.value ? students : students.filter(student => terms.every(term => student.search.includes(term)));
        if (!select.value) message.textContent = matches.length ? '' : 'No active student matches this name or LRN.';
        return matches.slice(0, 100);
    }, student => {
        select.value = student.id;
        input.setCustomValidity('');
        message.textContent = student.detail;
    });

    // Keep the original select as both the submitted field and the no-script fallback.
    select.required = false;
    select.hidden = true;
}
