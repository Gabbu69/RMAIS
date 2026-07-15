# Rice Market Analysis and Intelligence System (RMAIS)

RMAIS is a mobile-first thesis application for monitoring palay and rice prices in **M'lang, North Cotabato**. It turns traceable, independently verified market observations into a public price board, descriptive trend summaries, explainable decision guidance, buyer comparisons, planting records, and research-oriented farmer outcome records.

The system is designed for a supervised thesis demonstration and controlled usability testing. It is **not yet cleared for unsupervised field research or production decision-making**; the research-governance items in [Remaining limitations](#remaining-limitations) must be completed first.

## Scope and claim boundaries

- Geographic scope: M'lang, North Cotabato.
- Commodity scope: configured palay and milled-rice items from active local sources.
- Data source: manually encoded market observations and clearly labelled demonstration records.
- Analysis: descriptive summaries and deterministic rules, not price forecasting.
- Farmer calculator: estimated sale proceeds after entered sale-related costs, not profit or farm net income.
- Outcome records: self-reported and suitable for descriptive analysis only; they do not prove that RMAIS caused an outcome.
- Localization: English throughout, with partial Filipino support on core farmer-facing screens.
- Offline support: a dated public snapshot and offline guidance, not guaranteed live prices.

Do not present seeded demonstration prices as official Municipal Agriculture Office data, live buyer offers, or validated field observations.

## Objective-to-implementation traceability

This matrix maps the working objectives represented by the codebase to concrete implementation evidence. If the approved manuscript uses different wording, update the objective text to match it without expanding the system's claims.

| Working thesis objective | Implemented evidence | Current boundary |
|---|---|---|
| Centralize local palay and rice price observations | Configurable rice items and market sources, dated price entry, public price board, filters, provenance, and CSV export | Data is manually collected; there is no automatic government or buyer feed |
| Describe current conditions and recent movement | Latest daily average, source coverage, 7-day movement, 30-day range, freshness, confidence, and observed daily trend series | Descriptive evidence only; no future-price prediction |
| Support farmer selling decisions transparently | Explainable advisor, buyer and sale-proceeds calculator, stale-data warnings, and source/date details | Guidance is informational and must not replace direct buyer confirmation |
| Protect data quality and accountability | Draft/submission workflow, independent approval, database uniqueness, revision history, voiding, actor and verification metadata | Concurrent edit protection can be strengthened further |
| Record possible decision-use outcomes | Farmer planting plans and self-reported sale outcomes, recommendation recalled by the farmer, and whether advice was followed | No immutable recommendation snapshot or causal design yet |
| Make the system usable on common mobile devices | Responsive server-rendered pages, accessible navigation, validation summaries, low JavaScript use, PWA manifest, and public offline snapshot | Low-end-device and intermittent-network testing with real participants is still required |

## Implemented feature set

- Public verified price board with source, date, freshness, coverage, confidence, movement, range, and observed trend evidence.
- Explainable advisor with transparent thresholds, insufficient-evidence handling, stale-data handling, and disclaimers.
- Per-buyer sale-proceeds comparison with transport and deduction inputs, signed results, and same-item comparison rules.
- Public planting-window planner plus saved farmer planting history.
- Farmer sale-outcome records with self-reported recommendation and follow-through fields.
- Same-item consumer retail comparison so unlike rice items are not ranked against one another.
- Administrative observation entry, review, independent verification, rejection, non-destructive voiding, and revision history.
- Configurable market sources and rice items with historical provenance locks.
- Filtered administrative reports and traceable CSV export with spreadsheet-formula protection.
- Role dashboards, active-account controls, throttled authentication and recovery, partial Filipino farmer screens, dark mode, responsive navigation, and installable PWA support.

## Roles and permissions

| Role | Main capabilities |
|---|---|
| Public visitor | View verified prices, descriptive advisor results, sale-proceeds calculator, planting planner, onboarding, and offline snapshot |
| Farmer | Use the farmer dashboard, save planting plans, and record self-reported sale outcomes |
| Rice trader | View a role-specific market dashboard |
| Consumer | View a role-specific dashboard and compare retail offers within the same rice item |
| Admin | Encode and manage observations, sources, and rice items; review reports; export traceable data; independently verify eligible submissions |
| Super admin | Use administrative tools plus user role, status, and password-reset controls |

Public registration is intended for ordinary user roles. Administrative access should be provisioned through a controlled process, not public self-registration.

## Main screens and routes

| Route | Purpose | Access |
|---|---|---|
| `/` | Curated market overview | Public |
| `/prices` | Verified price board and evidence summaries | Public |
| `/advisor` | Explainable descriptive recommendation | Public |
| `/sell-calculator` | Buyer and estimated sale-proceeds comparison | Public |
| `/planting-planner` | Harvest-window estimate; signed-in farmers can save plans | Public / farmer |
| `/offline-market` | Dated public fallback snapshot | Public |
| `/farmer/sale-outcomes` | Record and review self-reported sales | Farmer |
| `/consumer-comparison` | Per-item retail comparison | Consumer |
| `/admin/price-records` | Observation entry, submission, review, verification, and revision history | Admin / super admin |
| `/admin/sources` | Market-source configuration | Admin / super admin |
| `/admin/varieties` | Rice-item configuration | Admin / super admin |
| `/admin/reports` | Comparable-item summaries and CSV export | Admin / super admin |
| `/super-admin/users` | User role, activation, and reset controls | Super admin |

## Price-data lifecycle and trust model

Only independently verified observations can appear on the public board, advisor, calculator, consumer comparison, reports, or exports.

1. An authorized administrator creates or edits an observation.
2. The observation remains private while it is a draft, submitted, or pending review.
3. A different active administrator or super administrator reviews it.
4. The encoder or most recent editor cannot approve their own observation.
5. Approval records the verifier, timestamp, and note; rejection returns the observation for correction.
6. Editing an approved observation removes it from publication until it is independently approved again.
7. Voiding is non-destructive and requires a reason, preserving the historical record.
8. Create, edit, approval, rejection, and void events are retained in the revision timeline.

The database also enforces one active observation for the same rice item, source, and collection date. Source provenance fields and rice-item category are locked after observations reference them so historical meaning cannot be silently changed.

## Explainable advisory methodology

The advisor is a rule-based, auditable baseline. It does not use machine learning and does not forecast future prices.

1. Select published observations from active sources for one rice item and one data class: verified field data or demonstration data, never a mixture.
2. Compute the equal-weight average across sources on the latest available observation date.
3. Compare it with equal-weight daily market averages from valid observations in the preceding seven calendar days; do not substitute older history for missing recent evidence.
4. Require at least two current sources and two sources represented in both comparison periods before issuing directional guidance.
5. If the latest evidence is more than 14 days old, return **Refresh Market Data**.
6. If movement is at least `+1.5%`, return **Wait and Monitor**.
7. If movement is at most `-1.5%`, return **Consider Selling Soon**.
8. Otherwise, return **Compare Buyers First**.
9. Show the observation date, source coverage, freshness, confidence, reason, methodology, and disclaimer with the result.

These thresholds are implementation defaults, not universally validated agronomic or economic rules. Calibrate them with the thesis adviser, the M'lang Municipal Agriculture Office, local buyers, and participating farmers before a field study.

## Buyer and sale-proceeds calculation

The calculator compares the latest eligible rice-mill and buy-and-sell observations for the selected item. For each buyer:

```text
Gross sale value = price per kg × harvest weight
Estimated take-home amount = gross sale value − transport − entered deductions
Take-home per kg = estimated take-home amount ÷ harvest weight
```

The result can be negative; losses are not hidden or clamped to zero. The screen identifies the highest current estimated take-home amount only when at least two buyer observations are no more than 14 days old. It also retains the buyer, barangay, observation date, data class, and stale-data warning.

**Important:** transport and buyer deductions are sale-related costs only. Seed, fertilizer, labor, irrigation, land, financing, harvesting, drying, storage, and other production costs are excluded. Therefore, the result is **not profit, farm income, or a binding buyer offer**.

## Farmer outcome records and research validity

Signed-in farmers can record an actual sale price, weight, transport, deductions, estimated take-home amount, the recommendation they recall seeing, and whether they report following it.

These records are self-reported. A historical outcome is not automatically linked to an immutable copy of the advice, evidence, and rule version shown before the sale. Consequently:

- use the current outcome dataset for descriptive summaries and usability research only;
- do not infer causality or claim that following RMAIS advice improved farmer income;
- do not enter names, phone numbers, addresses, or other direct identifiers in free-text fields;
- obtain adviser and ethics approval for participant information, consent, retention, correction, withdrawal, and access procedures before collecting real participant data.

## Architecture

| Layer | Implementation |
|---|---|
| Application | Laravel 13.x on PHP 8.4.1+ |
| Interface | Server-rendered Blade templates, Tailwind CSS 4, minimal JavaScript |
| Asset pipeline | Vite 8 |
| Authentication | Laravel session authentication, password recovery, throttling, role and active-account middleware |
| Local demonstration database | SQLite |
| Multi-user deployment target | MySQL |
| Offline/installability | Web app manifest and service worker with privacy-safe public caching |
| Tests | PHPUnit 12 feature and integration suite |

Private authenticated pages are not stored as reusable offline snapshots. On a private-page network failure, the service worker returns the generic offline page.

## Data model

| Model / table | Purpose |
|---|---|
| `Role`, `roles` | Farmer, rice trader, consumer, admin, and super-admin permissions |
| `User`, `users` | Account identity, role, activation state, authentication, and recovery |
| `RiceVariety`, `rice_varieties` | Configured palay or milled-rice items and display metadata |
| `MarketSource`, `market_sources` | Mills, buy-and-sell stations, retailers, or bulletin sources with barangay and demo/field provenance |
| `PriceRecord`, `price_records` | Dated price observation, workflow state, verifier, and publication key |
| `PriceRecordRevision`, `price_record_revisions` | Immutable before/after audit evidence and acting user |
| `FarmerPlanting`, `farmer_plantings` | Saved planting dates and estimated harvest windows |
| `FarmerSaleOutcome`, `farmer_sale_outcomes` | Self-reported sale details and decision-use fields |

## Safe local setup

Requirements:

- PHP 8.4.1 or newer with the SQLite extension
- Composer
- Node.js and npm

From PowerShell:

```powershell
git clone https://github.com/Gabbu69/RMAIS.git
Set-Location RMAIS
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
if (-not (Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
php artisan key:generate
php artisan migrate
npm ci
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`.

The safe default is:

```dotenv
ALLOW_DEMO_SEEDING=false
```

With that setting, migrations do not populate demonstration market observations or demo accounts. Do not overwrite an existing `.env` or database during an upgrade.

### Disposable thesis demonstration data

Only for a new or disposable local database, set:

```dotenv
ALLOW_DEMO_SEEDING=true
```

Then run:

```powershell
php artisan migrate:fresh --seed
```

`migrate:fresh` deletes all tables. Never run this command against a database containing field, pilot, or production data. Return `ALLOW_DEMO_SEEDING` to `false` outside a controlled demonstration environment.

### Demonstration accounts

When demonstration seeding is explicitly enabled, all accounts use the password `password`.

| Role | Email |
|---|---|
| Farmer | `farmer@rmais.test` |
| Rice trader | `trader@rmais.test` |
| Consumer | `consumer@rmais.test` |
| Admin | `admin@rmais.test` |
| Super admin | `superadmin@rmais.test` |

The demonstration dataset contains a deterministic 30-day history and explicit demo labels. The seeded admin and super admin provide separate actors for demonstrating independent verification.

## Testing and verified baseline

Run the standard checks:

```powershell
composer test
npm run build
```

If the normal PHPUnit launcher hangs in this Windows environment, the following direct launcher executes the same configured test suite:

```powershell
.\.runtime\php\php.exe artisan config:clear
.\.runtime\php\php.exe -r "require 'vendor/autoload.php'; exit((new PHPUnit\TextUI\Application)->run(['phpunit','--configuration','phpunit.xml','--colors=never']));"
```

The `.runtime` executable is the local PHP bundle used on the reviewed workstation. On another machine, replace `.\.runtime\php\php.exe` with the path to its PHP 8.4.1+ executable.

`phpunit.xml` assigns a separate testing configuration-cache path and an in-memory SQLite database. This keeps direct test runs isolated even when the application has previously been optimized for production.

The verified review baseline on **2026-07-14** is:

- `40` PHPUnit tests passed with `238` assertions;
- the Vite production build completed successfully;
- public routes returned their expected pages, protected routes redirected guests to login, and security headers were present;
- a fresh seeded database contained published demo observations with independent verifier provenance and active uniqueness keys;
- live desktop and 390-pixel mobile checks covered the public overview, farmer dashboard, calculator, and outcome form.

The tests cover authentication and throttling, role safeguards, independent verification, publication rules, revision history, duplicate prevention, demo/field separation, stale and gapped evidence, daily weighting, report comparability, CSV provenance and formula safety, advisor rules, signed sale estimates, planting plans, partial Filipino farmer screens, outcome records, integrity backfill, and security headers.

This baseline is evidence for the reviewed commit only. Re-run all checks after changes and before every demonstration or deployment.

## Security and deployment checklist

Implemented safeguards include CSRF protection, session regeneration, login/registration/password-recovery throttling, generic password-recovery responses, active-account and role authorization, independent verification, audit revisions, CSV spreadsheet-formula sanitization, and browser security headers. HSTS is added only for secure production responses.

Before a public or multi-user deployment:

- [ ] Use MySQL, a least-privilege database account, automated backups, and a tested restore procedure.
- [ ] Set `APP_ENV=production`, `APP_DEBUG=false`, `ALLOW_DEMO_SEEDING=false`, and a unique protected `APP_KEY`.
- [ ] Configure HTTPS, secure cookies, the correct `APP_URL`, a real mail provider, and trusted host/proxy settings.
- [ ] Provision administrators through a controlled process; replace all demonstration credentials.
- [ ] Run `php artisan migrate --force`, `php artisan optimize`, `npm ci`, `npm run build`, and the complete test suite.
- [ ] Confirm writable storage permissions while denying direct access to `.env`, databases, logs, backups, and source files.
- [ ] Add and test a deployment-specific Content Security Policy; the app does not currently ship a strict CSP.
- [ ] Review authorization, rate limits, logs, backup retention, incident response, and dependency alerts in the target environment.
- [ ] Run accessibility, responsive, slow-network, and supported-browser checks against the deployed build.

Example MySQL settings:

```dotenv
APP_ENV=production
APP_DEBUG=false
ALLOW_DEMO_SEEDING=false
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rmais
DB_USERNAME=rmais_app
DB_PASSWORD=use-a-secret-manager
```

Do not commit real credentials or production `.env` files.

## Privacy and research-ethics checklist

Before collecting any real participant outcome or usability data:

- [ ] Obtain adviser and applicable institutional ethics approval.
- [ ] Use an approved participant-information and informed-consent process.
- [ ] Define purpose, lawful basis, data fields, access roles, retention period, deletion, and breach procedures.
- [ ] Implement a documented correction and withdrawal path, including how previously exported research data is handled.
- [ ] Avoid direct identifiers in sale-outcome notes and collect only fields required by the approved protocol.
- [ ] Explain that participation is voluntary and that RMAIS is informational, not a guaranteed price or income service.
- [ ] Validate terminology, thresholds, source coverage, and deduction categories with local stakeholders.
- [ ] Report demo and real observations separately and disclose missing, stale, or sparse evidence.

## Remaining limitations

### Priority 1 — required before a real participant field study

1. **Immutable recommendation snapshots:** save the exact advice, evidence dates, source coverage, thresholds, locale, and rule version that a farmer saw before a decision. Without this link, outcome analysis remains self-reported and descriptive.
2. **Approved participant governance:** finalize adviser/ethics-approved consent, privacy notice, retention schedule, correction, withdrawal, export, and deletion procedures.
3. **Outcome correction and void workflow:** add an auditable, non-destructive way to correct or withdraw an outcome record while preserving research provenance.
4. **Local validation:** validate monitored items, active sources, freshness rules, thresholds, calculator wording, and deduction categories with the Municipal Agriculture Office and intended users.

### Priority 2 — production and scale hardening

1. Add request-level optimistic concurrency or version checks for administrative updates and voids so simultaneous edits cannot silently overwrite each other.
2. Add measured query caching and deployment prewarming for public summaries and reports; invalidate caches after approved data changes.
3. Add and test a strict Content Security Policy after moving remaining inline behavior to nonce- or asset-based scripts/styles.
4. Stream or chunk very large report exports instead of loading an unbounded dataset into memory.
5. Expand Filipino localization beyond the current partial farmer-facing coverage and conduct WCAG-oriented accessibility testing with assistive technology.
6. Test the installed PWA on low-end Android devices under slow, intermittent, and offline network conditions.

### Priority 3 — optional, subject to approved scope

1. Add an official bulletin import only after agreeing on provenance, validation, failure handling, and update ownership.
2. Add alerts or SMS only if consent, message costs, opt-out handling, and long-term operation are sustainable.
3. Evaluate forecasting only after collecting enough clean, time-ordered real data; compare any model with the explainable rule baseline and avoid random train/test leakage.

## Thesis defense demonstration checklist

1. State the scope and claim boundaries: M'lang, descriptive analysis, no guaranteed prices, no causal impact claim.
2. Show the demo-data label, public price evidence, freshness, source coverage, and a real daily trend series.
3. Encode an observation as one administrator, then approve it as a different administrator to demonstrate publication controls and the audit trail.
4. Explain one advisor result from its dates, movement threshold, source overlap, confidence, and disclaimer.
5. Compare two buyers and explain why the highest price per kilogram may not yield the highest take-home amount after sale costs.
6. Show that production costs are excluded and that a negative estimate remains visible.
7. Demonstrate a farmer planting record and the self-reported outcome form, then state why the current data cannot establish causality.
8. Show same-item consumer comparison, filtered reports, and the provenance-preserving CSV export.
9. Demonstrate a mobile viewport and the dated offline page.
10. End with the Priority 1 research-governance plan rather than claiming the prototype is already field-ready.
