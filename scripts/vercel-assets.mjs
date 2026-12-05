import { cpSync, mkdirSync } from 'node:fs';

mkdirSync('dist/build', { recursive: true });
cpSync('public/build/assets', 'dist/build/assets', { recursive: true });

for (const file of ['favicon.ico', 'robots.txt']) {
    cpSync(`public/${file}`, `dist/${file}`);
}
