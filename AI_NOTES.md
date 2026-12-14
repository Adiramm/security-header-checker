# AI Notes

I used Claude Code (Anthropic) as a pair programmer for this assessment. This file records where AI was used and what I changed, fixed or decided myself.

## Log

### Project setup
- **AI:** Suggested creating the project with the official `composer` Docker image, since I had no PHP installed locally. When `create-project` failed with a 300-second unzip timeout, it diagnosed the cause (Windows-to-WSL bind mount slowness) and suggested finishing with `composer install` and a higher `COMPOSER_PROCESS_TIMEOUT` instead of starting over.
- **Me:** Ran each command, set up the separate git repo, and switched commits to my GitHub noreply email.
- **Note:** `AGENTS.md` and `CLAUDE.md` come from the Laravel 13 skeleton (Laravel Boost bootstrap text), not from me. I chose to keep them unchanged and did not install Boost.

### Docker setup (`Dockerfile`, `compose.yaml`, `docker/entrypoint.sh`, `.dockerignore`)
- **AI:** Wrote the first version of these files and explained each line.
- **Me:** _(fill in: what you checked, changed or fixed after testing)_

### Scans table and model (`create_scans_table` migration, `app/Models/Scan.php`)
- **AI:** Generated both files with Artisan, chose the columns, and tested the UUID, the JSON column and the blocked fields against PostgreSQL.
- **Me:** _(fill in: what you tried in Tinker, and anything you changed)_

### URL form and validation (`StoreScanRequest`, `ScanController`, `routes/web.php`, `resources/views`, `public/css/app.css`)
- **AI:** Wrote the Form Request, controller, routes, page and styling, then tested 13 valid, invalid and tampered submissions.
- **Me:** _(fill in: what you tested in the browser, and anything you changed)_

### Scanner and SSRF protection (`app/Services/HeaderScanner.php`, `ScanController`, scan list)
- **AI:** Wrote the scanner, including the timeout, the redirect handling and the block on internal addresses. Tested it against real sites, broken sites and 17 internal addresses, with a local server to confirm that nothing reached it.
- **Me:** _(fill in: what you scanned, and anything you changed)_

### Grading (`app/Services/HeaderGrader.php`)
- **AI:** Suggested the points and grade boundaries, explained the trade-offs, wrote the code and tested 15 cases.
- **Me:** Decided that a site without a Content-Security-Policy can't get better than a C. The AI had recommended allowing a B.

### Detail page, tests and README (`scans/show.blade.php`, `tests/`, `phpunit.xml`, `README.md`)
- **AI:** Built the detail page, installed Pest and wrote the tests. Found that the settings in `compose.yaml` made tests use the real database, and fixed it in `phpunit.xml`. Broke the code on purpose in three ways to check that the tests fail. Drafted the README.
- **Me:** _(fill in: what you checked, and anything you changed)_
