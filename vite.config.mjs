import { createHash } from 'node:crypto';
import { cpSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { join, sep } from 'node:path';
import { defineConfig } from 'vite';

const outDir = 'public';

/**
 * Copy the static assets and write public/mix-manifest.json.
 *
 * Host apps publish public/ to public/vendor/nexus and load the assets with Laravel's
 * mix('/assets/...', 'vendor/nexus') helper, which only needs that manifest, not Mix itself.
 */
function publishedAssets() {
    return {
        name: 'nexus-published-assets',
        apply: 'build',
        writeBundle() {
            for (const dir of ['css', 'img', 'libs']) {
                cpSync(join('resources/assets', dir), join(outDir, 'assets', dir), { recursive: true });
            }

            const manifest = {};
            const files = readdirSync(join(outDir, 'assets'), { recursive: true, withFileTypes: true })
                .filter((file) => file.isFile() && file.name !== '.DS_Store')
                .map((file) => join(file.parentPath, file.name))
                .sort();

            for (const file of files) {
                const url = file.slice(outDir.length).split(sep).join('/');

                manifest[url] = `${url}?id=${createHash('md5').update(readFileSync(file)).digest('hex')}`;
            }

            writeFileSync(join(outDir, 'mix-manifest.json'), JSON.stringify(manifest, null, 4) + '\n');
        },
    };
}

export default defineConfig(({ mode }) => ({
    // Where host apps publish public/
    base: '/vendor/nexus/',
    publicDir: false,
    plugins: [publishedAssets()],
    css: {
        // Drop the theme's invalid selectors (e.g. ::before.focus) like browsers do, instead of failing
        lightningcss: { errorRecovery: true },
        preprocessorOptions: {
            scss: {
                quietDeps: true,
                // Bootstrap 5 and Dashkit still rely on these
                silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'if-function'],
            },
        },
    },
    build: {
        outDir,
        emptyOutDir: false,
        // Vite's default emits media queries like (width>=576px), which break the layout before Safari 16.4
        target: ['chrome87', 'edge88', 'firefox78', 'safari14'],
        assetsInlineLimit: 0,
        // One app.css next to app.js, instead of styles injected by the script
        cssCodeSplit: false,
        minify: mode !== 'development',
        chunkSizeWarningLimit: 1000,
        license: { fileName: 'assets/js/app.js.LICENSE.txt' },
        rolldownOptions: {
            input: 'resources/assets/js/app.js',
            // Fonts and images the styles load from the published assets
            external: [/^\/vendor\/nexus\//],
            output: {
                // Host views load app.js as a classic script, not as a module
                format: 'iife',
                postBanner: '/*! For license information please see app.js.LICENSE.txt */',
                entryFileNames: 'assets/js/app.js',
                assetFileNames: ({ names }) =>
                    names[0].endsWith('.css') ? 'assets/css/app.css' : 'assets/fonts/vendor/boxicons/[name][extname]',
            },
        },
    },
}));
