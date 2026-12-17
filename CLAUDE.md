# CLAUDE.md — Bush Divers web app

## What this is

Bush Divers is the web app for a flight-sim community that role-plays bush flying. Pilots find contracts, dispatch flights and fly them in the sim, and their finances and logbook are tracked here. Two people maintain it in their spare time. Keep changes small, readable and easy to review.

## Stack

- Backend: Laravel (PHP). Keep PHP thin and boring: controllers, form requests, Eloquent, policies. Put domain logic in services or actions, not in controllers or models.
- Frontend: Inertia 3 + Vue 3 + TypeScript (`<script setup lang="ts">`). Moving from React + Chakra UI on the `frontend-upgrade` branch; see "Frontend migration" below.
- UI components: shadcn-vue (built on Reka UI), themed from the `DESIGN.md` tokens. Icons: `lucide-vue-next`. Composables: VueUse.
- Maps: `maplibre-gl` used directly, through a single shared map component.
- Styling: Tailwind v4, driven by the design tokens in `DESIGN.md`.
- Database: MariaDB (10.6 in the Sail setup).

## Commands

- Install: `composer install && npm install`
- Dev: the site is served by Laravel Herd at `http://bushdivers.test` (or Sail via `docker-compose.yml`); run `npm run dev` for Vite.
- Tests: `php artisan test` (backend), `npm test` (frontend, Vitest)
- Type check: `npm run typecheck` (vue-tsc)
- Lint/format: `./vendor/bin/pint`, `./vendor/bin/phpstan analyse --memory-limit=1G` (new errors only; existing ones are in `phpstan-baseline.neon`), `npm run lint`, `npm run format`
- Production assets: `npm run build`
- Fresh DB with seed data: `php artisan migrate:fresh --seed`

Run the tests and the linters before saying a task is done.

## Ground rules for Claude

- Before you start, propose a plan to the user for approval. Also ask questions don't assume anything.
- Ask before you: change the database schema or write migrations that drop or alter data, add a dependency, change auth, roles or admin behaviour, or touch money calculations (pay, fuel cost, fleet share, rental fees).
- Never edit `.env` or commit secrets.
- Keep each change to one concern. No drive-by refactors. If you spot something else, note it at the end.
- Match the existing patterns in the folder you're working in before introducing new ones.
- When the UI changes, describe what changed and how to see it locally.
- KISS and YAGNI principles apply.

## Domain glossary

- **Contract**: a job to move cargo or passengers from one airport (ICAO) to another, with weight, pay and an expiry. It can be shared or community-created.
- **Dispatch**: preparing and filing a single flight (one leg): aircraft, cargo, fuel, destination. This is the quick one-off path.
- **Trip**: a multi-leg plan for one aircraft. It is built in a three-step flow (Aircraft → Load → Review) and flown one leg at a time. Dispatching a leg opens Dispatch with that leg pre-filled.
- **Leg**: one flight between two stops in a trip. The load on a leg is all cargo on board for that hop, including cargo riding through to later stops.
- **Deadhead**: a leg flown empty.
- **Aircraft sources**: _Fleet_ (the default; returns to base at the end of the trip), _Owned_ (stays where it lands and may need a ferry flight), _Rental_ (hourly cost and return rules).
- **Payload / capacity**: the cargo plus passengers weight against the aircraft's maximum. Fuel weight counts towards takeoff weight.

## Design

Before any UI work, read `DESIGN.md`. It's the design system: principles, layout, components and patterns, maps, tokens (light and dark) and accessibility. It doesn't describe pages one by one. Follow it rather than inventing new colours, spacing or patterns. If something you need isn't covered, ask, or propose an addition to `DESIGN.md` in the same change.

## Modern Inertia

We're on Inertia 3. Reach for its built-in features where they fit, rather than hand-rolling the same thing; don't add them where they don't earn their place (KISS still applies). When you plan a page, say which of these you'll use and why.

