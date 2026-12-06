# Chat: SIPO changes any information, pet birthday

Branch: `cursor/claude-sipo-updates-birthday`

| # | Task | Status | Notes |
|---|------|--------|-------|
| 1 | SIPO can update ANY information when asked | Done | Already worked: name, breed, birthday, sex, color, weight, food, meals, reminders, treatments, routine dates. Added: correct, add or delete a lab value (blood, urine, stool) or a whole test on a date (`lab_edit`); stop a routine ("stop reminding me about nails") (`routine_stop`); distinctive marks and magic word in `update_pet_profile`. Tested each tool from a PHP script on a local database |
| 2 | Photo: add, change or delete through SIPO | Done | SIPO answers with a button "Add a photo of X" / "Change X's photo" / "Remove X's photo" that opens the photo box on Home (Take or choose a photo, Remove). Sending a photo in chat still sets it directly. Tested in the iPhone simulator: button shows under the reply, tap opens the photo box |
| 3 | Pet birthday: balloons and emoji in the middle of the page, "Happy birthday" | Done | Card in the middle of Home with rising balloons, cake, gift, confetti, the pet's photo, "Happy birthday, NAME!" and "NAME turns N today". Once per pet per day; `dashboard.php?birthday=1` shows it again for a demo. Tested in the iPhone simulator |
| 4 | Extra: buttons under SIPO's replies in the iPhone app | Done | The native chat never showed SIPO's link buttons (web did). Now it does; inside the app they open as a page with Done. Build 15 |
| 5 | Extra: SIPO wishes the pet a happy birthday | Done in code | On the birthday the prompt tells SIPO; not tested with the real model |
