# 2. Features (specification)

Status: **Live** = in the product and in use. **Built, off** = code exists but is switched off. **Needs keys** = built, waits for a key or setting.
Main files are in `code font`. "Pages" are PHP files in the repo root; "API" files are in `api/`.

## A. Accounts and onboarding
| Feature | How it works | Main files |
|---------|--------------|------------|
| Sign up, log in, log out | Email + password; **log in also asks to accept the Terms and Privacy Policy** (web: required tick box on log in and sign up, also before Google, with both texts in drop-downs; app: switch that unlocks Apple, Google and email, with the main points in a drop-down; Apple and Google are on both the log in and the Create an account screen); the server refuses a new account without it and saves `owners.terms_accepted_at` / `privacy_accepted_at`; asks only what SIPO should call you, email, password, terms. Google sign-in when keys are set; in the iPhone app Google hands the app a one-time code (`sipaw://auth`). In the iPhone app, Log out on any web page (or landing on login/signup) signs the app out and shows its own login screen (Apple, Google, email); the app also clears its web cookies | `signup.php`, `login.php`, `lib/auth.php`, `lib/google_sso.php`, `oauth/` |
| Stay logged in | 60-day "keep me logged in" token (hashed, rotated). Sessions live in their own folder; form token also lives in a cookie so open pages survive | `lib/auth.php`, `lib/bootstrap.php` |
| Safer login | 5 wrong tries per email+IP in 15 minutes, open-redirect fix, password reset by email link | `lib/auth.php`, `lib/password_reset.php` |
| Welcome flow | SIPO says hello, asks name and country, then the tour, then the chat adds the pet; photo and profile steps are plain code, not model whim | `welcome.php`, `lib/onboarding.php` |
| Guided tour | 10 steps (intro, Health with lab upload, Vet link, SIPO chat, Routines, Lost pet, Money, Walks, Coins, finish). Each step has an animated demo on sample data about Milo, a beagle, drawn by the real Health dashboard code. Skippable; first sign-in goes `welcome` then `tour.php?first=1`; any time from Menu → Take the tour or Settings. **Read-only: it never creates, changes or deletes pets, chats, memory or reminders** (the live lab upload on the Health step only runs if the owner picks a file). Open to expired trials | `tour.php`, `tour-demo.php`, `lib/tour.php`, `assets/js/tour.js`, `assets/js/tour-demo.js`, `assets/css/tour.css` |
| Settings | Profile, appearance (Friendly default, Clean), time zone, weekly email, password, delete account | `settings.php`, `account*.php` |
| **7-day free trial** | Every new account gets a trial (7 days by default; Admin → Pricing changes the default and **Admin → Accounts changes it per account**: set N days from today, add N days, end now). Existing accounts got 7 days from the day this shipped. Admin accounts never have a trial. Onboarding (`welcome.php`) has a step before the last one that says how many free days there are. A banner at the top of the side menu (web) and of More (iPhone app) shows the days left with a progress bar, and says when the trial has ended | `lib/access.php`, `welcome.php`, `lib/layout.php`, `ios/SIPAW/MoreView.swift` |
| **After the trial (no Plus)** | **Health stays visible but read-only.** Billing opens. SIPO, Home, Routines, Daily, Expenses are locked: the menu and the floating "Ask SIPO" button open the Billing page instead, and SIPO stops sending messages. Kept open on purpose: Lost-pet alerts and finder chat, Settings, logout and account deletion. **iPhone app:** Home, Health, SIPO and Routines are covered by a "Your free trial has ended" screen (Get SIPAW Plus, Restore purchases, Lost mode stays free); More stays open. The app re-checks the state each time it comes to the front | `lib/access.php`, `care.php`, `lib/layout.php`, `ios/SIPAW/SIPAWApp.swift` |
| Units by country | US: lb, miles, °F, mph. Everyone else: kg, km, °C, km/h. Stored data is always kg and km | `lib/units.php` |

