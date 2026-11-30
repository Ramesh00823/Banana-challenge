# Banana Challenge (CIS046-3 Software for Enterprise)

A PHP + JavaScript game. The player logs in, solves 10 Banana puzzles, and the score is saved to a dashboard.

## Run it (easiest way)
1. Unzip the project to a NEW empty folder (do not copy it over an older version).
2. **Windows:** double-click `run.bat`.  **Mac/Linux:** run `./run.sh`.
   (This uses PHP's built-in server. With XAMPP installed it uses `C:\xampp\php\php.exe`.)
3. Open `http://localhost:8000/check.php`. Every line must be green. Fix any red line first.
4. Click the link on that page, register an account and play.

Alternative with XAMPP Apache: copy the whole `banana-challenge` folder into `htdocs`, start Apache, open `http://localhost/banana-challenge/check.php`.

Notes:
- `extension=curl` must be enabled in `php.ini`.
- `data/database.json` must be writable. If it is missing it is created on first login/register (`data/database.sample.json` shows the empty structure; the real file is in `.gitignore`).
- Before submitting, run `php -l` on every PHP file to check for syntax errors.

## Structure
| Folder / file | Purpose |
|---|---|
| `login.php`, `register.php`, `logout.php` | Virtual identity (hashed passwords, sessions, CSRF token) |
| `includes/session.php`, `auth.php`, `csrf.php`, `config.php`, `api.php` | Shared helpers (sessions, login check, CSRF, game rules, JSON responses) |
| `api/start_game.php` | Creates a new game and its server-side score |
| `api/banana.php` | Calls the external Banana API (cURL), keeps the solution on the server |
| `api/check_answer.php` | Server checks the answer, calculates points and time bonus |
| `api/save_score.php` | Saves the finished game from the server-side state |
| `js/game.js` | User interface, events, countdown display, fetch calls |
| `dashboard.php`, `game.php` | Pages |
| `check.php`, `run.bat`, `run.sh` | Setup check page and one-click start scripts |

## Architecture
```
Browser (game.js)  --fetch, JSON-->  PHP (api/*.php)  --cURL, HTTPS, JSON-->  Banana API
                                          |
                                          +--> $_SESSION (solution, score)  and  data/database.json (users, scores)
```

## Design decisions (for the video)
- **Solution and score stay on the server.** The browser gets the puzzle image and a `puzzle_id`. Each puzzle can be answered once. The time bonus is measured with server time.
- **No question preloading.** An earlier version preloaded the next question for speed. I removed it because the server needs to know when a puzzle was shown to calculate fair time bonuses. This trades speed for correctness.
- **Sessions:** HttpOnly + SameSite cookies, `session_regenerate_id(true)` on login, full `session_destroy()` on logout, 30 minute inactivity timeout.
- **CSRF token** on the login/register forms and on every POST API call (`X-CSRF-Token` header).
- **JSON file storage** is simple but has limits: whole-file locking, no queries, not suitable for many users. MySQL with prepared statements would be the next step.

## Known limitations (be honest in the video)
- No login rate limiting or account lockout.
- No multi-factor authentication.
- No HTTPS in local testing, so the cookie `Secure` flag is only set when HTTPS is used.
- The puzzle comes from an external service: if it is down, no questions can load.
- Git history starts late in the project (see Git log).

## References
See the reference list in the assignment plan document. Cite only sources you actually used and add the access date.

## Authorship and AI statement
Parts of the code were written or corrected with help from an AI assistant (Claude, Anthropic, November 2026). I reviewed, tested and can explain the code. External example: Banana API (Conrad, M. n.d.).
[Edit this section so it says exactly which parts you wrote yourself.]
