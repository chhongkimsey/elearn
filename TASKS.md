# eLearn — Task Spec for Claude Code

> **សម្រាប់អ្នកប្រើ៖** បើក Claude Code ក្នុង folder នេះ ហើយវាយ៖
> `Read TASKS.md and do Phase 1. Stop and report when Phase 1 is done.`
> ធ្វើម្តងមួយ Phase។ ពិនិត្យ និងសាកល្បងក្នុង browser មុនបន្តទៅ Phase បន្ទាប់។

---

## 0. Context (read first)

**Stack:** Laravel 13, PHP 8.3, Breeze (Blade + Alpine + Tailwind), MySQL (`elearn_db`), Reverb (real-time), Vite, dompdf (certificates). Code comments are in Khmer — keep writing new comments in Khmer.

**Roles:** `users.role` enum `admin | teacher | student`. Role middleware alias `role` → `App\Http\Middleware\RoleMiddleware` (usage: `role:teacher` or `role:student,teacher,admin`).

**Key product rule:** A **teacher can both teach and learn**. Teachers teach their own courses (`courses.teacher_id`) and can enroll in other teachers' courses as a learner. A teacher must never need to enroll in their own course — they get a preview instead.

**Already done (do not redo):**
- `Course::isOwnedBy(?User $user)` and `Course::canBeAccessedBy(?User $user)` exist in `app/Models/Course.php` (enrolled OR owner OR admin).
- `Student/LearningController::learn` and `Student/QuizController::checkEnrollment` use `canBeAccessedBy()`.
- `PublicCourseController::enroll` redirects the owner to preview instead of enrolling.
- Navigation has **Dashboard / Teaching (teachers only) / My Learning / Browse Courses** (desktop + responsive).
- `courses/show.blade.php` shows **Manage Course** + **Preview as Student** to the owner.
- "Instructor" badge in lesson comments only shows for the course's own teacher.

**Demo accounts (UserRoleSeeder):** `admin@test.com`, `teacher@test.com`, `student@test.com`, password `password`.

### Working rules
1. Do one phase at a time. At the end of each phase: run `php artisan route:list`, `php artisan test`, and report what changed (files + one line each).
2. Do **not** run remote install scripts (e.g. `php.new`) or install `laravel/boost` without asking the user first. If PHP/Composer is missing, stop and tell the user.
3. Do not drop or rename existing DB columns that hold data. Destructive DB changes go only in new migrations, and must be mentioned in the report.
4. Keep existing route **names** working (views use them). If you remove a duplicate route, keep the protected copy with the same name.
5. Every new user-facing string goes through `__()` and gets an entry in both `lang/en.json` and `lang/km.json`.
6. Write a Feature test for every security fix (a test that fails before the fix and passes after).

---

## Phase 1 — Bugs & security (ជួសជុលកំហុស និងសុវត្ថិភាព)

### 1.1 Duplicate `enrollments` migration
- Two migrations create `enrollments`: `2026_09_24_140012_create_enrollments_table.php` and `2026_11_07_152231_create_enrollments_table.php`. `migrate:fresh` fails.
- Keep **one** create migration with columns: `id, user_id (FK cascade), course_id (FK cascade), enrolled_at (timestamp, useCurrent), timestamps, unique(user_id, course_id)`.
- Delete the `2026_11_07_152231` file and add `enrolled_at` to the `2026_09_24` one. Then, for existing databases where the 2026_11_07 migration already ran, add a **new** guarded migration: `if (! Schema::hasColumn('enrollments','enrolled_at'))` add it. Also remove the deleted migration's row from the `migrations` table inside that migration (`DB::table('migrations')->where('migration','2026_11_07_152231_create_enrollments_table')->delete()`).
- Verify: `php artisan migrate:fresh --seed` succeeds.

### 1.2 `routes/web.php` cleanup
Currently several routes are defined twice — once at the top **outside** `auth`, once inside. Laravel keeps the later one, but these exist **only** outside `auth` and are therefore public:
- `GET /learn/{course:slug}/quiz/start` (`student.quiz.take`)
- `GET /learn/{course:slug}/quiz/result/{attempt}` (`student.quiz.result`)
- `POST /notifications/read-all` (`notifications.readAll`) — crashes for guests (null user).

