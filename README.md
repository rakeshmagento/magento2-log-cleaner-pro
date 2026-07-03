# RakeshJakhar_LogCleaner

Scheduled cleanup of Magento `var/log/*` files, with an admin email report after every run.

## What it does

- Scans `var/log` (optionally including subfolders like `var/log/report`) for files matching
  configurable glob patterns (default `*.log`).
- Cleans files older than a configurable retention period (default 7 days).
- Cleanup mode is configurable: **truncate** (empty the file in place - safe for logs a running
  process still has open, e.g. `debug.log`/`system.log`) or **delete** (remove the file entirely).
- Runs on a weekly cron (`0 0 * * 0` = every Sunday at midnight by default), with the schedule
  itself editable from the admin without a deploy.
- Emails an admin-configurable recipient a summary of the run: files scanned/cleaned/skipped,
  disk space freed, duration, and any errors.
- Always excludes its own log file (`var/log/logcleaner.log`) from cleanup.

## Admin configuration

Stores > Configuration > Advanced > **Log Cleaner**

- **General Settings**: enable/disable, dry run mode (report only, no changes made).
- **Cleanup Settings**: retention period, cleanup mode, file patterns, include subdirectories,
  excluded file names.
- **Cron Schedule**: raw cron expression (default weekly at midnight).
- **Email Notification**: enable/disable, recipient, sender identity, email template.

## Manual run (CLI)

```
bin/magento logcleaner:run [--dry-run] [--notify]
```

`--dry-run` scans and reports without modifying any file, regardless of the admin dry-run
setting. `--notify` forces the notification email even if disabled in configuration.

## After installing

```
bin/magento module:enable RakeshJakhar_LogCleaner
bin/magento setup:upgrade
bin/magento cache:flush
```
