/**
 * Membuat resources/icons.json berisi ikon (Solar & Tabler) yang dipakai di Blade.
 * Ikon ditampilkan sebagai SVG inline oleh komponen <x-icon>, jadi aplikasi
 * tidak perlu mengambil ikon dari internet (aman untuk CSP dan offline).
 *
 * Dijalankan otomatis sebelum "npm run build" / "npm run dev".
 */
import { readFileSync, readdirSync, statSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { getIconData, iconToSVG } from '@iconify/utils';

const sets = {
    solar: JSON.parse(readFileSync('node_modules/@iconify-json/solar/icons.json', 'utf8')),
    tabler: JSON.parse(readFileSync('node_modules/@iconify-json/tabler/icons.json', 'utf8')),
};

function walk(dir, out = []) {
    for (const f of readdirSync(dir)) {
        const p = join(dir, f);
        if (statSync(p).isDirectory()) walk(p, out);
        else if (p.endsWith('.blade.php') || p.endsWith('.php') || p.endsWith('.js')) out.push(p);
    }
    return out;
}

const files = [...walk('resources/views'), ...walk('resources/js'), ...walk('app')];
const names = new Set();
for (const f of files) {
    for (const m of readFileSync(f, 'utf8').matchAll(/\b(solar|tabler):([a-z0-9-]+)/g)) {
        names.add(`${m[1]}:${m[2]}`);
    }
}

const icons = {};
const missing = [];
for (const name of [...names].sort()) {
    const [prefix, icon] = name.split(':');
    const data = getIconData(sets[prefix], icon);
    if (!data) {
        missing.push(name);
        continue;
    }
    const svg = iconToSVG(data, { height: 'auto' });
    icons[name] = { viewBox: svg.attributes.viewBox, body: svg.body };
}

writeFileSync('resources/icons.json', JSON.stringify(icons));
console.log(`icons.json: ${Object.keys(icons).length} ikon`);
if (missing.length) {
    console.error('Ikon tidak ditemukan: ' + missing.join(', '));
    process.exit(1);
}
