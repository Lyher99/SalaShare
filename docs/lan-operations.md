# SalaShare LAN operations

## Before release

- Confirm server capacity, backup location and retention, and who can restore data.
- Set the production app key and unique MySQL passwords in the deployment's private `.env.docker`. Preserve the app key with the protected backups because encrypted settings depend on it.
- Keep `APP_DEBUG=false`. Set `APP_URL` to the address students actually open. Keep database and Redis ports within Compose and limit inbound web access to the intended network.
- Use a trusted HTTPS hostname for the LAN release. An HTTPS reverse proxy can forward to the loopback Nginx port. Configure trusted proxy addresses for that deployment and forward the HTTPS scheme. The PWA can be checked on localhost before LAN setup.

## Initialize and verify

```sh
docker compose --env-file .env.docker up --build -d --wait
docker compose --env-file .env.docker exec app php artisan salashare:admin administrator@example.edu
docker compose --env-file .env.docker exec app php artisan migrate:status
docker compose --env-file .env.docker exec app php artisan schedule:list
```

Use the university administrator account to create the academic year and catalog. In Staff accounts, create each Faculty Admin and select their faculty. Faculty Admins can add local Faculty Staff and teachers. Both delegated roles can manage teaching assignments within their faculty. From a phone on the intended network, verify that a guest can open the library, preview a PDF, and download it. Confirm a second teacher cannot delete that PDF. After a controlled rollover test, verify normal materials remain and year-only materials disappear.

For a test database, load the development catalog with `php artisan db:seed --class=CatalogDemoSeeder` inside the app container.

## Backup

Back up both MySQL and the private uploads. Use a maintenance window. Allow active uploads and video jobs to finish before stopping web and worker processes. Keep the environment file separately in protected storage.

```sh
umask 077
backup_dir=$(mktemp -d)
docker compose --env-file .env.docker stop nginx app queue scheduler
docker compose --env-file .env.docker exec -T mysql sh -c \
  'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump --single-transaction --no-tablespaces -u "$MYSQL_USER" "$MYSQL_DATABASE"' \
  > "$backup_dir/salashare.sql"
docker compose --env-file .env.docker run --rm --no-deps -T app \
  tar --exclude='./video-parts' -C /var/www/html/storage/app/private -czf - . \
  > "$backup_dir/salashare-materials.tar.gz"
docker compose --env-file .env.docker up -d --wait
```

Check both commands and archive integrity before retaining the backup. If a backup step fails, bring the application services back up before investigating. Expired upload sessions are pruned by the scheduler. A video whose processing was interrupted may require a new upload if its temporary files were excluded from backup.

## Restore rehearsal

Restore into a separate Compose project with empty volumes and a different loopback port. Copy the original app key into the restore configuration and set independent database passwords. Run the following from the repository root using that restore environment file and the backup directory created above.

```sh
restore_env=/path/to/private-restore.env
export SALASHARE_RUNTIME_ENV="$restore_env"
docker compose -p salashare-restore --env-file "$restore_env" up -d --wait mysql redis
docker compose -p salashare-restore --env-file "$restore_env" exec -T mysql sh -c \
  'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -u "$MYSQL_USER" "$MYSQL_DATABASE"' \
  < "$backup_dir/salashare.sql"
docker compose -p salashare-restore --env-file "$restore_env" run --rm --no-deps -T app \
  tar -C /var/www/html/storage/app/private -xzf - \
  < "$backup_dir/salashare-materials.tar.gz"
docker compose -p salashare-restore --env-file "$restore_env" up -d --wait
unset SALASHARE_RUNTIME_ENV
```

Verify a staff login, a published document and its original filename, authorization on hidden files, and worker health before replacing a live deployment. Retain the live volumes until the restore has been confirmed.

The dashboard counts authorized full download requests. Preview, HEAD, and byte-range requests are excluded. The metric counts requests authorized by SalaShare, since clients can cancel the transfer.

## Optional Telegram alerts

The integration starts disabled. Configure the bot token and chat routing in the administrative Telegram screen. A test message queues separately. Check its status before enabling real alerts.
