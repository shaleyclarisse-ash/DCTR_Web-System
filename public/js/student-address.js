(() => {
    const url = document.currentScript.dataset.places;
    const sections = document.querySelectorAll('[data-address-prefix]');

    function setup(fields, places) {
        const field = part => fields.elements.namedItem(fields.dataset.addressPrefix + part);
        const tools = fields.querySelector('.address-tools');
        const hint = tools.querySelector('[data-address-hint]');
        const button = tools.querySelector('[data-address-mode]');
        const country = field('country');
        const inputs = ['province', 'city', 'barangay'].map(field);
        const selects = inputs.map(input => {
            const select = document.createElement('select');
            for (const attribute of ['id', 'name', 'aria-invalid', 'aria-describedby']) {
                if (input.hasAttribute(attribute)) select.setAttribute(attribute, input.getAttribute(attribute));
            }
            select.className = input.className.replace('form-control', 'form-select');
            return select;
        });
        const [province, city, barangay] = selects;
        const provinces = Object.keys(places);
        const cities = () => Object.hasOwn(places, province.value) ? places[province.value] : {};

        function options(select, list, placeholder, current = '') {
            select.replaceChildren(new Option(placeholder, ''));
            // Retain saved names and validation input, including older spellings.
            if (current && !list.includes(current)) select.add(new Option(current, current));
            for (const name of list) select.add(new Option(name, name));
            select.value = current;
        }

        function updateBarangays(current = '') {
            const area = cities();
            // Older profiles can use "Digos" or "City of Digos" instead of "Digos City".
            const alternative = city.value.replace(/^City of /i, '') + ' City';
            const key = Object.hasOwn(area, city.value) ? city.value : alternative;
            const names = Object.hasOwn(area, key) ? area[key] : [];
            options(barangay, names, names.length ? 'Select barangay' : 'Choose a city first', current);
        }

        function updateCities(current = '') {
            const names = Object.keys(cities());
            options(city, names, names.length ? 'Select city or municipality' : 'Choose a province first', current);
        }

        province.addEventListener('change', () => {
            updateCities();
            updateBarangays();
            if (province.value && !country.value.trim()) country.value = 'Philippines';
        });
        city.addEventListener('change', () => updateBarangays());

        function setMode(manual) {
            if (manual) {
                selects.forEach((select, index) => {
                    if (!select.isConnected) return;
                    inputs[index].value = select.value;
                    select.replaceWith(inputs[index]);
                });
            } else {
                options(province, provinces, 'Select province', inputs[0].value);
                updateCities(inputs[1].value);
                updateBarangays(inputs[2].value);
                inputs.forEach((input, index) => input.replaceWith(selects[index]));
            }
            hint.textContent = manual ? 'Type the address as it appears on the student’s records.'
                : 'Choose a province, then a city or municipality and barangay.';
            button.textContent = manual ? 'Use Philippine dropdowns' : 'Enter manually';
        }

        button.addEventListener('click', () => setMode(province.isConnected));
        const foreign = country.value.trim() && country.value.trim().toLowerCase() !== 'philippines';
        setMode(Boolean(foreign) || inputs.includes(document.activeElement));
        tools.hidden = false;
    }

    // The text fields remain usable without JavaScript or if the local list fails to load.
    fetch(url)
        .then(response => {
            if (!response.ok) throw new Error('Location directory unavailable');
            return response.json();
        })
        .then(places => sections.forEach(section => setup(section, places)))
        .catch(() => {
            sections.forEach(section => {
                const tools = section.querySelector('.address-tools');
                if (!tools.hidden) return;
                tools.hidden = false;
                tools.querySelector('[data-address-mode]').hidden = true;
                tools.querySelector('[data-address-hint]').textContent = 'The place list is unavailable. Enter the address manually.';
            });
        });
})();
