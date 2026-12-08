# Deploying to MilesWeb shared hosting (social.itsglymzo.com)

The upload zip already contains `vendor/` and the built CSS/JS, so the server needs no Composer or Node.

## 1. Check the hosting first

- [ ] PHP **8.3 or newer** for the subdomain (cPanel → MultiPHP Manager)
- [ ] Extensions: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `gd`, `fileinfo`, `ctype`, `dom`, `tokenizer`, `xml`
- [ ] MariaDB/MySQL database available
- [ ] Cron Jobs available, running every minute
- [ ] Outbound HTTPS allowed (to graph.facebook.com, graph.threads.com, api.pinterest.com)
- [ ] SSL certificate for the subdomain
- [ ] `upload_max_filesize` and `post_max_size` at least 12M; `memory_limit` at least 256M
- [ ] Document root of the subdomain can point to a sub-folder

## 2. Upload

1. In cPanel File Manager, upload the zip **outside** `public_html`, for example to `/home/USER/`, and extract it. You get `/home/USER/glymzo-social-hub/`.
2. Set the subdomain's **document root** to `/home/USER/glymzo-social-hub/public`.

Only `public/` may be reachable from the web. Never point the domain at the project folder itself: that would expose `.env`.

3. `storage/` and `bootstrap/cache/` must be writable (755 is usually right on cPanel).

## 3. Database and settings

1. cPanel → MySQL Databases: create a database and a user, and give the user all privileges on it.
2. Copy `.env.example` to `.env` (turn on "Show hidden files") and fill in `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `ADMIN_EMAIL` and `ADMIN_PASSWORD` (12+ characters). Put the password in quotes if it contains spaces or `#`.

## 4. Install

With cPanel **Terminal** or SSH:

```bash
cd ~/glymzo-social-hub
php artisan key:generate --force
php artisan app:install
```

Without a terminal, add each command as a temporary cron job, let it run once, then delete it:

```
/usr/local/bin/php /home/USER/glymzo-social-hub/artisan key:generate --force
/usr/local/bin/php /home/USER/glymzo-social-hub/artisan app:install
```

Then **delete the `ADMIN_PASSWORD` value from `.env`**.

> The PHP path differs between servers (for example `/opt/cpanel/ea-php83/root/usr/bin/php`). Ask MilesWeb which path runs PHP 8.3+ from cron.

**Back up `APP_KEY` from `.env`.** If it changes, the stored social tokens can no longer be read.

## 5. Scheduler cron (required)

Add one cron job, every minute (`* * * * *`):

```
/usr/local/bin/php /home/USER/glymzo-social-hub/artisan schedule:run >> /dev/null 2>&1
```

Without it, scheduled posts are not sent and Instagram/Threads uploads that are still processing do not finish.

## 6. Social platform apps

Add the IDs and secrets to `.env`. The Connect buttons stay disabled until you do. Register these redirect URIs exactly:

| App | Redirect URI | `.env` keys |
|---|---|---|
| Meta (Facebook + Instagram) | `https://social.itsglymzo.com/oauth/meta/callback` | `META_APP_ID`, `META_APP_SECRET` |
| Threads | `https://social.itsglymzo.com/oauth/threads/callback` | `THREADS_APP_ID`, `THREADS_APP_SECRET` |
| Pinterest | `https://social.itsglymzo.com/oauth/pinterest/callback` | `PINTEREST_APP_ID`, `PINTEREST_APP_SECRET` |

- **Meta** (developers.facebook.com): add Facebook Login. Permissions: `pages_show_list`, `pages_read_engagement`, `pages_manage_posts`, `instagram_basic`, `instagram_content_publish`, `business_management`. Instagram needs a Business or Creator account linked to a Facebook Page.
- **Threads**: uses its own app ID and secret. Permissions `threads_basic`, `threads_content_publish`. Add your accounts as testers until the app has advanced access.
- **Pinterest** (developers.pinterest.com): scopes `boards:read`, `pins:read`, `pins:write`, `user_accounts:read`. With trial access, pins are limited in visibility until you get standard access.

Each platform decides on app review, account eligibility and rate limits. Posts made by an app that is not yet approved or live may be visible only to you.

## 7. Check it works

1. Open `https://social.itsglymzo.com`, sign in, and edit a brand.
2. Create a post with an image and save it.
3. Connect **one** account, publish **one** test post, and confirm it on the platform and in History.
4. Schedule a post a few minutes ahead and confirm the cron sends it.
5. Connect the other platforms one at a time.

## Troubleshooting

| Problem | Check |
|---|---|
| Blank page or HTTP 500 | `storage/logs/`; PHP version; `storage/` permissions; database details |
| "APP_URL must be a public https:// address" | `APP_URL=https://social.itsglymzo.com` |
| Content Studio does not react, upload never finishes | Browser console. If `livewire.js` returns 404, run `php artisan livewire:publish --assets` |
| Platform cannot fetch the image | The site must be publicly reachable over HTTPS, with no password protection or bot firewall in front of `/media/public/` |
| Changed `.env` has no effect | `php artisan config:clear` |
| Forgot the password | `php artisan admin:create` with the same email |

## Updating later

Upload the new files over the old ones, but keep your `.env` and `storage/`. Then run `php artisan migrate --force`.

## Backups

Back up the database, `storage/app/private/` (images and logos) and `.env`.
