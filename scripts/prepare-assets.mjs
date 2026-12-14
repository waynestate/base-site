import fs from 'node:fs';

// Runs before each Vite build. These files are written into resources/, so doing
// it inside Vite would retrigger `vite build --watch` in a loop.

// Copy the header, footer and error pages from their packages into Blade views.
const copies = {
    'node_modules/@waynestate/wsuheader/dist/header.html': 'resources/views/layouts/partials/header.blade.php',
    'node_modules/@waynestate/wsufooter/dist/footer.html': 'resources/views/layouts/partials/footer.blade.php',
    'vendor/waynestate/error-404/dist/404.php': 'resources/views/errors/404.blade.php',
    'vendor/waynestate/error-403/dist/403.php': 'resources/views/errors/403.blade.php',
    'vendor/waynestate/error-429/dist/429.php': 'resources/views/errors/429.blade.php',
    'vendor/waynestate/error-500/dist/500.php': 'resources/views/errors/500.blade.php',
};

for (const [from, to] of Object.entries(copies)) {
    fs.copyFileSync(from, to, fs.constants.COPYFILE_FICLONE);
}

// Replace hardcoded years in the footer with a Blade date expression.
const footerPath = 'resources/views/layouts/partials/footer.blade.php';
const footer = fs.readFileSync(footerPath, 'utf8');
fs.writeFileSync(footerPath, footer.replace(/2\d{3}/g, "{{ date('Y') }}"));
