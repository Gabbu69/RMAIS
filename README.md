# RMAIS

RMAIS (Rice Market Analysis and Intelligence System) is a mobile-first Laravel thesis application for rice and palay price monitoring in M'lang, North Cotabato. It turns manually collected prices from mills, buy-and-sell stations, retailers, and official bulletins into a traceable public price board, descriptive reports, and explainable decision support.

## Implemented features

- Public rice and palay price board backed by published database records
- Latest-price average, 7-day percentage movement, 30-day range, source count, freshness, and confidence labels
- Separate market-source types for rice mills, buy-and-sell traders, retailers, and government bulletins
- Rule-based Smart Recommendation with visible reason, confidence, methodology, and disclaimer
- Buyer and net-income comparison using buyer-specific transport and deduction costs
- Saved farmer decision snapshots with timestamped price evidence, algorithm versions, and later estimate-versus-actual comparison
- Farmer sale-outcome diary for recording actual price, costs, and net income
- Public harvest-window planner with farmer-account planting-plan history
- English and Filipino farmer-facing decision screens
- Retailer-level consumer price comparison
- Farmer, rice trader, consumer, admin, and super-admin dashboards
- Protected admin price entry, edit, submission, filtering, and non-destructive void workflow
- Two-person price verification so an encoder or last editor cannot approve their own submission
- Immutable create/edit/void revision timeline with actors, before/after values, and required void reasons
- Database-enforced active-observation uniqueness for each item, source, and collection date
- Configurable market sources and rice varieties/items
- Real/demo-separated analytics, comparable-item reporting, and traceable CSV export
- Login/registration throttling, password recovery, account activation, and protected super-admin role controls
- Dark mode and an installable PWA with cached, dated public price pages and privacy-safe private-page exclusions
- System-font, low-JavaScript interface with reduced motion and bounded public market-history queries
- Seeded demonstration accounts and clearly labeled demonstration market data

## Decision-support method

The current advisor is deliberately explainable and does not claim to forecast future prices:

1. RMAIS selects published observations from active sources and keeps verified field data separate from demonstration data.
2. It averages sources on the latest available date.
3. It compares that amount with equal-weight daily market averages from valid observations in the preceding seven calendar days. It never falls back to older history.
4. At least two current sources and two sources present in both periods are required before directional guidance is shown.
5. Data older than 14 days returns **Refresh Market Data** instead of directional guidance.
6. A movement of at least +1.5% returns **Wait and Monitor**; at most -1.5% returns **Consider Selling Soon**; otherwise it returns **Compare Buyers First**.
7. The interface reports current-price coverage separately from trend-evidence strength.

Only independently verified observations are eligible for the public price board, advisor, buyer comparison, and reports. Submitted records remain private until another administrator approves them.

## Farmer selling-decision method

The buyer calculator deliberately avoids claiming that the highest listed price always produces the best outcome:

1. It uses the latest independently verified observation for each active rice-mill or buy-and-sell source.
2. Verified field data and demonstration data are never mixed.
3. The farmer enters harvest weight plus buyer-specific transport and quality, drying, handling, or other deductions.
4. For each buyer, estimated net income is `price per kg × weight − transport − deductions`.
5. A highest current estimate is identified only when at least two buyer prices are no more than 14 days old.
6. Every result retains its buyer, barangay, observation date, and stale-data warning.

The calculation is an estimate rather than a binding buyer offer. Local deduction categories and field wording should be validated with participating farmers, buyers, and the M'lang Municipal Agriculture Office.

## Decision journal and outcome evidence

Authenticated farmers can save a buyer estimate before selling. RMAIS recalculates the saved amount on the server from eligible verified prices, then preserves the selected price-record ID, verification metadata, evidence date, costs, rule-based guidance, confidence, algorithm version, daily averages, and contributing records. One or more partial sales can be linked until the planned weight is covered. The journal compares expected and actual net proceeds per kilogram so different partial-sale quantities are not compared as raw totals. Net proceeds remain signed when costs exceed gross proceeds, and actual transport and deduction fields require an explicit value (including an explicit zero).

