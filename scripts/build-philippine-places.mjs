// Source: https://github.com/bendlikeabamboo/barangay/tree/v2026.10.12.0/barangay/data
// Run node scripts/build-philippine-places.mjs path/to/barangay_flat.json from the project root.
import { readFileSync, writeFileSync } from 'node:fs';

const rows = JSON.parse(readFileSync(process.argv[2], 'utf8'));
const locations = new Map(rows.map(row => [row.psgc_id, row]));
const parent = row => locations.get(row.parent_psgc_id);

// The PSGC attaches independent cities to regions. Group them by familiar address
// areas so they are reachable through the same province picker as municipalities.
const areas = {
    'City of Angeles': 'Pampanga',
    'City of Bacolod': 'Negros Occidental',
    'City of Baguio': 'Benguet',
    'City of Butuan': 'Agusan del Norte',
    'City of Cagayan De Oro': 'Misamis Oriental',
    'City of Cebu': 'Cebu',
    'City of Davao': 'Davao del Sur',
    'City of General Santos': 'South Cotabato',
    'City of Iligan': 'Lanao del Norte',
    'City of Iloilo': 'Iloilo',
    'City of Isabela': 'Basilan',
    'City of Lapu-Lapu': 'Cebu',
    'City of Lucena': 'Quezon',
    'City of Mandaue': 'Cebu',
    'City of Olongapo': 'Zambales',
    'City of Puerto Princesa': 'Palawan',
    'City of Tacloban': 'Leyte',
    'City of Zamboanga': 'Zamboanga del Sur',
};

function addressArea(city) {
    const area = parent(city);
    if (area.type === 'province') return area.name;
    if (area.psgc_id === '1300000000') return 'Metro Manila';
    if (area.type === 'special_geographic_area') return 'Special Geographic Area (BARMM)';
    if (areas[city.name]) return areas[city.name];
    throw new Error(`Missing address area for ${city.name}`);
}

const places = Object.create(null);
for (const barangay of rows.filter(row => row.type === 'barangay')) {
    let city = parent(barangay);
    if (city.type === 'submunicipality') city = parent(city); // Manila districts
    const province = addressArea(city);
    const name = city.name.replace(/^City of (.+)$/, '$1 City');
    places[province] ??= Object.create(null);
    places[province][name] ??= [];
    places[province][name].push(barangay.name);
}

const { compare } = new Intl.Collator('en-PH', { numeric: true });
const sorted = object => Object.keys(object).sort(compare);
const output = sorted(places).map(province => {
    const cities = places[province];
    const lines = sorted(cities).map(city => {
        const names = cities[city].sort(compare);
        if (names.length !== new Set(names).size) throw new Error(`Duplicate barangay in ${city}`);
        return `    ${JSON.stringify(city)}: ${JSON.stringify(names)}`;
    });
    return `  ${JSON.stringify(province)}: {\n${lines.join(',\n')}\n  }`;
});
writeFileSync('public/data/philippine-places.json', `{\n${output.join(',\n')}\n}\n`);
