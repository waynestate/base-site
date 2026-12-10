import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { viteStaticCopy } from 'vite-plugin-static-copy';
import fs from 'node:fs';
import path from 'node:path';

// A non-null build.watch makes even a plain `vite build` watch forever, so only set it for --watch.
const isWatchBuild = process.argv.includes('--watch') || process.argv.includes('-w');

// Folders under resources/{scss,js} that are not site bundles.
const reservedFolders = ['components', 'partials', 'site-specific', 'utilities', 'modules', 'polyfills', 'base'];

// Status codes with a waynestate/error-{code} package.
const errorPages = ['404', '403', '429', '500'];

// Site-specific bundles: resources/{scss,js}/{site}/main.{scss,js}, all built up front.
function siteEntries(dir, file) {
    const root = path.resolve('resources', dir);

    if (!fs.existsSync(root)) {
        return [];
    }

    return fs.readdirSync(root, { withFileTypes: true })
        .filter((dirent) => dirent.isDirectory() && !reservedFolders.includes(dirent.name))
        .map((dirent) => `resources/${dir}/${dirent.name}/${file}`)
        .filter((entry) => fs.existsSync(entry));
}

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/scss/main.scss',
                'resources/js/main.js',
                ...siteEntries('scss', 'main.scss'),
                ...siteEntries('js', 'main.js'),
            ],
            buildDirectory: '_resources',
            refresh: false,
        }),
        viteStaticCopy({
            // Don't warn when the optional resources/fonts folder is missing.
            silent: true,
            targets: [
                {
                    src: errorPages.flatMap((code) => [
                        `vendor/waynestate/error-${code}/dist/${code}.css`,
                        `vendor/waynestate/error-${code}/dist/${code}.css.map`,
                    ]),
                    dest: 'css',
                    rename: { stripBase: true },
                },
                {
                    src: errorPages.map((code) => `vendor/waynestate/error-${code}/dist/${code}.png`),
                    dest: 'images',
                    rename: { stripBase: true },
                },
                {
                    // stripBase: 2 drops resources/fonts but keeps subfolders.
                    src: 'resources/fonts/**/*',
                    dest: 'fonts',
                    rename: { stripBase: 2 },
                },
                {
                    src: 'resources/images/**/*',
                    dest: 'images',
                    rename: { stripBase: 2 },
                },
            ],
        }),
    ],
    resolve: {
        // Support the webpack-style `@import "~package/..."` in main.scss.
        alias: [{ find: /^~/, replacement: '' }],
    },
    css: {
        // Vite runs Sass first, then postcss.config.js (Tailwind + autoprefixer) on the result.
        preprocessorOptions: {
            scss: {
                // Lets any partial `@use 'utilities/colors'` without a relative path.
                loadPaths: [path.resolve('resources/scss')],
                // main.scss still @imports unconverted partials; Dart Sass 3 removes @import.
                silenceDeprecations: ['import'],
            },
        },
    },
    build: {
        sourcemap: true,
        watch: isWatchBuild
            ? {
                // Includes Tailwind's content folders and config so new classes rebuild the CSS.
                include: ['resources/**', 'styleguide/Views/**', 'factories/**', 'tailwind.config.js'],
                // Polling, since Docker bind mounts don't deliver file events.
                watcher: { usePolling: true, pollInterval: 500 },
            }
            : null,
    },
});
