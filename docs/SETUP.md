# SiagaNow local setup

Work from the Laravel repository root. Review the intended environment before changing files or starting a service. Laravel and the Flutter client use separate projects. Keep model configuration and provider credentials in their existing approved environment.

## Inspect

Run `php --version`, `composer --version`, `node --version`, and `npm --version`. The Laravel manifest requires PHP 8.3 or later within PHP 8. Use a PDO driver appropriate to the chosen database. The verified build used PHP 8.3.33, Composer 2.10.2, Node 24.20.0, npm 11.19.0, and Vite 8.3.5. Use `composer.lock` and `package-lock.json` to resolve dependencies and match the tool versions for exact asset comparisons. Keep both lockfiles intact.

`composer setup` is an informational entry point. It can run before dependency installation or environment initialization.

## Install dependencies

In a disposable checkout or the intended development copy, run `composer install --no-interaction` and `npm ci --ignore-scripts` as explicit steps. Composer's autoload hook clears compiled bootstrap state and runs Laravel package discovery. npm replaces that checkout's `node_modules` with the locked tree. Both commands may need cache or registry access. For offline build verification, use an already installed tree resolved against the lockfile and copy it into the disposable workspace.

## Initialize a fresh local environment

Create `.env` from `.env.example` only if `.env` is absent. From the intended checkout, this PowerShell command refuses to overwrite it.

```powershell
[System.IO.File]::Copy((Get-Item -LiteralPath '.env.example').FullName, (Join-Path (Get-Location).Path '.env'), $false)
```

Review the new file privately and select the intended database and application URL before booting Laravel. Inspect inherited environment variables and any cached Laravel config before a state-changing command. Generate the key once in that new environment using `php artisan key:generate`. Keep an existing key to retain access to encrypted application data and sessions.

For isolated tests, use `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `SESSION_DRIVER=array`, `CACHE_STORE=array`, and `QUEUE_CONNECTION=sync` as defined in `phpunit.xml`. An intentional persistent local runtime requires its own database. Run `php artisan migrate` only after approval of the exact database and operation. Approve seeding separately after reviewing the selected seeder. Setup leaves both operations explicit.

## Build web assets

Run `npm run build` in the checkout whose assets may be replaced. Vite builds the CSS entry and the two JS entries from `vite.config.js`, writing a manifest and hashed files beneath that checkout's `public/build`. The build uses the source templates under `resources/views`, JavaScript under `resources/js`, Laravel's versioned vendor pagination views, and locked npm inputs. The map bundle includes the installed Leaflet package's CSS, JavaScript and referenced images. Compiled Blade and other runtime files are outside the build context. Vite does not bundle the project's directly served `public/css` and `public/js` files.

To compare outputs, use two clean disposable copies of these sources and the same installed dependency snapshot. Build each in place and compare relative output paths, manifest content, and SHA-256 hashes of every file in `public/build`. Preserve another installation's assets by keeping the builds in separate paths.

## Start the intended runtime

To start local Laravel explicitly, use `php artisan serve --host=127.0.0.1` in the configured development copy. Use `npm run dev` only for its local Vite workflow. The Composer `dev` alias launches Laravel's development command and should be used deliberately. Review queue, scheduler and public storage needs independently. `php artisan storage:link` changes the filesystem and should target only the intended application. Development commands do not authorize deployment or live provider operation.

The project-creation Composer hooks are for fresh project creation. They may create the environment, generate a key, touch SQLite or migrate. Composer update can force-publish Laravel assets. These hooks and the explicitly approved database/deployment workflow are separate from inspection and the staged local procedure above.

## Configure Android map tiles

Set `SIAGANOW_TILE_URL` through Flutter's `--dart-define` to use an approved HTTP(S) XYZ template containing `{z}`, `{x}`, and `{y}`. Provide the provider's required visible credit with `SIAGANOW_TILE_ATTRIBUTION`. Set `SIAGANOW_TILE_ATTRIBUTION_URL` if that credit has an HTTP(S) link. Without a valid template, the app uses the default OpenStreetMap tiles and their attribution.
