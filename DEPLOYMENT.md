# Nepal Yoga Laravel deployment

The application is in `laravel/` and uses Laravel 13, Filament 5 with Livewire 4, and MySQL. The older static files at the repository root are the visual and migration baseline. Build the release from the Laravel directory, including its private seed data in `database/seeders/content/`.

## Local setup

Prerequisites are PHP 8.3 or later supported by the locked packages, Composer, and a reachable MySQL server. Enable PDO MySQL and use `composer check-platform-reqs` to list the remaining PHP requirements. Provision a development database named `nepal_yoga` and a separate empty `nepal_yoga_test` database, or use names from your local configuration.

```sh
cd laravel
composer install
test -f .env || cp .env.example .env
```

Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in the private `.env`. The development and test database users need permissions to create tables in their respective databases. Run key generation for a new environment and keep its key for future releases.

```sh
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan make:filament-user
php artisan site:grant-admin YOUR_ADMIN_EMAIL
php artisan serve --host=127.0.0.1 --port=8000
```

Open `http://127.0.0.1:8000/` and `http://127.0.0.1:8000/admin/login`. Set `APP_URL=http://127.0.0.1:8000` if using that address. For an existing environment, keep its current key and skip key generation. Run `php artisan test` with the separate MySQL test database configured in `phpunit.xml` or in an untracked `.env.testing`. The CMS suite refreshes its schema and accepts only a MySQL database whose name ends in `_test`. Verify the connection points to the disposable database before running the suite.

### Reset an existing admin password

From `laravel/`, run `php artisan site:reset-admin-password YOUR_ADMIN_EMAIL`. The command asks for the new password twice using hidden terminal input and keeps the account's current access level. If the account still needs panel access, run `php artisan site:grant-admin YOUR_ADMIN_EMAIL` after resetting its password.

## Shared-hosting preflight

The provider, plan, and server configuration have yet to be confirmed. Local verification uses PHP 8.3 with MySQL and a PHP development server. Production acceptance requires a smoke test on the actual hosting layout.

| Check | What to confirm on the host |
| --- | --- |
| PHP | The web runtime and private command runner use a supported PHP version. Run `php -v`, `php -m`, and `composer check-platform-reqs --no-dev` with the host's PHP binary. Include PDO MySQL, DOM, Intl, Fileinfo, and Zip. |
| MySQL | Confirm the server engine and version and provision a dedicated database and account. Run the migrations and initial content import on a staging database first. |
| Web root and HTTPS | Prefer pointing the domain at the Laravel `public/` directory. Verify HTTPS and rewrites to the public entry point, including `.html` pages, Filament assets, and Livewire requests. |
| Fixed public_html | Ask whether the host supports keeping the Laravel application in a private sibling directory. Only the contents of `public/` belong in `public_html`. If the host requires an adapted public entry point, use the provider-approved mapping for Composer, the application bootstrap, and Laravel's public path. Verify uploads and Artisan asset publishing resolve to that same mapped directory. |
| Dependencies | With shell access, install production dependencies on the host. If Composer is unavailable, prepare the vendor directory and published Filament assets on a matching PHP environment and upload them with the release. |
| Artisan | Verify SSH, a control-panel terminal, or a private provider-supported command runner for migrations, cache management, and admin provisioning. |
| Storage | PHP needs write access to `storage/` and `bootstrap/cache/`. Preserve `storage/app/public/media` across releases and verify that the `public/storage` mapping serves uploaded images. |

## First release and upgrades

1. Back up the existing website, the MySQL database if present, and persistent uploads. Keep the previous release and its environment configuration available for rollback.
2. Upload the Laravel application into its private release directory. Point the domain or staging subdomain at the public part of the release using the confirmed layout. Keep the repository root, `.env`, `vendor/`, and private seed files outside the web root.
3. Set the private production environment with `APP_ENV=production`, `APP_DEBUG=false`, the live HTTPS `APP_URL`, production MySQL credentials, and `SESSION_SECURE_COOKIE=true`. Generate the application key only on first setup. Keep the existing key on upgrades.
4. Run the release steps with the provider's supported PHP binary.

   ```sh
   composer install --no-dev --prefer-dist --optimize-autoloader
   composer check-platform-reqs --no-dev
   php artisan optimize:clear
   php artisan migrate --force
   php artisan db:seed --class=ContentSeeder --force
   php artisan storage:link
   php artisan optimize
   ```

   Run Composer and its Filament asset-publishing step in the matching build environment if the host lacks Composer. Run the Artisan steps on the host with its private environment. Reuse an existing valid storage mapping on upgrades.

5. For first setup, run `php artisan make:filament-user` and then `php artisan site:grant-admin YOUR_ADMIN_EMAIL`. For a migration from the preliminary CMS, grant panel access only to confirmed accounts and set a new password for any account created using a temporary credential from the earlier handoff.
6. Verify the homepage, a nested `.html` URL, a proper 404, sitemap, admin login and logout, a Filament edit and save, a gallery image upload, and a real public media URL. Verify the published WhatsApp number with the owner using a test enquiry. Review editorial placeholders using [LAUNCH_CHECKLIST.md](LAUNCH_CHECKLIST.md).
7. With approval, switch the domain after the staging checks pass. If the release fails, restore the prior files and document root. If the release wrote an incompatible database change, restore the matching database and media backups together to recover a consistent state.

[Laravel deployment documentation](https://laravel.com/docs/13.x/deployment) · [Filament production deployment](https://filamentphp.com/docs/5.x/deployment)
