import { createServer } from 'vite';
const s = await createServer({ root: '/app', logLevel: 'silent', server: { middlewareMode: true } });
const r = await s.pluginContainer.resolveId('primevue/config', '/app/src/main.js');
console.log('Resolved:', r ? r.id : 'null');
if (!r) {
  // Try without the exports workaround
  const fs = await import('fs');
  console.log('config dir exists:', fs.existsSync('/app/node_modules/primevue/config'));
  console.log('config/index.mjs exists:', fs.existsSync('/app/node_modules/primevue/config/index.mjs'));
  console.log('primevue package.json exports:', JSON.stringify(JSON.parse(fs.readFileSync('/app/node_modules/primevue/package.json', 'utf-8')).exports));
}
await s.close();
