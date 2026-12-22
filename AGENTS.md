# AGENTS.md

Laravel 12 + Blade + Tailwind CSS v4 + Vite 7 + vanilla JS (no SPA framework) app for **TRISTANTI PRELOVED**, a single-owner Indonesian preloved clothing store. Server-rendered; no API routes. UI, validation messages, and commits are in Indonesian. The stock `README.md` has no project info — real context is in `PRD.md` (scope/business rules), `DESIGN.md` (UI source of truth), and `sitemap.txt`.

## Commands

- `composer dev` — dev stack: `artisan serve`, queue listener, Pail logs, and Vite concurrently.
- `composer test` or `php artisan test` — runs PHPUnit (not Pest). Single test: `php artisan test --filter=ExampleTest`.
- `vendor/bin/pint --dirty` — formatter (Laravel Pint, no `pint.json`; 4-space, LF per `.editorconfig`).
- `npm run build` / `npm run dev` — Vite only.

## Environment & testing quirks

- Local `.env` uses **MySQL** (`toko_preloved`), but `phpunit.xml` forces **in-memory SQLite** for tests. `.env.example` is SQLite. Migrations/seeders against local dev hit MySQL.
- Only the two stock example tests exist; the suite will not catch feature regressions. Verify changes in the running app or write PHPUnit tests (`tests/TestCase.php` is bare — add `RefreshDatabase` for DB tests).
- Login is `GET /` (route `login`); there is no `/login` path. Everything else is behind `auth` in `routes/web.php`; dashboard is `/dashboard`.
- `DatabaseSeeder` loads demo data via `WithoutModelEvents`; don't rely on it for real store data (PRD warns against seeding the store server).

## Architecture

- Flow: route → FormRequest → thin controller → `app/Services/*Service` (returns an array passed straight to the view) → Eloquent model. Payment controllers (`Pembayaran*Controller::store/update`) return JSON for fetch calls in `resources/js/pembayaran.js`; other mutations redirect with `session('success')`.
- Index pages use model scopes from `app/Traits`: `Searchable` (`q`, plus `$searchableRelations`), `Filterable` (query params keyed like `$filterable`), `HasDateRange` (`tanggal_mulai`, `tanggal_selesai`). Lists paginate 10 with a custom view registered in `AppServiceProvider`; the range picker JS is `resources/js/daterange.js`. The `filterable` arrays can map param => column.
- All tables are singular Indonesian names set explicitly via `$table` (`pakaian`, `pembelian`, `penjualan`, `detail_penjualan`, `pembayaran_pembelian`, `pembayaran_penjualan`, `retur`, `detail_retur`, `supplier`, `pelanggan`). Models use `$guarded = []` and enum casts.
- String-backed enums in `app/Enums` (`PakaianStatus`, `PembelianStatus`, `PenjualanStatus`, `KategoriPakaian`, `MetodePembayaran`) carry `label()`, and status enums also `badgeColor()`/`dotColor()`. Use these instead of hardcoded strings or Tailwind badge classes. `MetodePembayaran` cases are `tunai`, `ewallet`, `bank`; `PembayaranPembelianRequest` accepts those, but `PembayaranPenjualanRequest` still validates only `tunai,transfer` (stale — keep the enum/UI list in mind when touching payment validation).
- Status side effects are observer-driven, registered in `AppServiceProvider`: `DetailPenjualanObserver` flips `pakaian.status`, `PembayaranObserver` flips transaction status on payment create/update/delete. Never set these statuses by hand from controllers, and remember mass `insert()` / query-builder `delete()` bypass Eloquent events — `PenjualanService` and `PembelianService` use them, so double-check status sync when editing those flows.
- All `kode` values come from `CodeGeneratorService` (`PREFIX-YYYYMM-0001`; prefixes PAK/SPL/PLG/BEL/KLR/JUA/MSK) and are readonly. Payments are always full amount: `nominal` is set server-side from the transaction total, not from input.
- Pakaian are created only through Pembelian (pembelian edit locks items whose status is no longer `tersedia`); the `pakaian` route excludes `create/store/edit`. Supplier and Pelanggan are modal CRUD on their index pages (`except(['show','create','edit'])`); Pembelian and Penjualan have full create/edit/detail pages under `resources/views/pages/{pembelian,penjualan}/`.
- Retur has models/migrations only (no controller, routes, or views); sidebar links for `retur.*` and `laporan.*` fall back to `#` via `Route::has`.

## Frontend

- Tailwind v4 is CSS-first via `@tailwindcss/vite`; brand tokens (`--color-brand`, `--color-brand-hover`, `--color-brand-light`, `--color-background`, `--color-link`) live in the `@theme` block of `resources/css/app.css`. Use those tokens and `DESIGN.md` rules (light mode only, dual color+text status cues, 16–18px text); don't hardcode hex values or add dark mode.
- `resources/views/layouts/app.blade.php` loads `app.css` + `app.js` globally; `app.js` imports shared behaviors (`sidebar`, `dropdown`, `modal`, `money-input`). Page scripts/styles are pulled in with `@vite(...)` inside `@push('scripts')`/`@push('styles')`.
- **Any new JS/CSS entrypoint must be added to the `input` array in `vite.config.js`**, otherwise `@vite` fails in dev/build. Existing page entries: `daterange.js`, `pembelian.js`, `penjualan.js`, `pembayaran.js`, `login.js`, `pembayaran.css`.
- Use the global `format_rupiah(int)` helper (`app/Helpers.php`, autoloaded via composer `files`) for Rupiah output. Carbon locale is set to `id` in `AppServiceProvider`, so dates render in Indonesian.

## Scope guardrails (from PRD/DESIGN)

- Don't add: dark mode, roles/multi-user, customer accounts, public catalog/cart, shipping integrations/resi input, payment gateway, product photos, Excel export, or extra operating-cost modules.
- User-facing copy uses plain Indonesian, not accounting jargon. Keep UI changes aligned with `DESIGN.md`.

## Git conventions

History shows a `dev` integration branch receiving per-page feature branches (`halaman-*`, `pembayaran-*`, `clean-code`) and Indonesian commit messages with Conventional Commit prefixes (`refactor:`, `style:`, `feat:`).

## Database documentation

Before writing queries, migrations, or editing models/enums/services/controllers, read `docs/database/README.md`, then the relevant domain file: `master-data.md`, `inventori-pembelian.md`, `penjualan-pembayaran.md`, `retur.md`, or `panduan-query-laporan.md` (for reports/dashboard). They separate actual code (`Aktual di Kode`) from PRD targets and list discrepancies.
Keep `pelanggan` personal data (`nama`, `nomor_telepon`, `alamat`) private per UU No. 27/2022: never log/print it or expose it publicly; keep it behind `auth`.
Do not touch the `retur` module beyond documented gaps without answering PRD US-07 open decisions in `docs/database/retur.md`; use enum classes from `app/Enums`, never hardcoded status/method strings.
