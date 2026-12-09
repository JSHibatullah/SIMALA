import { readdir, readFile, mkdir, writeFile, copyFile } from 'node:fs/promises';
import { execFileSync } from 'node:child_process';
import { build, transform } from 'esbuild';

// Commit the output so PHP hosting does not need Node.js at deployment time.
const sources = [];
async function scan(directory) {
  for (const entry of await readdir(directory, { withFileTypes: true })) {
    if (['node_modules', 'vendor', '.git'].includes(entry.name)) continue;
    const path = `${directory}/${entry.name}`;
    if (entry.isDirectory()) await scan(path);
    else if (/\.(php|js)$/.test(path)) sources.push(await readFile(path, 'utf8'));
  }
}
await scan('.');
const names = new Set(['eye', 'eye-off']);
for (const source of sources) {
  for (const match of source.matchAll(/data-lucide=["']([a-z0-9-]+)["']/g)) names.add(match[1]);
}
const icons = [...names].sort().map(name => ({
  name,
  symbol: name.replace(/(^|-)([a-z0-9])/g, (_, separator, character) => character.toUpperCase()),
}));
await mkdir('assets/dist', { recursive: true });
await build({
  stdin: {
    contents: `import replaceElement from 'lucide/dist/esm/replaceElement.mjs';
      import { ${icons.map(icon => icon.symbol).join(', ')} } from 'lucide';
      const icons = { ${icons.map(icon => icon.symbol).join(', ')} };
      window.lucide = { createIcons() {
        document.querySelectorAll('[data-lucide]').forEach(element => {
          const name = element.getAttribute('data-lucide');
          if (element.dataset.renderedIcon === name) return;
          element.dataset.renderedIcon = name;
          replaceElement(element, {nameAttr: 'data-lucide', icons, attrs: {}});
        });
      }};`,
    resolveDir: process.cwd(),
  },
  bundle: true,
  minify: true,
  format: 'iife',
  outfile: 'assets/dist/icons.js',
  legalComments: 'eof',
});
execFileSync(process.execPath, ['node_modules/tailwindcss/lib/cli.js', '-c', 'tailwind.config.cjs', '-i', 'assets/src/app.css', '-o', 'assets/dist/app.css', '--minify'], { stdio: 'inherit' });
for (const [source, target] of [
  ['assets/css/style.css', 'assets/dist/auth.css'],
  ['admin/assets/css/admin.css', 'assets/dist/admin.css'],
  ['pelanggan/assets/css/pelanggan.css', 'assets/dist/pelanggan.css'],
]) {
  const result = await transform(await readFile(source, 'utf8'), { loader: 'css', minify: true });
  await writeFile(target, result.code);
}
await copyFile('node_modules/lucide/LICENSE', 'assets/dist/LUCIDE-LICENSE');
console.log(`Built static CSS and ${icons.length} icons.`);
