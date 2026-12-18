export function autocomplete(input, search, choose, commit = () => {}) {
    const wrapper = document.createElement('div');
    wrapper.className = 'suggestion-field';
    const list = document.createElement('div');
    list.id = input.id + '-options';
    list.className = 'suggestion-list';
    list.hidden = true;
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-label', input.labels[0].textContent);
    input.before(wrapper);
    wrapper.append(input, list);
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');
    input.spellcheck = false;

    let rows = [];
    let active = -1;

    function close() {
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        active = -1;
    }

    function show() {
        close();
        rows = search(input.value);
        if (!rows.length) return;

        list.replaceChildren(...rows.map((row, index) => {
            const option = document.createElement('div');
            option.id = list.id + '-' + index;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.textContent = row.name;
            if (row.detail) {
                const detail = document.createElement('small');
                detail.textContent = row.detail;
                option.append(detail);
            }
            option.addEventListener('click', () => select(row));
            return option;
        }));
        const rect = input.getBoundingClientRect();
        const below = (window.visualViewport?.height ?? innerHeight) - rect.bottom;
        list.classList.toggle('open-above', below < 225 && rect.top > below);
        list.hidden = false;
        list.scrollTop = 0;
        input.setAttribute('aria-expanded', 'true');
    }

    function select(row) {
        input.value = row.name;
        commit();
        choose(row);
        close();
    }

    input.addEventListener('input', show);
    input.addEventListener('focus', show);
    input.addEventListener('click', () => { if (list.hidden) show(); });
    input.addEventListener('blur', () => {
        close();
        commit();
    });
    // Keep focus on the input during pointer selection, including taps on the secondary label.
    list.addEventListener('pointerdown', event => event.preventDefault());
    input.addEventListener('keydown', event => {
        if (event.isComposing) return;
        if (event.key === 'Escape' && !list.hidden) {
            event.preventDefault();
            close();
        } else if (event.key === 'Enter' && !list.hidden) {
            event.preventDefault();
            if (active >= 0) select(rows[active]);
            else close();
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (list.hidden) show();
            if (list.hidden) return;
            event.preventDefault();
            if (active >= 0) list.children[active].setAttribute('aria-selected', 'false');
            const down = event.key === 'ArrowDown';
            active = down ? Math.min(active + 1, rows.length - 1) : (active < 0 ? rows.length - 1 : Math.max(0, active - 1));
            const option = list.children[active];
            option.setAttribute('aria-selected', 'true');
            input.setAttribute('aria-activedescendant', option.id);
            option.scrollIntoView({ block: 'nearest' });
        }
    });
    if (document.activeElement === input) show();
}
