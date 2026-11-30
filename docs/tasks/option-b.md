# Chat: Option B look (website and iPhone app)

Branch: `cursor/claude-option-b`. Navid picked Option B ("Playful pet") from the demo canvas, with full-body SIPO icons.

| # | Task | Status | Notes |
|---|------|--------|-------|
| 83 | SIPO dressed for each part, full body | Done | `assets/mascot/roles/*.webp` (web) and `Role*` images (app): Home in a dog house, Health doctor, Lost pet police, Expenses accountant with tie, Billing paw coin, Settings helmet, Tour waiter, plain SIPO for Routines and Daily. Drawn over today's SIPO; a designer or an image generator can replace them later with the same file names |
| 84 | Menu top left, SIPO icons in the menu | Done | Web side menu uses the full-body SIPO of each page |
| 85 | Floating SIPO = SIPO of that page | Done | Web `rrp_sipo_fab()` (doctor on Health, police on Lost, ...); also shows inside the app |
| 86 | Pet card: no Change photo / Adjust / Remove buttons | Done | Tap the photo (camera badge): one standard sheet (Take or choose a photo, Adjust this photo, Remove photo, Cancel). Pet card has ears (Option B) |
| 87 | Health numbers too big | Done | "Needs a look first" rows for anything not fine, then small chips for the rest |
| 88 | Paw loading | Done | Paw prints walking on every page change (web) and while pages load / SIPO thinks (app); still for Reduce Motion |
| 89 | Log out asks, with SIPO waving | Done | Web `logout.php` asks (Stay / Log out), log out is a POST with CSRF; app has the same sheet |
| 90 | Delete account: sad SIPO and why | Done | Reasons + note saved (migration 032), Admin → Why people left |
| 91 | Onboarding too long | Done | Welcome text shorter, smaller SIPO; tour steps fit a phone screen (smaller demo, "How to use it" opens on tap) |
| 92 | App: Option B tab bar | Done | Home, Health, SIPO (raised, middle), Routines, More |
| 93 | App: Google sign-in | Done | Apple's secure sheet → Google → one-time code back to the app (`sipaw://auth`, 2 min, one use; migration 033) |
| 94 | App: Sign in with Apple | Done in code | Required by Apple when Google is offered. Server checks Apple's signature, issuer, app and expiry. Needs you: enable Sign in with Apple on the App ID |
| 95 | App: "Add to Home Screen" popup inside the app | Done | Hidden inside the app |
| 96 | App: adding an image did not work | Fixed | The app's web pages now answer the page's questions (confirm/alert) and camera requests; tested in the simulator: pick, crop and save a pet photo |
| 97 | App: discount codes | Done | Plus screen → Redeem a code (Apple Offer Codes, made in App Store Connect) |
| 98 | Build 3 on TestFlight | Pending | Upload after this PR is merged and deployed (the new sign-in needs the server) |
