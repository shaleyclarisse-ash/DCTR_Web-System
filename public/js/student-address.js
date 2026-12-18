import { autocomplete } from './autocomplete.js';

(() => {
    const url = document.querySelector('script[data-places]').dataset.places;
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
