# FishTrack

FishTrack processes underwater survey videos with a trained YOLO checkpoint and ByteTrack. It stores detections and survey estimates in MySQL and serves private reports through Laravel.

## Run locally on Windows

Use PHP 8.5 with MySQL PDO, Composer, Node.js 22.20 or newer in the 22 series, Python 3.13 (64-bit), and MySQL. With WAMP, start MySQL and add the PHP 8.5 directory to your terminal's PATH. Create a MySQL database named `fishtrack` and set its connection details in `.env`.

From the project directory, run the following for a fresh installation. Keep your existing `.env` and application key when updating an installed copy.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate --no-interaction
php artisan migrate --seed --no-interaction
npm ci
npm run build
py -3.13 -m venv python_service/.venv
.\python_service\.venv\Scripts\python.exe -m pip install -r python_service/requirements.txt
```

Place your trusted trained checkpoint at `python_service/models/best.pt`. Start the web app, queue worker, and Python service in one terminal:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\start-fishtrack.ps1
```

The launcher prints the local address. Sign in or use the first-account registration screen on a fresh local installation. Keep the launcher running while you process videos. It applies this project's 2 GB PHP upload settings. If the page is unstyled after closing Vite, remove its stale `public/hot` marker and run `npm run build`.

## Process a survey

1. Upload the footage under **Video library**. The limit is 2 GB per file.
2. Create a **Monitoring session** for the upload and set its site and survey date.
3. Select **Run real model**. Refresh the session page to check the result. The queue worker can take longer for larger videos or CPU-only inference.
4. Play or download the annotated video from the session page. Open **Reports** for the survey totals, class counts, and biodiversity indicators. Use **Download CSV** or **Print / Save PDF** and select **Save as PDF** in your browser.

The dashboard counts each uploaded video once, using its latest completed model run across all its surveys. Detection counts are frame observations. The fish estimate counts each assigned ByteTrack ID once per run, using the class most frequently assigned to that track. The same fish can appear in multiple videos or gain a new track after leaving view. Relative abundance uses the tracked fish total. Richness, Shannon diversity, and evenness use mapped species with a positive track count, excluding unclassified fish. Review the results against labeled footage before using them as survey findings.

## Model and account settings

**Settings** shows the checkpoint name, load status, and class mapping. The confidence threshold you save is recorded with each new processing run. A lower threshold can produce more false detections. If the checkpoint is missing or cannot load, uploads and session management still work and processing waits for a usable checkpoint.

Set `FISHTRACK_MODEL_PATH` in the Python process environment to select a different trusted checkpoint. A relative model path is resolved from `python_service`. Restart Python after changing it. For a new checkpoint with different labels, update `database/seeders/FishSpeciesSeeder.php` to match its model labels and run `php artisan db:seed --class=FishSpeciesSeeder --no-interaction`. Update species notes from the server terminal with `php artisan fishtrack:species spiny-chromis --description="Your survey notes"`.

For a deployed installation, create accounts from the server terminal with `php artisan fishtrack:create-user operator@example.com`. The command prompts for a name and password.

## Administration

New accounts have the **Researcher** role. To grant the **Admin** role to an existing active account, run `php artisan fishtrack:grant-admin operator@example.com` on the server. Open **Administration** from the sidebar after signing in.

Use **Manage users** to create accounts, assign roles, set passwords, and activate or deactivate accounts. Under **Monitoring records**, administrators can update survey details between processing runs, review run history and videos, and open reports for CSV or PDF export.

## Deploy to your own server

Set `APP_ENV=production`, `APP_DEBUG=false`, and the HTTPS `APP_URL`. Use a dedicated MySQL account and serve the Laravel `public/` directory. Set the web server, proxy, and PHP upload limits to accept a 2 GB file plus multipart overhead. Configure a writable, private storage directory with enough space for PHP's temporary upload, the original video, and the annotated copy. Both Laravel and Python need access to the same private directory. Override it with the same absolute `FISHTRACK_PRIVATE_STORAGE` in both process environments if it differs from `storage/app/private`.

Build the assets, apply migrations and seed the catalog, then run `php artisan optimize --no-interaction`. Use your operating system's service manager to run:

- Laravel through your production web server.
- Python from `python_service` with `python -m uvicorn main:app --host 127.0.0.1 --port 8100` using the project virtual environment. Keep the processing API on the loopback interface.
- The Laravel queue worker with `php artisan queue:work database --queue=video-processing --sleep=1 --tries=1 --timeout=82800 --no-interaction`. Keep the queue on the same database connection as the application and restart the worker after deploying PHP changes.
- The Laravel scheduler with `php artisan schedule:work --no-interaction`, or run `php artisan schedule:run --no-interaction` every minute. The scheduler recovers interrupted analyses so researchers can retry them.

Back up MySQL and private storage together. Run `php artisan fishtrack:audit-storage --no-interaction` to list unreferenced private files for review. If processing fails, check the Laravel queue and Python logs together, then start a new run from the session.

Counting-method provenance is stored with the run. Installations awaiting the provenance migration store it beside the annotated video, so include these files in private-storage backups.

## Verification commands

```powershell
php vendor/bin/phpunit
Push-Location python_service
.\.venv\Scripts\python.exe -m unittest discover -s tests
Pop-Location
npm run build
```
