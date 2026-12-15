# Architecture
[![Architecture diagram of krysta-hayward/degree-planner](https://gitdiagram.com/krysta-hayward/degree-planner/diagram.png)](https://gitdiagram.com/krysta-hayward/degree-planner?utm_source=readme&utm_medium=picture)

## 1. System Overview

Degree Planner is a Laravel web application that helps college students organize their degree requirements, track completed courses, and plan future quarters.

The application has three user roles:

- **Students:** Select a degree program, record completed courses, build a program map, and track degree progress.
- **Advisors:** Review assigned students' program maps, leave comments, and approve plans or request changes.
- **Administrators:** Manage users, advisor/student assignments, courses, prerequisites, programs, terms, and classroom sections.

The application uses a traditional server-rendered architecture. Laravel handles routing, authentication, authorization, database operations, and application logic. Blade templates display the pages to users.

## 2. Major Components

### Routes

**Location:** `routes/`

Routes determine which controller handles each request.

Routes are separated by user role:

- `web.php`: Home page, authentication, public pages, and shared routes.
- `student.php`: Student dashboard, program selection, completed courses, and program map actions.
- `advisor.php`: Advisor dashboard, student lists, program map reviews, and comments.
- `admin.php`: Administrative management pages.

Routes use authentication middleware and role-specific middleware to prevent unauthorized access.

### Controllers

**Location:** `app/Http/Controllers/`

Controllers receive requests, validate input, coordinate application logic, and return views or redirects.

Controllers are organized by responsibility:

- `Student/`: Student dashboard, program selection, planning, completed courses, and enrollment.
- `Advisor/`: Advisor dashboard, assigned students, program reviews, comments, and attention notifications.
- `Admin/`: User management, courses, prerequisites, programs, terms, classrooms, advisors, and administrative dashboards.

Other controllers handle authentication and public course, program, prerequisite, term, and classroom information.

### Models

**Location:** `app/Models/`

Models represent database tables and define relationships between application data.

Important models include:

| Model | Responsibility |
|---|---|
| `User` | Accounts, roles, advisor assignments, and student records |
| `Program` | Degree programs and their required courses |
| `Course` | Course information and prerequisite relationships |
| `Course_Prerequisite` | Connections between courses and their prerequisites |
| `Term` | Academic quarters and years |
| `Term_Course` | Courses offered during specific terms |
| `Plan` | Courses a student places on their program map |
| `ProgramMap` | Student plan status and advisor review information |
| `PlanComment` | Comments associated with a program map |
| `History` | Previously completed courses and grades |
| `Enroll` | Student enrollment records |
| `Classroom` | Individual class sections and scheduling information |

Models use Eloquent relationships to connect related records.

### Services and Support Classes

**Locations:** `app/Services/` and `app/Support/`

These classes contain application rules that are shared across controllers.

- `PlanRules`: Checks prerequisites, planned courses, completed courses, quarter ordering, and program map editing restrictions.
- `DegreeProgress`: Calculates completed credits and requirement statuses.
- `ScheduleConflicts`: Identifies potential scheduling conflicts between planned courses.
- `Quarter`: Provides academic quarter ordering and comparison.
- `GradeScale`: Defines grade-related rules, including the minimum passing GPA.

Keeping these rules outside individual controllers makes them easier to reuse and test.

### Views and Components

**Location:** `resources/views/`

The application uses Laravel Blade templates to render its interface.

Views are organized around the different user roles and application pages.

Shared interface elements are stored in:

`resources/views/components/`

Examples include page headers, tables, pagination, alerts, and plan status indicators.

When updating the interface, check whether an existing shared component can be reused before creating another one.

### Database

**Location:** `database/`

The application uses SQLite.

Database structure is managed through Laravel migrations, while seeders provide demonstration accounts and sample data.

The database stores user accounts, programs, courses, prerequisites, academic terms, student plans, grades, enrollments, and advisor assignments.

## 3. Important Database Relationships

Understanding these relationships is especially important before changing application logic.

### Users and Advisors

The `users` table stores all three account types. A user's `role` determines which parts of the application they can access.

The `advisor_students` pivot table connects advisors and students.

- One advisor can have multiple assigned students.
- A student can have one assigned advisor.
- The `User` model defines both `advisor()` and `students()` relationships.

### Programs and Courses

Programs and courses have a many-to-many relationship through `program_courses`.

The pivot table contains:

- `program`: The associated program ID.
- `course`: The associated course ID.
- `requirement_group`: The requirement category for that course.

A program can contain multiple courses, and a course can belong to multiple programs.

The `Program` model defines this relationship through `courses()`.

### Courses and Prerequisites

Courses can require other courses to be completed or planned first.

The `course_prerequisites` table connects a course to its prerequisite courses.

The `Course` model provides relationships for both prerequisites and courses that depend on a particular prerequisite.

### Terms and Course Offerings

The `terms` table stores academic quarters using separate `quarter` and `year` columns.

The `term_courses` table connects courses to the terms in which they are offered.

This allows the same course to be offered in multiple quarters.

The `Term_Course` model connects a course offering to its course and term.

### Students and Program Maps

The `plans` table stores courses that students have placed on their program maps.

Important relationships:

- `plans.student` references `users.id`.
- `plans.class` references `term_courses.id`.

This means a plan entry points to a specific course offering in a specific quarter, rather than directly to a course or term.

The `program_maps` table stores the overall review status for a student's plan. The `plan_comments` table stores comments associated with that map.

### Completed Courses

The `histories` table stores courses students have already completed and their grades.

Completed courses are used when calculating degree progress and determining whether prerequisites have been satisfied.

## 4. Data Flow and Important Workflows

### Student Degree Planning

1. A student logs in.
2. Student middleware verifies the account has the student role.
3. The dashboard controller retrieves the student's program, courses, completed courses, and planned courses.
4. The application identifies the courses required by the selected program.
5. `DegreeProgress` calculates completed credits and requirement statuses.
6. The Blade view displays the student's progress and program map.

### Adding a Course to a Program Map

1. The student selects a course and academic quarter.
2. The student plan controller receives the request.
3. `PlanRules` checks whether the program map can be edited.
4. The application checks program requirements and prerequisite rules.
5. The application verifies that prerequisites are completed or planned in an earlier quarter.
6. If the request is valid, a record is created in `plans`.
7. The dashboard updates to display the planned course.

Removing a prerequisite is also restricted when another planned course depends on it.

### Advisor Review

1. A student submits their program map.
2. The program map status changes from `draft` to `submitted`.
3. The assigned advisor can view the submitted map.
4. The advisor reviews the student's planned courses.
5. The advisor can leave comments, approve the map, or request changes.
6. The application records the review status, reviewer, and review timestamp.

The student can make changes again when the advisor requests changes.

### Degree Progress Calculation

The `DegreeProgress` service evaluates each required course using three statuses:

- `met`: The student has completed the course with a passing grade.
- `in_progress`: The course is included in the student's program map.
- `not_started`: The student has neither completed nor planned the course.

Completed credits are calculated from courses marked as `met`.

The current passing GPA threshold is 2.0.

## 5. Architectural Decision Records (ADRs)

The project has four documented architectural decisions in `docs/adr/`.

| ADR | Decision | Reason |
|---|---|---|
| 0001 | PHP and Laravel | Team familiarity and Laravel's full-stack capabilities |
| 0002 | SQLite | Lightweight, simple setup and Laravel integration |
| 0003 | Pest | Simpler testing syntax and Laravel integration |
| 0004 | DreamHost | Existing team familiarity with the hosting platform |

### ADR 0001: Web Framework

**Decision:** PHP with Laravel.

Laravel was selected because multiple team members were already comfortable with PHP and Laravel provides routing, authentication, database management, and templating in one framework.

The alternative considered was React.

### ADR 0002: Database

**Decision:** SQLite.

SQLite was selected because it is lightweight, easy to configure, and does not require a separate database server.

MySQL, PostgreSQL, and MongoDB were considered alternatives.

The tradeoff is that larger database systems provide additional scalability and features.

### ADR 0003: Testing Framework

**Decision:** Pest.

Pest was selected because it integrates with Laravel and provides simpler testing syntax with less boilerplate.

The main tradeoff is that developers unfamiliar with Pest may need time to learn its syntax.

### ADR 0004: Deployment Platform

**Decision:** DreamHost.

DreamHost was selected because the team already had experience using the platform.

The application is deployed through GitHub Actions rather than manually copying files to the server.

## 7. Development and Testing

### Technology Stack

- PHP 8.3
- Laravel
- SQLite
- Blade
- Pest
- Laravel Pint
- Docker
- GitHub Actions
- DreamHost

### Running Tests

Run the test suite using:

```bash
php artisan test
```

Check code formatting using:

```bash
./vendor/bin/pint --test
```

The project uses Pest feature tests and SQLite for testing.

Tests use `database/database.sqlite`. CI uses a fresh database.

### Development Workflow

The project uses GitHub for version control and pull request reviews.

The general workflow is:

1. Create a feature branch.
2. Make the requested changes.
3. Run relevant tests.
4. Open a pull request targeting `develop`.
5. Have another team member review the changes.
6. Merge after approval and successful checks.
7. Merge `develop` into `main` through the release process.

The `main` branch is protected.

### Deployment

The production application is hosted on DreamHost.

When changes are merged into `main`, GitHub Actions runs the CI workflow, executes tests and Pint, and deploys the application to DreamHost over SSH using rsync.

Production environment settings are stored separately on the server and should never be committed to GitHub.

## 7. Important Things New Developers Should Know

Before making changes, keep the following in mind.

### Follow Existing Relationships

Use Eloquent models and relationships when working with application data.

For example, use the `Program` model's `courses()` relationship when retrieving a program's required courses instead of manually recreating the relationship in multiple controllers.

### Understand Term and Course Relationships

A `Plan` references a `Term_Course` record through `plans.class`.

Do not assume that `plans.class` directly references `terms.id` or `courses.id`.

When working with planned courses, follow the relationship through `term_courses`.

### Preserve Prerequisite Rules

Prerequisite validation is important to the degree planning process.

Before changing course planning behavior, review `PlanRules` and the relevant student plan controller methods.

Make sure prerequisites cannot be bypassed when adding, moving, or removing courses.

### Preserve Program Map Status Rules

Program maps have four statuses:

- `draft`
- `submitted`
- `approved`
- `changes_requested`

Students can edit maps in `draft` and `changes_requested` states.

Submitted and approved maps are locked.

Changes to these rules should be consistent across student and advisor functionality.

### Be Careful With Database Changes

Use migrations when changing the database structure.

Do not assume that older column names or relationships are still present. For example:

- Terms store `quarter` and `year` separately.
- Programs and courses are connected through `program_courses`.
- Course offerings are stored in `term_courses`.

Check the current migrations and models before writing queries.

### Keep Authorization in Mind

Authentication determines whether someone is logged in. Authorization determines whether they are allowed to perform a particular action.

Role-specific middleware protects student, advisor, and administrator routes.

Controllers and policies must also protect individual records. Students must not be able to modify another student's plan, and advisors must only access students assigned to them.

### Keep Changes Focused

When updating application behavior, avoid unnecessarily changing unrelated controllers, models, or views.

Keep business rules in their existing service or support classes when possible, and reuse existing Blade components.

### Update Tests and Documentation

When changing functionality:

- Update or add relevant Pest tests.
- Run the test suite.
- Run Pint.
- Update documentation if the change affects how the application works.

---

## 8. Useful Files for New Developers

| File or Folder | Purpose |
|---|---|
| `routes/web.php` | Main application routes |
| `routes/student.php` | Student routes |
| `routes/advisor.php` | Advisor routes |
| `routes/admin.php` | Admin routes |
| `app/Models/` | Database models and relationships |
| `app/Http/Controllers/` | Request handling |
| `app/Http/Middleware/` | Role-based access |
| `app/Policies/` | Authorization rules |
| `app/Services/` | Shared application logic |
| `app/Support/` | Shared support classes |
| `resources/views/` | Blade templates |
| `resources/views/components/` | Reusable UI components |
| `database/migrations/` | Database structure |
| `database/seeders/` | Sample data |
| `tests/Feature/` | Application feature tests |
| `docs/adr/` | Architectural decision records |
| `.github/workflows/ci.yaml` | Testing and deployment workflow |

For setup instructions, demo accounts, and deployment details, see the [README](../README.md).

For instructions on using the application, see the [User Guide](user-guide.md).
