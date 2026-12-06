# Chat: Terms at login, real Privacy and Terms, AI note under SIPO

Branch: `cursor/claude-legal-login-ai-note`

| # | Task | Status | Notes |
|---|------|--------|-------|
| 1 | Accept Terms and Privacy at login, same as sign up | Done | Website: a required tick box above Google and the email form; without it the server refuses the login and Google waits. The app: a switch that unlocks Apple, Google and email. Each login saves the acceptance time. Old app builds still log in. Tested: web login refused without the tick, accepted with it, time saved; app tested in the simulator |
| 2 | Privacy Policy: no selling, chats and pet info protected, we do not read them | Done (worded to be true) | Says: never sold, not for ads, encrypted in transit, kept on a protected server, people do not read chats or records unless asked, to fix a reported problem or by law. It does NOT say "encrypted in the database, we have no access", because that is not true today: SIPO and NAKI must read messages to work |
| 3 | Terms: protect us from being sued | Done, have a lawyer check | Not a vet, AI can be wrong, owner responsible, reminders not guaranteed, lost pet and finder features only connect people, as-is, limit of liability (12 months paid or CAD 50), owner covers claims from misuse, Ontario law. Consumer law can still override some limits |
| 4 | "AI can make mistakes" under SIPO | Done | Web and app: "SIPO is AI and can make mistakes. Check with your vet." Build 17 |
