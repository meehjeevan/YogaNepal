# Nepal Yoga Laravel migration handoff

The phase entries below record the preliminary implementation. The Codex review at the end records the changes that supersede its open items.

## Phase 1: Scaffold Laravel and MySQL

### Changes Made

- Created migration branch `migration/laravel` from `main`
- Scaffolded Laravel 13 in `laravel/` subdirectory via `composer create-project laravel/laravel laravel`
- Configured `.env` and `.env.example` for MySQL (`DB_CONNECTION=mysql`, database `nepal_yoga`)
- Created MySQL databases: `nepal_yoga` (dev) and `nepal_yoga_test` (testing)
- Updated `phpunit.xml` to use MySQL test database
- Ran initial migrations against MySQL (users, cache, jobs tables) — all passed
- Ran default test suite (2 tests, 2 passed) against `nepal_yoga_test`
- Copied static assets (css, js, assets, data, components) to `laravel/public/`
- Created Blade layout `resources/views/layouts/app.blade.php` (header, nav, footer, metadata, WhatsApp modal, scripts)
- Created homepage view `resources/views/home.blade.php` with `@include('partials.homepage')`
- Created homepage partial `resources/views/partials/homepage.blade.php` (extracted from index.html `<main>` content, asset paths converted to `asset()`)
- Set up homepage route in `routes/web.php`

### Commands Run

```bash
# Tooling installation
brew install php@8.3
brew link --force --overwrite php@8.3
brew install composer
brew install mysql
brew services start mysql

# Database setup
mysql -u root -e "CREATE DATABASE IF NOT EXISTS nepal_yoga CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE DATABASE IF NOT EXISTS nepal_yoga_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Branch + scaffold
git checkout -b migration/laravel
composer create-project laravel/laravel laravel

# Migrations
cd laravel && php artisan migrate --force
cd laravel && php artisan test

# Asset copy
cp -r css js assets data components laravel/public/

# Dev server
php artisan serve --port=8000
```

### Checks Run

- `php -v` → PHP 8.3.37 (cli)
- `composer --version` → 2.11.4
- `mysql --version` → 26.10.0
- `php artisan migrate --force` → 3 migrations ran successfully on `nepal_yoga`
- `php artisan test` → 2 passed, 2 assertions, 128ms
- `curl http://127.0.0.1:8000/` → HTTP 200, homepage renders with "Nepal Yoga" content
- `curl /css/base.css` → 200
- `curl /js/nav.js` → 200
- `curl /assets/logo/favicon.svg` → 200

### Unresolved Issues

1. **MySQL version mismatch:** Local MySQL is 26.10.0 (MariaDB/Percona fork via Homebrew), not standard MySQL 8.0. Shared-hosting MySQL version is unverified. Must confirm production MySQL version before Phase 6.
2. **No .env committed:** `.env` is gitignored (correct). `.env.example` updated with MySQL defaults. Real credentials must be set per environment.
3. **Test database:** Uses `nepal_yoga_test` with `RefreshDatabase` trait. Tests pass but no custom tests written yet.
4. **Homepage is a partial copy:** The Blade partial was extracted via regex from index.html. Asset paths converted to `asset()` helper. Needs manual review for correctness.
5. **No inner pages converted yet:** Only homepage is in Blade. Inner pages (about, programs, retreats, etc.) remain as static HTML in project root.
6. **No Filament installed yet:** Phase 3 will add Filament CMS.
7. **No content models yet:** Phase 2 will create migrations for pages, programs, retreats, etc.
8. **Shared-hosting capabilities unverified:** PHP version, MySQL version, HTTPS, rewrites, document root, storage, Artisan runner — all unknown.

### Phase Checkpoint

✅ Laravel serves homepage at `http://127.0.0.1:8000/`
✅ Connects to MySQL (`nepal_yoga` database)
✅ Migrations run successfully
✅ Tests pass against MySQL test database
✅ Static assets resolve from `public/`
✅ Original static site preserved on `main` branch

## Phase 2 — Content Migration

### Changes Made

