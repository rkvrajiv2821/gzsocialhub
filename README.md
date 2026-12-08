# GLYMZO Social Hub

Private, single-administrator dashboard for preparing, approving, scheduling and publishing image posts for three brands on Instagram, Facebook, Threads and Pinterest.

- Laravel 13, Livewire 4, Tailwind CSS 4, MariaDB/MySQL, PHP 8.3+
- No queue worker: one cron entry drives scheduling
- Specification: [GLYMZO_Social_Hub_Project_Guide.md](GLYMZO_Social_Hub_Project_Guide.md)
- Going live: [DEPLOYMENT.md](DEPLOYMENT.md)

## Using it

1. **Accounts**: connect each brand's social accounts (needs developer app keys, see DEPLOYMENT.md). For Pinterest, also choose a board.
2. **Content → New post**: pick a brand, upload an image, write the caption, tick destinations, check the previews.
3. **Submit for approval**, then review it under **Approvals** and approve.
4. **Publish now** or **Schedule** (times are Asia/Kolkata).
5. **History** shows the real outcome of every attempt.

## Safety rules the code enforces

- Nothing is sent unless the current content version is approved.
- Editing a post removes its approval and schedule.
- A timeout or platform server error is never retried automatically. The destination is marked *Needs Reconciliation* until you check the account and say what happened.
- Overlapping scheduler runs cannot send the same destination twice.
- Access tokens are encrypted in the database and never sent to the browser.

## Local development

```bash
composer install
npm install && npm run build
cp .env.example .env      # set APP_ENV=local, APP_DEBUG=true, SESSION_SECURE_COOKIE=false and your database
php artisan key:generate
php artisan app:install   # or: php artisan admin:create
php artisan serve
php artisan schedule:work # runs the scheduler locally
php artisan test          # no real platform is ever called
```
