# Nepal Yoga Project Plan

Migrate the existing static site to one Laravel application. Laravel Blade will render the public website, the Filament panel will manage content and handle administrator sign-in, and MySQL will store application data. The release will target the existing shared-hosting account once its PHP, database, and deployment capabilities are verified.

## Architecture

| Area | Plan |
| --- | --- |
| Public website | Use Laravel routes, controllers, and Blade layouts and components. Reuse the approved homepage design, existing CSS, JavaScript, images, and fonts. Preserve responsive layouts, keyboard interaction, navigation, slider, retreat filters, gallery lightbox, FAQ accordions, and the enquiry modal. |
| CMS and admin | Use Filament Panel Builder at `/admin` with resources for content, menus, settings, and media. Customize Filament's `/admin/login` page using the layout, branding, and styles in [admin-login.html](admin-login.html). Keep authentication, validation, session handling, and logout within Filament and Laravel. |
| Database | Use MySQL with InnoDB and `utf8mb4`. Define schema changes with Laravel migrations and use Eloquent models for public pages and Filament resources. Set `DB_CONNECTION=mysql` in `.env.example` and keep real credentials in the environment. Use a separate MySQL database for tests that reset data. |
| Public content | Render published records directly in Blade. Use JavaScript for browser interactions and pass it the data those interactions need from Laravel. Use existing HTML and JSON as import sources. |
| Release | Ship one PHP application with Composer dependencies and prebuilt assets. Keep the original static version available in Git as the migration and visual comparison baseline. |

