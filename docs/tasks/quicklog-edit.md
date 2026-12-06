# Quick-log edit (chat: App Store assets + quick-log edit)

| # | Request | Status | Notes |
|---|---------|--------|-------|
| 1 | Routines quick log ("Water ×2"): tap to edit the count, back to zero, very minimal | Done | A chip with a count turns into "− N +" when tapped; "−" removes today's latest log. Tapping outside closes it. |
| 2 | Same on the Today quick log (extra) | Done | Fed, Pee, Poop, Meds. Water (ml) and Weigh keep their own panels. |

Tested locally at 390 px: Routines Water 0 → 1 → 2 → 1 → 0, Today Fed 1 → 0, and pee/poop/meds/teeth undo from a PHP script.
Not tested: a real phone, the live site.
