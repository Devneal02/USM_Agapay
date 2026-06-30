const fs = require('fs');
const path = require('path');

const srcDir = path.join(__dirname, 'usm-agapay-frontend', 'src');
const enJsonPath = path.join(srcDir, 'locales', 'en.json');
const enData = JSON.parse(fs.readFileSync(enJsonPath, 'utf8'));

// Flatten en.json
const flattenObj = (ob) => {
    let result = {};
    for (const i in ob) {
        if ((typeof ob[i]) === 'object' && !Array.isArray(ob[i])) {
            const temp = flattenObj(ob[i]);
            for (const j in temp) {
                result[i + '.' + j] = temp[j];
            }
        } else {
            result[i] = ob[i];
        }
    }
    return result;
};

const flatEn = flattenObj(enData);
const missingKeys = new Set();
const foundKeys = new Set();

function processFile(filePath) {
    if (filePath.endsWith('.vue') || filePath.endsWith('.js') || filePath.endsWith('.ts')) {
        const content = fs.readFileSync(filePath, 'utf8');
        // Simple regex to match t('key') or t("key") or $t('key')
        // Also look for arrays of keys
        const regex = /(?:\$t|t)\(\s*['"]([a-zA-Z0-9_\-\.]+)['"]/g;
        let match;
        while ((match = regex.exec(content)) !== null) {
            const key = match[1];
            if (flatEn[key] === undefined) {
                missingKeys.add(key);
            } else {
                foundKeys.add(key);
            }
        }
        
        // Also check object properties like label: 'some.key'
        const objRegex = /label:\s*['"]([a-zA-Z0-9_\-\.]+)['"]/g;
        while ((match = objRegex.exec(content)) !== null) {
            const key = match[1];
            if (key.includes('.')) {
                if (flatEn[key] === undefined) {
                    missingKeys.add(key);
                }
            }
        }
        const descRegex = /desc:\s*['"]([a-zA-Z0-9_\-\.]+)['"]/g;
        while ((match = descRegex.exec(content)) !== null) {
            const key = match[1];
            if (key.includes('.')) {
                if (flatEn[key] === undefined) {
                    missingKeys.add(key);
                }
            }
        }
    }
}

function walkDir(dir) {
    const files = fs.readdirSync(dir);
    for (const file of files) {
        const fullPath = path.join(dir, file);
        if (fs.statSync(fullPath).isDirectory()) {
            walkDir(fullPath);
        } else {
            processFile(fullPath);
        }
    }
}

walkDir(srcDir);

console.log('Missing Keys:');
console.log(Array.from(missingKeys).sort().join('\n'));
