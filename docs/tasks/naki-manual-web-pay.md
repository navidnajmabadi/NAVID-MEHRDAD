# Chat: NAKI manual, Plus paid on the website in the iPhone app

Branch: `cursor/claude-naki-manual-web-pay`

| # | Task | Status | Notes |
|---|------|--------|-------|
| 1 | Website showed "You're offline" | Done (not a code problem) | The server was fine; this Mac's internet address could not reach Hostinger (VPN or a blocked address). Opening the right item fixed it |
| 2 | NAKI brain: stop the automatic runs, run only when I click | Done | Admin → NAKI brain has a new "Run NAKI" box: **Run NAKI now** does the whole cycle (score replies, keep or roll back the last fix, clean memory, rebuild the brain graph, propose a fix). Mode is **Manual** by default; "Switch to automatic" brings the daily run back. Tested locally: the cron skips NAKI in manual mode, runs it in automatic mode, the button runs it |
| 3 | iPhone app: no Apple purchase, pay on the website | Done in code, check live | More → SIPAW Plus and "Get SIPAW Plus" now open the website Billing page inside the app (signed in): price, coupon, paw coins, card or Apple Pay. The server no longer refuses a payment from the app. The trial-ended screen has "I already subscribed" instead of Restore purchases. Build 16. Tested in the simulator up to the card form; the real Square card form was not loaded (no Square keys locally) |
