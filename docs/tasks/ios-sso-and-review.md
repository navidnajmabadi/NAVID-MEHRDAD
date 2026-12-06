# iPhone Google sign-in and teammate review (Dec 2026)

| # | Request | Status | Notes |
|---|---|---|---|
| 0 | iPhone: Continue with Google stays in the browser sheet, app never signs in | Done | `oauth/google-callback.php` read the session before opening it, so the "from the app" flag was always empty and the sheet signed in to the website. Tested with a local fake Google: old code → `/dashboard.php`, fixed → `sipaw://auth?code=…`, code swaps for an app session once |