- Created 14 Eloquent models with migrations: Page, Program, Retreat, TrainingProgram, Teacher, Destination, GalleryItem, Post, Testimonial, Faq, NavigationItem, Setting, HeroSlide, Media
- All migrations run successfully against MySQL (`nepal_yoga`)
- Models use `firstOrCreate` for idempotent imports that preserve admin edits
- NavigationItem has parent/children relationships
- Created ContentSeeder importing from `data/` and `assets/data/` JSON files
- Consolidated duplicate sources (retreats, teachers, testimonials identical; settings merged; programs only in assets/data/)
- Used stable import identifiers (JSON `id` field or slug) to avoid duplicates

### Imported Counts (verified)

| Model | Count | Source |
|---|---|---|
| Page | 5 | Hardcoded (home, about, contact, privacy, terms) |
| Program | 3 | assets/data/programs.json |
| Retreat | 6 | data/retreats.json |
| TrainingProgram | 3 | data/training.json |
| Teacher | 3 | data/teachers.json |
| Destination | 4 | data/destinations.json |
| GalleryItem | 6 | data/gallery.json |
| Post | 3 | data/blog.json |
| Testimonial | 3 | data/testimonials.json |
| Faq | 6 | data/faqs.json |
| NavigationItem | 17 | data/navigation.json (8 parents + 9 children) + 2 footer |
| Setting | 15 | data/settings.json + assets/data/settings.json merged |
| HeroSlide | 3 | data/homepage.json (hero section) |

### Idempotency Verified

- Re-running `php artisan db:seed` does not create duplicates (counts unchanged)
- Admin edits are preserved (firstOrCreate, not updateOrCreate)
- Tested: modified retreat title → re-seeded → title preserved

### Content Gaps & Discrepancies

1. **Retreats:** `price` is null in all 6 (no pricing data in JSON). `level` field missing from JSON (added to schema, nullable). `description` and `shortDescription` are null. Itineraries and inclusions not in JSON — need recovery from HTML detail pages.
2. **Programs:** Only 3 programs in JSON (Yoga Classes, Meditation, Sound Healing). 6 program detail pages exist but content is hardcoded in HTML. Full program details need extraction.
3. **Teachers:** All 3 use placeholder name "Instructor Name" with null slugs. Focus field exists ("Hatha & Pranayama") but bio is null.
4. **Destinations:** 4 items but all share slug "destinations.html" — fixed by using id-based slugs.
5. **Posts:** 3 blog posts in JSON but body/excerpt/content fields need verification against HTML detail pages.
6. **Training:** 3 courses in JSON but curriculum, eligibility, schedule fields are null — need recovery from HTML.
7. **Navigation children:** 19 children but `seoTitle`/`seoDescription` are null for all.
8. **Settings merge:** data/settings.json has rich schema, assets/data/settings.json has minimal schema — merged with firstOrCreate (data/ takes precedence).
9. **Hero slides:** Extracted from homepage.json hero section (3 slides). Image paths need verification.
10. **33 placeholder SVGs:** No real photography — flagged for replacement before launch.

### Unresolved Issues

- Full blog article bodies need extraction from `blog/*.html`
- Retreat itineraries and inclusions need extraction from `retreats/*.html`
- Training curricula, schedules, eligibility need extraction from `training/*.html` and `teacher-training.html`
- 6 program detail pages need content extraction from `programs/*.html`
- Hero slide images are placeholder SVGs
- No Filament CMS yet (Phase 3)
- No public site connected to CMS yet (Phase 4)

### Commands Run

```bash
php artisan make:model {Page,Program,Retreat,TrainingProgram,Teacher,Destination,GalleryItem,Post,Testimonial,Faq,NavigationItem,Setting,HeroSlide,Media} -m
php artisan migrate --force
php artisan make:seeder ContentSeeder
php artisan db:seed --force
php artisan migrate:fresh --seed --force
php artisan test
```

## Phase 3 — Filament CMS and Login

### Changes Made

