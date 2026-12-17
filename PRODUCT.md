# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

**Pilots**: flight-sim enthusiasts who role-play bush flying as members of the Bush Divers virtual airline. They come back to the app throughout the flying session:

- **Before a flight**, usually at a desk: finding contracts, building a trip or a one-off dispatch, choosing aircraft, load and fuel.
- **Beside the sim**, on a second monitor, tablet or similar: checking the active dispatch and the live map while flying.
- **After a flight**: reviewing the PIREP, logbook, pay and finances.
- **Casual check-ins**, often on a phone away from the sim: balance, community jobs, where their aircraft are.

**Staff/admins**: run the airline. They approve PIREPs and manage the fleet, airports, hubs, cargo types, missions, tours and users. Their tools need to be quick to work through, not showy.

## Product Purpose

Bush Divers gives sim flights a persistent world around them. Contracts to move cargo and passengers are generated around the world, pilots fly them in the sim, and the app keeps the consequences: where the pilot and the aircraft are, the logbook, pay and personal finances, and the airline's fleet and finances. Success means pilots find a worthwhile flight quickly, file it with confidence that the load and fuel work out, and see their career build up afterwards.

## Positioning

Bush flying is the focus: remote regions, short strips and small aircraft carrying cargo and passengers, not airline operations. Contracts, aircraft, tours and the visual language all serve that fantasy.

## Operating Context

- Pilots fly in a flight simulator. A separate flight-tracker client records the flight and feeds the PIREP; the web app does not show sim connection status.
- Sessions move between planning (dense, comparison-heavy), flying (glanceable, live state) and reviewing (records and money).
- A community-run virtual airline with HQ, hubs, a shared fleet, community jobs and missions, tours, live flights and a jumpseat.
- Maintained by two volunteers in their spare time: changes must stay small, readable and easy to review.

## Capabilities and Constraints

- **Contracts**: cargo or passenger jobs between airports (ICAO) with weight, pay and expiry; generated, shared or community-created.
- **Dispatch**: one leg, filed with aircraft, cargo, fuel and destination. **Trips**: a multi-leg plan for one aircraft, built in three steps (Aircraft → Load → Review) and flown leg by leg through Dispatch.
- **Aircraft sources**: Fleet (default, returns to base), Owned (stays where it lands; may need a ferry), Rental (hourly cost and return rules). Marketplace for new and used aircraft.
- **Payload**: cargo plus passengers against the aircraft maximum; fuel counts towards takeoff weight. Calculations run on the server or in one tested helper.
- Money (pay, fuel cost, fleet share, rental fees, loans) is a sensitive area: changes are agreed with the maintainers first.
- Stack and conventions are set in `CLAUDE.md` (Laravel, Inertia 3, Vue 3, shadcn-vue, Tailwind v4, MapLibre). Inertia page names and controller props stay stable during the frontend migration.
- The frontend is mid-migration from React/Chakra to Vue on `frontend-upgrade`, redesigned page by page and released only when every page is done.
- Undecided: which simulators are officially supported is not recorded here.

## Brand Commitments

- Name: **Bush Divers**. Existing logo at `public/img/logo.png`.
- Domain terms are fixed and used consistently in the UI: Contract, Dispatch, Trip, Leg, Deadhead, PIREP, Fleet / Owned / Rental, Payload (see the glossary in `CLAUDE.md`).
- The visual system is recorded in `DESIGN.md`.

## Evidence on Hand

- Real seed data via `php artisan migrate:fresh --seed` (airports, fleet, contracts) for realistic screens.
- Aircraft icons in `public/img` and hub images in `public/img/hubs`.
- No testimonials, pilot numbers or usage statistics are recorded: don't invent any.

## Product Principles

1. **The flight is the point.** The app exists to get pilots into the sim with a sound plan and to record what happened afterwards; every screen should shorten that loop.
2. **Trustworthy numbers.** Weights, fuel, pay and balances come from one source and read the same everywhere. A pilot should never doubt whether a load fits or a payment is right.
3. **Fit the moment.** Planning can be dense; in-flight views must be glanceable; check-ins must work on a phone.
4. **Bush, not airline.** Content and tone serve remote, small-aircraft flying.
5. **Maintainable by two people.** Prefer simple, consistent patterns over clever one-offs.

## Accessibility & Inclusion

No formal standard has been set. `DESIGN.md` requires 4.5:1 text contrast in both themes, full keyboard access with visible focus, real buttons/links/labels, and status that never relies on colour alone.
