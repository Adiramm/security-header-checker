# Security Header Checker

A small Laravel app that visits a web address, checks which of 6 security headers the site sends, and gives it a grade from A to F. Every scan is saved.

Built with Laravel 13, PHP 8.5 and PostgreSQL 18. Where I used AI is listed in [AI_NOTES.md](AI_NOTES.md).

## Run it

You need Docker. PHP and Composer are not needed on your machine.

```bash
git clone https://github.com/Adiramm/security-header-checker.git
cd security-header-checker
docker compose up --build
```

Open http://localhost:8000 when the log says `Server running`. The database tables and the app key are created at startup.

- Stop it: `Ctrl+C`
- Remove the containers but keep the scans: `docker compose down`
- Remove the scans too: `docker compose down -v`

The database password has a default for local use. To set your own, set `DB_PASSWORD` before the first start.

## Run the tests

With the app running, in a second terminal:

```bash
docker compose exec app php artisan test
```

The tests use `Http::fake()` and fail if a request was not faked, so they never reach the internet. They run on a temporary SQLite database, so your saved scans are safe.

## How a scan works

1. `StoreScanRequest` checks that the input is a full `http` or `https` address of up to 2,048 characters.
2. `ScanController` saves the scan, then passes it to `HeaderScanner`.
3. `HeaderScanner` checks that the site is on the public internet, fetches it, and reads the status code and headers.
4. `HeaderGrader` turns the headers into a grade.
5. The result, or the reason it failed, is saved and shown on the detail page.

## Grading

Each header earns all of its points or none, for a total of 100.

| Header | Points | Why |
| --- | --- | --- |
| Content-Security-Policy | 25 | Limits the damage of injected scripts (XSS) |
| Strict-Transport-Security | 25 | Keeps the browser on HTTPS |
| X-Frame-Options | 15 | Stops other sites from framing the page (clickjacking) |
| X-Content-Type-Options | 15 | Stops the browser from guessing file types |
| Referrer-Policy | 10 | Limits which page addresses leak to other sites |
| Permissions-Policy | 10 | Limits features such as the camera and location |

| Grade | Points |
| --- | --- |
| A | 90 or more |
| B | 75 to 89 |
| C | 60 to 74 |
| D | 40 to 59 |
| F | Below 40 |

Extra rules:

- **Without a Content-Security-Policy, the best possible grade is C.** A site missing only this header has 75 points, but should not be rated as good.
- **A header that gives no protection earns nothing:** an empty value, `Strict-Transport-Security` with `max-age=0`, or `X-Content-Type-Options` with anything except `nosniff`.
- **`frame-ancestors` in the CSP counts as X-Frame-Options**, because it is the modern replacement.

## Design decisions

- **Protection against internal addresses (SSRF).** Without it, a visitor could use the app to reach private systems. The app looks up the site's IP address and refuses any that are not public. It repeats this for every redirect, and connects to the exact IP it checked, so a second DNS lookup can't swap in an internal one.
- **Timeouts.** 5 seconds to connect and 10 seconds per request, with up to 5 redirects.
- **Failed scans are saved too**, with a reason and no grade. An internal address and a missing site show the same message, so the app never reveals which internal names exist.
- **The headers are stored in one JSON column.** They are always read together, so a separate table would add work without a benefit.
- **UUIDs in URLs**, so nobody can find other scans by counting. This is not access control: anyone with the link can open a scan.
- **Only `url` can be filled from user input.** A visitor can't send their own grade.
- **Port 8000 is only open to your own computer**, because the app fetches addresses for whoever uses it.

## Known limits

- An A does not mean a site is secure. The app checks 6 headers on one page, and does not judge how strong a CSP is.
- The grade is for the final page after redirects. The scan shows the address that was typed in.
- The scan runs while the visitor waits. A queued job would be the next improvement.
- Sites that only have an IPv6 address can't be scanned.
- There are no user accounts or rate limits, and the app uses PHP's development server. All three would need to change before putting it online.
