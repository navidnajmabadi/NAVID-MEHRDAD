# App sign-up and new look

| # | Request | Status | Notes |
|---|---|---|---|
| 1 | Sign-up opened a Safari window with the dashboard in it | Done | Native SignupView + `api/auth/signup.php`, signed in inside the app |
| 2 | New account went to Billing, not onboarding | Done | `welcome.php` allowed after the trial; app shows OnboardingView first (`me.php` returns `onboarded`) |
| 3 | Today, Health, Routines, Expenses, Lost pet like the reference screens | Done | `lib/ui.php`, `assets/css/sipaw-ui.css`, one Friendly look (Appearance picker removed) |
| 4 | Empty pet photo shows a + to add | Done | `rrp_ui_avatar()` |
| 5 | Other pages (settings, tour, billing, chat) fully matched | Pending | They pick up cards, colours and buttons from the shared CSS; headers not rebuilt |
| 6 | Check Admin → Pricing trial days is not 0 | Check live | A 0 would make every new trial end at once |
