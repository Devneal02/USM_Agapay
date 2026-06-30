// scripts/lint-i18n.js
//
// Locale parity lint — compares en.json, tl.json, ceb.json key sets.
// Fails (exit 1) if any locale is missing a key present in another.
//
// Usage: node scripts/lint-i18n.js

import { readFileSync } from 'node:fs';
import { resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = dirname(fileURLToPath(import.meta.url));
const LOCALES_DIR = resolve(__dirname, '../src/locales');
const LOCALE_FILES = ['en.json', 'tl.json', 'ceb.json'];

function loadLocale(file) {
    const path = resolve(LOCALES_DIR, file);
    try {
        return JSON.parse(readFileSync(path, 'utf-8'));
    } catch (err) {
        console.error(`ERROR: Could not load ${path}: ${err.message}`);
        process.exit(1);
    }
}

function flattenKeys(obj, prefix = '') {
    const keys = new Set();
    for (const [key, value] of Object.entries(obj)) {
        const fullKey = prefix ? `${prefix}.${key}` : key;
        if (typeof value === 'object' && value !== null && !Array.isArray(value)) {
            for (const subKey of flattenKeys(value, fullKey)) {
                keys.add(subKey);
            }
        } else {
            keys.add(fullKey);
        }
    }
    return keys;
}

function main() {
    const locales = {};
    const allKeys = new Set();

    for (const file of LOCALE_FILES) {
        const data = loadLocale(file);
        const keys = flattenKeys(data);
        locales[file] = keys;
        for (const k of keys) allKeys.add(k);
    }

    let hasError = false;
    for (const file of LOCALE_FILES) {
        const missing = [...allKeys].filter(k => !locales[file].has(k));
        if (missing.length > 0) {
            console.error(`[FAIL] ${file} is missing ${missing.length} key(s):`);
            for (const k of missing) {
                console.error(`  - ${k}`);
            }
            hasError = true;
        } else {
            console.log(`[PASS] ${file} — ${locales[file].size} keys, all present`);
        }
    }

    if (hasError) {
        console.error('\nLocale parity check FAILED.');
        process.exit(1);
    }

    console.log('\nAll locale files have matching key sets. Good!');
}

main();