Do:
- Delete the whole top block of duplicates (the closure `/dashboard`, the comments/notifications block, the student quiz block). Keep `/lang/{locale}` and `/verify-certificate` public.
- Inside the `auth` group, have exactly one copy each of: `dashboard`, all 4 student quiz routes (`show`, `take`, `submit`, `result`), comments `store`/`destroy`, `notifications.readAll`.
- Move teacher quiz routes (`teacher.quiz.manage`, `teacher.quiz.store`, `teacher.quiz.questions.store`, `teacher.quiz.questions.destroy`) into the `role:teacher` group. Keep their URLs and names as they are (do not let the `teacher.` name prefix double up — use the group without `name()` or rename carefully and update views).
- Move attachment `store`/`destroy` into the `role:teacher` group; keep `download` in `auth`.
- Remove the duplicate enroll route `student.courses.enroll` → it points to `LearningController::enroll()` which **does not exist**. First `grep -rn "student.courses.enroll" resources app` — if anything uses it, switch it to `courses.enroll`.
- `student.courses.certificate` and `student.certificate.download` both exist on purpose (old + new name) — keep both.
- Test: guest hitting `quiz/start`, `quiz/result/{id}`, `notifications/read-all` → redirect to login.

### 1.3 `LessonAttachmentController` has no authorization (critical)
Right now any logged-in user can upload to any lesson, download any attachment, and delete any attachment.
- `store(Lesson $lesson)`: only the course owner (`$lesson->section->course->isOwnedBy(auth()->user())`) or admin. Else 403.
- `destroy(LessonAttachment $attachment)`: same rule.
- `download(LessonAttachment $attachment)`: `$course->canBeAccessedBy(auth()->user())`. Else 403.
- Validate uploads: `mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,txt,png,jpg,jpeg` and `max:20480`.
- Use `Storage::disk(...)` instead of `storage_path()` + `unlink()`.
- Tests: student not enrolled → 403 on download; other teacher → 403 on store/destroy; owner → OK.

### 1.4 Draft courses are public
`PublicCourseController::index` lists all courses and `show`/`enroll` work for drafts.
- Add `Course::scopePublished($q)` → `where('status','published')`.
- `index`: only published.
- `show`: 404 for drafts unless the viewer `isOwnedBy` or is admin.
- `enroll`: 404/403 for drafts.
- Check `DemoCourseSeeder` sets demo courses to `published` so the home page isn't empty after seeding.

### 1.5 Missing enrollment checks
- `LearningController::markComplete(Lesson $lesson)`: require `$lesson->section->course->canBeAccessedBy(auth()->user())`. Also check that the lesson actually belongs to that course.
- `LessonCommentController::store`: same check.
- `LearningController::learn`: if `?lesson=ID` doesn't belong to the course, fall back to the first lesson (currently `$currentLesson` can be null → view crash). Handle a course with zero lessons gracefully.

### 1.6 Teacher course CRUD is incomplete
`Route::resource('courses', Teacher\CourseController::class)` registers `show`, `update`, `destroy`, but the controller only has `index/create/store/edit`.
- Add `update` (same validation as `store`, replace thumbnail and delete old file, regenerate slug only if title changed) and `destroy` (owner only; delete thumbnail and lesson files).
- Either add `show` or restrict the resource: `->except('show')`.
- Make sure `edit.blade.php` has a working update form (`PUT`) and a delete button.

