# Bugfix Requirements Document

## Introduction

The CampusCollab PHP MVC application contains eight distinct bugs and inconsistencies that collectively prevent the app from running correctly on a fresh XAMPP install. These range from fatal PHP errors caused by dead router code and missing `require_once` statements, to schema mismatches between the SQL schema, PHP models, and README, to security gaps (no CSRF protection, unvalidated status input), to architectural violations (controller logic inside a model), to ambiguous database configuration caused by duplicate database files. This document captures the defective behaviors, the correct behaviors that must replace them, and the existing behaviors that must be preserved without regression.

---

## Bug Analysis

### Current Behavior (Defect)

**Bug 1 – Schema mismatch across three versions**

1.1 WHEN the application inserts a new user THEN the system uses `users.name`, `users.password`, and `users.skills` columns in `User.php` and `AuthController.php`, but `init_db.sql` defines `users.full_name` and `users.password_hash` with no `skills` or `name` column, causing every INSERT and SELECT on the users table to fail with an unknown-column error.

1.2 WHEN the application creates or reads a project THEN the system references `projects.user_id` and `projects.required_roles` in `Project.php` and `ProjectController.php`, but `init_db.sql` defines `projects.owner_id` with no `required_roles` or `user_id` column, causing every project INSERT and SELECT to fail.

1.3 WHEN the application reads or writes collaboration records THEN the system queries the `collaborations` table in `Collaboration.php`, but `init_db.sql` defines an `applications` table instead, causing every collaboration query to fail with a table-not-found error.

1.4 WHEN `getRecommendedProjects()` in `Project.php` is called THEN the system references `u.full_name` and `p.owner_id` (matching the SQL schema) while the rest of `Project.php` uses `u.name` and `p.user_id`, creating an internal inconsistency within the same file.

**Bug 2 – Dead code in `public/index.php` causes fatal errors**

2.1 WHEN any page is loaded THEN the system executes dead code after the controller dispatch block that attempts to instantiate `new Project($dbConnection)` and `new ProjectController($projectModel)` without any `require_once` for those classes, causing a fatal "Class not found" error on every request.

2.2 WHEN the dead code block in `public/index.php` runs THEN the system references `$dbConnection`, a variable that is never defined anywhere in the file, causing an "Undefined variable" fatal error.

**Bug 3 – Controller logic inside the `Project` model**

3.1 WHEN `Project::verifyMilestone()` is called THEN the system directly reads `$_POST`, checks `$_SESSION`, and calls `header()` from inside a model class, violating MVC separation and making the model untestable in isolation.

3.2 WHEN `Project::addFeedback()` is called THEN the system directly reads `$_POST`, checks `$_SESSION`, and calls `header()` from inside a model class, violating MVC separation and making the model untestable in isolation.

3.3 WHEN `Project::verifyMilestone()` calls `$this->projectModel->verifyMilestone()` THEN the system references `$this->projectModel`, a property that does not exist on the `Project` model, causing a fatal "Call to a member function on null" error.

**Bug 4 – Column name inconsistency between `AuthController` and the database**

4.1 WHEN a user logs in successfully THEN the system stores `$user->name` in `$_SESSION['user_name']`, but the `init_db.sql` schema defines the column as `full_name`, so `$user->name` is always null and the session stores no display name.

**Bug 5 – No CSRF protection on POST forms**

5.1 WHEN any POST form (login, register, create project, edit project, apply, update status) is submitted THEN the system processes the request without verifying a CSRF token, allowing cross-site request forgery attacks against any authenticated user.

**Bug 6 – Unvalidated status input in `CollabController::update_status`**

6.1 WHEN `CollabController::update_status($id, $status)` is called THEN the system passes `$status` directly from the URL segment into the database UPDATE query with no whitelist validation, allowing arbitrary strings to be written to the `status` column.

**Bug 7 – Two conflicting database configuration files**

7.1 WHEN `core/Database.php` initialises the PDO connection THEN the system requires `../config/database.php` (lowercase), but the actual file on disk is `config/Database.php` (uppercase), which fails on case-sensitive file systems and is ambiguous on case-insensitive ones.

7.2 WHEN `config/db.php` is present alongside `config/Database.php` THEN the system has two separate database configuration files that define different database names (`campus_collab` vs `campus_collab_db`) and different connection styles (constants vs variables), creating confusion about which file is authoritative.

**Bug 8 – `showPublic` uses a relative `include` instead of the `view()` helper**

8.1 WHEN `ProjectController::showPublic()` renders the public showcase page THEN the system uses `include 'views/projects/public_showcase.php'` with a relative path instead of `$this->view()`, causing the include to fail with a "No such file or directory" error when the working directory is not `public/`.

---

### Expected Behavior (Correct)

**Bug 1 – Schema mismatch**