## B. SIPO, the companion (chat)
| Feature | How it works | Main files |
|---------|--------------|------------|
| Knows today | Every reply gets the live Today block (meals and medicines with times, due today, logged today); SIPO answers "what is due" from it and does not ask about what is already logged | `lib/sipo/prompt.php` (`rrp_sipo_today_block`) |
| One chat per pet | A thread per pet, forever; onboarding thread becomes the pet's | `si-chat.php`, `lib/sipo/engine.php` |
| Speaks first | Greeting on first open each day; up to 4 nudges a day at the hours the owner usually opens the app, never 21:00 to 09:00 local. No replies: once a day after 2 unanswered nudges, every 3 days after 6; the weight question at most twice in 14 days; SIPO sees its last messages and picks a new topic | `lib/sipo/nudges.php` |
| Tools (it does things) | Create/update pet (name, breed, birthday, sex, color, weight, marks, magic word…), save facts, set reminders, record care done, treatments, food, meals, bathroom, walks, routine plan, **stop a routine** (`routine_stop`), **add, correct or delete lab values or a whole test** (`lab_edit`), **pet photo** (`pet_photo`: a button that opens the photo box on Home to add, change or remove it; a photo sent in chat still becomes the profile picture), weather, find vets, open support ticket, flag emergency. The owner can change any saved information by asking SIPO | `lib/sipo/tools.php`, `lib/sipo/app_tools.php` |
| Guided setup | A driver asks the next missing question (pet info, routines, health, money) and shows a progress bar | `lib/sipo/driver.php`, `lib/sipo/setup.php` |
| Quick-answer buttons | Buttons guarded so they match the question and never repeat an answered one | `lib/sipo/choices.php` |
| Files in chat | Photos and PDFs (several at once): lab reports, vaccine cards, food labels, pet photo; paste, drag and drop, camera. Photos are shrunk before upload | `api/si/upload.php`, `lib/care/uploads.php`, `assets/js/upload-many.js` |
| Memory | Facts per pet plus a rolling summary; recent turns only, so cost stays flat | `lib/sipo/memory.php` |
| Token diet | Only the tools and prompt blocks a message needs, low reasoning effort, 3 tool rounds max | `lib/sipo/router.php`, `docs/TOKENS.md` |
| Safety | **Health problems: possible cause + go to the vet only.** No diagnoses, cures, treatments, medicines, home remedies, doses or first aid steps; it may save and remind of what the vet prescribed. This is a fixed layer at the end of every prompt (`rrp_sipo_health_rule()`), so NAKI and older saved prompts cannot change it. Emergency lifts every limit and alerts the owner. Under the chat box (web and app): "SIPO is AI and can make mistakes. Check with your vet." | `lib/sipo/prompt.php`, `si-chat.php`, `ios/SIPAW/ChatView.swift` |
| Reply buttons | A tool can add link buttons under SIPO's reply (e.g. "Change Milo's photo"); shown on the web and in the iPhone app (inside the app they open as a page with Done) | `lib/sipo/tools.php` (`$ctx['links']`), `ios/SIPAW/ChatView.swift` |
| Pet birthday | On the pet's birthday (owner's time zone; Feb 29 pets on Feb 28) Home shows a card with rising balloons and emoji, "Happy birthday, NAME!" and the new age, once per pet per day (`?birthday=1` shows it again). SIPO also wishes them a happy birthday once that day | `dashboard.php`, `lib/pets.php` (`rrp_pet_birthday_today`), `assets/css/sipaw-ui.css`, `lib/sipo/prompt.php` |
| Waiting bubble | Says what SIPO is doing ("Setting that up as a reminder…") and changes if it takes long | `assets/js/sipo-chat.js` |
| Honest numbers | Weight, distance and weather are spoken in the owner's units | `lib/units.php`, `lib/sipo/prompt.php` |

## C. Health, daily life and money
| Feature | Details | Main files |
|---------|---------|------------|
| Health dashboard | Status, routines (vaccines, parasites, nails, teeth…), weight chart, treatments, labs with ranges and "ask SIPO about this result", exams, vet appointments | `care.php`, `health-care.php`, `lib/views/health_dashboard.php`, `lib/care/` |
| Routines | Closed-by-default list with one line of help, due dates, done/snooze; daily routines show under "Every day" | `routines.php`, `lib/routines.php`, `lib/care/routines.php` |
| Labs and documents | Read from photo or PDF, values saved with flags, same report counted once | `lib/care/labs.php`, `lib/care/uploads.php` |
| Food | Calories estimate, food label reading, meal times, supply running low | `lib/care/food.php`, `lib/food_photo.php` |
| Today (home) | Today's plan (meals, medicine doses, due reminders, walk goal), quick log (Fed, Water with ml, Pee, Poop, Meds given, Weighed); tap a logged chip to change its count with − and + (back to 0), calorie target or a weight prompt | `dashboard.php`, `lib/care/learn.php` (`rrp_quick_log`) |
| Daily life | Walk tracker with GPS map (Leaflet), manual walks, bathroom log, wellness check-ins, patterns and warnings | `daily.php`, `walk.php`, `lib/care/daily.php`, `lib/wellness.php` | Daily starts with "Today so far" (food, water, medicine, walk, weight).
| Weight | Dated weights, trend in dashboard, weekly email and a "weight changed" alert | `lib/report.php`, `lib/care/watch.php` |
| Expenses | Per pet and per month, categories, usual vs this month | `finance.php`, `lib/finance.php` |
| Weekly health report | Sunday email per owner with walks, weight bars, due items, lab flags, spending, SIPO's note | `lib/report.php`, `lib/email.php` |

