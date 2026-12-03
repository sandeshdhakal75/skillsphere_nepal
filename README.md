# SkillSphere Nepal – PHP/MySQL LMS MVP

A responsive starter learning platform built with PHP 8+, MySQL, HTML, CSS and vanilla JavaScript.

## Included
- Public homepage and course catalogue
- Registration, login and student dashboard
- Database-backed role and permission management with an administrator user console
- Persistent login throttling, revocable sessions, audit events and password recovery
- Admin course creation and editing with validated course thumbnail uploads
- Admin course builder for modules, lesson text, preview lessons, video and resource links
- Course thumbnails displayed on the homepage, course catalogue, course details and learner dashboard
- Admin-editable homepage copy, learning-area descriptions, live highlights and optional hero image
- Bilingual English/Nepali homepage, course, lesson, catalogue, Ask AI and institution content
- Admin-managed homepage image gallery and bilingual navigation links
- Nepali is the default visitor language; learners can switch to English from any page
- Site-wide keyboard skip navigation, screen-reader landmarks, and free local English/Nepali page read-aloud (manual start)
- Admin editing for the public course catalogue, Ask AI introduction/prompts, and institution training page
- Free course enrollment
- Public Ask AI assistant grounded in homepage, public-page, category and published-course information; supports English and Nepali
- Bilingual public article archive with optional multi-image galleries, user submissions, admin review, and featured placement on a selected public page
- Institutional training information page
- MySQL schema and initial categories
- CSRF protection, PDO prepared statements, password hashing and basic rate limiting

## Requirements
- PHP 8.1+ (8.2+ recommended)
- MySQL 8.0+ or compatible MariaDB
- PHP extensions: PDO, pdo_mysql, cURL, mbstring, OpenSSL
- Apache or Nginx

## Local installation with XAMPP
1. Copy the `skillsphere_nepal` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL from XAMPP.
3. Open phpMyAdmin: `http://localhost/phpmyadmin`.
4. Import `database.sql`.
5. Import `database/migrations/001_rbac.sql` into the `skillsphere` database. This additive migration also backfills roles for existing accounts.
6. Import `database/migrations/002_course_thumbnails.sql` into the `skillsphere` database.
7. Import `database/migrations/003_homepage_content.sql` into the `skillsphere` database.
8. Import `database/migrations/004_bilingual_experience.sql` into the `skillsphere` database.
9. Import `database/migrations/005_refresh_default_homepage_copy.sql` into the `skillsphere` database.
10. Import `database/migrations/006_footer_management.sql` into the `skillsphere` database.
11. Import `database/migrations/007_website_ask_ai.sql` into the `skillsphere` database.
12. Import `database/migrations/008_institution_inquiries.sql` into the `skillsphere` database.
13. Import `database/migrations/009_named_navigation_destinations.sql` into the `skillsphere` database.
14. Import `database/migrations/010_articles_and_submissions.sql` into the `skillsphere` database.
15. Import `database/migrations/011_article_images.sql` into the `skillsphere` database.
16. Import `database/migrations/012_mentors.sql` into the `skillsphere` database.
17. Import `database/migrations/013_category_badges.sql` into the `skillsphere` database.
18. Import `database/migrations/014_click_recommendations.sql` into the `skillsphere` database.
19. Import `database/migrations/015_article_ai_review.sql` into the `skillsphere` database.
20. Edit `config/config.php` or set environment variables for database credentials.
   If XAMPP MySQL is configured for port `3307`, set `DB_PORT=3307` (the default is `3306`).
   Alternatively, copy `config/config.local.example.php` to `config/config.local.php` (gitignored) and set `db_port`, `db_user`, `db_pass`, etc. there — these values are used whenever the matching environment variables are not set, and they work for every web server (Apache or the PHP development server) without extra configuration.
21. `BASE_URL` is auto-detected from the document root (for example `/skillsphere_nepal` when installed in a subfolder, or empty at the domain root), so no change is usually needed. To override it, set the `BASE_URL` environment variable or a `base_url` value in `config/config.local.php`.
22. Configure `APP_URL` to the absolute public URL if password recovery email is enabled. Configure `MAIL_FROM` and PHP mail transport for your hosting provider.
23. Ensure Apache `mod_rewrite` and `.htaccess` overrides are enabled so URLs can omit `.php`.
24. Open `http://localhost/skillsphere_nepal/install.php`.
25. Create the first administrator with a strong password.
26. Delete `install.php` after creating the administrator.
27. Open `http://localhost/skillsphere_nepal/`.

