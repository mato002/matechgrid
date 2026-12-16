import { execFileSync, spawnSync } from 'node:child_process';
import { existsSync, readdirSync } from 'node:fs';
import path from 'node:path';

const head = requiredEnv('GITHUB_SHA');
const server = requiredEnv('FTP_SERVER');
const username = requiredEnv('FTP_USERNAME');
const password = requiredEnv('FTP_PASSWORD');
const fullUpload = ['1', 'true', 'yes'].includes(String(process.env.DEPLOY_FULL_UPLOAD ?? '').toLowerCase());
const rootUrl = `ftp://${server}/`;

const uploads = new Set();
const deletions = new Set();
let base = '';
let includeVendor = fullUpload;
if (fullUpload) {
    for (const file of execFileSync('git', ['ls-tree', '-r', '-z', '--name-only', 'HEAD'], { encoding: 'utf8' }).split('\0').filter(Boolean)) {
        uploads.add(normalize(file));
    }
    addTree('vendor', uploads);
    addTree('public/build', uploads);
    console.log('Full deployment requested; uploading every tracked application file and generated production dependencies/assets.');
} else {
    base = requiredEnv('DEPLOY_BASE_SHA');
    const changed = execFileSync('git', ['diff', '--name-status', '-z', '--find-renames', base, head], {
        encoding: 'utf8',
    }).split('\0').filter(Boolean);

    for (let index = 0; index < changed.length;) {
        const status = changed[index++];
        if (status.startsWith('R') || status.startsWith('C')) {
            deletions.add(normalize(changed[index++]));
            uploads.add(normalize(changed[index++]));
        } else {
            const file = normalize(changed[index++]);
            if (status.startsWith('D')) deletions.add(file);
            else uploads.add(file);
        }
    }

    const dependencyFilesChanged = [...uploads, ...deletions].some((file) =>
        file === 'composer.json' || file === 'composer.lock',
    );
    includeVendor = dependencyFilesChanged;
    if (dependencyFilesChanged) {
        addTree('vendor', uploads);
    }

    const frontendChanged = [...uploads, ...deletions].some((file) =>
        file.startsWith('resources/js/')
        || file.startsWith('resources/css/')
        || ['package.json', 'package-lock.json', 'vite.config.js', 'tailwind.config.js', 'postcss.config.js'].includes(file),
    );
    if (frontendChanged) addTree('public/build', uploads);
    if (dependencyFilesChanged) console.log('Composer files changed; including production vendor dependencies.');
    if (frontendChanged) console.log(`Including ${[...uploads].filter((file) => file.startsWith('public/build/')).length} built frontend asset(s).`);
}

if (includeVendor) {
    for (const file of ['bootstrap/cache/packages.php', 'bootstrap/cache/services.php', 'bootstrap/cache/events.php']) {
        if (existsSync(file)) uploads.add(file);
    }
}

const uploadList = [...uploads].filter((file) => existsSync(file) && isDeployable(file, includeVendor)).sort();
const deleteList = [...deletions].filter((file) => isSafeDelete(file)).sort();

console.log(`${fullUpload ? 'Full FTP upload' : `FTP delta ${base.slice(0, 12)}..${head.slice(0, 12)}`}: ${uploadList.length} file(s) to upload, ${deleteList.length} file(s) to remove.`);

for (const file of deleteList) {
    console.log(`Delete ${file}`);
    runCurl(['--quote', `-DELE ${file}`, rootUrl]);
}

for (const file of uploadList) {
    console.log(`Upload ${file}`);
    const remotePath = file.split('/').map(encodeURIComponent).join('/');
    runCurl(['--ftp-create-dirs', '--upload-file', file, `${rootUrl}${remotePath}`]);
}

function requiredEnv(name) {
    const value = process.env[name];
    if (!value) throw new Error(`Required environment variable ${name} is missing.`);
    return value;
}

function normalize(file) {
    return file.replaceAll('\\', '/').replace(/^\.\//, '');
}

function addTree(directory, destination) {
    if (!existsSync(directory)) return;
    for (const entry of readdirSync(directory, { withFileTypes: true })) {
        const file = path.posix.join(directory, entry.name);
        if (entry.isDirectory()) addTree(file, destination);
        else if (entry.isFile()) destination.add(file);
    }
}

function isDeployable(file, includeVendor) {
    if (!file || file.split('/')[0].toLowerCase().startsWith('.git') || file.startsWith('.github/')) return false;
    if (['.cpanel.yml', '.editorconfig'].includes(file)) return false;
    const first = file.split('/')[0].toLowerCase();
    if (['node_modules', 'tmp', 'output', 'docs', 'deploy', 'tools', 'scripts', 'storage', 'android', 'mobile', 'tests'].includes(first)) return false;
    if (file === '.env' || file.startsWith('.env.') || file.endsWith('/.env') || file.endsWith('/.env.example')) return false;
    if (file === 'auth.json' || file.endsWith('/auth.json') || file.endsWith('.sqlite') || file.endsWith('.sqlite3')) return false;
    if (file === '.last-successful-deploy-sha' || file === '.ftp-deploy-sync-state.json') return false;
    if (file === 'public/hot' || file === '.phpunit.result.cache') return false;
    if (file.startsWith('public/storage/')) return false;
    if (/\.(zip|7z|rar|tar|gz|bz2|xz|phar|pdf|xls|xlsx|bak|backup|dump|sql|log)$/i.test(file)) return false;
    if (file.startsWith('vendor/')) return includeVendor;
    return true;
}

function isSafeDelete(file) {
    const lower = file.toLowerCase();
    if (!file || lower === '.env' || lower.startsWith('.env.') || lower.includes('/.env')) return false;
    if (lower.startsWith('storage/') || lower.startsWith('public/storage/') || lower.startsWith('node_modules/')) return false;
    if (lower.endsWith('.sqlite') || lower.endsWith('.sqlite3') || lower === 'auth.json' || lower.endsWith('/auth.json')) return false;
    return true;
}

function runCurl(args) {
    const result = spawnSync('curl', [
        '--fail', '--silent', '--show-error', '--ftp-ssl-reqd', '--ftp-pasv',
        '--connect-timeout', '60', '--max-time', '300',
        '--retry', '4', '--retry-delay', '5', '--retry-max-time', '240',
        '--user', `${username}:${password}`,
        ...args,
    ], { stdio: ['ignore', 'ignore', 'pipe'] });
    if (result.status !== 0) {
        const detail = result.stderr.toString('utf8').trim();
        throw new Error(`FTP operation failed${detail ? `: ${detail}` : '.'}`);
    }
}
