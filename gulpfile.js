/**
 * Gulp tasks: run PHPCBF + PHPCS + PHPStan on PHP files when they are saved.
 *
 *   npx gulp           Watch PHP files; on save, auto-fix with phpcbf, report with phpcs, then analyse with phpstan.
 *   npx gulp phpcs     Lint all watched PHP files once.
 *   npx gulp phpcbf    Auto-fix all watched PHP files once.
 *   npx gulp phpstan   Run static analysis over all paths in phpstan.neon once.
 *   npx gulp lint      phpcbf, then phpcs, then phpstan.
 *
 * Rules come from phpcs.xml.dist (PSR-12 plus extras) and phpstan.neon.
 */
const { watch, series } = require('gulp');
const { spawn } = require('child_process');
const path = require('path');

const BIN = path.join(__dirname, 'vendor', 'bin');
const PHPCS = path.join(BIN, 'phpcs');
const PHPCBF = path.join(BIN, 'phpcbf');
const PHPSTAN = path.join(BIN, 'phpstan');
const STANDARD = path.join(__dirname, 'phpcs.xml.dist');

// Directories containing our own PHP code (keep in sync with <file> in phpcs.xml.dist).
const PHP_GLOBS = ['src/**/*.php', '!**/vendor/**', '!**/node_modules/**'];

/**
 * Run a command, streaming its output. Resolves with the exit code.
 *
 * @param {string}   cmd  Executable.
 * @param {string[]} args Arguments.
 * @return {Promise<number>} Exit code.
 */
function run(cmd, args) {
    return new Promise((resolve, reject) => {
        const child = spawn(cmd, args, { stdio: 'inherit', cwd: __dirname });
        child.on('error', reject);
        child.on('close', resolve);
    });
}

const phpcsArgs = (files) => [`--standard=${STANDARD}`, ...files];

// phpstan reads level/paths from phpstan.neon; passing files limits what it reports on.
const phpstanArgs = (files) => ['analyse', '--no-progress', '--memory-limit=1G', ...files];

/*
 * phpcbf writes to the file it fixes, which fires another "change" event.
 * Ignore events for a file for a short window after we fixed it.
 */
const recentlyFixed = new Map();
const IGNORE_MS = 1500;
const running = new Set();

/**
 * Fix then lint a single file.
 *
 * @param {string} file Path relative to the project root.
 */
async function checkFile(file) {
    const fixedAt = recentlyFixed.get(file);
    if (fixedAt && Date.now() - fixedAt < IGNORE_MS) {
        return;
    }
    if (running.has(file)) {
        return;
    }
    running.add(file);

    try {
        console.log(`\n\x1b[36m▶ ${file}\x1b[0m`);

        // phpcbf exit codes: 0 = nothing to fix, 1 = fixed, 2 = some unfixable, 3 = error.
        const cbf = await run(PHPCBF, phpcsArgs([file]));
        if (cbf === 1 || cbf === 2) {
            recentlyFixed.set(file, Date.now());
            console.log('\x1b[33m✎ phpcbf applied fixes\x1b[0m');
        } else if (cbf >= 3) {
            console.log('\x1b[31m✖ phpcbf failed\x1b[0m');
        }

        const cs = await run(PHPCS, phpcsArgs([file]));
        console.log(
            cs === 0
                ? '\x1b[32m✔ phpcs: no issues\x1b[0m'
                : '\x1b[31m✖ phpcs: issues remain (see above)\x1b[0m',
        );

        const stan = await run(PHPSTAN, phpstanArgs([file]));
        console.log(
            stan === 0
                ? '\x1b[32m✔ phpstan: no errors\x1b[0m'
                : '\x1b[31m✖ phpstan: errors found (see above)\x1b[0m',
        );
    } catch (err) {
        console.error(
            `\x1b[31mCould not run a PHP tool: ${err.message}. Did you run "composer install"?\x1b[0m`,
        );
    } finally {
        running.delete(file);
    }
}

function watchPhp() {
    console.log('Watching PHP files for phpcbf/phpcs/phpstan…');
    const watcher = watch(PHP_GLOBS, { ignoreInitial: true });
    watcher.on('change', checkFile);
    watcher.on('add', checkFile);
}

// One-off tasks over all files defined in phpcs.xml.dist. Fail the task only on phpcs errors.
async function phpcs() {
    const code = await run(PHPCS, [`--standard=${STANDARD}`]);
    if (code !== 0) {
        throw new Error('phpcs found coding standard violations.');
    }
}

async function phpcbf() {
    const code = await run(PHPCBF, [`--standard=${STANDARD}`]);
    if (code >= 3) {
        throw new Error('phpcbf failed.');
    }
}

async function phpstan() {
    const code = await run(PHPSTAN, phpstanArgs([]));
    if (code !== 0) {
        throw new Error('phpstan found errors.');
    }
}

exports.phpcs = phpcs;
exports.phpcbf = phpcbf;
exports.phpstan = phpstan;
exports.lint = series(phpcbf, phpcs, phpstan);
exports.watch = watchPhp;
exports.default = watchPhp;
