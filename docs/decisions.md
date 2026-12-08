# Decisions

Decisions that change the stack, the content model, routes or hosting, newest first.
Each entry says what was decided, when and why. `CLAUDE.md` and `docs/content-model.md`
are kept in line with them.

This project is developed with AI assistance (Claude Code). The instructions the assistant
works under are in [`CLAUDE.md`](../CLAUDE.md); commits it co-authored carry a
`Co-Authored-By: Claude` line.

- **2026-12-08: CoAct page, hub menu, and the full name for cooperative climate initiatives.**
  New route `/coact` (approved by George) for the CoAct Database, built on a new content type
  `feature` (description, external link, curated outputs, feedback prompt; a short note on the
  hubs it lists, here Cooperative climate initiatives), so later tools reuse it with their own
  route. The `ccis` actor is named "Cooperative climate initiatives" (titles, menus, cards, home
  page); "CCIs" only in longer texts after the full name; the slug stays `ccis`. The main menu
  gets "Actor hubs" with the five hubs as sub-items; menu and footer lose "Roadmaps" (each hub
  links to its roadmap), and the footer links to `/coact`. Reason: consortium feedback (CoAct section) and George's review.
- **2026-12-08: hubs can pin up to three featured outputs.** New Actor field
  `field_featured_outputs` (ordered, administrators only); pinned outputs come first on the hub,
  then the first-actor rule as before. Reason: consortium feedback asked to choose what each hub
  highlights. First selection (seeded once by `drush achieve:seed`): policy briefs and
  high-level reports for which the hub is a main actor, as the consortium suggested. A per-hub
  preferred output type (e.g. policy briefs on Regulators) was considered and left out for now.
- **2026-11-13: deployment on Hostinger web hosting by script and GitHub.** Drupal is a
  checkout of `main` on the PHP site, updated with `drupal/scripts/hostinger.sh` (secrets are
  generated on the server and never leave it); the SvelteKit site is a Hostinger Node.js web
  app built from `main`. Reason: the Business plan has no Node.js over SSH and no VPS, and both
  pieces then update from the same branch. Drupal sends `noindex` on every response, as only
  the site is meant to be found.
- **2026-11-13: decisions are recorded here**, not in `CLAUDE.md`, so that people can read
  them easily; the README states that the project is developed with AI assistance. Still to
  decide (consortium): a sentence on `/about` that summaries and key messages were drafted
  with AI assistance and reviewed by the responsible partners (EU AI Act, Article 50).
- **2026-11-12: Portuguese is Brazilian Portuguese (`pt-br`)**, for the Latin American
  audience; Spanish is `es`. Drupal languages: `en` (source), `es`, `pt-br`.
- **2026-11-12: move the backend from Directus to Drupal (headless), keep the SvelteKit
  frontend, host both on HOL's Hostinger Business plan** (Frankfurt, EU): Drupal as a PHP
  site on a subdomain, SvelteKit as a Node.js web app deployed from GitHub. Reason: run on
  the existing plan without a VPS. Until the migration lands, the code on this branch
  still uses Directus, and the sections below still describe it.
- **2026-11-12: feasibility test passed (18/18)** on a test site of the Business plan:
  Composer-based Drupal 11 runs there, served from `drupal/web` by making the site's
  `public_html` a link to it; PHP 8.3 with OPcache, MariaDB, HTTPS, clean URLs and JSON:API
  work; code, `vendor/` and `settings.php` are not reachable from the web; the web server
  can write files while `settings.php` stays read-only. Lessons: run Drush as
  `vendor/bin/drush`; put database credentials in `settings.php`, not in a `--db-url`
  (Drush mishandles some special characters); Hostinger prefixes database names and users
  with the account ID. Account, site and test details: `docs/internal/hosting.md`.
- **2026-11-12:** the Directus implementation (Phases 1–4 and the VPS deployment) is kept
  on branch `directus`, tag `directus-demo-v1`. Internal documents live in the git-ignored
  `docs/internal/`.
- **2026-11-03:** Directus 12 under the Open Innovation Grant; route
  `/have-your-say/thank-you`; output slug rules; one Editor role for partners, with
  contact details admin-only (details in the sections below).
