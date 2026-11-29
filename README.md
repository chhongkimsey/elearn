# eLearn

A bilingual (English / Khmer) e-learning platform built with Laravel 13, Breeze (Blade + Alpine + Tailwind), MySQL, Laravel Reverb and dompdf.

- **Students** browse published courses, enroll, watch lessons, discuss each lesson in real time, take the final quiz and download a verifiable certificate.
- **Teachers** build courses (sections, lessons, files, quiz), submit them for review, and can also enroll in other teachers' courses as learners. Opening your own course always runs in **preview mode** (nothing is saved).
- **Admins** publish courses, manage users (role, activate/deactivate), categories and enrollments.

## Requirements

PHP 8.3+, Composer, Node.js + npm, MySQL.

## Setup

```bash
composer install
cp .env.example .env        # then set DB_* and the REVERB_* keys
php artisan key:generate
php artisan migrate --seed  # demo users + demo courses
php artisan storage:link    # course thumbnails
npm install
```

Demo accounts (password `password`): `admin@test.com`, `teacher@test.com`, `student@test.com`.

## Running locally — 4 processes

| Command | Why it is needed |
| --- | --- |
| `php artisan serve` | The web app at http://127.0.0.1:8000 |
| `npm run dev` | Compiles CSS/JS (use `npm run build` once instead if you are not editing the front end) |
| `php artisan reverb:start` | WebSocket server — live lesson comments and live notifications |
| `php artisan queue:work` | **Required.** Comment notifications are queued (`QUEUE_CONNECTION=database`); without a worker they are never delivered |

Start all of them in one terminal:

```bash
npx concurrently "php artisan serve" "npm run dev" "php artisan reverb:start" "php artisan queue:work"
```

## Files

- Lesson files (video / PDF / slides) and lesson attachments are stored on the **private** disk (`storage/app/private`) and served only to users who can access the course (`lessons.file`, `lessons.attachments.download`).
- Older installs kept these files on the public disk. Move them once with:

  ```bash
  php artisan elearn:privatize-files --dry-run   # preview
  php artisan elearn:privatize-files
  ```

  Until you do, the app still finds the old files.
- Course thumbnails stay on the public disk (`php artisan storage:link`).

## Course status flow

`draft` → teacher clicks **Submit for review** → `pending` → admin clicks **Publish** → `published`.
The teacher can **Unpublish** (or cancel a pending request) at any time, which returns the course to `draft`. Only published courses appear on the home page.

## Certificates

A certificate row (`certificates` table) is created the first time a student qualifies (all lessons completed + final quiz passed). The PDF always shows the stored code and issue date. Anyone can verify a code at `/verify-certificate`. Codes from certificates downloaded before this table existed still verify.

## Tests

```bash
php artisan test
```
