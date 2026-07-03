# Project 1 — Financial Dashboard

## What this is
A portfolio piece for Upwork. The goal is a polished, professional-looking
business sales-analytics dashboard that demonstrates I can build real
business tools (Laravel + Vue + Inertia). It is one of five portfolio
projects; this one also establishes a reusable foundation the others inherit.

## Audience / purpose
The viewer is a potential freelance client, often non-technical, deciding
in under a minute whether I can build their tool. Visual polish and a
"this looks like real business software" impression matter as much as code
quality. The seeded data must look like a real company's data, not a demo.

## Stack
- Laravel (official Vue starter kit: Inertia, Vue 3 Composition API, Tailwind, shadcn-vue)
- MySQL
- Auth via the starter kit (Fortify) — do not rebuild auth
- Use shadcn-vue components for UI; do NOT hand-roll CSS where a component exists

## Data model
Four tables: customers, products, orders, order_items.
- customer hasMany orders; order belongsTo customer, hasMany order_items;
  order_item belongsTo product.
- Seeded data has deliberate shape: upward trend over 12 months, Nov/Dec
  seasonal bump, ~80/12/8 completed/pending/refunded, customer concentration
  (~20% of customers = ~70% of orders). Preserve this shape if regenerating.

  Four domain models with Eloquent relationships:

- `Customer` hasMany `Order`
- `Order` belongsTo `Customer`, hasMany `OrderItem`
- `OrderItem` belongsTo `Order`, belongsTo `Product`
- `Product` hasMany `OrderItem`

`orders.status` is a MySQL ENUM (`completed`, `pending`, `refunded`). `orders.total` must equal the sum of `order_items.quantity × unit_price` — the seeder maintains this invariant; application code must too.

## Dashboard scope
Core panels driven by seeded data: revenue over time, revenue by category,
orders by status, top products, top customers, geographic breakdown.
Plus ONE market-data widget pulling a live external API (Alpha Vantage or
Frankfurter exchange rates), server-side cached into the DB — not called
live on page load.

## Conventions / preferences
- I review all generated code before accepting it. Prefer clear, readable
  code over clever code.
- Heavy data work (aggregations) belongs in the backend / query layer,
  not computed in Vue.
- Cache external API responses server-side (scheduled fetch into a table),
  never hit the API on page render.
- Keep secrets in .env; never read or echo .env contents.

## Out of scope (do not build unless asked)
- Real payments, checkout, multi-tenancy, real-time updates.
- This is a single-company dashboard, not a SaaS.

## Commands

**Start dev environment** (runs PHP server, queue worker, Pail log viewer, and Vite in parallel):
```bash
composer run dev
```

**Run tests** (SQLite in-memory, no DB setup needed):
```bash
./vendor/bin/phpunit
./vendor/bin/phpunit --filter TestName     # single test
./vendor/bin/phpunit tests/Feature/Auth/   # single suite
```

**PHP linting / formatting:**
```bash
vendor/bin/pint        # auto-fix
vendor/bin/pint --test # check only
```

**Frontend formatting and linting:**
```bash
npm run format        # Prettier (auto-fix)
npm run format:check  # check only
npm run lint          # ESLint (auto-fix)
```

**Asset build:**
```bash
npm run build         # production
npm run build:ssr     # with SSR bundle
```

**Database:**
```bash
php artisan migrate:fresh --seed   # reset + seed (50 products, 500 customers, 5k orders)
php artisan tinker                 # REPL with full app context
```

## Architecture

This is a **Laravel 12 + Vue 3 + Inertia.js** monolith — no separate API. PHP handles routing and data; Vue renders the UI. There is no JSON API layer.

### Request flow

```
Browser → Laravel route → Controller → Inertia::render('PageName', $props)
                                              ↓
                          resources/js/pages/PageName.vue receives $props as defineProps
```

Routes (`routes/web.php`, `routes/auth.php`, `routes/settings.php`) map directly to Inertia page components. The string passed to `Inertia::render()` resolves to `resources/js/pages/{name}.vue`.

### Shared data

`app/Http/Middleware/HandleInertiaRequests.php` injects global props into every page: `name`, `quote`, and `auth.user`. The `SharedData` TypeScript interface in `resources/js/types/index.ts` defines their shape; access them via `usePage<SharedData>().props`.

### Frontend structure

- `@` alias → `resources/js/`
- **Pages**: `resources/js/pages/` — Inertia page components (top-level route targets)
- **Layouts**: `resources/js/layouts/` — `AppLayout.vue` wraps authenticated pages with the sidebar shell; `AuthLayout.vue` wraps auth pages
- **UI primitives**: `resources/js/components/ui/` — shadcn-vue components (Button, Card, Dialog, Sidebar, etc.), each folder exports from `index.ts`
- **App-level components**: `resources/js/components/` (AppSidebar, NavMain, NavUser, etc.)
- **Composables**: `resources/js/composables/` — `useAppearance` manages light/dark/system theme via localStorage

The `cn()` utility (`resources/js/lib/utils.ts`) merges Tailwind classes — use it instead of raw string concatenation.

### Layout chain for authenticated pages

`AppLayout.vue` → `app/AppSidebarLayout.vue` → `AppShell` + `AppSidebar` + `AppContent` + `AppSidebarHeader`. All authenticated pages use `<AppLayout :breadcrumbs="...">` as their root.





### Tests

Tests run against **SQLite in-memory** (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` in `phpunit.xml`). Feature tests use `RefreshDatabase` via `tests/Pest.php`. The seeder's `SET time_zone = '+00:00'` MySQL trick is irrelevant to tests.

### CI

Two GitHub Actions workflows on `develop`/`main`:
- **linter**: Pint → Prettier → ESLint (PHP 8.4)
- **tests**: builds assets, runs PHPUnit (PHP 8.4, Node 22)


### Workarounds


shadcn-vue CLI has a version-skew issue with this starter's components.json; add UI components manually by copying from the registry


## Version control

- **Repo:** hosted on GitHub. `main` is the stable, known-good branch —
  it should always reflect a working, demoable dashboard.
- **Branch strategy:** feature work happens on `feature/*` branches, never
  directly on `main`. Merge to `main` only when the feature is verified working.
  Current example: `feature/currency-normalization`.
- **Commit discipline:** commit at each working checkpoint, not just at the end
  of a feature. A commit should represent a state the app actually runs in, so
  any commit can be safely rolled back to. Write present-tense, descriptive
  messages ("Add currency column to orders", not "stuff").
- **Never commit:** `.env`, `/vendor`, `/node_modules`, or any file containing
  secrets or API keys. Confirm `.gitignore` covers these before any commit.
  If asked to commit a secret, refuse and flag it.