### 1.7 Real-time comments are wired to a class that doesn't exist
`LessonCommentController::store` broadcasts `App\Events\LessonCommentPosted` (doesn't exist). The real events are `NewCommentEvent` and `CommentDeleted`, and neither is ever dispatched.
- In `store`: `broadcast(new NewCommentEvent($comment))->toOthers();`
- In `destroy`: `broadcast(new CommentDeleted($comment->lesson_id, $comment->id))->toOthers();`
- Remove the `Schema::hasColumn(...)` column guessing — the column is `comment` (see `2026_09_25_164741_create_lesson_comments_table.php`). Use `$comment->comment` everywhere, including the view (`learn.blade.php` currently does `comment ?? body ?? content ?? message`).
- Channel: change the events to a **private** channel `lesson.{id}` and authorize it in `routes/channels.php` with `Course::canBeAccessedBy`.
- In `learn.blade.php`, add an Echo listener: `Echo.private('lesson.{{ $currentLesson->id }}').listen('.comment.posted', …).listen('.comment.deleted', …)` that inserts/removes the comment in `#comments-list`. Escape user text (no raw `innerHTML` of user input).
- Broadcasting must not break posting when Reverb is down: wrap broadcasts in `try/catch` and `report($e)`.

### 1.8 Config
- `.env`: `BROADCAST_CONNECTION=reverb` appears twice — remove the duplicate.
- Make `.env.example` match the real keys (Reverb, `QUEUE_CONNECTION=database`, `DB_DATABASE=elearn_db`) without secrets.

**Phase 1 done when:** `migrate:fresh --seed` works, `route:list` shows no duplicate URIs, all new tests pass, and you can do in the browser: teacher creates/edits/deletes a course, uploads/deletes an attachment; student enrolls in a published course, completes lessons, comments, and sees another user's comment appear without refreshing (with `php artisan reverb:start` running).

---

## Phase 2 — Teacher as learner + finish half-built features (បំពេញមុខងារ)

### 2.1 Teacher-as-learner polish
- `Student/DashboardController` ("My Learning"): list courses the user is enrolled in. For teachers, exclude their own courses. Show an empty state with a "Browse Courses" button.
- Teacher dashboard (`teacher.dashboard`): add a small "Courses I'm learning" card (count + link to My Learning).
- `/dashboard` redirect stays role-based (teacher → teacher dashboard).
- Preview mode: when the owner/admin opens `student.learn` without being enrolled, show a yellow banner "Preview mode — progress is not saved". In preview: hide/disable "Mark complete", don't create quiz attempts (show the result without saving), and hide the certificate button.
- Certificates and reviews remain enrollment-only. Block the owner from reviewing their own course.
- Comment notifications: notify the course owner as "teacher"; other teachers who are enrolled are notified like students.

### 2.2 Teacher content management
- Sections: edit title, delete (with its lessons and files), reorder (up/down buttons or drag with Alpine; save `order_sort`).
- Lessons: edit, delete (delete stored file), reorder within a section.
- Course status: teacher can "Submit for review" / "Unpublish". Admin publishes. (Option: add `pending` to the status enum via a new migration.)

### 2.3 Admin
- Categories CRUD (`admin.categories.*`).
- Users: search, filter by role, activate/deactivate (add `is_active` boolean via migration; block login for inactive users in `LoginRequest`). Admin can't demote/deactivate themselves.
- Enrollments list: filter by course/user, remove an enrollment.

### 2.4 Certificates
- New table `certificates`: `id, user_id, course_id, code (unique), issued_at, timestamps, unique(user_id, course_id)`.
- Create the row the first time the student qualifies (all lessons done + quiz passed). PDF uses `code` and `issued_at` (today it uses `now()`, so the date changes on every download).
- `CertificateVerificationController`: look up by `code` (today it loads **every** enrollment and md5s each one). Keep old `CERT-` + md5 codes valid: generate new rows using the same formula so existing PDFs still verify.

### 2.5 Files
- Lesson files and attachments go on a private disk (`local`), served through a controller that checks `canBeAccessedBy`. Video can use `response()->file()` with range support. Migrate existing files from `public` with an artisan command.

### 2.6 Queue & notifications
- `NewLessonCommentNotification` is not queued → `implements ShouldQueue`. Document in README that `php artisan queue:work` and `php artisan reverb:start` must run.

### 2.7 Translations
- Wrap all hard-coded UI strings in `__()` (welcome, courses/show, learn, quizzes, teacher, admin views). `lang/km.json` currently has ~33 keys; add Khmer for all.
- Delete unused `resources/views/student/quizzes.blade.php` if nothing references it.

---

## Phase 3 — Port from the older project `D:\Sarona\elearn` (យកពីកំណែចាស់)

> The older version lives at `D:\Sarona\elearn`. Read it but do not modify it. Ask the user for access if you can't reach it.

- **Policies:** port/create `CoursePolicy`, `SectionPolicy`, `LessonPolicy`, `QuizPolicy`, `LessonAttachmentPolicy`, `LessonCommentPolicy`. Replace scattered `abort_if(... teacher_id ...)` checks with `$this->authorize()` / `Gate`. Use `isOwnedBy` / `canBeAccessedBy` inside them.
- **Assignments:** teacher creates assignments per course/section (title, instructions, due date, max score, optional file); student submits (text + file, **private** storage, download only after a policy check); teacher grades with feedback; student sees grade. Notify on new assignment and on grading.
- **Chat:** 1-to-1 chat between users who share a course (student ↔ teacher, and teacher ↔ teacher). Reverb `MessageSent` event on a private channel, `throttle:60,1` on the send route.
- **Tests:** port the old Feature tests (admin, assignments, chat, quizzes, policies, rate limit, locale) and adapt to this schema.
- **Docs:** port `DEPLOYMENT.md` and update it for this project (queue worker, Reverb, `storage:link`, `APP_DEBUG=false`).

---

## Phase 4 — New features (មុខងារថ្មី)

- **Teacher analytics:** per course — enrolled count, per-student progress %, quiz average/pass rate, last activity. Export CSV.
- **Quizzes:** optional quiz per section, max attempts, time limit, shuffle questions/options, don't reveal correct answers until passed (configurable).
- **Email:** email verification (`MustVerifyEmail`) and password reset with a configured mailer.
- **Paid courses (optional, ask user first):** `price` on courses, checkout via Bakong KHQR or ABA PayWay, enrollment created only after payment confirmation webhook.
- **Ops:** scheduled DB backup, health check, `APP_DEBUG=false` in production.

---

## Report format (after each phase)
```
Phase N — done
Changed files:
- path — what changed (1 line)
New migrations: …
New tests: … (X passed)
Manual test steps for the user: …
Open questions: …
```