## D. Notifications
| Channel | Status | Main files |
|---------|--------|------------|
| In-app bell and inbox | Live (unread count, clear read) | `lib/notify.php`, `assets/js/bell.js`, `alerts.php` |
| Web Push on installed PWA | Needs keys (VAPID), pure PHP, no library | `lib/webpush.php`, `assets/js/push.js`, `docs/WEB_PUSH.md` |
| Email | Live: SMTP (Hostinger) or PHP `mail()`; designed templates; can attach files | `lib/mailer.php`, `lib/email.php` |
| Reminders | Owner's own reminders ignore quiet hours; follow-ups until done | `lib/care/routines.php`, `cron/` |

## E. QR tags, scan and Lost mode
| Feature | Details | Main files |
|---------|---------|------------|
| Collar QR | Per-pet QR (PNG/PDF) and lost poster download | `lib/pets.php`, `assets/js/poster.js` |
| Public scan | A finder sees the pet and the owner's contact, can share location | `tag.php`, `scan` API, `lib/scans.php` |
| Finder chat | Per-scan chat between finder and owner, with push | `finder-chat.php`, `lib/chat.php` |
| LOST HELP ME | Alert centered on the last-seen spot, nearby owners notified within the alert radius (20 km by default, `lost_radius_km`), escalation at start, +1 h, +3 h, +8 h, sightings, "Found" ends it with a rescued page | `lost.php`, `lib/lost.php`, `lib/lost/playbook.php`, `cron/lost-escalate.php` |
| Search playbook | Advice by species (for example most lost dogs are found within about 1.5 km) | `lib/lost/playbook.php` |

## F. Rewards and growth
| Feature | Details | Main files |
|---------|---------|------------|
| Paw coins | Earned for caring actions with daily caps (for example vaccine 10, lab report 15, walk 3, meal 1); spent only on Plus discounts; balance in every header | `lib/rewards/coins.php`, `rewards.php` |
| Perfect weeks | Every reminder done and 4+ active days in a Monday-Sunday week = 5% off the next payment, up to 20% | `lib/rewards/program.php` |
| Referrals | Share link; every 3 paying friends = 1 free month, stacking | `lib/rewards/program.php` |
| Pack (social board) | Posts, comments, weekly boards | **Built, off** (`RRP_SOCIAL_ENABLED`) `forum*.php`, `lib/forum.php`, `lib/social/` |

## G. Billing (Plus)
| Feature | Details | Main files |
|---------|---------|------------|
| Plan | Free = 1 pet; Plus = up to 3 pets. Limits are off for everyone during the test period (`sipo.limits_enabled`) | `lib/plan.php` |
| Billing page | Menu, Billing: pay by card or Apple Pay, saved card, auto-renew, "use my coins", payment history, receipts; estimate of the price in the owner's own currency | `billing.php`, `assets/js/plus-checkout.js` |
| Price build-up | List price, then coupon, perfect weeks, paw coins (value and cap set by admin), then nothing else: **no tax is charged** (small supplier, no HST; the code always uses 0%). Always charged in the Square account currency (CAD); `lib/currency.php` shows an estimate in the owner's currency (daily ECB rates, 12 h cache) and the bank converts | `lib/payments/billing.php`, `lib/currency.php` |
| Cancel subscription | Standard flow: cancel any time in Billing, optional reason, no more charges, Plus works until the end of the paid period, no refund of the current period, confirmation by notification and email, "turn auto-renew back on" any time. Owners with auto-renew off are asked if they want it on | `billing.php`, `api/billing/manage.php` |
| Admin accounts | Never subscribe or pay: Billing says so and shows no payment form | `lib/access.php` |
| Card payment | Square Web Payments SDK form; card saved on file; real charge in CAD. **Needs keys** | `api/billing/subscribe.php` |
| Auto-renew | Cron charges the saved card shortly before Plus ends; 3 daily tries; coins spent only on success; referral free month used first | `lib/payments/billing.php` (`rrp_billing_auto_tick`) |
| Coupons | Percent, fixed amount or free month; typed on the Billing page. Admin can **create, edit (value, type, limit, last day), disable and delete** | `admin/coupons.php`, `lib/coupons.php` |
| iPhone app | Native SwiftUI app in `ios/` (SIPO chat, web Home/Health/Routines, More). **Plus is bought in the app with Apple In-App Purchase only** (More → SIPAW Plus, since build 18; App Review rejected website payment in the app, guideline 3.1.1). Card payment, coupons and Plus discounts are hidden and refused in the app; the website keeps them. Plus bought on the website works in the app, and someone who has Plus is not offered a second subscription. The server checks Apple's signed transactions and renewal notices | `ios/`, `billing.php`, `lib/apple.php`, `api/apple/*`, `api/auth/login.php` |
| Receipts | Simple receipt, not a tax invoice. Number `SIPAW-year-000123`; PDF with logo, seller name and email, the discounts, total paid, how it was paid; download or email | `invoice.php`, `lib/invoice.php`, `lib/pdf.php` |
| Old payment links | Still handled: signed webhook marks the order paid | `api/square/webhook.php` |

