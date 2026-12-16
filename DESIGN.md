# DESIGN.md — Bush Divers UI

The source of truth for how the app looks and behaves. `CLAUDE.md` points here for all UI work.

## App shell

**Sidebar**: always dark navy, whatever the theme. It's a flat list, with thin dividers between groups and no group headings.

- Fly: Home, Dispatch, Find contracts, Plan a trip (badge with the active trip count), Tours, Live map
- Plan a trip shows a badge (sidebar accent, mono count) while a trip is being flown.
- You: Logbook, My aircraft, Finances, Bush Tracker
- Community: Bush Divers HQ, Community jobs
- Admin: last item, under its own divider, shown only to staff (admins, and anyone with a role that has an Admin page)
- Bottom: pilot location card (ICAO, airport name, aircraft available, pilot ID) and balance. Nothing else goes there.
- Active item: slightly lighter navy background, white text, a 3px accent bar on the left edge, and the icon in the light accent.

**Top bar**: sits directly on the page background, with no bar fill and no bottom border at rest. It sticks to the top of the window when the page scrolls. Its background is the page colour, and once content has scrolled under it, it gets a hairline bottom edge and a soft shadow (`shadow-bar`).

- Left: global search ("Search ICAO, contract or aircraft", ⌘K).
- Right: theme toggle (moon/sun), Help (links to docs), notifications, then the avatar button.
- Avatar menu: name, pilot ID and rank at the top, then Profile, Settings, Jumpseat, a divider, Sign out.
- There is no sim connection status in the web app. Don't add one.