2.1 WHEN the application inserts or selects a user THEN the system SHALL use `full_name` and `password_hash` column names consistently across `init_db.sql`, `User.php`, and `AuthController.php`.

2.2 WHEN the application creates or reads a project THEN the system SHALL use `owner_id` as the foreign key column consistently across `init_db.sql`, `Project.php`, and `ProjectController.php`, and SHALL replace the `required_roles` text column with the `project_skills` join table defined in `init_db.sql`.

2.3 WHEN the application reads or writes collaboration/application records THEN the system SHALL use the `applications` table name and its columns (`applicant_id`, `message`, `status`) consistently across `init_db.sql`, `Collaboration.php` (renamed or updated), and `CollabController.php`.

2.4 WHEN any query in `Project.php` references the user's display name THEN the system SHALL use `u.full_name` consistently throughout the file.

**Bug 2 – Dead code in router**

2.5 WHEN any page is loaded THEN the system SHALL NOT execute any code after the `call_user_func_array` dispatch block; the dead showcase routing block SHALL be removed entirely.

**Bug 3 – Controller logic in model**

2.6 WHEN milestone verification is triggered THEN the system SHALL handle `$_POST` reading, `$_SESSION` checking, and `header()` redirects inside a dedicated controller method, not inside the `Project` model.

2.7 WHEN advisor feedback is submitted THEN the system SHALL handle `$_POST` reading, `$_SESSION` checking, and `header()` redirects inside a dedicated controller method, not inside the `Project` model.

2.8 WHEN the `Project` model needs to update a milestone or store feedback THEN the system SHALL expose pure data-access methods that accept parameters and return results, with no HTTP or session side-effects.

**Bug 4 – Session column name**

2.9 WHEN a user logs in successfully THEN the system SHALL store `$user->full_name` in `$_SESSION['user_name']` so the session always contains the correct display name.

**Bug 5 – CSRF protection**

2.10 WHEN any POST form is rendered THEN the system SHALL include a hidden CSRF token field generated from a cryptographically random per-session value.

2.11 WHEN any POST request is received THEN the system SHALL validate the submitted CSRF token against the session-stored token and reject the request with a 403 response if they do not match.

**Bug 6 – Status whitelist validation**

2.12 WHEN `CollabController::update_status($id, $status)` is called THEN the system SHALL validate `$status` against an explicit whitelist of allowed values (`Pending`, `Accepted`, `Rejected`) and SHALL reject the request with a 400 response if the value is not in the whitelist.

**Bug 7 – Database configuration**

2.13 WHEN `core/Database.php` loads its configuration THEN the system SHALL require exactly one authoritative configuration file (`config/Database.php`) that defines `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME` constants pointing to the `campus_collab` database.

2.14 WHEN the project is set up on a fresh XAMPP install THEN the system SHALL have only one database configuration file in use; `config/db.php` SHALL be removed or clearly marked as unused/legacy.

**Bug 8 – Relative include in `showPublic`**

2.15 WHEN `ProjectController::showPublic()` renders the public showcase page THEN the system SHALL use `$this->view('projects/public_showcase', $data)` so the view is resolved via the `APPROOT`-based path in `Controller::view()`, working correctly regardless of the current working directory.

---

### Unchanged Behavior (Regression Prevention)

3.1 WHEN a user with valid credentials submits the login form THEN the system SHALL CONTINUE TO authenticate the user, create a session, and redirect to the project dashboard.

3.2 WHEN a new user submits the registration form with a unique email THEN the system SHALL CONTINUE TO hash the password and insert the new user record.

3.3 WHEN an authenticated user creates a project THEN the system SHALL CONTINUE TO insert the project record and redirect to the dashboard.

3.4 WHEN an authenticated project owner edits their project THEN the system SHALL CONTINUE TO update the project record and redirect to the dashboard.

3.5 WHEN an authenticated project owner deletes their project THEN the system SHALL CONTINUE TO delete the project record and redirect to the dashboard.

3.6 WHEN a visitor browses the project explore page THEN the system SHALL CONTINUE TO display all projects without requiring authentication.

3.7 WHEN an authenticated user applies to collaborate on a project THEN the system SHALL CONTINUE TO insert the application record and redirect to the project detail page.

3.8 WHEN a project owner views applications for their project THEN the system SHALL CONTINUE TO display the list of applicants.

3.9 WHEN the router receives a URL matching a valid controller and action THEN the system SHALL CONTINUE TO dispatch to the correct controller method with the correct URL parameters.

3.10 WHEN a user logs out THEN the system SHALL CONTINUE TO destroy the session and redirect to the login page.

3.11 WHEN `core/Database.php` creates the PDO singleton THEN the system SHALL CONTINUE TO return the same connection instance on subsequent calls within the same request.
