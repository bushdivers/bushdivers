# DESIGN.md — Bush Divers UI

The design system: principles, layout, components, patterns and tokens that every page uses. It describes how things look and behave in general, not page by page; a page's own layout lives in the page. Add something here when it's reusable. `CLAUDE.md` points here for all UI work.

## Principles

- A sectional chart on paper: warm cream in light, slate in dark, chart textures and mono figures. No photos.
- Dense and calm: size for a 1280px-wide window first; hairlines and soft shadows rather than heavy fills.
- Accent is for the primary action and the active state only, with one solid accent button per view. If the accent is user-configurable, pick white or dark text on it by luminance.
- Type: Inter for the UI. JetBrains Mono for ICAO codes, registrations, weights, distances, times and money, with a slashed zero.
- Shape: 8–10px radius on controls, 14–18px on cards. 1px borders and soft warm shadows (`0 1px 2px` + `0 6px 16px`, low opacity).
- Status colours mean the same everywhere: good = fits, paid, done; warn = spare capacity, rental, needs attention; info = fleet, next, in progress; accent tint = owned, yours; danger = overweight, expired, destructive.
- Numbers come from the server or one tested helper and are formatted with the shared helpers (`lb`, `nm`, `money`, …); pages don't work them out.

## Layout

**App shell** (`AppLayout`):

- **Sidebar**: always dark navy, whatever the theme. A flat list (order in `navigation.ts`) with thin dividers between groups and no group headings; Admin last, under its own divider, for staff only. The bottom holds the pilot location card and the balance, nothing else. Active item: slightly lighter navy, white text, a 3px accent bar on the left edge, the icon in the light accent. Counts are small mono badges in the sidebar accent.
- **Top bar**: on the page background, no fill or border at rest; it sticks to the top and gets a hairline and `shadow-bar` once content scrolls under it. Search on the left (⌘K / Ctrl K: airports, aircraft and pilots, grouped, a few of each; below `md` an icon button opens it in a sheet from the top); on the right, the flight status chip while a flight is filed (info tint) or in the air (accent tint, a pulsing dot that stays still with reduced motion), linking to Dispatch, then theme toggle, Help (opens the help panel) and the avatar menu. No sim connection status in the web app.
- **Small screens** (below `lg`, 1024px): the sidebar becomes a sheet from the left, opened from a menu button in the top bar; it closes on navigation, Esc or a click outside.

**Public pages** (`PublicLayout`, signed out): a 56px header (logo, theme toggle, **Log in** / **Join**), the page at most 1140px wide, and a footer. Long text is a single column at most 68 characters wide.

**Admin** (`AdminLayout`, inside the app shell): a 200px sub-nav (a scrolling row on small screens) with 11px uppercase group headings; items a user's roles don't open are hidden. Active item: card surface, shadow, 3px accent left edge. `AdminHeader`: "Admin · group", the H1, one line, actions on the right.

**Page header**: the H1 (22px bold) with an optional line above or below it, actions on the right. A multi-step flow puts a small bold title next to its `Stepper` instead, with no separate H1. Detail pages can lead with a back link ("← All tours") or a breadcrumb.

**Columns**:

- Working columns side by side fit the window from 1280×640 (the `columns` variant, `setLayoutProps({ fitViewport: true })`): header and footer stay put and each column scrolls on its own under its heading. Smaller windows scroll the page.
- A side column is 22rem on the right, sticky from `lg`, for progress, a summary and the view's primary action.
- A long list beside a taller card fills that card's height and scrolls inside.

**Footer bar**: sticky to the bottom for a step or form that builds up: running totals or a checklist on the left, the primary action on the right, secondary actions just before it. While something's missing the primary is disabled and says what's next ("Add destination").

## Components and patterns

**Cards and lists**

