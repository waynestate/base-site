import fs from 'node:fs';
import path from 'node:path';

// Runs before each Vite build. These steps write into resources/, so doing them
// inside Vite would retrigger `vite build --watch` in a loop.
const isProduction = process.argv.includes('--production');

// Copy the header, footer and error pages from their packages into Blade views.
const copies = {
    'node_modules/@waynestate/wsuheader/dist/header.html': 'resources/views/components/header.blade.php',
    'node_modules/@waynestate/wsufooter/dist/footer.html': 'resources/views/components/footer.blade.php',
    'vendor/waynestate/error-404/dist/404.php': 'resources/views/errors/404.blade.php',
    'vendor/waynestate/error-403/dist/403.php': 'resources/views/errors/403.blade.php',
    'vendor/waynestate/error-429/dist/429.php': 'resources/views/errors/429.blade.php',
    'vendor/waynestate/error-500/dist/500.php': 'resources/views/errors/500.blade.php',
};

for (const [from, to] of Object.entries(copies)) {
    fs.copyFileSync(from, to, fs.constants.COPYFILE_FICLONE);
}

// Replace hardcoded years in the footer with a Blade date expression.
const footerPath = 'resources/views/components/footer.blade.php';
const footer = fs.readFileSync(footerPath, 'utf8');
fs.writeFileSync(footerPath, footer.replace(/2\d{3}/g, "{{ date('Y') }}"));

// Install the pre-commit hook for local development. In a git worktree .git is a
// file and the hooks are shared with the main checkout, so skip it there.
if (!isProduction && fs.statSync('.git', { throwIfNoEntry: false })?.isDirectory()) {
    fs.mkdirSync('.git/hooks', { recursive: true });
    fs.copyFileSync('hooks/pre-commit', '.git/hooks/pre-commit', fs.constants.COPYFILE_FICLONE);
}

// Link public/_static to storage/app/public.
try {
    fs.symlinkSync(path.resolve('storage/app/public'), path.resolve('public/_static'), 'dir');
    console.log('Linked public/_static to storage/app/public.');
} catch (err) {
    if (err.code !== 'EEXIST') {
        throw err;
    }
}