**Version target.** Plan for Laravel 13 and Filament 5 on PHP 8.3 or later. Confirm the PHP versions available to both the web server and command runner, PHP extensions, MySQL version, and Composer resolution before locking dependencies. If the host cannot run the target, establish a supported version combination or hosting upgrade before deploying. [Laravel server requirements](https://laravel.com/docs/13.x/deployment#server-requirements) · [Filament installation](https://filamentphp.com/docs/5.x/introduction/installation)

## CMS coverage

| Public area | Editable in Filament |
| --- | --- |
| Home | Hero slides, section copy and images, featured content, calls to action, testimonials, and FAQs |
| About Us | Company story, philosophy, imagery, and calls to action |
| Yoga & Wellness | Landing page and detail content for all six existing programs, including Yoga Classes, Meditation, Sound Healing, and Yoga Trekking & Spiritual Tours |
| Retreats | Landing page, categories, detail pages, itineraries, pricing, inclusions, images, and FAQs |
| Teacher Training | Landing page and 100-, 200-, and 300-hour courses, including curriculum, schedules, eligibility, pricing, and enquiry links |
| Gallery | Images, captions, alt text, and order |
| Blog | Article titles, excerpts, full content, images, related links, and publication status |
| Contact and Book Now | Contact copy, address, email, phone, social links, WhatsApp number, and eligible programme options |
| Shared content | Header and footer menus with nested dropdowns, ordering, visibility, and page or anchor targets. Teacher profiles, destinations, legal pages, and per-page SEO fields. |

Use draft and published states for public content. A published retreat, program, course, or article should appear in its existing listing. Navigation items should retain their homepage anchor or page destination. Keep the existing WhatsApp handoff and source programme options from published records.

## Implementation phases

### Phase 0 — Confirm the baseline and hosting

- Inventory the 31 public HTML files, their routes and anchors, the menu and footer links, and the content across `data/`, `assets/data/`, and the page HTML.
- Capture the public site and admin login reference at desktop and mobile sizes.
- Confirm shared-hosting capabilities against the requirements below and record the chosen Laravel, Filament, PHP, and MySQL versions.

### Phase 1 — Set up Laravel and MySQL

- Scaffold Laravel on a migration branch and configure local and test MySQL databases. Record the repeatable setup and migration commands.
- Bring the homepage into Blade and extract the shared navigation, footer, metadata, and enquiry modal. Check that assets resolve from both root and nested URLs.

### Phase 2 — Migrate content

- Create migrations and models for pages, menus, site settings, media, and the collections listed above. Use unique slugs within each collection and retain a mapping to existing URLs.
- Import structured JSON first, then fill gaps from the original HTML, including full blog articles, retreat itineraries, training curricula, and program details. Reconcile conflicting entries and record sample content that needs approval.
- Verify on MySQL that rerunning the import preserves record identity and administrator edits. Compare record counts and public fields with the inventory.

### Phase 3 — Build the Filament CMS and login

- Configure the Filament admin panel and extend its login page to apply the existing design. Verify validation errors, keyboard access, and mobile layout alongside the signed-in flow. [Filament authentication customization](https://filamentphp.com/docs/5.x/users/overview#customizing-the-authentication-features)
- Restrict panel access to authorized staff and enforce resource policies. Keep public registration disabled, document first-admin provisioning without a default password, and retain built-in authentication safeguards.
- Add editing screens for content, menu nesting and ordering, publishing, settings, and media. Validate uploads and serve images from a persistent location supported by the host.

### Phase 4 — Connect the public site to the CMS

- Replace static page content and listing data with published records. Keep the approved public design and make menu labels, order, visibility, and destinations editable.
- Preserve existing `.html` URLs and anchors. Add redirects where an existing URL must change, return HTTP 404 for missing content, and generate canonical URLs, metadata, and the sitemap from published content.
- Connect the WhatsApp enquiry flow to CMS settings and published offerings. Verify that draft content stays out of routes, listings, menus, the sitemap, and enquiry options.

### Phase 5 — Verify and fine-tune

- On MySQL, verify content import, admin access and logout, menu editing, media replacement, and publishing and unpublishing. Check that each representative editor action produces the expected public result.
- Compare desktop and mobile pages with the static baseline. Verify navigation, asset paths, keyboard focus, slider, filters, gallery, and WhatsApp links.
- If Kilo Code through OmniRoute implements the migration, hand the branch, setup commands, test results, and remaining issues to Codex for independent verification and final fixes.

### Phase 6 — Prepare the shared-hosting release

- Verify installation and upgrades on hosting with the same capabilities as production. Document dependency installation or packaging, environment setup, MySQL migrations, first content import, first admin creation, media storage, and release checks.
- Confirm the production domain and WhatsApp details. Review sample retreat and training content, teacher profiles, testimonials, photos, and legal pages against the [launch checklist](LAUNCH_CHECKLIST.md).
- Document backup and rollback for the site files, MySQL database, and uploaded media. Switch the live site after owner approval and verify the homepage, login, a representative edit, and WhatsApp enquiry links.

## Shared-hosting requirements

| Check | Acceptance criteria |
| --- | --- |
| PHP and MySQL | The host provides a supported PHP runtime and the extensions required by the locked packages, including PDO MySQL. The actual MySQL server version is confirmed, and a dedicated database and user are available. |
| Web root and rewrites | The domain serves Laravel's `public/` directory over HTTPS and routes application requests to its front controller. On a fixed `public_html` account, verify a provider-supported layout that keeps Laravel application files, `vendor/`, and `.env` outside the public web root. Check legacy URLs and Filament's Livewire requests on that layout. |
| Dependencies and assets | Composer can run on the host, or dependencies and production assets can be built in a matching environment and uploaded. Any custom Filament theme is compiled before upload. The deployed site runs as a PHP application without a Node process. |
| Maintenance commands | SSH, a hosting-panel terminal, or another private host-supported runner can execute Artisan commands with the correct PHP version for migrations and admin provisioning. |
| Writable storage | PHP can write to Laravel's storage and cache directories. Uploaded media persists across releases and is served using a host-supported storage mapping. |
| Production settings | Use the live HTTPS URL, a persistent application key, production credentials stored privately, and `APP_DEBUG=false`. Confirm that backups can be restored. |

Record the hosting capabilities during the audit. Treat shared-hosting compatibility as verified after the release passes a smoke test on the confirmed setup. [Laravel deployment documentation](https://laravel.com/docs/13.x/deployment)