**Small screens** (below Tailwind's `lg`, 1024px): the sidebar is hidden. A menu button at the left of the top bar opens it as a sheet sliding in from the left, with the same content and styling, and it closes on navigation, Esc or a click outside.

**Home**:

- If a trip is active, the **Next leg** card leads. It shows the route in large mono type (PATK → PAMC), one row of stats (cargo, fuel, ETE, pay, from `trip.ts`), **Dispatch leg N** as the primary button (Dispatch with `?trip=ID`) and "View whole trip" as a link.
- The Next leg card has a **sectional-chart background**: contour lines, a lat/long grid with tick marks, faint maximum-elevation figures, and a water area. The trip is plotted on the right, with the current leg as a solid accent line and the rest dashed. A left-to-right fade in the chart's paper colour keeps the text readable. The chart is decorative SVG, gets `aria-hidden` on the fade, and uses its own tokens so it follows the theme.
- Below: three action cards (Quick dispatch, Find contracts, Plan a new trip), then two cards side by side: Aircraft near you and Recent flights (links to the logbook).
- With no active trip, the three actions are the main content.

## Public pages

Signed-out pages (landing, Privacy) use `PublicLayout`, not the app shell: a 56px header with the logo, the theme toggle and **Log in** / **Join** (or **Back to Home** when signed in), the page, and a footer with Privacy, the bushdivers.com info site and the docs. Content is at most 1140px wide.

- Landing: a hero on the sectional-chart texture (eyebrow, 32px / 40px from `lg` headline, one line of copy, Join and Log in, then the community stats in mono), a three-step "How it works", and "Our story" in a card over a faint chart. No photos.
- Long text (Privacy) is a single column at most 68 characters wide, 28px title, 18px section headings.
- The error page keeps the default layout, so signed-in pilots still have the sidebar.

## Maps

Every map uses `BaseMap` (`components/map`): maplibre on OpenFreeMap's positron tiles (OpenStreetMap data, no key), recoloured from the chart tokens so maps read as a sectional chart in light and dark: land `--chart-bg`, water `--chart-water`, roads and land cover `--chart-line`, boundaries `--chart-grid`, labels `--chart-ink`. Roads, buildings and province names are hidden. Controls (zoom, fullscreen) sit top right in surface cards; no map-type switch.

- Map pages are full bleed (`setLayoutProps({ fullBleed: true })`), with panels floating over the map: a 360px card top left on `md` and up, a bottom sheet (max 45% height) on phones.
- Aircraft markers: a white (surface) disc with the plane icon rotated to the heading, coloured by phase: on ground `--text-3`, climb `--info`, cruise `--accent`, descent `--warn`. Selected: larger with a ring; the rest fade to 40%.
- Routes: flown solid 3px, still to fly dashed 1.75px, in the flight's phase colour. Airports: a ring in `--chart-ink` with the ICAO in bold.
- A key along the bottom explains the colours and lines.
- Page tools (weather, filters, layers) sit in a toolbar card at the top centre of the free map area, between the panels: 32px buttons with icon and label, icons only (with tooltips) below 1440px wide. Each opens a popover below it; one at a time. An open tool's button is tinted accent.
- Map layer colours come from base tokens only: maplibre can't read the derived `color-mix()` ones (`--accent-soft`, `--accent-text`, the dark `-soft` tints).

### Find contracts

The airport page (`Airports/AirportDetail`), on the Maps layout above.

- **Left panel:** an ICAO search, the airport line (`AYPY · Jacksons · 9,022 ft asphalt`), the count with any limits ("19 of 50 contracts · within 100 nm"), the type chips (Cargo + pax / Cargo / Passengers), then contract rows: title and pay, then destination, distance, load and time left in mono. Under 24 hours left is warn text. The picked row gets the accent tint and a 3px accent bar.
- **Right card** (300px, top right, left of the zoom buttons; hidden on phones): the airport (name, ICAO and country, runway and elevation, tags, wind/visibility/QNH and the raw METAR, fuel here). With a contract picked it shows the contract instead: type badge, title, route, distance and heading, load, pay (good), expiry, the destination (runway, weather, fuel) and **Take contract**, the page's one accent button. On phones the contract replaces the list in the bottom sheet.
- **After Take:** the card stays on that contract with a good-tinted "Added to My contracts" line, **Dispatch** as the accent button and "Keep browsing". If it fails, a danger-tinted line says why, with **Try again** while the contract is still free.
- **Map:** the departure airport is an accent disc with a surface ring. Each destination is a surface ring in `--text` with its ICAO and, in accent, how many contracts go there; clicking one picks its first contract. Dashed `--chart-ink` lines join them to the departure. A picked contract is a solid 3px accent line with a `29 NM · 051°` label card at its midpoint; other destinations fade to 35%.
- **Range ring:** a max distance limit is drawn as a dashed `--chart-ink` circle labelled with the distance at its north point, and the map fits to it. No limit, no ring.
- **Tools** (the top-centre toolbar): Weather (the full METAR), Nearby fuel (also drawn on the map as `--good` rings while open), Filters (max distance, max load with passengers at 170 lb, sort; a count badge shows active limits) and Map layers. Filters and layers are remembered in `localStorage`.
- **Layers:** fleet aircraft `--info`, my aircraft `--accent`, rentals `--warn` (surface discs with the plane icon); my contracts `--info` and shared contracts `--chart-ink`, drawn as routes: a filled dot where the cargo is now, a ring at the destination, both labelled with the ICAO, and arrowheads along the line towards the destination.

## Dispatch

One leg from the pilot's airport (`Dispatch/Dispatch`), in the app shell.

- **Route header** (card): eyebrow "Dispatch · next flight", a Standard / Tour toggle (with a tour picker on Tour), the departure ICAO in 32px mono with its name, flight category and wind, then the route line (`82 nm · 127° · 0:16 h`, solid accent once there's a destination, dashed `--border-strong` before) and the destination. With no destination it's a dashed ICAO field whose suggestions are the chosen cargo's destinations, then the previous departure, nearest base, tour checkpoint and fuel. Ticking the first cargo sets the destination.
- **Three columns** from `xl` (two from `lg`, the fuel card under the cargo), each with a numbered 11px uppercase heading:
  1. **Aircraft**: one card per aircraft (registration in mono, source badge, type, condition bar, fuel on board and capacity in mono). The picked card has an accent border; variants appear under it when there are several. Needs maintenance is a warn line, and forces Fly empty.
  2. **Cargo**: Fly empty, "+ Custom contract" and a ⋯ menu (Create fuel cargo) above a list card. Rows: checkbox, title, then destination, distance, load and time left in mono (under 24 hours in warn), a fit badge (good **Fits**, warn **No room**, danger **Too heavy · Split**, which opens the split form under the row), pay in good, and a ⋯ menu (Split, Share, Remove from my contracts). A picked row gets the accent tint. Contracts to other airports aren't disabled: a ticked one says it's unloaded at the destination, to go on later. With nothing waiting: Fly empty, the nearest work (an accent-tinted card with Reposition) and Create a custom contract.
  3. **Fuel & weight**: fuel to load (slider, gallons in mono), then taxi, trip, a 45 minute reserve, landing fuel and the cost to fill. Below the planned minimum is a warn line, never a block. "Set minimum + 15 min" fills to the plan. Takeoff weight is a load bar (empty `--text-3`, pilot `--text-2`, cargo accent, fuel info; hatched to the MTOW) with a legend in mono and any overweight reasons in danger text.
- **Scrolling:** from 1280px wide and 640px tall (the `columns` Tailwind variant), the page fits the window (`setLayoutProps({ fitViewport: true })`): the route header and footer stay put and each column scrolls on its own under its heading (the cargo toolbar stays with the heading). Smaller windows scroll the page as usual. Use the same rule for other pages with side-by-side working columns.
- **Footer** (sticky to the bottom of the window): the checklist (Aircraft, Destination, Cargo, Fuel, Weight; good check when done, danger cross with the reason when something is wrong), Est. pay in good mono (contracts delivered on this flight only) and the page's one accent button. Until everything is done the button is disabled and says what's next ("Add destination").

### Active dispatch

The filed flight (`Dispatch/ActiveDispatch`), shown at Dispatch until it's flown or cancelled. Read-only, in the same look:

- **Route header**: eyebrow "Dispatch · active flight" with a status badge (info **Filed**, good **In flight**) and an accent-tint tour badge, then the same from / route line / to as Dispatch.
- **On board** (list card): title, destination and load in mono, pay in good. Cargo going further says it's unloaded at the destination, to go on later. A deadhead says it's flying empty.
- **Aircraft** card: registration, source badge, type, variant and fuel loaded, then the takeoff weight bar (`TakeoffWeight`, shared with Dispatch).
- **Next** card: Est. pay, what to do now (start Bush Tracker, or a link to the Live map once in flight; the page doesn't poll), an outline "Submit a manual pirep" and a danger ghost "Cancel dispatch" that asks first in an AlertDialog whose confirm button is danger.

### Manual pirep

Filing the active flight by hand when Bush Tracker couldn't (`Pireps/Submission`), in a single centred column (`max-w-xl`):

- **Flight** card: eyebrow "Manual pirep", `AYMH → AYOW` in 24px mono with an accent arrow, then the airport names and the aircraft.
- **Form** card: a line saying it lands the aircraft at the destination and management reviews it, then fuel used, distance flown and flight time. Each is a mono text field with a decimal keypad and its unit inside on the right, and a `FormField` hint below (the fuel loaded, the direct distance, the time read back as `1:25 h`). A field's error clears when it's edited. "Back to dispatch" (ghost) and "Submit for review" (accent) at the bottom right.

## Plan a trip

A trip is a plan, not a booking: one aircraft, ordered stops and taken contracts. Each leg is still dispatched and flown as normal. Load, fuel and weight per leg come from `components/trips/trip.ts`, which uses Dispatch's own helpers; the server decides which contracts ride which leg.

- **Steps**: a `Stepper` across the top: Aircraft (with the registration), Load (with the contract count), Review & dispatch. Done steps get an info check and link back where they can.
- **Trips list** (`Trips/Index`): title, one line, **New trip** (accent); one list card: name, a status badge (info **Flying**, muted **Draft**, good **Completed**), the route in mono, contracts and when it changed. Drafts open Load; others open Review. Empty: an icon tile and a line on what trips are.
- **Aircraft** (`Trips/Create`): "What can you fly from PATK?", a starting contract (from `?contract=ID`) in an info-tinted strip, then a table of the aircraft the pilot could dispatch here (registration and type, source badge, payload, seats, fuel on board, range); those that can't carry the starting contract are dimmed with a danger "Can't carry it". A sticky card on the right: the picked aircraft, variant, numbers, a note that planning doesn't book it (fleet aircraft should finish at a base), an optional name, and **Continue to load** (accent).
- **Load** (`Trips/Load`): the **leg strip**: stops in mono (with a remove ✕ for stops not yet reached) between leg cards (Leg N, distance, a `LoadBar` with cargo riding through lighter than cargo loaded at the leg's start, weight on board and "free" in good, Empty in warn, the first weight problem in danger; flown legs at 60%). The picked leg has an accent border. Below, two columns: the **route** card (`TripRouteMap`: flown legs solid ink, the picked leg solid accent, the rest dashed; **Add stop** opens an ICAO field and an "After" select of the stops still ahead) and, on the right, **On board leg N** (each contract with what it does on the leg and Remove; a deadhead says so), a warn card for contracts not on the route in order, and **Add contracts**: a `SegmentedControl` (Rides leg N, Along the trip with 10 / 25 / 50 nm remembered on the device as `bd-trip-radius`, Search an airport), then rows: title, route with distance and a bearing arrow (from where the cargo is), load, legs it rides or "a new leg", time left (warn under 24 h), any stops it adds with the extra distance, a fit word (good **Fits**, warn **No room**, danger **Too heavy**; fitting first), pay in good and an outline **Add**. Clicking a row's details previews it on the route map as a ghost (faint dashed accent line, rings for airports not on the route) and tints the row; clicking again clears it. The search is a deferred prop; when the airports it searches from (the stops ahead, or the airport searched for) are low on contracts, the page asks for more (`trips.top-up`) and the results reload. A sticky footer: contracts, average load, pay, **Delete trip** (danger ghost, confirmed) and **Review trip** (accent).
- **Review** (`Trips/Show`): the name (rename inline) and route; a table per leg: route and distance, load bar with weight and share, minimum fuel and what to buy, time, paid on landing (good), and checks (danger for weight problems or beyond range, warn for a stop without enough fuel or an empty leg, otherwise a good "Weight and fuel ok"; flown legs say so); a total row. A note that legs are flown one at a time and fuel is planned at the minimum. On the right: **Trip summary** (pay, estimated fuel to buy; whether a fleet trip ends at a base, the soonest deadline, empty legs; no profit or fleet share), **Next up · Leg N** in a navy card with **Dispatch leg N** (accent) when the pilot is at its start, otherwise where to get to, and **Delete trip** (danger ghost, confirmed; the contracts stay taken).

## Logbook

### Flight detail

One flown flight (`Crew/LogbookDetail`), in the app shell. Read-only.

- **Breadcrumb**: Logbook / `AYMR → WX53`.
- **Route header** (card): a status badge (good **Completed**, warn **In review**), the date (UTC), then the aircraft badge (registration and type in mono, linked when it has a page), its source badge and an accent-tint tour badge. Below: the same from / route line / to as Dispatch, with off and on blocks in Zulu.
- **Stats**: five small cards: block time, distance, fuel used, points, your pay (good).
- **Route** card: an embedded `BaseMap` (no wheel zoom, so the page scrolls) with the flown track solid 3px accent, the direct line dashed `--chart-ink`, airport rings and a `--danger` touchdown dot; a key in the card header. Under the map, the route narrative.
- **Landing** card: the band badge, a 0–1,000+ fpm scale (Butter < 200 good, Smooth < 400 info, Firm < 600 warn, Hard danger) with a marker, then vertical speed, pitch (nose up/down; the sim reports nose up as negative) and bank. A bank over 15° gets a warn tile. Then the landing narrative. Manual pireps say no landing was recorded.
- **Narrative**: plain sentences built by rules on the server (`DescribeFlight`) from stored data only: flown against direct distance, furthest off the direct line, highest altitude, fuel against plan, the last 3 nm descent, the touchdown band, a nose-down touchdown, an unusual bank and the touchdown distance from the airport. No place names or advice beyond that.
- **Right column**: Timeline (only stored events: blocks off, blocks on), Cargo (title, route and load in mono, pay in good), Money (the pilot's and the company's ledger lines with totals; shown as recorded, never recomputed) and Points (each line and the total).

### Logbook list

The pilot's flights (`Crew/Logbook`), in the app shell.

- **Stats**: four cards (flights with this month's count, block hours with the average, points with the rank, distance with the longest flight). Career totals over every logbook flight, including those in review; the filters don't change them.
- **Toolbar**: a search field (ICAO, airport name or registration, debounced) and a **Tours only** chip (accent tint when on), with "Newest first" on the right. Filters are in the URL.
- **Months**: a heading per month with its totals in mono (flights, block time, pay), from the server, so they're right before every flight in the month is loaded. Each month is a table card with fixed column widths so columns line up between months: date, route (ICAO → ICAO in mono, names below, a warn **In review** badge), aircraft, tour (accent tint), block, distance, landing (band badge with the rate; "Manual" when none), points and pay (good when positive). Columns drop away on smaller screens down to date, route and pay.
- **Rows** link to the flight (the whole row is clickable, prefetched on hover).
- **Loading**: 20 flights at a time, loaded automatically as you near the end (Inertia infinite scroll), with "Loading older flights…" while it fetches and "Showing 40 of 102 flights" below the list.
- **Empty**: a card saying there are no flights yet, or none matching.

### Logbook map

The default view of `Crew/Logbook`; a Map / List switch (in the panel, and next to the list's heading) swaps views, remembered on the device (`bd-logbook-view`). On the Maps layout above.

- **Map:** every airport pair flown, either way round, as one accent line at 35% (2px flown once, up to 7px for the busiest route), with airport rings and ICAO labels. The routes come as a deferred prop and follow the filters; the map fits them.
- **Left panel:** "Logbook" and the switch, the four totals in one mono line, search and Tours only, then flights by month (sticky month headings with counts). A row is route and date, then registration, block time and distance in mono, with the landing band (or **In review**). The picked row gets the accent tint and a 3px accent bar; picking it again, Escape or the card's close clears it.
- **Picked flight:** its recorded track (solid 3px accent), the direct line (dashed `--chart-ink`) and the touchdown (`--danger`), with the routes faded to 15%; the map fits it. The track is an optional prop, fetched by a partial reload when a flight is picked.
- **Right card** (300px, top right, left of the zoom buttons; in the bottom sheet on phones, with "All flights" to go back): date, route in 24px mono with the airport names, aircraft and tour badges, block, distance, points and your pay, the landing band, and **Full details**, the view's one accent button.
- **Key** (bottom left of the free map area, from `lg`): Routes flown (thicker = more often), Flown track, Direct.

## My finances

`Crew/MyFinances`. The title only in the header (the pilot ID is in the sidebar).

- **Stats**: four cards: balance (with the change over 30 days, good or danger), loan outstanding (warn while owed), available credit (good) and net worth (cash + what owned aircraft would sell for − loan).
- **Balance** card: a line chart of each day's closing balance (accent line over an 8% accent fill, hairline gridlines with mono labels on the right, a dot on today), 30d / 90d / 1y in a `SegmentedControl`. Under it, this month so far: in (good), out (danger), net, the best-earning aircraft, then a bar per category scaled to the largest, good for income and danger for costs. Both are deferred, with pulse placeholders.
- **Right column** (22rem from `xl`): Business loan (owed of borrowed, a good repaid bar, "paid off by", **On track** good / **Behind** danger badge, a danger-tinted line with the arrears when behind, rate, next payment and interest so far in mono, an auto-pay switch, **Make a payment** as the page's one accent button and Borrow more), Credit (available of the limit, an accent bar for what's used, what the next rank raises it to) and Coming up (date, what, detail, the amount in danger; estimates get a `~`).
- **Loan dialog**: an AlertDialog with a mono amount field and a `FormField` hint and server error; Repay offers What's due and Most I can as fills. It stays open until the server accepts.
- **Transactions**: a `SegmentedControl` (All, Income, Costs, Loan, Flight-related), then a table card: date, description (with the flight's route and registration in mono), category badge, a link to the flight in the logbook, amount to the cent (good with a + when income) and the balance after it. Infinite scroll, "Showing n of N transactions".

## Jumpseat

`Crew/Jumpseat`, from the avatar menu. Moves the pilot, never their aircraft.

- **Header**: title and one line, with a "You're at" strip on the right (pin, ICAO in mono, name, accent-tint **Hub** badge, then the balance in mono).
- **Fly to any airport** card: a large mono search (ICAO prefix or name, from two characters, debounced). Results are rows (ICAO, name, `location, country · distance`, the fare in mono, good **Free** hub to hub), nearest ICAO matches first, at most eight. The picked row is accent-bordered and tinted.
- **Hub to hub** card: two-column tiles for every other hub with fare or a good **Free** badge; from a hub, a dashed muted "You're here" tile leads and the card header gets a **Free** badge. Away from a hub, the subtitle explains that hopping to a hub first makes the next hub seat free.
- **Ticket** (right column, sticky): a printed ticket with a dark sidebar-coloured band ("Bush Divers · Jumpseat", **Paid ticket** / **Hub to hub** in mono accent), FROM and TO in large mono (TO in accent text), passenger initials and pilot ID, distance and date, then a dashed tear line over the fare (to the cent, good **Free**) and the balance after (danger when short). Then the page's one accent button ("Purchase ticket · $24" / "Book free seat to AYMH"), disabled until something's picked or when the pilot can't afford it, with the reason in danger.
- **Bought**: the success toast, the ticket stamped **Issued** (rotated good outline, zooms in only when motion is allowed), then **Find contracts at ICAO**, an outline **Rent an aircraft here** and a "Book another jumpseat" link.
- Fares come from the server (`CalcCostOfJumpseat`); the page never works them out.

## Tours

A tour is a start airport and numbered checkpoints; leg N is the hop to checkpoint N, flown in as many flights as the pilot likes. Region, difficulty and tags are optional, set on the tour's admin page.

### Tours list

`Tours/Tours`, in the app shell.

- **Header**: "Tours", a `SegmentedControl` (All, Joined, Not joined, with counts) and a search field on the right (title, region or any airport on the route).
- **Chips**: All regions and each region, then each difficulty in use; one region and one difficulty at a time, accent tint when on. Filtering is on the page.
- **Cards** (three columns from `xl`): a header in one of the six fixed `--tour-*` colours (picked by tour id) with faint contour rings, the region as an eyebrow and the title in white; then legs and distance in mono, two lines of description, the difficulty badge (Easy good, Medium info, Hard warn, Expert danger) and neutral tag badges; a hairline, then pilots and finished counts; once joined, "Your progress" with `done / legs` in mono and a thin bar (accent, good when complete). The whole card links to the tour, prefetched on hover.

### Tour page

`Tours/TourDetails`, in the app shell. Read-only apart from Join, so it can be prefetched.

- **Header**: "← All tours", the region as an eyebrow, the title (22px) with the difficulty and tag badges and `legs · distance · pilots` in mono.
- **Route** card: an embedded `BaseMap` (no wheel zoom) fitted to the route, with a key in the card header. Legs flown are solid 3px accent, the next leg solid 3px info, the rest dashed `--chart-ink`. Checkpoints are numbered discs (the leg that ends there: accent when flown, info when next, a surface ring otherwise) with their ICAO; the start is a plain ring. Longitudes are unwrapped so a leg over the antimeridian takes the short way.
- **About** card: the description, then the rules: fly the legs in order, any number of flights per leg; owned or rented eligible aircraft only (no fleet); pick Tour on Dispatch; watch the fuel.
- **Tabs** (underline `Tabs`, counts in mono): Legs (a table: number, `FROM → TO` with the checkpoint's name, distance, runway and surface, elevation; good **Flown**, solid info **Next** on an info-tinted row), Eligible aircraft (name, maker, type code and a Buy link to the marketplace) and Pilots (rank, initials disc, pilot ID and name, a legs bar with `done/legs`, last leg date, **Completed** good / **Flying** / **Not started**; the pilot's own row accent-tinted and called "You"). Pilots rank by legs flown, then who flew their last leg first.
- **Right column** (22rem, sticky from `lg`): **Your progress** (accent border): a ring with the percentage, `done / legs` in mono, distance flown, join date and rank; the next leg in an inset (info eyebrow `Next · Leg N`, `FROM → TO` in 24px mono, name, distance and runway, and a line saying where the pilot is when it isn't either end); **Dispatch leg N**, the view's one accent button, opens Dispatch with `?tour=ID`. Complete: a good-tinted line. Not joined: a line on how tours count and **Join tour**. Below it, **At a glance**: legs, distance, start, shortest strip, highest airport, completed by.

## Community jobs

`Community/Jobs`, in the app shell. One community mission is live at a time; each job becomes a shared contract at its departure airport. Read-only, so the sidebar prefetches it on hover.

- **Header**: an eyebrow (`Hub mission · ICAO` or "Community mission"), the name (22px) with an info **Live** badge, and `jobs · distance · pilots` in mono.
- **Map** card: an embedded `BaseMap` (no wheel zoom) fitted to the jobs: done jobs solid 3px good, open ones dashed `--chart-ink`; airports are rings with their ICAO, the new hub an accent disc. Key in the card header.
- **About** card: the description (admin HTML, sanitised), then the rules: which aircraft count (fleet only, or own and rental too), where to pick the jobs up, and the completion bonus.
- **Tabs**: Jobs (`FROM → TO` with the destination name, load, a delivered bar with the amount, distance, good **Done** or a "Find at ICAO" link to the departure airport, not prefetched), Ferry flights (hub missions: aircraft, where it is, distance to the hub, pilot or **Unassigned**; the pilot's own ferry accent-tinted with **Dispatch** (`?aircraft=REG`) when they're with it, otherwise a Jumpseat link) and Contributors (rank, pilot, cargo and pax delivered, flights, last delivery; ranked by weight delivered with passengers at the standard person weight; the pilot's own row "You").
- **Right column** (22rem, sticky from `lg`): **Mission progress**: a ring with the share of jobs done (good once all are), cargo and passengers delivered, and for hub missions a **New hub** inset (ICAO, flag, name, and that it opens with fuel when the mission completes).
- **No live mission**: a card on the chart texture saying so, the last completed mission (name, date, hub, jobs, pilots) in an inset, and Find contracts.

## Admin

Staff pages, in the app shell plus `AdminLayout` (`defineOptions({ layout: [AppLayout, AdminLayout] })`).

- **Sub-nav** (200px, left of the page from `lg`; a scrolling row above it on small screens): a danger-tint **Admin** pill and "Staff only", then groups with 11px uppercase headings: Overview (Dashboard), Operations (Contract creator, Cargo types, Missions, Tours), Fleet & places (Aircraft, Airports, Hubs), People (Users, PIREPs). Items a user's roles don't open are hidden (`adminNav.ts`, matching the route middleware). Active item: card surface, shadow, 3px accent left edge. PIREPs carries a warn-tint count of PIREPs to review.
- **Header** (`AdminHeader`): "Admin · group" (14px muted), the H1, a one-line description, actions on the right.
- **Editing**: rows open a `Sheet` on the right with the form; larger editors (aircraft type, tour, mission) are their own pages.

### Dashboard

`Admin/Dashboard`, last 30 days. Five tiles (flights and hours with the change on the previous 30 days in good when up; active pilots of members; new pilots and how many still to fly; PIREPs to review with the oldest in warn, linking to PIREPs). Then (deferred) flights per day as bars (info, today in accent, the numbers in a visually hidden list) beside the top five pilots; and three cards: top countries flown from (accent bars), simulator in use and Bush Tracker version (one stacked bar, then each option with pilots and share; a warn note counting pilots not on the latest version). Simulator and tracker use each pilot's latest flight.

### PIREPs

`Admin/Pireps`, admins only. A `SegmentedControl` (Needs review with the count, All) and a search (pilot ID or name, ICAO, or PIREP number like `P-8A713B9C`). The table (infinite scroll) shows PIREP number and date, pilot, route, aircraft, distance, block time, checks and the pilot's net pay; Needs review is oldest first. Checks are warn badges, worked out on the server: **Over cruise speed** (average speed more than 25% over the type's cruise) and **Short distance** (flown under 90% of the direct distance); All adds **In review** / **Accepted**. A row opens the review sheet: the figures, a warn note for each check, and **Approve** (the view's accent button). **Approve older…** opens a dialog to approve everything waiting longer than 7, 14 or 30 days. Only manual PIREPs land in review; they're paid when filed, so approving changes no money.

### Users

`Admin/Users`, admins only. A `SegmentedControl` (All, Staff, Inactive, with counts) and a search (pilot ID, name or email); admins first, then by pilot ID, with infinite scroll. Columns: pilot ID with name and join month, email, rank, last flight, roles (Admin in danger tint, other roles in accent tint, "Pilot" when none) and Active / Inactive. A row opens a sheet: rank, joined, flights, last flight; a switch per role and for Admin (yours is locked on); **Save roles** and **Mark inactive / active** (confirmed in a dialog). Inactive members are left off the roster and member counts; it doesn't stop them signing in.

### Contract creator

`Admin/CreateContract`, for dispatchers. A form card (What: Cargo / Passengers, type, weight or passengers per contract, how many identical copies up to 10; Route: start and end ICAO, each with the airport's name as its hint once found) beside a sticky preview (route in 26px mono with the distance between, load, pay "from $X each" before the short-expiry bonus, expiry 1–8 days) and the view's accent button **Create N contracts**. The preview is looked up with `useHttp` as the form changes. Pay and expiry are generated as for any contract; there's no payout override and no list of staff-made contracts (contracts don't record who made them).

### Cargo types

`Admin/CargoTypes`, for dispatchers. **New cargo type** (accent) in the header; a `SegmentedControl` (All, Cargo, Passengers) and a search, both on the page. Table: name, kind (Cargo accent tint, Passenger info tint), smallest split ("Any" when 1), open contracts carrying it, and an Edit button that opens the sheet (name, kind on create only, smallest load or group; Save, Cancel, Delete with a confirm). Contracts keep the type's name, so edits and deletes don't touch open contracts.

### Aircraft

`Admin/FleetList`, for fleet admins, as three tabs in a `SegmentedControl` with counts (`?tab=fleet|types|manufacturers`); the header's accent button follows the tab: **Buy aircraft for the company** (the marketplace as the company), **Add aircraft type**, **Add manufacturer**. Filtering is on the page.

- **Company fleet**: hub chips and a search; registration and type, hub, now at, status badge (as HQ), airframe hours, condition (toned). **Manage** opens a sheet: status, any flight, hub / location, airframe, condition, sale price; the home hub (fleet managers and admins); **Sell** (danger outline, confirmed with the price; available or in maintenance only).
- **Aircraft types**: name and ICAO code, maker, category, seats and payload (default variant), price new, and badges for what it's used for (No variants warn, Fleet · count info, Rental warn, Sold new accent). **Edit** opens the type's page.
- **Manufacturers**: logo, name, number of types; a sheet to add or edit (name, logo) and delete one with no types.

`Admin/FleetEdit` adds or edits an aircraft type: one form card in fieldsets (Identity, Performance, Where it's used, Marketplace prices) beside a 20rem column of Pictures (flight and showroom image, each with a credit) and Liveries (a sheet adds a link or file, or edits name, author and sims). Below, the Variants table; the default can't be deleted. A type with no variants gets a warn notice. `Admin/FleetVariantEdit` is one form card for a variant's numbers and sims.

### Airports

`Admin/Airports`, for airport managers: third-party airports (added by staff) in an infinite-scroll table with a server search; ICAO and name, place, size, longest runway and surface, fuel; **Edit** opens `Admin/AirportEdit`. The header has **Close or reopen an airport** (a sheet: look up a standard airport by ICAO, see aircraft there and based there, pick a nearby airport to move them to, confirm), **Bulk upload** (a sheet: **Check file** runs every row through the rules and saves nothing, then **Upload N airports**; problem rows are listed by row number) and **Add airport**. Hubs can't be closed here; renaming stays on the airport's own page.

`Admin/AirportEdit` is one form card: Where it is (ICAO, position, country; only when adding) and Details (name, place, size, elevation, variation, runway, surface, fuel switches). Editing shows the fixed values in the header and has **Delete airport**.

### Hubs

`Admin/HubsList`, admins only, read-only: one table of hubs, open first, then those being built (warn badge "Being built"); ICAO (links to the airport page) and name, place, company aircraft based there, company aircraft there now, pilots there now. Hubs are opened through hub missions, not here.

### Tours

`Admin/TourList`, for tour admins: drafts first, then published; title, start, region · difficulty, legs (warn under 2 on a draft), aircraft types (warn at 0: nobody can fly it), pilots · finished, Draft/Published badge, **Open**. **New tour** opens a sheet (title, start, description) that creates a draft and goes to its page.

`Admin/TourDetail`: the details form (title, start, fixed once published; region, difficulty, tags, description) beside two cards: **Checkpoints** (numbered, scrolling, add by ICAO; a warn note while fewer than 2) and **Aircraft types** (removable chips, add from a select; a warn note when none). **Publish** (confirmed) needs 2 checkpoints; **Delete tour** is confirmed with the number of pilots who joined.

### Missions

`Admin/Missions`, for tour admins: live first, then drafts, then completed; name, hub (for hub missions), jobs (warn at 0 on a draft), Live/Draft/Completed badge (info, muted, good), created → completed. **New mission** opens a sheet (name; "Builds a new hub" with its ICAO) that creates a draft.

`Admin/MissionDetails`: header actions follow the state: **Publish** (draft; disabled while another mission is live or with no jobs; confirmed with the hub supplies cost), **Complete mission** (live; confirmed with the bonus it pays). The details form (name, description, own aircraft allowed; **Delete mission** on drafts). The Jobs table (route, load, amount, a delivered bar, a recurring switch, **Add to contracts** while live, **Remove**) with **Add job** and **Bulk upload** sheets (bulk upload checks first, as Airports). A hub mission adds Ferry flights: per hub aircraft, a ferry switch and an optional pilot ID, saved per row.

## Design system

All colours come from tokens. Never hard-code hex values in components. The one exception is the navy sidebar, which uses its own fixed `--side-*` tokens.

Themes: `light` (default) and `dark`, set by a class on the root (`th-light` / `th-dark`) and saved in `localStorage` (`bd-theme`), falling back to `prefers-color-scheme`.

| Token                           | Light (cream)         | Dark (slate)         |
| ------------------------------- | --------------------- | -------------------- |
| `--bg`                          | `#F3F1EA`             | `#0B1019`            |
| `--surface` (cards)             | `#FFFFFF`             | `#131A26`            |
| `--surface-2`                   | `#FAF8F3`             | `#182131`            |
| `--sunken` (hover/fills)        | `#EEEAE0`             | `#0F1520`            |
| `--border`                      | `#E3DED2`             | `#232E40`            |
| `--border-strong`               | `#CFC8B6`             | `#33415A`            |
| `--text`                        | `#1B2730`             | `#F3F4F6`            |
| `--text-2`                      | `#3E4B55`             | `#D1D5DB`            |
| `--text-3` (muted)              | `#5A6670`             | `#9AA4B2`            |
| `--accent`                      | `#BE5518`             | `#F0954A`            |
| `--accent-ink` (text on accent) | `#FFFFFF`             | `#1A0E05`            |
| `--good` / `--good-soft`        | `#15803D` / `#DCFCE7` | `#4ADE80` / 14% tint |
| `--warn` / `--warn-soft`        | `#975A06` / `#FEF3C7` | `#FBBF24` / 14% tint |
| `--info` / `--info-soft`        | `#1E40AF` / `#E0EAFF` | `#93C5FD` / 16% tint |
| `--chart-bg`                    | `#F8F4E6`             | `#16202F`            |
| `--chart-line` (contours)       | `#DCCFAE`             | `#26344A`            |
| `--chart-grid`                  | `#C9BC98`             | `#2F3F58`            |
| `--chart-ink` (labels)          | `#6B5F45`             | `#8FA0B6`            |
| `--chart-water`                 | `#D7E5E4`             | `#132B3C`            |
| `--danger` / `--danger-soft`    | `#B91C1C` / `#FEE2E2` | `#F87171` / 14% tint |

Derived tokens (computed with `color-mix`):

- `--accent-soft`: the accent at about 12% over white (light) or 18% over the surface (dark). Used for tinted backgrounds.
- `--accent-text`: the accent darkened (light) or lightened (dark) so it is readable as text.

Tour card headers (fixed, both themes, white text ≥ 5.5:1): `--tour-1` `#2F6B6A`, `--tour-2` `#4B44C8`, `--tour-3` `#A5501C`, `--tour-4` `#8E3B1E`, `--tour-5` `#2C5F86`, `--tour-6` `#34404F`. Use them only for tour headers.

Sidebar (fixed): background `#12202B`, active `#22384A`, hover `#1A2E3D`, text `#C3D0DA`, muted `#93A8B8`, dividers `#2D4558`, accent `#F0A64A`.

Light neutrals are warm, to sit on the cream. Don't mix in cool Tailwind greys (`gray-*`, `slate-*`) in light mode.

Rules:

- Accent is for the primary action and the active state only, with one solid accent button per view. If the accent is user-configurable, pick white or dark text on it by luminance.
- Type: Inter for the UI. JetBrains Mono for ICAO codes, registrations, weights, distances and money, with a slashed zero.
- Shape: 8–10px radius on controls, 14–18px on cards. 1px borders and soft warm shadows (`0 1px 2px` + `0 6px 16px`, low opacity).
- Cards: white surface, border and shadow. Lists inside cards use hairline row dividers. Card header: a bold 14px title with an accent "view all" link on the right.
- Action cards: a 36px icon tile in a soft status tint, a bold title, a one-line muted description, and a slight lift on hover.
- Status colours: good = fits or paid, warn = spare capacity or rental, info = fleet, accent tint = owned, danger = overweight or expired.
- Load bars (`LoadBar`): one coloured block per part, with a hatched pattern (`bg-hatch`) for empty space, and a danger ring when over the limit.

## Sizing

The app is fairly dense; size for a 1280px-wide window first.

- Sidebar: 232px wide. Nav items 36px tall, 14px text, 16px icons. Logo 28px, name 16px. Location card ICAO 14px mono, airport name 13px, labels 11px.
- Top bar: 48px tall, 32px icon buttons and avatar (24px initials disc), 16px icons.
- Page: H1 22px bold; the line above it 14px. 12px from the page header to the first card; 20px between sections, 12–16px between cards.
- Cards: 16px padding (24px on the hero card). Card titles 14px bold; descriptions 13px; eyebrow labels 11px uppercase.
- Hero route (e.g. PATK → PAMC): 32px mono, 8px below the eyebrow; the tagline 6px under it, stats 12px under that and the button 16px under the stats. Stat values 16px mono under 11px labels. Primary hero button 40px tall, 15px text.
- List rows: 42px tall, 14px text.

## Mapping to shadcn

The tokens above are defined as CSS variables in `resources/css/app.css` and exposed to Tailwind as colours. shadcn-vue components use shadcn's own colour names, which are pointed at our tokens, so they pick up the palette without being edited.

| Tailwind colour                                                                                                                            | Token                                              | Notes                                                         |
| ------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------- | ------------------------------------------------------------- |
| `background`                                                                                                                               | `--bg`                                             |                                                               |
| `foreground` / `foreground-2` / `muted-foreground`                                                                                         | `--text` / `--text-2` / `--text-3`                 |                                                               |
| `card`, `popover`, `surface`                                                                                                               | `--surface`                                        |                                                               |
| `surface-2`                                                                                                                                | `--surface-2`                                      |                                                               |
| `muted`, `secondary`, `sunken`                                                                                                             | `--sunken`                                         |                                                               |
| `accent`                                                                                                                                   | `--sunken`                                         | shadcn's `accent` is the hover fill, **not** our brand accent |
| `primary` / `primary-foreground`                                                                                                           | `--accent` / `--accent-ink`                        | the brand accent: primary button, active state                |
| `primary-soft` / `primary-text`                                                                                                            | `--accent-soft` / `--accent-text`                  |                                                               |
| `border` / `border-strong` / `input`                                                                                                       | `--border` / `--border-strong` / `--border-strong` |                                                               |
| `ring`                                                                                                                                     | `--accent`                                         |                                                               |
| `good`, `warn`, `info`, `danger` (+ `-soft`)                                                                                               | status tokens                                      | `destructive` = `danger`                                      |
| `chart-bg`, `chart-line`, `chart-grid`, `chart-ink`, `chart-water`                                                                         | chart tokens                                       |                                                               |
| `sidebar`, `sidebar-foreground`, `sidebar-muted`, `sidebar-accent` (hover), `sidebar-active`, `sidebar-primary` (accent), `sidebar-border` | `--side-*`                                         |                                                               |

Fonts: `font-sans` is Inter, `font-mono` is JetBrains Mono with the slashed zero switched on. Radius: `rounded-lg` (10px) for controls, `rounded-2xl` (16px) for cards. Shadows: `shadow-card`, `shadow-card-hover` and `shadow-bar` (scrolled top bar).

The `dark:` variant follows the `th-dark` class.

## Accessibility

- Text contrast is at least 4.5:1 in both themes. Check any new token pair, and the accent-as-text on tinted backgrounds.
- Use real `<button>`, `<a>` and `<label>`. Icon-only buttons (theme toggle, help, notifications, avatar) get an `aria-label`. The avatar menu uses `aria-haspopup` and `aria-expanded`, closes on Esc and on a click outside, and returns focus to its button.
- Everything must be reachable by keyboard with a visible focus ring.
- Decorative SVG (the chart texture) is `aria-hidden`. The trip it shows is also given in text.
- Don't rely on colour alone. Pair status colours with text ("Over by 300 lb").
- Don't use CSS variables inside SVG presentation attributes. Set `style="color: var(--x)"` and use `currentColor`.
