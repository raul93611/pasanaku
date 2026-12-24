# Instalar app

Install Pasanaku on an Android phone from Perfil, with its own icon and full-screen window.

**Status:** `planned`

## Where it fits

- **Screen:** Perfil (`views/admin/perfil.php`), a new card above "Cerrar sesión", using the existing `pk-card form-sec` card and `pk-btn pk-btn-primary pk-btn-block` button styles.
- **Shared head:** `views/layout/head.php` is used by login and the app shell, so the manifest and icon links go there once. It already has a `theme-color` meta tag.
- **JS:** `assets/js/app.js` holds the toasts and other UI behaviour. Reuse its toast helper for the success message.
- **Paths:** the app can live in a subfolder (`BASE_URL`), so the manifest's `start_url`, `scope` and icon paths must work both there and at a domain root.
- **Today:** there is no manifest, app icon, favicon or service worker. The logo is the Bootstrap Icons `bi-coin` glyph on green (`.logo-mark`).

## User flow

1. The admin opens Perfil in Chrome on Android and sees the card "Instala Pasanaku en tu teléfono".
2. They tap **Instalar app** and Chrome's install dialog opens.
3. They accept. The card disappears and a toast says "Pasanaku se instaló en tu teléfono".
4. They open Pasanaku from its new icon. It starts on Inicio, or on login if the session expired.

If they cancel the dialog, the card hides with no error message until Chrome offers the install again.

## UI changes

- **Perfil:** new install card with an icon, title, one-line description and the **Instalar app** button. Hidden by default; shown only when Chrome on Android offers the install.
- **App icon:** white coin on green `#2E7D32`, as PNG files at 192×192 and 512×512, plus a maskable 512×512 version with the coin inside the safe area. Also linked as the favicon.
- No other screen changes.

## Technical notes

- The manifest needs `name` and `short_name` "Pasanaku", `lang` "es", `display` "standalone", `start_url` pointing to `?page=dashboard`, `scope`, `theme_color`, `background_color` and the icons.
- Listen for `beforeinstallprompt`, call `preventDefault()`, keep the event and show the card. Register the listener as soon as the script runs, because the event can fire early.
- Call the saved event's `prompt()` directly from the button tap. Each event can be used only once, so hide the card after either answer.
- Show the success toast on `appinstalled`, not when the dialog is accepted.
- Check that the live host serves the manifest as JSON and the icons as images.

## Data model changes

None.

## External dependencies

None, and no credentials. The live site must be on HTTPS, which the user confirmed.

## Acceptance criteria

- [ ] In Chrome on Android, the card appears in Perfil when the app is not installed.
- [ ] Tapping **Instalar app** opens Chrome's install dialog.
- [ ] After installing, the card disappears and the toast "Pasanaku se instaló en tu teléfono" appears.
- [ ] After cancelling, the card hides and no error is shown.
- [ ] The installed app is named "Pasanaku", shows the white coin on green without clipping, and opens without the address bar.
- [ ] It opens on Inicio, or on login when there is no session.
- [ ] The card does not appear inside the installed app, on desktop, or in browsers that don't offer the install.
- [ ] Manifest and icon URLs load both in a subfolder and at a domain root.
- [ ] Playwright covers the card with a simulated `beforeinstallprompt` event: hidden by default, shown on Android, hidden on desktop, and both dialog answers.
- [ ] The real install is checked by hand on an Android phone against the live HTTPS site.

## Out of scope

- Working offline
- Push notifications
- Publishing on Google Play
- iPhone install instructions
- An install banner on Inicio or the login screen

## Decisions

- Placement: only in Perfil. Chosen over an Inicio banner or the login screen because installing is a one-time action and shouldn't add clutter.
- Icon: white coin on green. Chosen over an amber coin or a custom image because it matches the current logo.
- When Chrome can't offer the install: hide the card. Chosen over manual steps so the user only sees a button that works.
- Card position: above "Cerrar sesión" (Claude's call, confirmed). It keeps account settings first and logout last.
- Platform: Android only, hidden on desktop Chrome (Claude's call, confirmed). The request was for phones.
- App name: "Pasanaku" (Claude's call, confirmed). It is short enough to fit under the icon.
- Cancelled dialog: hide silently (Claude's call, confirmed). Cancelling is a choice, not an error.
