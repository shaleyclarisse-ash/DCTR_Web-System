import { cp, mkdir } from 'node:fs/promises';

await mkdir('dist', { recursive: true });

for (const directory of ['build', 'css', 'documents', 'forms', 'images', 'js']) {
    await cp(`public/${directory}`, `dist/${directory}`, { recursive: true });
}
