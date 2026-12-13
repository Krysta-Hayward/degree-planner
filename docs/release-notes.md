# Release Notes

## v1.0.0

First full release of Degree Planner. The live site is at https://degreeplanner.dedsectionslair.net.

### What's in it

**For students**
- Pick a degree program and see what it requires
- Record classes you've already finished, with grades
- Build a program map of the classes you plan to take
- Prerequisites are enforced. A class can't be added until its prerequisites are on your plan, and a prerequisite can't be removed while a class that needs it is still planned
- Degree progress: credits finished out of the total, plus how many requirements are met, in progress and not started
- Browse the course catalog, even before picking a program

**For advisors**
- Look over student plans
- Leave comments and update the review status

**For administrators**
- Manage courses, prerequisites, programs, terms and users
- See advisors and the students assigned to them
- Protections so the last admin can't be deleted or demoted, and admins can't delete themselves

**For everyone**
- Student, advisor and administrator accounts with role-based access
- Light and dark mode
- A `/health` page that checks the app and the database

### Sprint 5 changes

Advisor review:
- Students submit their program map for review. It's locked while the advisor looks at it
- Advisors leave comments on a quarter or on the whole plan, then request changes or approve
- Requesting changes reopens the map. Approving locks it and shows who approved it and when
- A Needs Attention page for plans missing required courses or prerequisites
- Admins assign students to advisors

Planning and enrollment:
- Move a planned class to another quarter, with the prerequisite order still enforced
- Enroll in classes from the Classes page, with checks for time conflicts and duplicate enrollment
- Terms are listed in calendar order (winter, spring, summer, fall)

Hardening and cleanup before release:
- Login is limited to 5 tries a minute
- The production server runs with debug off, the `production` environment and secure session cookies
- Checked that `.env`, `composer.json` and the database file can't be downloaded from the live site (all return 404)
- Seeding no longer creates random admin accounts. Generated users are students by default
- Removed leftover files and placeholder tests
- Rewrote the README and added a user guide

### Known issues

These are things we know about and didn't fix in this release.

- **One test fails on a seeded database.** "a student with no program still sees the course catalog" fails if the database already has more than 10 courses, because the catalog is paginated and the test's course lands on page two. It passes on a fresh database, and CI uses one. To run the full suite cleanly, run `php artisan migrate:fresh` first.
- **Advisor counts can disagree.** The admin dashboard and the Advisors page count advisors in slightly different ways, so the numbers don't always match.
- **Admin pages use a different header and navigation than the rest of the site.** An admin sees both on the same page. A consolidated layout is planned.
- **Students enter their own completed courses and grades.** Nothing checks them, and they count toward degree progress.
- **Deploy workflow:** still turns off SSH host key checking for rsync, and doesn't pin its actions or limit its permissions. These don't affect how the app behaves.

### Not included

We decided not to build these:
- Google or Facebook login
- Two-factor authentication
- Password recovery
- Direct messaging
- Push notifications
- A mobile app
- Multiple languages
- Advanced search filters

### Running it

See the [README](../README.md) for setup, tests and deployment, and the [user guide](user-guide.md) for how to use the app.
