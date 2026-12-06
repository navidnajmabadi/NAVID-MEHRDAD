# iPhone log out, trial in onboarding and menu, after-trial screen (Dec 2026)

| # | Request | Status | Notes |
|---|---|---|---|
| 1 | Log out in the app shows the website instead of the app's login (Apple / Google) | Done | `WebScreen` catches logout, login, signup, forgot-password and the landing page inside the app, logs out natively and clears web cookies. Tested in the simulator: Settings → Log out → app login screen. Needs app build 13 |
| 2 | 7-day trial page in onboarding before the last page | Done | `welcome.php` step 3 of 4: "7 days free, everything on", no card needed, menu shows days left, Lost mode stays free. Uses the real days left (or the default from Admin → Pricing). Server only |
| 3 | Show the trial days in the menu | Done | Web side menu (also inside the app's Home/Health/Routines tabs) and the app's More tab: "Free trial: N days left" with a progress bar; red "Your free trial has ended" after. Checked in the simulator |
| 4 | After 7 days ask to pay and stop the system | Done | The server already locks pages and APIs after the trial. New in the app: a "Your free trial has ended" screen over Home, Health, SIPO and Routines with Get SIPAW Plus, Restore purchases and free Lost mode; More stays open; state refreshes when the app comes to the front. Checked in the simulator with an expired test account. Needs app build 13 |
| 5 | Coupon so a user pays $1 with Square | Answered | No code needed: Admin → Coupons, Percent 95 or Fixed 18.99 gives CAD 1.00 + tax (99% gives CAD 0.20). First month only. Website (Square) only; in the iPhone app Apple requires an App Store offer code ("Redeem a code" is already in the app) |

Extras: the app re-reads the trial state whenever it comes to the front, and its web cookies are cleared on every logout so the next person on the phone starts clean.

Not tested: a real iPhone, real App Store purchase (the simulator has no store products).

## Follow-up: "Could not reach the App Store" on the Plus screen

| # | Request | Status | Notes |
|---|---|---|---|
| 6 | Plus screen says "Could not reach the App Store. Check your connection." | Check live | Not a connection problem: Apple returns no subscription until App Store Connect is set up (Paid Apps agreement Active; `com.nakilab.sipaw.plus.monthly` at least Ready to Submit). App now retries once, says "SIPAW Plus is not available in the App Store right now" unless it really is a network error, and sends the real reason to Admin → Errors (once per launch, not from the simulator). Build 14. Needs a look on a real iPhone |
