(() => {
    const url = document.currentScript.dataset.places;
    const sections = document.querySelectorAll('[data-address-prefix]');
    const normalize = value => value.normalize('NFD').replace(/\p{M}/gu, '').trim().toLowerCase();
    const cityKey = name => normalize(name).replace(/^city of | city$/g, '');

    // Build one index for both address sections. Keep display names intact for saving.
    function directory(places) {
        const province = [];
        const city = [];
        const barangay = [];
        for (const [area, towns] of Object.entries(places)) {
            const provinceKey = normalize(area);
            province.push({ name: area, key: provinceKey });
            for (const [town, names] of Object.entries(towns)) {
                const location = { province: area, provinceKey, city: town, cityKey: cityKey(town) };
                city.push({ ...location, name: town, key: normalize(town), detail: area, context: provinceKey });
                const detail = town + ', ' + area;
                const context = normalize(town + ' ' + area);
                for (const name of names) {
                    barangay.push({ ...location, name, key: normalize(name), detail, context });
                }
            }
        }
        return { province, city, barangay };
    }

    function matches(rows, value, province, city) {
        const query = normalize(value).replace(/[,\s]+/g, ' ').trim();
        const words = query.split(' ');
        const prefix = [];
        const other = [];
        const exact = [];
        for (const row of rows) {
            if (province && row.provinceKey !== province) continue;
            if (city && row.cityKey !== city) continue;
            if (row.key === query) exact.push(row);
            else if (row.key.startsWith(query)) prefix.push(row);
            else if (row.key.includes(query)) other.push(row);
            // A second place name disambiguates searches such as "Zone 1, Digos".
            else if (row.context && words.length > 1 && row.key.includes(words[0])
                && words.every(word => row.key.includes(word) || row.context.includes(word))) other.push(row);
            if (!query && prefix.length === 100) break;
        }
        // Keep local lists browsable but avoid adding thousands of options to the page.
        return exact.concat(prefix, other).slice(0, 100);
    }

    function autocomplete(input, search, choose, commit = () => {}) {
        const wrapper = document.createElement('div');
        wrapper.className = 'address-search';
        const list = document.createElement('div');
        list.id = input.id + '-options';
        list.className = 'address-suggestions';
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
        // Keep focus on the input during pointer selection, including taps on the location detail.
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

    function setup(fields, places) {
        const field = part => fields.elements.namedItem(fields.dataset.addressPrefix + part);
        const province = field('province');
        const city = field('city');
        const barangay = field('barangay');
        const country = field('country');
        let lastProvince = normalize(province.value);
        let lastCity = cityKey(city.value);

        function choose(row) {
            if (row.province) province.value = row.province;
            if (row.city) city.value = row.city;
            if (!country.value.trim()) country.value = 'Philippines';
            lastProvince = normalize(province.value);
            lastCity = cityKey(city.value);
        }

        // Clear dependent fields only after an actual change, never mid-keystroke.
        autocomplete(province, value => matches(places.province, value), choose, () => {
            const next = normalize(province.value);
            if (lastProvince && next !== lastProvince) {
                city.value = barangay.value = lastCity = '';
            }
            lastProvince = next;
        });
        autocomplete(city, value => matches(places.city, value, normalize(province.value)), choose, () => {
            const next = cityKey(city.value);
            if (lastCity && next !== lastCity) barangay.value = '';
            lastCity = next;
        });
        autocomplete(barangay, value => matches(places.barangay, value, normalize(province.value), cityKey(city.value)), choose);
        fields.querySelector('.address-hint').hidden = false;
    }

    fetch(url)
        .then(response => {
            if (!response.ok) throw new Error('Location directory unavailable');
            return response.json();
        })
        .then(directory)
        .then(places => sections.forEach(section => setup(section, places)))
        .catch(() => {
            for (const section of sections) {
                const hint = section.querySelector('.address-hint');
                hint.textContent = 'Suggestions are unavailable. You can still type the address.';
                hint.hidden = false;
            }
        });
})();
