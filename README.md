# Library Management System

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-5.7%2B-4479A1?logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

A role-based web application for running a college library: book catalogue and inventory, issuing and returning books, due dates with automatic fine calculation, reservations, renewals, notifications, reports and a built-in help assistant.

Built with **PHP (PDO)**, **MySQL** and plain HTML/CSS, with no framework required.


## Features

**For students**
- Browse and search the catalogue (by title, author, category) with live availability
- Borrow requests, reservations, favourites, and "request a new book"
- *My Books* page with due dates, live fine estimate and renewals (max 2, blocked if someone else has reserved the book)
- Borrowing history, notifications, digital study materials, profile and password change
- Help assistant (offline FAQ, or online AI through OpenRouter) and a study tutor

**For librarians and admins**
- Book catalogue management (categories, ISBN, edition, tags) with per-copy inventory: add copies in bulk, auto-generated accession numbers, mark copies lost or damaged
- **Issue and return books** from the *Manage Issues* screen (filter by active, overdue or returned), inside database transactions, with per-role borrowing limits and a due date
- **Fine calculation:** overdue days × fine per day, set by the admin in *Settings*
- Approve or reject registrations, borrow requests and reservations; create student, faculty or staff accounts directly and activate or deactivate access
- Due-tomorrow and overdue notification generator, announcements
- Reports: most issued books, most active users, busiest days
- Upload digital resources (PDF, PPT, DOC, audio), review contact and feedback messages

## How the core logic works

| Rule | Behaviour |
|---|---|
| Inventory | One row per physical copy in `book_copies`; a book's availability is the count of copies with status `available` |
| Issue | Checks the borrower's active loans against the borrowing limit, checks the copy is free, then inserts the loan, marks the copy `issued` and notifies the student, all in one transaction |
| Due date | Chosen at issue time; the form pre-fills today + *Default Loan Days* from Settings |
| Fine | `max(0, days past due) × fine_per_day`, calculated live while overdue and stored on return |
| Return | Sets the return date and fine, frees the copy and notifies the student, in one transaction |
| Renewal | Up to 2 renewals, only before the due date, and not when another user has a pending or approved reservation |

## Quick start

### Option A: XAMPP / WAMP / LAMP

1. Copy this folder into your web root (`htdocs/library-management-system`).
2. Start Apache and MySQL, then import the database:
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p < database/seed.sql     # optional demo data
   ```
   (or import both files with phpMyAdmin's **Import** tab).
3. Copy `config/local.example.php` to `config/local.php` and adjust the database credentials and URL if yours differ from the defaults.
4. Open <http://localhost/library-management-system>.

### Option B: Docker

```bash
docker compose up --build
```
Then open <http://localhost:8080>. (The Docker setup has not been run in CI. Please open an issue if it fails on your machine.)

### Demo accounts (only if you imported `seed.sql`)

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `Admin@12345` |
| Librarian | `librarian` | `Admin@12345` |
| Student | `riya` / `aman` | `Student@12345` |
| Faculty | `drsingh` | `Student@12345` |

**Change these immediately on any real deployment, or do not import `seed.sql` at all.** See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Configuration

Each setting is read from `config/local.php`, then from an environment variable, then from a default.

| Setting | Default | Purpose |
|---|---|---|
| `LMS_BASE_URL` | `http://localhost/library-management-system` | Public URL of the app (no trailing slash) |
| `DB_HOST` / `DB_NAME` / `DB_USER` / `DB_PASS` | `localhost` / `library_v2` / `root` / *(empty)* | Database connection |
| `OPENROUTER_API_KEY` | *(empty)* | Optional. Enables the online AI assistant; without it the assistant runs in offline FAQ mode |

Fine per day, borrowing limits and the default loan period are changed in the app under **Admin → Settings**.

## Project structure

```
├── admin/            # librarian/admin pages: books & copies, issues, requests, users, reports, settings
├── student/          # student pages: catalogue, my books, history, requests, favourites
├── auth/             # login, logout, registration request
├── ajax/             # chatbot endpoints
├── config/           # config.php, database.php, ai.php, local.example.php
├── includes/         # shared helpers: auth, functions (fine logic), header/footer, AI helpers
├── assets/css/       # styles
├── database/         # schema.sql, seed.sql
├── tests/            # run.php (unit tests), smoke.sh (end-to-end)
├── docs/             # deployment guide, database documentation
└── uploads/          # runtime uploads (not committed)
```

## Documentation

- [Deployment guide](docs/DEPLOYMENT.md): local, Docker, shared hosting and a production checklist
- [Database design](docs/DATABASE.md): ER diagram and table reference
- [Security notes](SECURITY.md): what is protected, remaining limitations and how to report a vulnerability

## Tests

```bash
php tests/run.php                                   # unit tests: fines, CSRF helpers, escaping
BASE=http://localhost:8000 tests/smoke.sh           # end-to-end: every page as admin/student/faculty,
                                                    # issue -> return -> fine, limits, CSRF, login lock-out
```
Both run in CI on every push (see `.github/workflows/ci.yml`). The smoke test needs a running app and a database loaded from `schema.sql` and `seed.sql`.

## Known limitations and roadmap

- Fines are calculated per overdue day with no maximum cap, and there is no payment tracking (fines are recorded, not collected).
- No email notifications; alerts appear in the app only.
- Access to uploaded study material requires a login but is not restricted by course or semester.
- The web UI has no automated browser tests.

## License

Released under the [MIT License](LICENSE).
