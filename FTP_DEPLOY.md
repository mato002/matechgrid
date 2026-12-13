# MatechGrid FTP deployment (Namecheap / cPanel)

MatechGrid follows the `ERP-PRPTY` deployment pattern: GitHub Actions builds production dependencies and Vite assets, then uploads a file delta over explicit FTPS. The workflow preserves server `.env` and runtime storage. Database migrations run in a separate, authenticated workflow after the matching application commit has deployed successfully.

## 1. Prepare the hosting account once

1. In cPanel, create a dedicated FTP account scoped to the Laravel project root, for example `/home/<cpanel-user>/matechgrid-app/`. Do not scope it to `public/`; the deploy needs to write both Laravel application files and public files. Keep the account scoped to this app only.
2. Point the `matechgrid.co.ke` document root at that project's `public/` directory, for example `/home/<cpanel-user>/matechgrid-app/public/`. Laravel source, `.env`, `vendor`, and storage must remain outside the document root.
3. Set the site's PHP version to 8.4 (Laravel 13 requires PHP 8.3 or newer) and enable the Laravel-required extensions, including `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, and `xml`. Enable GD if product/content image uploads are needed.
4. Create a MySQL database and a database user with privileges only on that database. Create the server `.env` in the project root using the production values below. Do not copy the local `.env` from this workspace.
5. Create the server runtime directories `storage/framework/cache`, `storage/framework/sessions`, `storage/framework/views`, `storage/logs`, and `storage/app/public`; make `storage/` and `bootstrap/cache/` writable by the PHP process. On cPanel Terminal, from the project root, run `php artisan storage:link` once.
6. Install and enable the domain's HTTPS certificate before enabling public traffic. Set the app URL to `https://matechgrid.co.ke`.

Production `.env` essentials (keep the real values only on the server):

```dotenv
APP_NAME="MatechGrid Softwares"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://matechgrid.co.ke
APP_KEY=base64:<unique-generated-key>

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=<cpanel-database-name>
DB_USERNAME=<least-privilege-database-user>
DB_PASSWORD=<database-password>

FILESYSTEM_DISK=public
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
LOG_LEVEL=warning
MAIL_MAILER=smtp
MAIL_HOST=<smtp-host>
MAIL_PORT=587
MAIL_USERNAME=<smtp-user>
MAIL_PASSWORD=<smtp-password>
MAIL_SCHEME=smtp
MAIL_FROM_ADDRESS=<verified-sender-address>
MAIL_FROM_NAME="MatechGrid Softwares"
DEPLOY_MIGRATION_TOKEN=<same-random-token-as-GitHub-secret>
```

Generate an application key on the server with `php artisan key:generate --show`, then place the output in `.env`. Generate a separate random migration token with `openssl rand -hex 32` (64 random hexadecimal characters). Never commit or paste either secret into this repository. The migration token must match the GitHub Actions secret exactly.

## 2. Configure GitHub Actions secrets

In the GitHub repository, open **Settings → Secrets and variables → Actions** and add these repository secrets:

| Secret | Value |
| --- | --- |
| `FTP_SERVER` | Namecheap FTP hostname only, without `ftp://` or a path |
| `FTP_USERNAME` | Dedicated FTP account username |
| `FTP_PASSWORD` | Dedicated FTP account password |
| `DEPLOY_SITE_URL` | `https://matechgrid.co.ke` |
| `DEPLOY_MIGRATION_TOKEN` | The same random 32+ character token configured in the server `.env` |

Use the FTP hostname shown in cPanel, allow explicit FTPS on port 21, and use a dedicated account restricted to the project root. Do not put credentials in workflow files, the repository, or deployment logs.

## 3. First deployment

1. Ensure the GitHub repository's production branch is `main` and the hosting account and secrets above are ready.
2. In GitHub **Actions**, run **Deploy MatechGrid to Namecheap** on `main` with **Upload the complete application for the first deployment** set to `true`.
3. The workflow installs Composer production dependencies (no development packages), builds the existing Vite frontend, and uploads the application, production `vendor/`, and built `public/build/` over FTPS. It does not upload `.env`, runtime storage, local dependencies, or GitHub workflow files.
4. After that deployment succeeds, run **Run MatechGrid production migrations** from GitHub Actions on the same `main` commit. It verifies that exact commit deployed, probes that the server migration endpoint accepts POST only, and sends one authenticated migration request without automatic retry.
5. In cPanel Terminal, from the deployed project root, run `php artisan db:seed --force` to install the editable starter product, service, industry, and FAQ content. This seeder is idempotent.
6. Create the initial administrator interactively with `php artisan matechgrid:admin:create`. Use a unique password of at least 12 characters; no administrator password is seeded.
7. Run `php artisan optimize:clear` and then `php artisan optimize` after the final `.env` setup. Confirm the page, `/admin/login`, `/sitemap.xml`, uploaded images, SMTP notifications, and the public enquiry form.

## 4. Regular deployments and migrations

- Pushing to `main` automatically deploys. The workflow compares the current commit with the last successful deploy and transfers changed files only. It adds production `vendor/` when `composer.json` or `composer.lock` changes, and includes rebuilt assets when frontend inputs change.
- A manual full upload is available for initial recovery or a new empty app directory. Do not use it against an unrelated FTP directory.
- When a commit includes database migrations, let **Deploy MatechGrid to Namecheap** finish first, back up the production database, then run **Run MatechGrid production migrations** for that same commit. This does not seed or roll back data.
- Changed-file deletions are applied to the app's FTP root. `.env`, `storage/`, `public/storage/`, and local runtime data are excluded from upload and deletion.
- The migration endpoint is `public/migration-runner/deploy.php`. It accepts POST only, validates a bearer token against the server `.env`, and returns migration status. Keep the token private and rotate both copies together if exposed.

## 5. Rollback and operational notes

- To roll back application code, revert the deployment commit and push the revert to `main`; the normal delta deploy will restore the earlier tracked files. Restore the database from a verified backup if a migration changed its schema or data. Do not assume an application rollback reverses a migration.
- If `.env`, storage, or FTP account configuration changes, update the server directly in cPanel; these runtime files are deliberately not deployed.
- After environment or mail configuration changes, run `php artisan optimize:clear` and rebuild the Laravel cache on the server. Shared hosting usually has no persistent queue worker; `QUEUE_CONNECTION=sync` keeps inquiry mail synchronous unless a queue worker is configured.
- If a deployment fails, fix the reported build/FTPS issue and rerun the failed workflow. The previous successful deployment remains the delta baseline.
