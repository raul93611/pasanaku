# Modern UI Refresh

Mobile-first visual overhaul of every screen so Pasanaku looks like a current product instead of an old website. Restyle plus layout changes within each screen: no new features, no data changes.

**Status:** planned

## Where it fits

- **Design system:** `assets/css/app.css` (~575 lines, `--pk-*` CSS variables on top of Bootstrap 5.3 + Bootstrap Icons via CDN, Plus Jakarta Sans). Today it has a solid green fixed sidebar (240px), amber accents, a grey surface and a hamburger menu on mobile.
- **Shell:** `views/layout/header.php` (sidebar, topbar, flash messages) and `views/layout/footer.php` (SortableJS, `app.js`). Assets are cache-busted via filemtime. Keep that.
- **Screens (9):** `auth/login.php` (its own `<head>`, doesn't use the layout), `dashboard/index.php`, `pasanaku/create.php`, `pasanaku/edit.php`, `pasanaku/detail.php`, `personas/index.php`, `historial/index.php`, `historial/detail.php`, `admin/perfil.php`.
- **JS:** `assets/js/app.js` has the SortableJS init, AJAX (togglePago, reordenar, registrarEntrega), toasts and modal helpers. Selectors and `data-*` attributes the JS relies on must be kept or updated together with the JS.
- **Detail page today:** a 3-column grid (participantes drag&drop | pagos grid for the selected round | panel entrega). Round tabs link to `?page=pasanaku&action=detail&id=X&ronda=N`. The receptor is the participant whose `orden === ronda`.
- **Patterns to reuse:** the existing AJAX endpoints and JSON responses, the toast helper, the reload-after-reorder behaviour, and Bootstrap modals (restyled as bottom sheets on mobile through CSS and the modal classes, not a new library).

## User flow

The flows don't change. They are the same steps on a new UI:

1. The admin logs in on the split login screen (brand panel + form; stacked on mobile).
2. Lands on the dashboard: gradient summary cards (active pasanakus, total in pozos, etc.) plus a list or grid of pasanaku cards.
3. Navigates with the bottom tab bar on a phone (Inicio · Personas · Historial · Perfil) or the light sidebar on desktop. Creates a pasanaku with the floating "+ Nuevo pasanaku" button (phone) or the topbar action (desktop).
4. Opens a pasanaku. A summary header shows the current round, the pozo amount and a progress bar. Round chips scroll horizontally.
5. On a phone, switches between the **Participantes | Pagos | Entrega** tabs; on desktop all three columns are visible.
   - Participantes: reorders by dragging the handle on each row.
   - Pagos: taps a large toggle on each participant row to mark paid or unpaid.
   - Entrega: registers the delivery with notes (confirmation shown as a bottom sheet on mobile).
6. Manages personas in a table (desktop) or card list (mobile), with create/edit/delete in bottom sheets or dialogs.
7. Reviews closed pasanakus in Historial and edits their profile in Perfil.

There is one role: the admin.

## UI changes

**Global (`app.css`, `header.php`, `footer.php`)**
- New tokens: light surfaces, soft shadows, 12–16px radii, a refined type scale, spacing scale and focus rings. Green `#2E7D32` and amber `#F59E0B` are used as accents (buttons, active states, chips) and not as large solid blocks.
- Phones (<992px): a fixed bottom tab bar with 4 items, a floating "+ Nuevo pasanaku" button, and a compact topbar with the page title. The hamburger menu is removed.
- Desktop (≥992px): a light sidebar with a subtle border and green active state, plus a topbar with page title and primary action.
- Toasts and flash messages restyled.
- Modals open as bottom sheets on phones and as centred dialogs on desktop.
- Body padding accounts for the bottom bar and the iOS safe area (`env(safe-area-inset-bottom)`).

**Login:** a split layout with a brand panel (gradient, logo, tagline) and the form. Below 992px the brand panel shrinks to a header above the form.

**Dashboard:** fintech-style gradient summary cards (these replace the stat pills), and modern pasanaku cards showing name, amount per round, a round progress bar and a status chip. An empty state with illustration/icon and a CTA is shown when there are no pasanakus.

**Pasanaku detail:**
- A summary header with name, current round / total, pozo amount, a progress bar, and actions (editar, cerrar).
- Round tabs become horizontally scrollable chips; delivered rounds are marked.
- Phones get a segmented control (Participantes | Pagos | Entrega) that shows one panel at a time; desktop keeps the 3 columns.
- Pagos: a full-width row per participant (avatar/initials, name, the "Esta ronda" receptor badge) with a paid/unpaid toggle at least 44px tall. The total for the round is shown at the bottom.
- Participantes: SortableJS limited to a visible drag handle (`handle` option), so scrolling a list never starts a reorder.
- Entrega: a recipient card, the notes field and the register button. The confirmation is a bottom sheet on mobile.

**Create / Edit pasanaku, Perfil:** single-column forms with larger inputs, grouped sections and a sticky primary button at the bottom on mobile.

**Personas:** a table on desktop and a card list on mobile. Live search is kept. CRUD uses bottom sheets or dialogs.

**Historial (index + detail):** cards on mobile, restyled to match the detail page.

## Data model changes

None.

## External dependencies

None new. It stays on Bootstrap 5.3, Bootstrap Icons 1.11, SortableJS 1.15 (CDN) and Plus Jakarta Sans. There is no build step.

## Acceptance criteria

- All 9 screens use the new design system. At 375px wide no page scrolls horizontally, and every action can be reached and tapped with a thumb (targets ≥44px).
- The bottom tab bar shows below 992px and the sidebar at ≥992px. The active item reflects the current page.
- Every existing interaction still works: the AJAX payment toggle (with all dependent UI in sync: row state, totals, progress, buttons), drag reorder through the handle, registrar entrega with notes, personas CRUD, cerrar pasanaku, toasts and flash messages.
- On phones the detail page shows one panel at a time via the segmented control. Switching round chips keeps working.
- Empty states are designed for: no pasanakus, no personas, no historial, no participants in a pasanaku.
- AJAX buttons show a disabled/loading state while a request is in flight.
- Text and interactive elements meet WCAG AA contrast, and focus states are visible.
- Modals display as bottom sheets on phones and centred dialogs on desktop, and none is cut off on small screens.

## Out of scope

- Dark mode or a theme toggle (a separate future feature).
- New features, fields or screens.
- Changes to routing, controllers' business logic or the data model.
- JS frameworks, bundlers or new libraries.
- Animations beyond subtle transitions (hover, sheet slide-in, toggle).

## Decisions

- **Visual direction: clean SaaS, with fintech touches on the dashboard.** Chosen over full fintech or dark-first; it modernises everything, ages well, and keeps the brand.
- **Brand colours kept (green + amber) as accents** (Claude's call): this keeps continuity with the current identity while removing the heavy solid-green look.
- **Scope: restyle plus layout changes**, chosen over a restyle only. Some layouts (detail page, login, personas on mobile) need structural changes to feel modern.
- **No dark mode for now** (Claude's call): it roughly doubles design and QA work, so it's deferred to its own feature.
- **Mobile-first**, the user's choice: the admin mostly uses the app on a phone.
- **Mobile navigation: bottom tab bar + floating "+" button, replacing the hamburger:** the main sections are always one tap away.
- **Detail on mobile: segmented tabs (Participantes | Pagos | Entrega):** the 3 columns don't fit on a phone, and tabs keep each task focused.
- **Payments as large toggle rows, not grid cells:** they are easier to tap accurately on a phone.
- **Drag only by a handle:** this stops accidental reorders while scrolling on touch screens.
- **Modals as bottom sheets on mobile:** this is the native-feeling pattern, and the controls stay within thumb reach.
- **Login as a split layout with a brand panel** (Claude's call): it's the most visible "first impression" upgrade.