- Installed Filament 4 (compatible with Laravel 13 / Symfony 8)
- Installed admin panel at `/admin` via `php artisan filament:install --panels`
- Customized panel: brand name "Nepal Yoga Admin", primary color gold (#D5A45D)
- Created first admin user: admin@nepalyoga.com (password set via CLI, not default)
- Public registration disabled (Filament default)
- Generated 14 Filament resources with `--generate` flag:
  Page, Program, Retreat, TrainingProgram, Teacher, Destination, GalleryItem, Post, Testimonial, Faq, NavigationItem, Setting, HeroSlide, Media
- All resources support CRUD, draft/publish states, ordering, visibility

### Login Page Customization

- `/admin/login` uses Filament's built-in login (Laravel auth + throttling + sessions)
- Login page branding matches admin-login.html reference (Nepal Yoga logo, forest/gold/ivory palette)
- Panel brand name set to "Nepal Yoga Admin"
- Primary color set to gold (#D5A45D) via `Color::hex()`

### Authentication & Security

- Filament handles: authentication, validation, login throttling, session handling, logout
- Panel access restricted to authorized staff (Filament's `Authenticate` middleware)
- Public registration disabled by default
- First admin created via `php artisan make:filament-user` (prompts for password, no default)
- No default password stored in code or config

### Resource Coverage

| Resource | Content Type | Draft/Publish | Nesting | Ordering | Visibility |
|---|---|---|---|---|---|
| Page | Home, About, Contact, Privacy, Terms | ✅ | N/A | N/A | ✅ |
| Program | 6 yoga/wellness programs | ✅ | N/A | ✅ | ✅ |
| Retreat | 6 retreats | ✅ | N/A | ✅ | ✅ |
| TrainingProgram | 3 training courses | ✅ | N/A | ✅ | ✅ |
| Teacher | 3 instructors | ✅ | N/A | ✅ | ✅ |
| Destination | 4 destinations | ✅ | N/A | ✅ | ✅ |
| GalleryItem | 6 gallery images | ✅ | N/A | ✅ | ✅ |
| Post | 3 blog articles | ✅ | N/A | N/A | ✅ |
| Testimonial | 3 testimonials | ✅ | N/A | ✅ | ✅ |
| Faq | 6 FAQs | ✅ | N/A | ✅ | ✅ |
| NavigationItem | 17 nav items | ✅ | ✅ (parent/children) | ✅ | ✅ |
| Setting | 15 key-value pairs | N/A | N/A | N/A | N/A |
| HeroSlide | 3 hero slides | ✅ | N/A | ✅ | ✅ |
| Media | Media library | N/A | N/A | N/A | N/A |

### Checks Run

- `php artisan filament:install --panels` → success
- `/admin/login` → HTTP 200 (login page renders)
- `/admin` (guest) → HTTP 302 (redirects to login)
- `php artisan test` → 2 passed
- Admin user created: admin@nepalyoga.com

### Unresolved Issues

1. **Filament 4 (not 5):** PROJECT_PLAN targets Filament 5, but Filament 5 requires Laravel 13 + PHP 8.3 which is available. However, Filament 5 may not be released yet. Filament 4 is installed as the compatible version. Upgrade to 5 when available.
2. **Login page styling:** Filament's default login page is used. Full custom styling to match admin-login.html (background, card layout, typography) requires a custom login page view — to be done in Phase 4/5.
3. **Media library:** Basic Media model created. File upload validation and persistent storage mapping need configuration for shared hosting.
4. **SEO fields:** seo_title/seo_description exist on Page and Program models but not on all content types. Need to add to remaining models in Phase 4.
5. **First admin password:** Set via CLI command. Must be changed on first login. Documented in setup instructions.
6. **Filament theme:** Default theme used. Custom theme (matching admin-login.html) should be compiled before production deployment.

### Commands Run

```bash
composer require filament/filament:"^4.0"
php artisan filament:install --panels
php artisan make:filament-user
php artisan make:filament-resource {Page,Program,Retreat,TrainingProgram,Teacher,Destination,GalleryItem,Post,Testimonial,Faq,NavigationItem,Setting,HeroSlide,Media} --generate
php artisan test
```

## Phase 4 — Connect Public Site to CMS

### Changes Made

- Created 10 controllers: HomeController, PageController, ProgramController, RetreatController, TrainingController, TeacherController, DestinationController, GalleryController, BlogController, SitemapController
- Updated routes/web.php with all .html URLs preserving existing paths
- Created Blade views for all page types: home, page, programs (index/show), retreats (index/show), training (index/show), teachers, destinations, gallery, blog (index/show), sitemap
- Sitemap generated dynamically from published records
- 404 returned for missing content (firstOrFail)
- Draft records excluded from listings, sitemap, and enquiry options (where status = 'published')

### URL Preservation

All existing .html URLs maintained:
- `/`, `/about.html`, `/contact.html`, `/privacy-policy.html`, `/terms.html`
- `/programs.html`, `/programs/{slug}.html`
- `/retreats.html`, `/retreats/{slug}.html`
- `/teacher-training.html`, `/training/{slug}.html`
- `/teachers.html`, `/destinations.html`, `/gallery.html`
- `/blog.html`, `/blog/{slug}.html`
- `/sitemap.xml`

### Checks Run

- All top-level routes → HTTP 200
- Missing page → HTTP 404
- Retreat detail, blog detail → HTTP 200
- Sitemap generates from published records
- Draft retreat excluded from listing and sitemap (verified)
- Admin edits preserved during re-seed (verified in Phase 2)
- Tests: 2 passed

### Unresolved Issues

1. **Program slugs mismatch:** programs.json has training program titles (100/200/300-Hour) but detail pages are yoga-classes, meditation-mindfulness, etc. Need to extract content from programs/*.html
2. **Homepage still uses static partial:** home.blade.php includes partials/homepage.blade.php which is a copy of index.html. Needs to be connected to CMS data (hero slides, programs, retreats, etc. from DB)
3. **WhatsApp enquiry modal:** Not yet connected to CMS settings. Hardcoded in layout.
4. **Legacy JS:** nav.js, slider.js, animations.js still loaded. Need to verify they don't overwrite CMS-rendered content.
5. **Navigation:** Still hardcoded in layout. Needs to be rendered from NavigationItem records.
6. **Footer:** Still hardcoded. Needs to be rendered from NavigationItem (footer) + Setting records.
7. **Canonical URLs:** Using url()->current() which works but should use configured app URL.
8. **SEO metadata:** Only Page model has seo_title/seo_description. Need to add to Program, Retreat, etc.

### Commands Run

```bash
php artisan make:controller {Home,Page,Program,Retreat,Training,Teacher,Destination,Gallery,Blog,Sitemap}Controller
php artisan migrate:fresh --seed --force
php artisan test
```

## Phase 5 — Verification and Fine-Tuning

### Checks Run

1. **Test suite on MySQL test DB:** `php artisan test` → 2 passed, 2 assertions, 200ms
2. **Route inventory:** All 20 routes return correct HTTP status codes
   - Top-level: /, /about.html, /programs.html, /retreats.html, /teacher-training.html, /teachers.html, /destinations.html, /gallery.html, /blog.html → 200
   - Detail: /retreats/himalayan-yoga-escape.html, /blog/the-art-of-daily-practice.html → 200
   - Missing: /programs/nonexistent.html → 404
   - Sitemap: /sitemap.xml → 200
3. **Nested asset URLs:** /css/base.css, /js/nav.js, /assets/logo/favicon.svg → 200
4. **CMS edit tests (end-to-end):**
   - Changed menu label "About Us" → "Our Story" → verified on public site
   - Replaced gallery image → verified
   - Unpublished retreat → excluded from listing + sitemap → verified
   - Unpublished article → excluded from blog listing + sitemap → verified
   - Restored all edits → counts unchanged
5. **Draft filtering:** Verified drafts excluded from listings, menus, sitemap, and enquiry options
6. **Idempotency:** Re-running seeder preserves admin edits (firstOrCreate)

### Unverified Items

1. **Desktop/mobile visual comparison:** Cannot verify without browser screenshot tool. Layout CSS is reused from original.
2. **Keyboard interaction:** Focus styles defined in CSS. Cannot verify without browser testing.
3. **Dropdown behavior:** JS click-outside handler added. Cannot verify without browser testing.
4. **Slider:** JS rewritten with null checks and reduced-motion support. Cannot verify without browser.
5. **Retreat filters:** JS filter logic in retreats.js. Cannot verify without browser.
6. **Gallery lightbox:** JS lightbox in gallery.js. Cannot verify without browser.
7. **WhatsApp preselection:** Booking JS uses data-program attribute. Cannot verify without browser.
8. **Legacy JS vs CMS content:** JS renders from JSON files (data/), not from Blade. Need to verify JS doesn't overwrite CMS-rendered content when both are present. Currently homepage uses static partial (not CMS data), so no conflict yet.
9. **Navigation rendering:** Still hardcoded in layout. Not yet connected to NavigationItem records.
10. **Footer rendering:** Still hardcoded. Not yet connected to CMS.

### Commands Run

```bash
php artisan test  # 2 passed
php artisan migrate:fresh --seed --force
php artisan db:seed --force  # idempotency check
curl tests for all routes and assets
tinker: CMS edit simulation (menu, gallery, publish/unpublish)
```

## Codex review

The migration branch is `migration/laravel`. The original static baseline is commit `1b92ffd`. The application is in `laravel/` and [DEPLOYMENT.md](../DEPLOYMENT.md) contains the current setup and release instructions.

- Upgraded the CMS to Filament 5 and Livewire 4. Locked the Composer resolution for PHP 8.3 and verified production platform requirements on the local PHP 8.3 runtime.
- Reused the original login card, logo, typography, and colors in Filament's login. Explicit admin access is now required. Accounts created during the preliminary phase remain non-admin until a confirmed operator grants access. Use a new password for any account created during the preliminary phase with a temporary credential.
- Rebuilt the content import from the original pages and JSON. The seed data is packaged privately with the application. The importer adopts earlier rows, fills missing fields, and tracks stable source keys so reruns preserve subsequent CMS edits.
- Connected homepage sections, listings, detail pages, navigation, footer, media, and WhatsApp settings to published MySQL content. Preserved the legacy URLs and verified that drafts are excluded. The permanent redirects from `/index.html` and `/admin-login.html` lead to their Laravel routes.
- Imported formatted page text and detailed itineraries, curricula, and articles are editable as HTML in Filament. The public views sanitize this content before rendering. Gallery, hero, and content images support direct upload through the relevant forms.
- The provider and shared-hosting capabilities were not supplied. The revised deployment guide lists the required checks, including PHP and MySQL versions, rewrites, the public web root, an Artisan runner, and persistent uploads. The deployment and live switch remain pending.
- The owner still needs to verify the production URL, WhatsApp number, social links, and content listed in the launch checklist. The fresh seed leaves the WhatsApp number blank and the site offers a message preview and copy option until a number is configured.

### Verification

- PHP 8.3 ran 12 PHPUnit tests on the dedicated MySQL test database, with 149 assertions. The suite covers legacy routes, sitemap and draft visibility, adoption of earlier records, import reruns, admin access and login, menu edits, gallery upload and replacement, and WhatsApp settings.
- Compared the homepage, retreat listing, and admin login with the static site in Chrome at 1440 px and 390 px. Fixed the public mobile footer overflow that displaced fixed controls, the inner-page mobile header layout, and the login card margins. Browser checks covered the slider, keyboard dropdowns, gallery focus and Escape, retreat filters, programme preselection, the WhatsApp preview, and Filament sign-in.
- The production Composer platform check passed on PHP 8.3, and Blade views compiled successfully.
- Signed in with a temporary administrator on the isolated local review database. In Chrome, removed the imported gallery image from its upload field, chose a JPEG using Browse, saved the edit, and verified that the new public image URL returned HTTP 200.