- Cards: white surface, border and shadow. Header: a bold 14px title, an accent "view all" link on the right. Eyebrows are 11px uppercase muted.
- Action cards: a 36px icon tile in a soft status tint, a bold title, a one-line muted description, a slight lift on hover.
- Stat tiles: small cards in a row: an 11px label, the value in mono, one line of context (a change in good or danger).
- Lists inside cards use hairline row dividers. A row that opens something is clickable as a whole and prefetched on hover; the whole row (any menu included) tints on hover. The picked row gets the accent tint and a 3px accent bar.
- Row actions: secondary actions go in a ⋯ menu (ghost icon button) at the end of the row; destructive items in danger.
- Tables sit in a card with 11px uppercase headers. Columns drop away on small screens down to the essentials; tables repeated down a page use fixed column widths so they line up.

**Filters and views**

- `SegmentedControl` for switching views or a set (with counts in mono). Chips for facets, accent tint when on, one per facet. Search fields are debounced.
- Underline `Tabs` (counts in mono) for the sections of a detail page.
- Filters and views live in the URL, or in `localStorage` (`bd-…`) when they're a preference of the device.

**Badges and status**

- Badges are soft tints with text. States: muted **Draft**, info **Live** / **Filed** / **Flying** / **Next**, good **Completed** / **Done**, warn **In review**.
- Fit words next to a load: good **Fits**, warn **No room**, danger **Too heavy**.
- Difficulty: Easy good, Medium info, Hard warn, Expert danger. Other tags are neutral.
- The pilot's own row in a table is accent-tinted and called "You".

**Figures**

- Airports: an ICAO code in mono accent that links to the airport's page (`AirportLink`). Hovering or focusing it shows a card with the airport's name, country, runway, tags and fuel. Use it wherever the airport's record is loaded; a code without its record stays plain mono text.
- Routes: `FROM → TO` in mono. A hero route is 32px mono (24px in a card). The route line (`82 nm · 127° · 0:16 h`) is solid accent once both ends are known, dashed `--border-strong` before.
- Direction: distance, a small up-arrow rotated to the bearing, then the bearing in mono (`72 nm ↗ 045°`).
- Money: pay and income in good, costs in danger; ledgers to the cent with a + on income; estimates get a `~`.
- Time: flight times in Zulu; time left in warn under 24 hours.
- Load bars (`LoadBar`): one coloured block per part, a hatched pattern (`bg-hatch`) for empty space, a danger ring when over the limit, a legend in mono. Progress: a thin bar (accent, good when complete) with `done / total` in mono, or a ring with the percentage.

**Forms and dialogs**

- `FormField` for every field: label, control, hint and the server error linked to it; an error clears when the field is edited. Numeric fields are mono, with the unit inside on the right.
- Editing a row opens a `Sheet` on the right; larger editors are their own pages.
- **Help panel**: the top bar's Help button (accent-tinted while open) toggles a `Sheet` on the right, non-modal so there's no dark overlay and the page stays in view, with the help topic for the current page (markdown in `resources/help`, one topic per page, Getting started otherwise), a Related list and All topics (with a search over titles and text). A new topic starts scrolled to the top. Pages named in a topic are links to them. It closes on Esc, a click outside or navigation. Topic text is 14px in `--text-2`, headings bold in `--text`, links in accent text. No screenshots: they go out of date.
- `AlertDialog` for confirmations and small forms (rename, an amount). A destructive action is a danger ghost or outline button, confirmed in a dialog that says what's kept, with a danger confirm button.
- Flows: a `Stepper` of numbered steps joined by lines. The current step is accent, done steps get an info check, and a step that links gets a sunken tint and underline on hover.

**Feedback**

- Success and error messages from the server are toasts, bottom right, shown once.
- Where the result belongs on the page (after taking a contract, say), a good- or danger-tinted line says what happened, with the next step or **Try again**.
- Slow or secondary data loads after the page (deferred props) with pulse placeholders. Long lists load as you scroll, with "Loading…" and "Showing n of N" below.
- Empty states: a card with an icon tile in a soft tint, a line on why it's empty, and the next thing to do.

