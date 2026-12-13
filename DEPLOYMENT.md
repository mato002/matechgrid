# MatechGrid production deployment checklist

For the complete Namecheap/cPanel FTPS setup, repository secret list, initial full upload, incremental release process and authenticated migration workflow, follow [FTP_DEPLOY.md](FTP_DEPLOY.md). This checklist covers the post-deployment launch checks.

## Application and database

- Point the production document root to Laravel's `public` directory and enable HTTPS for `matechgrid.co.ke`.
- Configure production `.env` values for `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://matechgrid.co.ke`, and a unique `APP_KEY`.
- Create a MySQL database and a least-privilege database user. Set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in the server environment.
- Configure production SMTP credentials through environment variables. Do not put mail passwords in website settings.
- Install the locked Composer dependencies and build the existing Vite assets as part of the release process.
- Run `php artisan migrate --force` and `php artisan db:seed --force`.
- Run `php artisan storage:link`; ensure `storage/app/public` is writable by the PHP process.
- Create the first administrator interactively with `php artisan matechgrid:admin:create`. Do not put its password in deployment scripts.
- Run `php artisan optimize` after configuration and clear/rebuild Laravel caches when settings change.

## Before announcing the site

- Send a contact inquiry and confirm database persistence, SMTP notification and customer acknowledgement.
- Submit a demo request, confirm/reschedule it in `/admin/demos`, and verify the inquiry status and private notes.
- Review every published product, service, project, testimonial and article; publish client names and testimonials only with authorization.
- Confirm uploaded logo, favicon, product images, article images and project screenshots load through `/storage`.
- Review page titles, descriptions, canonical URLs, Open Graph images, `robots.txt` and `/sitemap.xml`.
- Confirm `/admin` redirects to sign-in, each role sees only its permitted modules, and there is no public registration route.
- Enable HTTPS redirects, configure database and upload backups, and set up log rotation and error monitoring.
