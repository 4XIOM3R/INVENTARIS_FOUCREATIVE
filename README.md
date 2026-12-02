# Inventaris FOUCreative

Laravel application for managing Fou Creative clients and a four-form client onboarding flow.

## Requirements

- PHP 8.2+
- Composer
- Node.js 20+
- npm
- SQLite (default) or another Laravel-supported database

## Installation

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

On Windows PowerShell, create the SQLite database file:

```powershell
New-Item -ItemType File -Force database/database.sqlite
```

Then migrate:

```bash
php artisan migrate
```

Set these required environment variables before seeding:

```dotenv
ADMIN_NAME=FOUcreative
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=use-a-long-random-password
```

Then seed the demo/admin data:

```bash
php artisan db:seed
```

Do not use the example admin password or demo credentials in a public deployment.

## Development

Run Laravel and Vite:

```bash
php artisan serve
npm run dev
```

Production frontend assets:

```bash
npm run build
```

## Tests

```bash
php artisan test
vendor/bin/pint --test
npm run build
```

## Main Features

- Admin authentication
- Client status and profile management
- Four-form client onboarding with autosave
- Automatic per-client Google Drive folder provisioning through Google Apps Script
- KBLI and review of the four onboarding forms
- Encrypted account credentials with on-demand admin viewing
- PDF summary of onboarding data without passwords
- Token-protected public onboarding links

## Revised Onboarding Architecture

Clients complete four forms for product/company information, legal details, contact/social accounts, and account credentials. Once all required fields are complete, Laravel requests a dedicated Google Drive folder through Apps Script. Clients upload the remaining documents directly to that folder; the portal does not accept those document uploads.

### Configure Google Drive provisioning

1. Copy `google-apps-script/Code.gs` into a Google Apps Script project owned by the account that will manage the client folders.
2. Set these Script Properties:
   - `DRIVE_PARENT_FOLDER_ID`: ID of the restricted parent folder where client folders belong.
   - `LARAVEL_INTEGRATION_SECRET`: a long random secret shared with Laravel.
3. Deploy the script as a web app that executes as its owner and accepts requests from the Laravel server. The script authenticates every request with HMAC; do not enable public Drive-folder access.
4. Set the deployment URL and the same secret in Laravel's `.env`:

   ```dotenv
   GOOGLE_APPS_SCRIPT_URL=https://script.google.com/macros/s/DEPLOYMENT_ID/exec
   GOOGLE_APPS_SCRIPT_SECRET=the-same-long-random-secret
   ```

5. Run `php artisan migrate` to add Drive provisioning metadata, then clear cached configuration with `php artisan config:clear` after changing environment values.

The client supplies the Google email that should receive access. Apps Script creates or reuses a folder under the configured parent and grants access to that specific email; it does not create an anyone-with-the-link permission. Keep the parent folder restricted to authorized staff. Workspace policies may prevent sharing outside the organization.

## Prepare a Wasmer deployment

The Wasmer manifest runs the PHP WASI package with Laravel's built-in server router so application routes such as `/login` reach Laravel. The manifest selects MySQL and database-backed sessions/cache/queue; use a persistent managed MySQL database for production.

Before deploying:

1. Confirm the Wasmer PHP runtime includes the PHP extensions required by Laravel and this project, especially `pdo_mysql`, `openssl`, `curl`, `mbstring`, `fileinfo`, and `dom`. The Wasmer CLI is required to validate the WASI runtime; this repository's manifest alone does not prove that the package supports every extension.
2. Build production dependencies and frontend assets:

   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```

   Ensure the deployment artifact contains `vendor/` and `public/build/`; both are excluded from Git.
3. Configure these values as Wasmer environment variables/secrets. Do not put secret values in `wasmer.toml` or commit them:
   - `APP_KEY` (generate once for production and keep it stable)
   - `APP_URL` (the final HTTPS domain), `APP_DEBUG=false`
   - `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` (initial admin seed only)
   - `GOOGLE_APPS_SCRIPT_URL`, `GOOGLE_APPS_SCRIPT_SECRET`
4. Ensure the Wasmer runtime can write to Laravel's `storage/` and `bootstrap/cache/` directories, and can make verified HTTPS requests to Apps Script.
5. Once the MySQL variables are available in the Wasmer runtime, run `php artisan migrate --force`. Seed the initial admin once with `php artisan db:seed --force`, then verify `/login`, client onboarding, Drive folder creation, and PDF export.

The local Wasmer CLI is needed to validate the PHP WASI package, file permissions, and deployment. Do not use SQLite on an ephemeral filesystem for production: database records, sessions, and cache data must survive restarts and redeployments.

## Routes

- `/login` - admin login
- `/admin` - admin dashboard
- `/admin/clients/{client}` - client detail and management
- `/onboarding/{token}` - token-protected client onboarding

## Security

Never commit `.env`, real passwords, API keys, credential values, or client documents.
Use HTTPS in production and keep the Google Drive parent folder restricted to authorized staff.
