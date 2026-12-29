# Chat: onboarding loop in the iPhone app

Branch: `cursor/claude-onboarding-loop`

| # | Task | Status | Notes |
|---|------|--------|-------|
| 1 | After Google sign up the app went onboarding, loading, onboarding, without end | Done, check live | Cause: the website shortens `/welcome.php` to `/welcome`, and the app only knew the `.php` name, so it thought onboarding had ended. Seen in the simulator with build 20: 8 rounds in 10 seconds |
| 2 | Website fix: no address shortening inside the iPhone app | Done, check live | `assets/js/menu.js`. Stops the loop in build 20 and older too, as soon as it is deployed |
| 3 | App fix: both address forms are understood, and onboarding is never shown again once it was left | Done, check live | `URL.pageName`, `leftOnboarding`. Build 21. Tested against the old website script as well |
| 4 | Extra: the same address mix-up fixed for log out, log in and sign up pages opened inside the app | Done | `WebScreen.swift`. Compiled, not clicked through |