The stored advice comes from decision time rather than being recomputed when a possibly backdated sale is entered. A farmer must attest that a linked decision was saved before the sale; unlinked sales are clearly labeled and do not claim to represent historical advice. Research permission is optional, versioned, off by default, applies to the saved decision and its linked outcomes, and can be withdrawn from the journal later. Mistaken outcomes can be voided without deleting their audit history; voided and legacy cost-unconfirmed records are excluded from totals, comparisons, remaining weight, and research use. Per-kilogram differences remain descriptive because the actual buyer, price, and costs may differ from the plan.

These thresholds are a defendable baseline and should be calibrated with the thesis adviser, local agriculture staff, and enough real M'lang observations. Machine learning should only be evaluated after a sufficiently large, clean, time-ordered dataset exists.

## Local setup

Requirements: PHP 8.4.1+, Composer, Node.js 22+, npm, and the PHP SQLite extension. The committed dependency lock requires PHP 8.4.1 or newer.

```bash
git clone https://github.com/Gabbu69/RMAIS.git
cd RMAIS
composer install
cp .env.example .env
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

For PowerShell, replace `cp .env.example .env` with `Copy-Item .env.example .env` and create the SQLite file with:

```powershell
New-Item database/database.sqlite -ItemType File -Force
```

Open `http://localhost:8000`.

The example environment enables deterministic demonstration seeding for local thesis demos. Set `ALLOW_DEMO_SEEDING=false` anywhere that may contain real records.

## Demonstration accounts

All seeded accounts use the password `password`.

| Role | Email |
|---|---|
| Farmer | `farmer@rmais.test` |
| Rice trader | `trader@rmais.test` |
| Consumer | `consumer@rmais.test` |
| Admin | `admin@rmais.test` |
| Super admin | `superadmin@rmais.test` |

The seeder creates deterministic demonstration sources and 30-day price history. Do not describe these values as official local prices. For a pilot or production database, start from migrations without the demo seeder and create separately verified sources and observations.

## Testing

```bash
composer test
npm run build
```

Feature tests cover authentication throttling and recovery, account/role safeguards, independent price verification, public publication rules, immutable audit history, database duplicate prevention, demo/real separation, stale and gapped evidence, equal-day comparison weighting, comparable-item reports, CSV provenance, advisor logic, transport-adjusted buyer ranking, saved decision snapshots, ownership-safe outcome linking and voiding, normalized outcome differences, planting-plan saving, Filipino farmer screens, and signed actual-sale net recording.

## Production database

SQLite is suitable for a local thesis demonstration. For multi-user deployment, configure MySQL in `.env`, create an empty database, then run:

```bash
php artisan migrate --force
```

Do not run the demonstration seeder in production. Set `ALLOW_DEMO_SEEDING=false`, set `APP_DEBUG=false`, use HTTPS, create administrator accounts through a controlled process, and back up the database.

## Recommended next thesis increments

1. Validate the exact monitored rice varieties, source list, and advice thresholds with the M'lang Municipal Agriculture Office and participating sellers.
2. Pilot the buyer-specific transport and deduction fields with farmers so the net-income comparison reflects actual local transactions.
3. Run task-based usability testing on real low-end Android phones under slow and interrupted mobile data.
4. Add official bulletin import and optional SMS field submission or price alerts after a sustainable message provider and consent process are selected.
5. Use only explicitly consented, pre-sale-attested decision-and-outcome records to describe per-kilogram outcome differences and decision usefulness; do not call unmatched observational results forecast accuracy or claim causal income improvement.
6. After enough real history is collected, compare the rule-based baseline against moving average, linear regression, and time-aware machine-learning experiments without random train/test leakage.
