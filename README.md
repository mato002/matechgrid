# MatechGrid Softwares website

Laravel 13 corporate site and CMS for MatechGrid Softwares. It includes the public product, service, portfolio, industry and insights pages, inquiry capture, and a role-restricted `/admin` dashboard.

## Local development

Requirements: PHP 8.3+, Composer, Node.js 22+, and MySQL.

1. Copy `.env.example` to `.env` if one does not exist, then set the local database credentials.
2. Run `php artisan key:generate`, `php artisan migrate --seed`, and `php artisan storage:link`.
3. Create the first administrator with `php artisan matechgrid:admin:create`.
4. Run `php artisan serve` and `npm run dev` in separate terminals.

## Production deployment

Production deployment uses GitHub Actions and explicit FTPS, following the deployment pattern used by `ERP-PRPTY`. Read [FTP_DEPLOY.md](FTP_DEPLOY.md) before configuring hosting, repository secrets, or running the initial full upload. The first admin password and production environment secrets are entered on the server and are never committed.
