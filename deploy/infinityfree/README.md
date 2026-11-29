# Deploying CITE Tracker on InfinityFree

This folder (`alumni-cite-tracker-infinityfree`, branch `deploy/infinityfree`) is
the InfinityFree version of the app. It is the same app plus the **web
scheduler**: InfinityFree has no cron jobs and no background workers, so
scheduled emails run when the site is used (see below).

Site: https://alumni-cite-tracker.ifree.page

## What is different from the main project

|                                                                   | Main project (laptop / server with cron) | This InfinityFree version (`CITE_WEB_SCHEDULER=true`)         |
| ----------------------------------------------------------------- | ---------------------------------------- | ------------------------------------------------------------- |
| Login codes, one Resend, Add Graduate invite, one update reminder | queued, sent by `queue:work`             | sent **right away**                                           |
| Bulk emails (Bulk Upload, Send all, announcements, reminders)     | `queue:work`                             | sent in small batches (15 s) when the site is used            |
| Automatic reminders                                               | cron, at the Settings hour               | first use of the site **after** the Settings hour, once a day |
| Scheduled announcements                                           | cron, every 15 min                       | first use of the site after their time                        |

Who triggers it: while an **admin has the panel open**, a quiet background ping
(every minute) runs anything that is due. Otherwise **any visitor** runs it once
it has been overdue for 10 minutes. If nobody visits, it waits (late, never lost).

## 1. Get the database ready (once)

InfinityFree has no SSH, so `php artisan migrate` cannot run there. Copy your
local database instead (it is already fully migrated):

1. Optional: remove demo data first: `php artisan cite:delete-demo` (in the main project).
2. On your PC open phpMyAdmin (XAMPP) → database `alumni-cite-tracker` → **Export** → Format **SQL** → **Export**.
3. InfinityFree control panel → **MySQL Databases** → open **phpMyAdmin** for
   your app database (the one named in `.env.infinityfree`) → **Import** → choose the .sql file → **Import**.

Your admin account comes along with the database.

## 2. Build the upload folder

In this folder, in PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File deploy\infinityfree\build.ps1
```

It builds the frontend, copies only what the server needs, installs PHP packages
without development tools, adds `.env` (from `.env.infinityfree`) and `.htaccess`,
and makes `deploy\infinityfree\dist\htdocs` (about 8,600 files, 36 MB).

`.env.infinityfree` holds the InfinityFree database and Gmail passwords. It is
ignored by git: never commit or share it.

## 3. Upload

1. InfinityFree control panel → **FTP Details** (host, username, password).
2. FileZilla → connect → open the `htdocs` folder on the server → delete the default files there.
3. Upload **everything inside** `deploy\infinityfree\dist\htdocs` into `htdocs`
   (including the hidden `.env` and `.htaccess`; in FileZilla: Server → Force showing hidden files).

## 4. Test

1. Open https://alumni-cite-tracker.ifree.page → landing page shows.
2. Log in as admin → Dashboard.
3. **Send one email to yourself** (Invitations → Resend on your own test graduate).
   If it shows _failed_, Gmail SMTP may be blocked from InfinityFree; the error text is shown in the list.
4. Schedule an announcement a few minutes ahead, keep the admin panel open: it is sent within a minute after its time.

Note: in production the app asks for strong passwords (12+ characters with upper
and lower case, a number and a symbol), also for graduates activating their account.

## Updating later

1. Bring in changes from the main project: `git merge main` (in this folder).
2. Run `build.ps1` again and upload the changed files (or everything).
3. If the update has **new migrations**, the database must change too: export the
   database again from your PC after `php artisan migrate`, and import it (this
   replaces the data on InfinityFree), or ask for the SQL of the new migration.

## If something goes wrong

- Blank page / "500": set `APP_DEBUG=true` in the uploaded `.env` for a moment,
  reload to see the error, then set it back to `false`. The log is
  `storage/logs/laravel.log` (download it with FileZilla).
- Emails stay "queued": open the admin panel and leave it open for a minute (the ping sends them).