- **Deferred props** (`Inertia::defer`, `<Deferred>`) for slow or secondary data, so the page renders first. Home's weather is the example.
- **Optional and merge props, `WhenVisible`, infinite scroll** for long lists (logbook, live flights, admin tables) instead of classic pagination where it reads better.
- **Prefetching** on links people are likely to follow next (sidebar, Home's cards). Only for pages whose loading doesn't change data, because prefetching runs the controller: `hover` for light pages, `click` (mouse-down) for heavy ones. The prefetch cache is flushed after any non-GET request (`app.ts`).
- **`useForm` / `<Form>`** for forms, with server validation errors shown through `FormField`.
- **`useHttp`** for requests that don't change page (calculations, lookups). Don't use Axios or `fetch` for these.
- **Optimistic updates** where an action almost always succeeds and waiting would feel slow; make sure failure rolls back and is visible.
- **Polling** (`usePoll`) for screens that watch live state, such as the live map.
- **Layout props** (`useLayoutProps`/`setLayoutProps`) to pass things like a page title or back link up to the shell.
- **History encryption** is worth revisiting for pages that show private data on shared computers.
  Check the docs (laravel.com/inertia/docs/v3) for the current API rather than relying on memory.

## Frontend conventions

- Folders are lowercase: pages in `resources/js/pages` (Inertia page names match their paths), shared UI in `resources/js/components`, shadcn-vue primitives in `resources/js/components/ui`, and the app shell in `resources/js/layouts/AppLayout.vue` (sidebar, top bar, avatar menu).
- Write components as Vue single-file components with `<script setup lang="ts">`. Type page props and shared Inertia props; avoid `any`.
- Never hard-code app URLs. Use the Laravel Wayfinder functions: named routes from `@/routes` (e.g. `dashboard()`, `airport.url(icao)`) or controller actions from `@/actions/...`. Pass the route object to `<Link :href>` and `form.submit()`; use `.url()` where a plain string is needed. Give new routes a name. The `actions`, `routes` and `wayfinder` folders in `resources/js` are generated (by the Vite plugin, or `php artisan wayfinder:generate --skip-database`) and gitignored.
- Use the shadcn-vue primitive when there is one. Restyle it with tokens rather than forking its markup.
- Pages get `AppLayout` automatically (see `app.ts`). A page with its own frame sets `defineOptions({ layout: [] })` (no layout) and wraps itself, as the Auth pages do with `AuthLayout`. Shared types for Inertia props live in `resources/js/types/inertia.d.ts`.
- Existing shared pieces: `SectionalChart` (chart texture and route), `ActionCard`, `ListCard`, `FormField` (label + control + linked error), `NotRedesigned` (placeholder), `BaseMap` (the shared map; see `DESIGN.md` → Maps) and the formatters in `lib/format.ts` (`lb`, `nm`, `money`, `hhmm`, `daysAgo`).
- Build shared primitives once and reuse them: Button, Card, CardHeader, ActionCard, Badge, Table, LoadBar, StatRow, Stepper, ChartRouteCard, AvatarMenu.
- Format weights, distances and money with shared helpers (`lb`, `nm`, `$`). Don't format inline.
- Calculations such as load per leg, fuel or takeoff weight run on the server or in one tested helper, never duplicated across components.
- The theme preference is stored in `localStorage`, falls back to `prefers-color-scheme`, and is applied before first paint (inline script in `app.blade.php`) to avoid a flash.

## Testing

- Backend: feature tests for each controller action, unit tests for calculations (payload per leg, fuel, profit).
- Frontend: Vitest + Vue Test Utils. Test the components that hold logic (load bars, the trip stepper, the avatar menu's keyboard behaviour). Snapshot tests aren't needed.

## Frontend migration (in progress)

- All work happens on `frontend-upgrade` and is released only when every page is done. It is a redesign, not a port: each page is rethought against `DESIGN.md`, with the plan agreed before it is built.
- The old React/Chakra files stay in `resources/js` for reference until their Vue replacement exists, then they are deleted in the same change.
- Keep Inertia page names and controller props stable. If a redesign needs different data, propose the backend change first.
- Backend follow-up for the airport (Find contracts) redesign: `ShowAirportController` generates and stores contracts when the page is opened with 20 or fewer. Move that out of the page load (e.g. a scheduled job or an explicit action) so the page is safe to prefetch.
- Trips are built: a plan of stops and taken contracts for one aircraft, flown leg by leg through Dispatch (`?trip=ID`).
