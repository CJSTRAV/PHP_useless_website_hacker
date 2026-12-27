# HACKER TYPER 9000
### A fake hacking service that is confidently wrong and gets angrier every time you click.

Built with plain HTML + PHP (no database, no frameworks). Nothing here hacks anything: it is a joke simulator.

---

## 1. How to run it

**Option A: XAMPP / Laragon / WAMP**
1. Copy the whole `hacker-typer-php` folder into `htdocs` (XAMPP) or `www` (Laragon/WAMP).
2. Start Apache.
3. Open `http://localhost/hacker-typer-php/index.php`

**Option B: PHP's built-in server** (needs PHP 7.4 or newer)
```
cd hacker-typer-php
php -S localhost:8000
```
Then open `http://localhost:8000/index.php`

> Do not double-click `index.php`. PHP files only work when served through a PHP server.

---

## 2. File map

| File | Role | Who explains it |
|---|---|---|
| `index.php` | **Frontend.** The HTML form, plus a little PHP that builds the menus and refills old answers. | Frontend |
| `process.php` | **Backend.** Reads the form, validates it, runs the hacking logic, prints the result. | Backend |
| `functions.php` | Helper functions and the menu arrays shared by both pages. | Backend |
| `header.php` / `footer.php` | Top and bottom of every page (included with `include`). | Frontend |
| `style.css` | Retro CRT styling. The colour changes with the server's anger. | Frontend |
| `hacker_typer.html` | The original Hacker Typer toy (pure JavaScript, only linked from the footer). | Idea |

---

## 3. The idea (for the Idea speaker)

**Hacker Typer 9000** is a hacking "service" for people who want to look like hackers. You fill in a mission briefing (alias, target, skill, coffee, method, mood, equipment) and the server prints a fake hacking log and tells you how it went.

What makes it silly:
- **Confidently wrong results.** Even a score of 100 ends with "you hacked your own computer".
- **The server has feelings.** Every click makes it angrier: calm, annoyed, angry, furious, meltdown. Its messages turn into CAPITAL LETTERS, the page turns red and shakes, and it takes points off your score.
- **Meltdown.** On the 7th click the server locks you out until you write an apology that contains the word "sorry".
- **Cursed targets.** Some targets (like `homework`) make a cat walk across the keyboard and flip your score.
- **Intentionally bad UX** (see section 4).

---

## 4. Frontend talking points (for the Frontend speaker)

**How the form collects input** (all in `index.php`)

| HTML element | Field | What PHP receives |
|---|---|---|
| `<input type="text">` | alias, target | string |
| `<input type="number">` | skill, coffee | **string** (numbers typed in forms still arrive as text) |
| `<select>` | hacking method | string |
| `<input type="radio">` | mood | string (only one value is sent) |
| `<input type="checkbox" name="tools[]">` | equipment | **array** |
| `<input type="checkbox" name="promise">` | pinky promise | present or missing (becomes a boolean) |
| `<textarea>` | apology (only when locked) | string |
| two `<button name="action">` | which button was pressed | string |

The form uses `method="post"` and `action="process.php"`. We use POST because we are sending a form, and POST keeps the data out of the URL.

**PHP inside the frontend**
- The `<select>`, radio buttons and checkboxes are built by `foreach` loops over arrays from `functions.php`.
- After an error, the form refills itself from `$_SESSION['old']` (`value="<?= h(...) ?>"`).
- The page switches to an apology form when the session says `locked`.

**Intentional bad UX, and why**
1. **Swapped buttons.** The giant "HACK NOW!!!" button cancels. The tiny grey "Cancel" button hacks. (`value="cancel"` and `value="hack"` are swapped, and CSS `flex-direction: row-reverse` flips their order, so pressing Enter triggers the small one.)
2. **Reversed skill scale.** 0 = genius, 100 = beginner. PHP flips it with `100 - $skill`.
3. **Hard-to-read legal text.** The "pinky promise" checkbox is tiny and dim.
4. **A server that shakes and shouts** when you keep clicking.
5. **`novalidate` on the form.** The browser checks nothing, so PHP does all the yelling. This lets us show server-side validation.
6. **`maxlength="40"` in HTML but PHP only accepts 20.** Lesson: never trust the browser.

---

## 5. Backend talking points (for the Backend speaker)

Everything is in `process.php`. The section headers in the code are numbered 1 to 6.

**Variables and data types** (the "Teacher mode" panel on the result page shows these live with `gettype()`)

| Type | Example in the code |
|---|---|
| string | `$name`, `$target`, `$method`, `$skillRaw` |
| integer | `$skillInput = (int)$skillRaw;`, `$score`, `$jailYears` |
| float (`double`) | `$coffee = (float)$coffeeRaw;`, `$btc` |
| boolean | `$promised = isset($_POST['promise']);`, `$caught`, `$twist` |
| array | `$tools`, `$errors`, `$log`, `$trace` |
| associative array | `$toolPoints`, `$loopCount`, `hack_methods()` |
| NULL | `$twistNote = null;` until a plot twist happens |

