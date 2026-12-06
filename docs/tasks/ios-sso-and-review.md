# iPhone Google sign-in and teammate review (Dec 2026)

Many review items were already fixed in builds 8–12 (Dec 2) after the review was written; they are marked "Already fixed".

| # | Request | Status | Notes |
|---|---|---|---|
| 0 | iPhone: Continue with Google stays in the browser sheet, app never signs in | Check live | `oauth/google-callback.php` read the session before opening it, so the "from the app" flag was always empty and the sheet signed in to the website. Tested with a local fake Google: old code → `/dashboard.php`, fixed → `sipaw://auth?code=…`, code swaps for an app session once. Server only, no new app build. Needs one try on a real iPhone |
| 1 | Today as a real daily plan | Done | Plan shows meals (time + portion), medicine doses (time + dose), due reminders, walk goal. Daily page starts with "Today so far" (food, water, medicine, walk, weight) |
| 2 | Quick logs on Today, water with an amount | Done | Fed, Water (50/100/250 ml or any amount), Pee, Poop, Meds given, Weighed (owner's unit). Migration 034 adds `amount_ml` |
| 3 | "Nothing due today" when nothing is set up | Done | Already said "No routines set up yet"; now only when there are none, else "Nothing due today. Next: …" |
| 4 | Feeding target instead of 0 kcal | Done | "Add weight to see today's food target", then "0 of 513 kcal today" |
| 5 | Weight on Today with a quick action | Done | Log weight opens a weight box on Today; saved to profile, weight log and Health chart; profile shows Age and Weight rows |
| 6 | SIPO can't see the live dashboard | Done | Live Today block in every prompt, with "answer from here; never say you cannot see the app". Not tried against the real model here |
| 7 | Repetitive check-ins | Done | After 2 unanswered nudges: one a day; after 6: one every 3 days; weight asked at most twice in 14 days; SIPO is shown its recent messages and what was logged today |
| 8 | Dead /spending link and odd 404 text | Check live | Tile was already gone. `/spending` now goes to Expenses; own friendly `404.php`. `.htaccess` cannot run locally |
| 9 | Profile Back/Edit covered by the pet photo | Done | Buttons above the photo; Back moved clear of the menu button. Checked with a photo |
| 10 | Maps are grey | Check live | Tiles load locally. Now OSM's current address + proper attribution, and a message (and Admin → Errors entry) if tiles fail. Needs a look on a real phone |
| 11 | Monthly average wrong | Already fixed | Shows CAD 16.58. Also: categories labelled "last 12 months" (they sat under "December · nothing spent"), one money format |
| 12 | "Rocky" in the reminder hint | Already fixed | Uses the pet's name |
| 13 | Age shows 0 | Done | "Under 1 year" everywhere (profile, Health, SIPO panel) |
| 14 | "Doing well" with no data | Done | "No records yet for Maloos" state; SIPO panel says "Not recorded yet" instead of "Ask SIPO" |
| 15 | "CAD 0.00 spent on Maloos" unclear | Already fixed | Health says "CAD 199 spent in October" |
| 16 | "Not known yet" and "Unknown" badges | Already fixed | One "Not set up yet" badge |
| 17 | Poster promises marks and magic word | Done | Poster says what is missing with an "Add them" link; Lost mode text no longer promises them; phone number off by default |
| 18 | Rewards copy, 0/0, duplicate coins, Princess | Done | Clear perfect-week sentence, "None due this week", full sentence, local times; one bathroom log per kind per minute (no triple coins); coin says Pee/Poop; coins for removed pets say "pet removed"; old "age years" reads "age" |
| 19 | 1 cats; dog-people theme; Walk Back; FAB over Start a walk | Done | "1 cat"; theme picker was already removed; Walk Back returns to the previous page; page leaves room under the FAB (checked at 320 px) |
| 20 | Admin menu on this account; health warnings | Pending | Admin menu shows only for super-admin accounts (`is_super` or the super email list), so it is intentional for that account. 16k tokens per message and 13% tests passing are real and need their own task |