## G2. Blog and being found by search engines and assistants
| Feature | Details | Main files |
|---------|---------|------------|
| Blog posts in the database | Written in **Admin → Blog**: title, address, summary, cover picture, the text, author, optional publish date. Draft or published; hide and delete; **preview a draft before publishing**; a future date keeps it hidden until then | `admin/blog.php`, `lib/blog.php`, `sql/030_blog.sql` |
| Upload a file | A .md, .txt or .html file fills the editor (read in the browser, checked and edited before saving). Simple formatting: headings, bold, italic, links, lists, quotes, pictures. HTML typed in is shown as text, never run | `admin/blog.php`, `rrp_blog_render()` |
| Landing page | Light theme built on the SIPAW element tile: a periodic-table hero (one tile per part of the system, with Milo, SIPO and Luna plush pets), how it works, one chapter per part with the same demos as the tour (loaded when scrolled into view), meet the pack, blog block, call to action | `index.php`, `lib/tour.php` |
| Public blog | `/blog` lists published posts (cover, date, summary); `/blog/<address>` shows one. The landing page has a "From the blog" block with the latest three | `blog.php`, `blog-post.php`, `index.php` |
| Search tags | Each post has a title, description, canonical address, social-share tags and structured data (BlogPosting). App screens carry `noindex` | `lib/marketing_chrome.php`, `lib/layout.php` |
| `sitemap.xml` | Home, blog, sign-up, legal pages and every published post, built live | `sitemap.php` |
| `robots.txt` | Search engines and AI assistants (Google, Bing, OpenAI, Anthropic, Perplexity, Apple, Common Crawl…) may read the public pages; signed-in screens, admin, API and the pet pages (which show owner contact details) are blocked for everyone | `robots.txt` |
| `llms.txt` and `llms-full.txt` | A plain-language guide to the site for assistants, plus the full text of all published posts | `llms.php` |

## H. Admin console (`/admin`)
Overview (SIPO health), Insights and Map, **Blog**, Accounts (tokens per message, filters, **Access column, per-account trial control, remove subscription**), Tickets, **Pricing** (price, coin value, cap, receipt details (name, email),
Square connection check), Coupons, Emails (preview templates), **NAKI brain**, **Brain graph**, **Test lab**, SIPO check, **Site health**, **Errors**, Logs, Moderation (when Pack is on).

## I. Quality and operations
| Feature | Details | Main files |
|---------|---------|------------|
| NAKI red team | Scores real replies (personal data removed), runs a fixed exam, proposes prompt edits, applies only if the exam passes and rolls back if live quality drops. **Manual by default:** it runs only when the admin presses **Run NAKI now** (Admin → NAKI brain); a switch there turns the daily automatic run back on (`app_settings.naki_auto`) | `lib/naki/naki.php`, `admin/naki.php` |
| Brain graph | Requests grouped by topic (TF-IDF nearest neighbours); clickable nodes with score and how to improve | `lib/naki/graph.php`, `admin/graph.php` |
| Test lab | Manual tests, AI-made bulk tests, scored runs | `lib/naki/lab.php`, `admin/lab.php` |
| Error log | Crashes, warnings, browser errors and failed requests with a 6-letter code, Copy and Fixed buttons; crash pages show the code | `lib/ops/health.php`, `admin/errors.php`, `assets/js/error-report.js` |
| Site health | Uptime from cron check-ins, database speed, disk, biggest tables | `admin/site.php` |
| PWA | Installable app, home-screen icon is SIPO's face, offline page, service worker caches static files only | `manifest.webmanifest`, `sw.js` |
| Looks | Friendly (default) and Clean; saved on the account | `assets/css/skins.css`, `lib/layout.php` |

## Legal
| Page | What it says | File |
|------|--------------|------|
| Terms of Service and Privacy Policy | Real text (Dec 2026): SIPO and SIPAW are AI and can be wrong, not a vet, possible causes only and no cures or medicine, owner responsible for care and decisions, lost-pet and finder features only connect people, as-is, limit of liability, indemnity, Ontario law; data never sold, not used for ads, encrypted in transit, people do not read chats or records except on request, to fix a reported problem or by law, services used (OpenAI, Square, Apple, Google, hosting, email, Open-Meteo, OpenStreetMap), delete in Settings | `lib/legal_text.php` (text), `legal.php`, `login.php`, `signup.php`, `ios/SIPAW/LoginView.swift` (short points) |
