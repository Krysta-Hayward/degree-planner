# Degree Planner

[![CI](https://github.com/Krysta-Hayward/degree-planner/actions/workflows/ci.yaml/badge.svg?branch=main)](https://github.com/Krysta-Hayward/degree-planner/actions/workflows/ci.yaml?query=branch%3Amain)

Degree Planner is a web app that helps college students plan their degree and see how far along they are.

Live site: https://degreeplanner.dedsectionslair.net

<img width="536" height="418" alt="image" src="https://github.com/user-attachments/assets/d75d0c16-0aaa-46a1-8e9b-1f57533124bd" />

## Why we built it

A lot of students, especially freshmen, don't know which classes they need or what order to take them in. If you miss a prerequisite, it can push back graduation and cost more money. Degree Planner shows a student what their program needs, makes them take prerequisites first, and keeps track of their credits.

## Who uses it

- **Students** pick a program, record the classes they've finished, plan the ones they still need, and watch their progress.
- **Advisors** look over student plans and leave comments.
- **Administrators** manage courses, prerequisites, programs, terms and users, and see which students are assigned to which advisor.

The [user guide](docs/user-guide.md) walks through each one.

## What it does

- Three kinds of accounts: student, advisor and administrator
- A catalog of courses and programs
- Prerequisites. You can't add a class until its prerequisites are on your plan, and you can't remove a prerequisite while a class that needs it is still planned.
- Students can record completed courses and grades, and those count toward their degree progress
- Degree progress: credits finished out of the total, plus how many requirements are met, in progress and not started
- Advisor review and comments on student plans
- Admin pages for courses, prerequisites, programs, terms, users and advisors (with their assigned students). The last admin can't be deleted or demoted.
- Light and dark mode
- Login rate limit of 5 tries a minute, and a `/health` page

## What it's built with

- PHP 8.3 and Laravel
- SQLite
- Blade templates, with shared pieces in `resources/views/components`
- Pest for tests and Pint for code style
- Docker for running it locally
- GitHub Actions to test and deploy to DreamHost

## Running it locally

You need Git, plus either Docker Desktop or PHP 8.3 and Composer.

```bash
git clone git@github.com:Krysta-Hayward/degree-planner.git
cd degree-planner
cp .env.example .env
cp .env.testing.example .env.testing
composer install
php artisan key:generate
php artisan key:generate --env=testing
touch database/database.sqlite
php artisan migrate
php artisan db:seed
```

On Windows PowerShell, use `New-Item database/database.sqlite -ItemType File` instead of `touch`. The `db:seed` step is optional. It adds demo accounts and sample data.

To run with Docker:

```bash
docker compose up -d --build
```

Then go to http://localhost. The health check is at http://localhost/health. Stop it with `docker compose down`.

<img width="150%" alt="image" src="https://github.com/user-attachments/assets/ab7d120f-8a02-45c3-a818-12eed2e8b7e2" />

To run without Docker, use `php artisan serve` and go to http://localhost:8000.

If Apache is already using port 80 on Linux, stop it first with `sudo systemctl stop apache2`.

### Demo accounts

After `php artisan db:seed` you can log in with these. They're for local use only.

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@example.com | Password123! |
| Advisor | advisor@example.com | Password123! |
| Student | student@example.com | Password123! |

<img width="50%" alt="image" src="https://github.com/user-attachments/assets/6afe97e3-0f0e-4396-91fe-3666bf9d81b9" />

The seeder also makes a bunch of extra students and advisors. The live site has the same student account. Admin and advisor logins for the live site go to the instructor separately.

<img width="50%" alt="image" src="https://github.com/user-attachments/assets/b77aa701-28bc-4326-896c-f86cb0d1469a" />

## Tests

```bash
php artisan test
./vendor/bin/pint --test
```

With Docker, put `docker compose exec test` in front of either command.

## Where things are

```
app/Http/Controllers/   student, advisor and admin controllers
app/Models/             models
app/Policies/           who is allowed to do what
database/migrations/    the schema
database/seeders/       demo data
resources/views/        Blade views (shared pieces in components/)
routes/web.php          all the routes
tests/Feature/          Pest tests
docs/                   documentation
```

More in [docs/architecture.md](docs/architecture.md).

## Deployment

The live site runs on DreamHost. When a pull request is merged into `main`, GitHub Actions (`.github/workflows/ci.yaml`) runs the tests and Pint, then copies the app to the server over SSH with rsync. Nobody has to pull code on the server by hand.

The server has its own `.env` file that isn't in the repo. In production it needs:

```
APP_ENV=production
APP_DEBUG=false
LOG_LEVEL=error
SESSION_SECURE_COOKIE=true
```

After you change `.env` on the server, run `php artisan config:clear && php artisan config:cache`.

The site's web directory has to point at the `public` folder. If it doesn't, files like `.env` and the database could be downloaded. We checked on December 2, 2026, and `/.env`, `/composer.json` and `/database/database.sqlite` all return 404.

## Docs

- [User guide](docs/user-guide.md)
- [Architecture](docs/architecture.md)
- [Release notes](docs/release-notes.md)
- [AI usage](docs/ai-usage.md)
- [Statement of work](docs/statement-of-work.md)
- [Team charter](docs/team-charter.md)
- [Decision records](docs/adr)

## Not included

We decided not to build these:

- Google or Facebook login
- Two-factor authentication
- Password recovery
- Direct messaging
- Push notifications
- A mobile app
- Multiple languages
- Advanced search filters

## Definition of done

A change is done when:

- It meets its acceptance criteria
- Tests pass (`php artisan test`, `vendor/bin/pint --test`)
- A teammate has reviewed and approved the pull request
- CI is passing
- It's merged and deployed
- Any docs it affects are updated

Built by the CIS 272 team at Spokane Community College, Fall 2026.
