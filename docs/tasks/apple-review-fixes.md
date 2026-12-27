# Chat: Apple rejected 1.0 (17)

Branch: `cursor/claude-apple-review-fixes`

| # | Task | Status | Notes |
|---|------|--------|-------|
| 1 | 2.3.14: price text in store images | Done | "Free 7-day trial" removed from both banners; the discount scene cut from preview video 3 (not used in the listing) |
| 2 | 2.1(a): Continue with Apple did not finish | Done in code, check live | Build 17 was exported without the Sign in with Apple permission. Build 18 has it (`ios/archive.sh` checks it). The error now shows Apple's code. Needs one try on a real iPhone (TestFlight) |
| 3 | 3.1.1: Plus paid outside In-App Purchase | Done in code, check live | Apple purchase screen is back; card, coupons, prices and Plus discounts are hidden and refused in the app. Needs the Paid Apps agreement, the subscription in App Store Connect and one sandbox purchase |
| 4 | Extra: no double subscription | Done | Someone with Plus from the website or a gift sees "Plus is active", no Subscribe button |
| 5 | Extra: manual Plus without an end date shows as Active in the app | Done | It showed "Free" before |