For the PHP development server, run `C:\xampp\php\php.exe -S 127.0.0.1:8000 -t . router.php` from the project folder. `router.php` provides clean extensionless page URLs in this server; Apache uses the rewrite rules in `.htaccess`. Without the router, the app keeps `.php` in generated links because the built-in server does not process `.htaccess`.

For a quick globally accessible test of this local setup, run `scripts\serve-test.ps1` (starts MariaDB, the PHP server, and a free Cloudflare quick tunnel that prints a public HTTPS URL). The tunnel URL changes each restart and only works while this machine is running.

## Deploy to free PHP/MySQL hosting with GitHub Actions

The repository includes `.github/workflows/deploy.yml`, which uploads the site to any FTP-enabled PHP/MySQL host on every push to `main` (and can be triggered manually from the Actions tab). This gives the site a permanent global URL that does not depend on a local machine. A free option is [InfinityFree](https://www.infinityfree.com/) (PHP 8, MySQL, free SSL, `.htaccess` support, no credit card).

1. Sign up at the host and create a website; note the free subdomain (for example `skillsphere-nepal.great-site.net`).
2. In the hosting control panel, create a MySQL database and note the database host, name, user and password.
3. Find the FTP details in the panel (host such as `ftpupload.net`, username, password, port usually `21`).
4. Add the FTP details as repository secrets on GitHub (Settings → Secrets and variables → Actions):
   - `FTP_HOST`, `FTP_USERNAME`, `FTP_PASSWORD`
   - `FTP_PORT` (optional, default `21`), `FTP_PROTOCOL` (optional, `ftp`, `ftps` or `ftps-legacy`), `FTP_SERVER_DIR` (optional, default `/`, must end with `/`; use the `htdocs` folder of the website)
5. Push to `main` (or run the **Deploy website to hosting via FTP** workflow manually). The workflow uploads the code and never deletes excluded folders such as `uploads/`, `private/`, `.venv`, or `config/config.local.php`.
6. Import `database.sql` followed by each `database/migrations/*.sql` in order into the remote database with the host's phpMyAdmin.
7. In the host's File Manager, create `config/config.local.php` (copy from `config/config.local.example.php`) with the remote database credentials, and create `uploads/` with the same `.htaccess` guard found in the local `uploads/` folder.
8. Open `https://your-subdomain/install.php`, create the first administrator, then delete `install.php`.

After this, every push to GitHub automatically redeploys the site. Note: the read-aloud feature requires local Piper installation and is not available on typical shared hosts (the site still works; only the voice button reports that the voice is not installed). Keep AI and mail secrets in the host's environment variables or in a host-side `config/config.local.php` — never commit them.

When upgrading an existing database, back it up first, then apply any migrations that have not yet been run. Migration `004_bilingual_experience.sql` adds Nepali content columns, translation storage, homepage gallery and editable navigation tables. It also copies existing homepage and public-page copy into the English translation records. Migration `005_refresh_default_homepage_copy.sql` refreshes only homepage fields that still match the original default copy; custom edits are left untouched.
Migration `006_footer_management.sql` adds placement controls for header/footer navigation and seeds the initial footer links. Use `/admin/footer.php` to edit the bilingual footer tagline and `/admin/navigation.php` to add, edit, reorder, hide, or delete header and footer links. The destination selector offers the site's pages and published courses, plus a validated custom path or HTTPS URL option.
Migration `007_website_ask_ai.sql` renames the AI entry point and refreshes only matching default copy. The public Ask AI page answers using public homepage, page, category and published-course information; it does not use learner accounts, unpublished content or general-purpose course tutoring.
Migration `008_institution_inquiries.sql` creates the private inquiry inbox. Submitted messages are saved for administrators before an email notification is attempted, so they remain visible at `/admin/inquiries.php` even when PHP mail is unavailable. Administrators with `settings.manage` can review messages from the dashboard and mark them as read.
Migration `009_named_navigation_destinations.sql` creates the bilingual destination directory. Administrators can add, rename, update, and remove named destinations at `/admin/navigation-destinations.php`; navigation links can select these saved destinations, published courses, or a one-off custom path/HTTPS URL.
Migration `010_articles_and_submissions.sql` adds the bilingual article archive and user submission workflow. Signed-in users can submit English and Nepali versions at `/submit-article.php`; administrators review submissions at `/admin/articles.php`, then publish them to the archive and optionally feature each article on the homepage, course catalogue, institutions page, or Ask AI page.
Migration `011_article_images.sql` adds optional article image galleries. Admins and signed-in authors can attach multiple JPEG, PNG, or WebP images (up to 5 MB each); published image galleries and articles are public to signed-in and signed-out visitors. The number of images per article has no application-level cap, though PHP/server upload limits still apply.
Migration `012_mentors.sql` adds bilingual tutor/mentor profiles and a public navigation link. Administrators with `settings.manage` can create, edit, publish, archive, and delete profiles at `/admin/mentors.php`. Published profiles appear at `/mentors.php` and each has a public detail page. Existing admin course management remains at `/admin/courses.php`; published courses automatically appear in the public catalogue at `/courses.php`.
Migration `013_category_badges.sql` adds editable short labels for learning-area cards (AI, IT, PD and LA for the initial categories). Administrators with `courses.manage` can add, edit, hide, reorder and delete learning areas at `/admin/categories.php`. Active areas appear on the homepage and link to their own course pages; deleting a category preserves its courses as uncategorized.
Migration `014_click_recommendations.sql` adds opt-in first-party click-interest tracking and stored admin suggestion history. Visitors can opt in or opt out; opting out removes their recorded recommendation history. Recommendation history is used for 30-day personalized suggestions, and AI site-improvement requests receive only anonymized aggregate trends for content visited by at least five distinct visitors. Administrators generate advisory suggestions manually at `/admin/ai-suggestions.php`; the system never applies them automatically.
Migration `015_article_ai_review.sql` adds article topics, bilingual AI summaries, review notes and an explicitly uncertain authorship estimate. With AI configured, submitting an article requires consent to send its text to the configured provider; the review remains advisory and admin approval is still required. The public article page shows the topic, summary and a note that the authorship estimate is not proof. Without AI configuration or when the provider fails, submissions remain available for manual admin review.

## AI setup
Ask AI uses an OpenAI-compatible Chat Completions endpoint. Configure these environment variables on the PHP server:

- `AI_API_KEY` – secret provider API key
- `AI_API_URL` – default `https://api.openai.com/v1/chat/completions`
- `AI_MODEL` – default `gpt-4.1-mini`

Example Apache environment configuration (adapt to your hosting provider):
```apache
SetEnv AI_API_KEY "YOUR_SECRET_KEY"
SetEnv AI_MODEL "gpt-4.1-mini"
```
Do not commit real API keys to source control or put them in JavaScript. Ensure outbound HTTPS and PHP cURL are enabled.

For a local OpenAI-compatible server, configure its Chat Completions URL and model as well as the key expected by that server:
```apache
SetEnv AI_API_KEY "YOUR_LOCAL_PROVIDER_KEY"
SetEnv AI_API_URL "http://127.0.0.1:1234/v1/chat/completions"
SetEnv AI_MODEL "your-local-model"
```
Once configured, article reviews and bilingual summaries run automatically when articles are submitted or saved. The article page does not call an AI provider until these server-side settings are available; user submissions also disclose provider processing and require consent.

The website chatbot uses `AI_API_KEY` and defaults to OpenAI when `AI_API_URL` is omitted. Article reviews and AI suggestion actions require an explicitly configured `AI_API_URL`; a key alone will not send article text to the default external endpoint.

## Free website read-aloud setup
English and Nepali read-aloud use local Piper neural voices and do not require an account, API key, device voice, or paid speech service. Run this one-time setup from the project directory in PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\setup_nepali_tts.ps1
```

The setup creates a project-local Python environment, installs the open-source Piper runtime, and downloads public English and Nepali voice models (about 140 MB total) into `private\tts`. Internet access is needed only for this initial setup; page text is processed on the website server when a visitor starts reading. Apache and the included PHP development-server router block direct model downloads. For Nginx, add a deny rule for `/private/` because Nginx does not read `.htaccess` files. PHP must allow `proc_open`; the setup script saves the local Python executable path for the app automatically.

The English and Nepali voice models are distributed from the public `rhasspy/piper-voices` repository. Their model cards identify datasets from [OpenSLR 83](https://www.openslr.org/83/) and [OpenSLR 43](https://www.openslr.org/43/), respectively, under CC BY-SA 4.0; the English model is fine-tuned from the CC0 rdh base, while the Nepali model is fine-tuned from Hi-Fi TTS Reader 92, whose recordings are identified by Piper as [OpenSLR 109](https://www.openslr.org/109/) under CC BY 4.0. Piper notes that dataset licenses and model-weight rights are distinct and that downstream users must evaluate applicable rights. The setup preserves each model card and does not package model weights in the application source. Review those notices before commercial use or redistribution. Piper's runtime is GPL-3.0-or-later.

For the PHP development server on Windows, set the local provider variables in the same PowerShell window before starting PHP, then restart the server so it inherits them:
```powershell
$env:AI_API_KEY = "YOUR_LOCAL_PROVIDER_KEY"
$env:AI_API_URL = "http://127.0.0.1:1234/v1/chat/completions"
$env:AI_MODEL = "your-local-model"
& "C:\xampp\php\php.exe" -S 127.0.0.1:8000 -t . router.php
```
Keep the key out of source files and chat. If your local model is on another address or port, use its actual Chat Completions endpoint.

The public Ask AI assistant receives current public page copy, active learning areas, and published course details as context. It does not receive learner account data, unpublished courses, or lesson content. It should report when requested information is not present on the website. Responses are generated by the configured AI provider and should be checked for accuracy.

## Admin access
The first administrator is created through `install.php`. Sign in and visit:
`/admin/courses.php` for courses, `/admin/categories.php` to manage learning areas, `/admin/mentors.php` to manage tutor/mentor profiles, `/admin/articles.php` to review and publish articles, `/admin/homepage.php` to edit the homepage, `/admin/homepage-images.php` to manage the gallery, `/admin/pages.php` to edit public-page content (including Ask AI prompts), `/admin/navigation.php` to manage header/footer links, `/admin/navigation-destinations.php` to manage named destinations, or `/admin/footer.php` to edit the footer tagline. Published articles appear on `/articles.php`; signed-in users can submit bilingual articles for review at `/submit-article.php`.

Access is checked against database-backed role assignments and permission slugs. A user can have multiple roles at once; permissions from all assigned roles are combined. The `admin` role is the super administrator; `academic_manager` and `course_manager` receive course-management permissions by default. Use `/admin/users.php` to assign multiple roles to an account and `/admin/roles.php` to create custom roles and permissions. Administrators with `settings.manage` can manage paired English/Nepali homepage and public-page copy, gallery photos, mentor profiles, footer tagline, and all navigation labels, destinations, placement, order and visibility. Users with `courses.manage` can manage learning areas and course titles, descriptions, learning outcomes, modules and lesson text. From the dashboard, course managers can start a course, manage catalogue entries, and preview the public catalogue; only courses marked Published are listed publicly.

The setup migration creates the built-in roles and maps existing `users.role` values into `user_roles`. Password reset requests always show a generic response; a working PHP mail transport, `APP_URL`, and `MAIL_FROM` are required to receive reset links.

Authentication policy requires passwords of at least 12 characters. Login failures are throttled by account/IP, sessions are stored as hashes and can be revoked from user management, and password reset links are single-use and expire after one hour. The institution training inquiry form stores submissions for admin review and attempts to email notifications to `sandeshdhakal75@gmail.com` using PHP's configured mail transport. All authenticated routes validate the active database-backed session.

## Add a sample course
1. Sign in as admin.
2. Open Admin > Course management from the dashboard.
3. Create the course, upload an optional JPEG/PNG/WebP thumbnail (maximum 5 MB), and save it.
4. Choose **Add content** or **Manage modules and lessons** to build the course curriculum.
5. Add modules, then write lesson content and optionally attach a video/resource URL. Published courses and lessons appear in the public catalogue and learner learning space.

## Add tutors and mentors
1. Sign in with an account that has `settings.manage`.
2. Open **Manage tutors & mentors** from the dashboard or visit `/admin/mentors.php`.
3. Add each profile in English and Nepali; profile photos, areas of expertise and qualifications are optional.
4. Set the profile status to **Published** to show it in the public directory at `/mentors.php`. Each profile links to its own page.

## Current MVP limitations
- Paid enrollment is not activated. Khalti/eSewa merchant credentials, provider-specific checkout implementation, signed verification and reconciliation must be completed and tested before accepting real payments.
- Automated email verification is not implemented. Password reset is implemented but requires a configured PHP mail transport.
- No full institution, assignment or certificate administration UI yet; mentor profiles are public content records rather than trainer login accounts.
- Course progress and formal quiz attempt workflows are database foundations, not complete UI flows.
- Uploads support course thumbnails, the homepage hero image and gallery, and optional article image galleries; downloadable lesson files and rich-text lesson images are not implemented.
- Add production logging, monitoring, backups, privacy/consent notices and security testing before launch.

## Production checklist
- Use HTTPS.
- Set strong database credentials and least-privilege database account.
- Set `BASE_URL` correctly.
- Keep AI secrets in server environment variables.
- Delete `install.php`.
- Disable PHP error display and enable secure server-side logging.
- Configure automated database backups and test restoration.
- Add a privacy policy, terms, refund policy and child safeguarding process.
- Complete payment gateway sandbox and production verification.
- Review the platform with a security professional before handling minors' data.