Type casting: `(int)`, `(float)`. Form values arrive as strings, so we convert them before doing maths.

**Control structures**

| Structure | Where |
|---|---|
| `if / elseif / else` | validation, coffee points, verdict tiers, `anger_info()`, `shout()` |
| `switch` | which button was pressed, hacking method, mood |
| `for` | server sighs per anger level, the progress bar |
| `foreach` | equipment, error list, log lines, building menus |
| `while` | wrong password guesses (more guesses when your score is lower) |
| `do-while` | "Buffering..." always runs at least once |

**Form handling and safety**
- `$_SERVER['REQUEST_METHOD'] !== 'POST'` sends anyone who types `process.php` in the URL back home.
- `post_str()` reads `$_POST` safely and trims it. Tampered input (like `hacker_name[]=x`) cannot crash the page.
- Validation collects **every** problem into the `$errors` array instead of stopping at the first one.
- `is_numeric()`, range checks, and `array_key_exists()` against the allowed lists.
- `h()` (a wrapper for `htmlspecialchars`) is used on all output, so typing `<script>` just prints it as text. This stops XSS.

**Sessions** (`session_start()`, `$_SESSION`)
- `attempts` counts clicks, which drives the anger level.
- `locked` is set on click 7 and cleared by a good apology.
- `old` remembers the form so it can refill itself.

**Functions** (`functions.php`): `h()`, `post_str()`, `hack_methods()`, `hack_moods()`, `hack_tools()`, `anger_info()`, `shout()`, `fake_ip()`.

**How the score works (weird on purpose but fully deterministic)**
Start at 40, then add: 30% of the *real* skill, coffee (5 per cup up to 4, then the jitters), a bonus per method, a mood bonus, equipment, minus 5 per server anger level. Clamp to 0 to 100. If `crc32($target) % 5 === 0`, flip the score (the cat). The same input always gives the same output, so the demo is predictable.

---

## 6. Live demo script (for the Demo speaker)

Reset the server's mood first with the "Presenter only" link at the bottom of the page.

| # | What to enter | What it shows |
|---|---|---|
| 1 | Click the big **HACK NOW!!!** with an empty form | The decoy button: it cancels. |
| 2 | Click the small **Cancel** with an empty form | Validation: 7 errors at once, the server is now ANNOYED. |
| 3 | Alias `Zero_Cool`, target `school wifi`, skill `20`, coffee `2`, method *Turn it off and on again*, mood *Caffeinated*, tick *Black hoodie* and *Falling green letters*, tick the promise, click **Cancel** | A normal run: the log types out, rank ELITE HACKER, open **Teacher mode** to show the score breakdown and data types. |
| 4 | Same form but target `homework`, skill `100`, coffee `0`, method *Download more RAM*, mood *Sleepy* | The cat twist: a terrible score of 2 flips to 98. |
| 5 | Target `<script>alert(1)</script>` | XSS protection: it prints as plain text, no popup. |
| 6 | Alias with more than 20 letters | Browser allows 40, PHP rejects it. |
| 7 | Skill `60`, coffee `3`, method *sudo please*, mood *Existential dread*, target `pizza` | A middle result: PRO HACKER. |
| 8 | Keep clicking until the 7th click | Anger escalation, then MELTDOWN and the lockout. |
| 9 | Apology `meh`, then `I am so sorry for clicking too much` | Failed apology (tells you how many characters are missing), then success. |

Other inputs to try: coffee `10` (jitters), coffee `0` (asleep), skill `abc` (not a number), no tools ticked (empty array).

---

## 7. Presentation split (equal participation)

| Speaker | Covers | Suggested time |
|---|---|---|
| Member 1: **Idea** | Section 3, and why the project is intentionally silly. | 1 to 2 min |
| Member 2: **Frontend** | Section 4, the form table, the bad-UX list. | 2 to 3 min |
| Member 3: **Backend** | Section 5, variables, data types, control structures, validation. | 3 to 4 min |
| Member 4: **Live demo** | Section 6, the test table. | 3 to 4 min |

Group of 5? Add a fifth speaker for **safety and Q&A**: sessions, `h()` and XSS, `novalidate`, POST vs GET.

---

## 8. Likely questions from the teacher

- **Why POST and not GET?** POST is for sending form data and keeps it out of the URL.
- **Why does `$_POST['skill']` need `(int)`?** Everything from a form is a string.
- **Why check the data in PHP if HTML already has `min` and `max`?** Users can bypass the browser. PHP is the real gatekeeper.
- **What does `??` do?** It uses a default when a value is missing, e.g. `$_POST['mood'] ?? ''`.
- **Why is `gettype()` of a float "double"?** An old PHP name for the same thing.
- **What is a session?** The server's memory of one visitor between page loads. That is how it remembers how many times you clicked.