**Sectional-chart texture** (`SectionalChart`): contour lines, a lat/long grid with tick marks, faint elevation figures and water, in the chart tokens. Used behind hero cards and empty states, with a fade in the paper colour where text sits on it. Decorative: `aria-hidden`, and anything it plots is also given in text.

## Maps

Every map uses `BaseMap` (`components/map`): maplibre on OpenFreeMap's positron tiles (OpenStreetMap data, no key), recoloured from the chart tokens so maps read as a sectional chart in light and dark: land `--chart-bg`, water `--chart-water`, roads and land cover `--chart-line`, boundaries `--chart-grid`, labels `--chart-ink`. Roads, buildings and province names are hidden. Controls (zoom, fullscreen) sit top right in surface cards; no map-type switch.

- **Map pages** are full bleed (`setLayoutProps({ fullBleed: true })`) with panels floating over the map, laid out from the map's width (not the window's, since the sidebar takes 232px from `lg`): a bottom sheet (max 45% height) under 768px; a 360px card top left from 768px; and, once the map is 940px wide, a 300px card top right, left of the zoom buttons, for the picked item. Without the right card, the picked item replaces the list in the left card, with a way back. Page tools (weather, filters, layers) sit in a toolbar card at the top centre of the map left uncovered: 32px buttons with icon and label (icons only, with tooltips, below 1440px), each opening a popover below it, one at a time; an open tool is tinted accent. A key along the bottom explains colours and lines, shown only where it clears the panels and credits. On phones the map credits sit top left, folded to the ⓘ button, clear of the sheet.
- **Maps in a card** (`BaseMap` with `in-card`) leave a plain scroll to the page: pinch or ⌘/Ctrl + scroll zooms, and on touch one finger scrolls the page and two move the map. A plain scroll shows a short hint saying so. The key goes in the card header. They fit what they show.
- **Airports**: a ring in `--chart-ink` with the ICAO in bold; the departure or home airport is an accent disc with a surface ring.
- **Aircraft**: a surface disc with the plane icon rotated to the heading, coloured by phase (on ground `--text-3`, climb `--info`, cruise `--accent`, descent `--warn`) or, on layers, by source (fleet `--info`, mine `--accent`, rental `--warn` with a dashed rim, since the rental and mine colours are close). Only aircraft in or near the view are drawn. Aircraft are buttons: a click opens a popover with the details and a link to the aircraft. Aircraft parked at the same airport stack into one marker with a `+n` badge; hovering, focusing or tapping it fans them out in a ring so each can be picked, and Esc or leaving folds it again. Moving the map closes the popover.
- **Routes**: flown solid 3px, still to fly dashed 1.75px. A planned route: flown legs solid ink, the selected or next leg solid accent (or info), the rest dashed `--chart-ink`. A route with a direction has a filled dot where the cargo is, a ring at the destination and arrowheads along the line. A picked route is solid 3px accent with a `29 NM · 051°` label at its midpoint; everything else fades (35%, or 15% behind a flown track).
- **Previews**: a change not yet made (a contract before it's added) is a ghost: a dotted accent line at about 55% opacity with faint rings for new airports; the map refits to include it.
- **Flown tracks**: solid 3px accent, the direct line dashed `--chart-ink`, the touchdown a `--danger` dot.
- **Rings**: a distance limit is a dashed `--chart-ink` circle labelled at its north point; nearby fuel is `--good` rings.
- Longitudes are unwrapped so a line over the antimeridian takes the short way.
- Map layer colours come from base tokens only: maplibre can't read the derived `color-mix()` ones (`--accent-soft`, `--accent-text`, the dark `-soft` tints).

## Tokens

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
| `--info-ink` (text on info)     | `#FFFFFF`             | `#0B1019`            |
| `--chart-bg`                    | `#F8F4E6`             | `#16202F`            |
| `--chart-line` (contours)       | `#DCCFAE`             | `#26344A`            |
| `--chart-grid`                  | `#C9BC98`             | `#2F3F58`            |
| `--chart-ink` (labels)          | `#6B5F45`             | `#8FA0B6`            |
| `--chart-water`                 | `#D7E5E4`             | `#132B3C`            |
| `--danger` / `--danger-soft`    | `#B91C1C` / `#FEE2E2` | `#F87171` / 14% tint |
| `--danger-ink` (text on danger) | `#FFFFFF`             | `#1F0606`            |

Derived tokens (computed with `color-mix`):

- `--accent-soft`: the accent at about 12% over white (light) or 18% over the surface (dark). Used for tinted backgrounds.
- `--accent-text`: the accent darkened (light) or lightened (dark) so it is readable as text.

Tour card headers (fixed, both themes, white text ≥ 5.5:1): `--tour-1` `#2F6B6A`, `--tour-2` `#4B44C8`, `--tour-3` `#A5501C`, `--tour-4` `#8E3B1E`, `--tour-5` `#2C5F86`, `--tour-6` `#34404F`. Use them only for tour headers.

Sidebar (fixed): background `#12202B`, active `#22384A`, hover `#1A2E3D`, text `#C3D0DA`, muted `#93A8B8`, dividers `#2D4558`, accent `#F0A64A`.

Light neutrals are warm, to sit on the cream. Don't mix in cool Tailwind greys (`gray-*`, `slate-*`) in light mode.

## Sizing

The app is fairly dense; size for a 1280px-wide window first.

- Sidebar: 232px wide. Nav items 36px tall, 14px text, 16px icons. Logo 28px, name 16px. Location card ICAO 14px mono, airport name 13px, labels 11px.
- Top bar: 48px tall, 32px icon buttons and avatar (24px initials disc), 16px icons.
- Page: H1 22px bold; the line above it 14px. 12px from the page header to the first card; 20px between sections, 12–16px between cards.
- Cards: 16px padding (24px on the hero card). Card titles 14px bold; descriptions 13px; eyebrow labels 11px uppercase.
- Hero route (e.g. PATK → PAMC): 32px mono, 8px below the eyebrow; the tagline 6px under it, stats 12px under that and the button 16px under the stats. Stat values 16px mono under 11px labels. Primary hero button 40px tall, 15px text.
- Flow pages: the title next to the `Stepper` is 16px bold.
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
| `good`, `warn`, `info`, `danger` (+ `-soft`)                                                                                               | status tokens                                      | `destructive` = `danger`; `info-foreground` = `--info-ink`    |
| `chart-bg`, `chart-line`, `chart-grid`, `chart-ink`, `chart-water`                                                                         | chart tokens                                       |                                                               |
| `sidebar`, `sidebar-foreground`, `sidebar-muted`, `sidebar-accent` (hover), `sidebar-active`, `sidebar-primary` (accent), `sidebar-border` | `--side-*`                                         |                                                               |

Fonts: `font-sans` is Inter, `font-mono` is JetBrains Mono with the slashed zero switched on. Radius: `rounded-lg` (10px) for controls, `rounded-2xl` (16px) for cards. Shadows: `shadow-card`, `shadow-card-hover` and `shadow-bar` (scrolled top bar).

The `dark:` variant follows the `th-dark` class.

## Accessibility

- Text contrast is at least 4.5:1 in both themes. Check any new token pair, and the accent-as-text on tinted backgrounds.
- Use real `<button>`, `<a>` and `<label>`. Icon-only buttons (theme toggle, help, avatar) get an `aria-label`. The avatar menu uses `aria-haspopup` and `aria-expanded`, closes on Esc and on a click outside, and returns focus to its button.
- Everything must be reachable by keyboard with a visible focus ring.
- Reduced motion: overlays fade without sliding or zooming (a global rule in `app.css`), hover lifts stay still (`motion-reduce:hover:translate-y-0`), and pulsing dots stop. Spinners and loading skeletons keep going.
- Decorative SVG (the chart texture) is `aria-hidden`. The trip it shows is also given in text.
- Don't rely on colour alone. Pair status colours with text ("Over by 300 lb").
- Don't use CSS variables inside SVG presentation attributes. Set `style="color: var(--x)"` and use `currentColor`.
