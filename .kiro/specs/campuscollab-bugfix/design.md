# CampusCollab Bugfix Design

## Overview

CampusCollab is a PHP MVC application that fails to run on a fresh XAMPP install due to eight
distinct bugs. The bugs span four categories: schema mismatches between `init_db.sql` and the PHP
layer, dead router code that causes fatal errors on every request, controller logic embedded inside
a model, and security gaps (no CSRF protection, unvalidated status input). Two additional issues
are a duplicate database configuration file and a relative `include` path that breaks the public
showcase view.

The fix strategy is to make `init_db.sql` the single source of truth for all column and table
names, remove the dead routing block from `public/index.php`, extract HTTP/session logic from
`Project.php` into `ProjectController.php`, add CSRF token generation and validation, whitelist
the `status` parameter in `CollabController`, consolidate database configuration to one file, and
replace the relative `include` with `$this->view()`.

All existing user-facing flows (login, register, create/edit/delete project, apply, manage
applications, logout) must continue to work without regression.

---

## Glossary

- **Bug_Condition (C)**: A predicate over an input or code path that identifies when defective
  behaviour is triggered.
- **Property (P)**: The desired correct behaviour that must hold for every input satisfying C.
- **Preservation**: Existing correct behaviour for inputs that do NOT satisfy C; must be unchanged
  by the fix.
- **`init_db.sql`**: The authoritative SQL schema in `setup/init_db.sql`; defines the canonical
  column and table names.
- **`User.php`**: The user model at `models/User.php`; handles INSERT/SELECT on the `users` table.
- **`Project.php`**: The project model at `models/Project.php`; handles all project-related
  queries and currently contains misplaced controller logic.
- **`Collaboration.php`**: The collaboration model at `models/Collaboration.php`; queries the
  wrong table name (`collaborations` instead of `applications`).
- **`AuthController.php`**: The authentication controller at `controllers/AuthController.php`.
- **`CollabController.php`**: The collaboration controller at `controllers/CollabController.php`.
- **`ProjectController.php`**: The project controller at `controllers/ProjectController.php`.
- **`core/Database.php`**: The PDO singleton at `core/Database.php`; requires a config file by
  the wrong case-sensitive path.
- **`config/Database.php`**: The authoritative database constants file.
- **`config/db.php`**: The legacy/duplicate database configuration file that must be removed from
  active use.

---

## Bug Details

### Bug 1 – Schema Mismatch Across Three Versions

The PHP layer and the SQL schema use different column and table names, so every INSERT and SELECT
fails with an unknown-column or table-not-found error.

**Formal Specification:**

```
FUNCTION isBugCondition_Schema(query)
  INPUT: query of type SQLStatement
  OUTPUT: boolean

  RETURN (query references 'users.name'        AND schema defines 'users.full_name')
      OR (query references 'users.password'     AND schema defines 'users.password_hash')
      OR (query references 'users.skills'       AND schema has no 'skills' column on users)
      OR (query references 'projects.user_id'   AND schema defines 'projects.owner_id')
      OR (query references 'projects.required_roles' AND schema has no such column)
      OR (query references table 'collaborations' AND schema defines table 'applications')
      OR (query references 'applications.user_id' AND schema defines 'applications.applicant_id')
      OR (query references 'applications.role'    AND schema defines 'applications.message')
END FUNCTION
```

**Concrete Examples:**

- `User::register()` executes `INSERT INTO users (name, email, password, skills) …` — the schema
  has `full_name`, `password_hash`, and no `skills` column → unknown-column SQL error.
- `Project::create()` executes `INSERT INTO projects (user_id, …, required_roles) …` — the schema
  has `owner_id` and no `required_roles` column → unknown-column SQL error.
- `Collaboration::apply()` executes `INSERT INTO collaborations …` — the schema defines
  `applications` → table-not-found SQL error.
- `Project::getRecommendedProjects()` uses `u.full_name` and `p.owner_id` (correct), while the
  rest of `Project.php` uses `u.name` and `p.user_id` (incorrect) — internal inconsistency.

---

### Bug 2 – Dead Code in `public/index.php` Causes Fatal Errors

After the `call_user_func_array` dispatch block, unreachable code attempts to instantiate
`Project` and `ProjectController` without `require_once`, and references `$dbConnection` which is
never defined.

**Formal Specification:**

```
FUNCTION isBugCondition_DeadCode(request)
  INPUT: request of type HTTPRequest
  OUTPUT: boolean

  // The dead block executes on every request because there is no exit/return
  // after call_user_func_array in the else-branch path.
  RETURN PHP execution reaches line after call_user_func_array block
         AND 'Project' class is not loaded
         AND '$dbConnection' is not defined
END FUNCTION
```

**Concrete Examples:**

- Any valid URL (e.g., `/?url=auth/login`) dispatches correctly then falls through to the dead
  block → fatal "Class 'Project' not found".
- Any valid URL also triggers "Undefined variable: dbConnection" notice/fatal.

---

### Bug 3 – Controller Logic Inside the `Project` Model

`Project::verifyMilestone()` and `Project::addFeedback()` read `$_POST`, check `$_SESSION`, call
`header()`, and reference `$this->projectModel` (a property that does not exist on the model),
causing a fatal "Call to a member function on null" error.

**Formal Specification:**

```
FUNCTION isBugCondition_MVCViolation(call)
  INPUT: call of type MethodCall
  OUTPUT: boolean

  RETURN call.class == 'Project'
         AND call.method IN ['verifyMilestone', 'addFeedback']
         AND (call accesses $_POST OR call accesses $_SESSION OR call invokes header())
         AND call references $this->projectModel  // property does not exist
END FUNCTION
```

**Concrete Examples:**

- Calling `$projectModel->verifyMilestone()` from any context → fatal "Call to a member function
  verifyMilestone() on null" because `$this->projectModel` is null.
- The model cannot be unit-tested in isolation because it depends on global superglobals.

---

### Bug 4 – Column Name Inconsistency in `AuthController`

`AuthController::login()` stores `$user->name` in the session, but the schema column is
`full_name`, so `$user->name` is always `null`.

**Formal Specification:**

```
FUNCTION isBugCondition_SessionName(loginResult)
  INPUT: loginResult of type UserObject (PDO fetch result)
  OUTPUT: boolean

  RETURN loginResult.name IS NULL          // column 'name' does not exist in schema
         AND loginResult.full_name IS NOT NULL
         AND $_SESSION['user_name'] is set from loginResult.name
END FUNCTION
```

**Concrete Example:**

- User logs in successfully → `$_SESSION['user_name']` is set to `null` → display name is blank
  everywhere in the UI.

---

### Bug 5 – No CSRF Protection on POST Forms

All POST endpoints process requests without verifying a CSRF token.

**Formal Specification:**

```
FUNCTION isBugCondition_CSRF(request)
  INPUT: request of type HTTPRequest
  OUTPUT: boolean

  RETURN request.method == 'POST'
         AND request does not contain valid CSRF token
         AND server processes the request anyway
END FUNCTION
```

**Concrete Example:**

- An attacker hosts a page with a hidden form targeting `/?url=project/create`; an authenticated
  user visits it → project is created on their behalf without consent.

---

### Bug 6 – Unvalidated Status Input in `CollabController::update_status`

`$status` is taken directly from the URL segment and written to the database with no whitelist
check.

**Formal Specification:**

```
FUNCTION isBugCondition_StatusInput(status)
  INPUT: status of type string (from URL segment)
  OUTPUT: boolean

  RETURN status NOT IN ['Pending', 'Accepted', 'Rejected']
         AND status is passed directly to UPDATE query
END FUNCTION
```

**Concrete Example:**

- `GET /?url=collab/update_status/5/DROP TABLE applications--` → arbitrary string written to
  `status` column (SQL injection risk mitigated by PDO, but arbitrary data still stored).

---

### Bug 7 – Two Conflicting Database Configuration Files

`core/Database.php` requires `../config/database.php` (lowercase `d`), but the file on disk is
`config/Database.php` (uppercase `D`). A second file `config/db.php` uses a different database
name and connection style.

**Formal Specification:**

```
FUNCTION isBugCondition_DBConfig(environment)
  INPUT: environment of type ServerEnvironment
  OUTPUT: boolean

  RETURN (environment.filesystem == 'case-sensitive'
          AND require path '../config/database.php' != actual file 'config/Database.php')
      OR (two config files exist with different DB_NAME values)
END FUNCTION
```

**Concrete Example:**

- On Linux/macOS XAMPP: `require_once '../config/database.php'` → "No such file or directory"
  fatal error.
- On Windows XAMPP: silently loads `config/Database.php` (DB: `campus_collab`) while
  `config/db.php` points to `campus_collab_db` — ambiguous which is authoritative.

---

### Bug 8 – `showPublic` Uses a Relative `include` Instead of `$this->view()`

`ProjectController::showPublic()` uses `include 'views/projects/public_showcase.php'` with a
relative path.

**Formal Specification:**

```
FUNCTION isBugCondition_RelativeInclude(cwd)
  INPUT: cwd of type string (current working directory at runtime)
  OUTPUT: boolean

  RETURN cwd != APPROOT . '/public'
         AND include path is relative ('views/projects/public_showcase.php')
         AND file_exists(cwd . '/views/projects/public_showcase.php') == false
END FUNCTION
```

**Concrete Example:**

- Apache sets `cwd` to the project root, not `public/` → `include 'views/…'` resolves to
  `CampusCollab/views/…` which does not exist relative to `cwd` → "No such file or directory".

---

## Expected Behavior

### Preservation Requirements

**Unchanged Behaviors:**

- A user with valid credentials can log in, receive a session, and be redirected to the dashboard.
- A new user can register with a unique email; the password is hashed and the record is inserted.
- An authenticated user can create, edit, and delete their own projects.
- An authenticated user can apply to collaborate on a project.
- A project owner can view and manage applications for their projects.
- The router continues to dispatch any valid `controller/action/params` URL to the correct method.
- The PDO singleton in `core/Database.php` continues to return the same connection instance within
  a request.
- A user can log out and have their session destroyed.
- The explore page displays all projects without requiring authentication.

**Scope:**

All inputs that do NOT satisfy any of the eight bug conditions above must be completely unaffected
by the fix. This includes:

- All GET requests that do not trigger the dead routing block.
- All authenticated flows that currently work once the schema is aligned.
- The `Controller::view()` helper for all views other than `public_showcase`.
- The `core/Database.php` singleton behaviour after the `require_once` path is corrected.

---

## Hypothesized Root Cause

### Bug 1 – Schema Mismatch

The SQL schema (`init_db.sql`) was written or updated independently of the PHP models. The PHP
layer was likely written first (or copied from a template) using generic column names (`name`,
`password`, `user_id`, `required_roles`, `collaborations`), and the SQL schema was later revised
to use more descriptive names (`full_name`, `password_hash`, `owner_id`, `project_skills`,
`applications`) without updating the PHP files to match.

### Bug 2 – Dead Code in Router

A developer added a secondary routing snippet (likely copied from documentation or another
project) below the main dispatch block without realising that the main block already handles all
routing. The snippet was never removed and lacks the `require_once` statements and variable
definitions it needs.

### Bug 3 – Controller Logic in Model

The `verifyMilestone` and `addFeedback` methods were added to `Project.php` by a developer who
confused the model file with a controller. The methods also call `$this->projectModel->…` as if
`Project` were a controller holding a model reference, which it is not.

### Bug 4 – Session Column Name

`AuthController::login()` was written before the schema was finalised. When the schema column was
renamed from `name` to `full_name`, the controller was not updated.

### Bug 5 – No CSRF Protection

CSRF protection was never implemented; the forms were built without it and no middleware or base
controller method was added to enforce token validation.

### Bug 6 – Unvalidated Status Input

`CollabController::update_status` passes the URL segment directly to the model without any
sanitisation, likely because the developer assumed only the UI would call this endpoint.

### Bug 7 – Duplicate DB Config

Two developers (or two phases of development) created separate database configuration files.
`core/Database.php` was written to load `config/database.php` (lowercase), but the actual file
was saved as `config/Database.php` (uppercase). The legacy `config/db.php` was never removed.

### Bug 8 – Relative Include

`ProjectController::showPublic()` was added using a bare `include` path rather than the
`$this->view()` helper that the rest of the codebase uses, making it sensitive to the working
directory.

---

## Correctness Properties

Property 1: Bug Condition – Schema Alignment

_For any_ SQL query executed by `User.php`, `Project.php`, `Collaboration.php`, or
`AuthController.php` where the query references a column or table name that previously mismatched
`init_db.sql` (isBugCondition_Schema returns true), the fixed code SHALL use the canonical names
defined in `init_db.sql` (`full_name`, `password_hash`, `owner_id`, `applications`,
`applicant_id`, `message`) so that the query executes without an unknown-column or
table-not-found error.

**Validates: Requirements 2.1, 2.2, 2.3, 2.4**

Property 2: Bug Condition – No Fatal Errors from Dead Router Code

_For any_ HTTP request where the router successfully dispatches to a controller action
(isBugCondition_DeadCode returns true for the dead block), the fixed `public/index.php` SHALL
terminate execution after `call_user_func_array` and SHALL NOT execute any code that references
undefined classes or variables, so that no fatal PHP error is raised.

**Validates: Requirements 2.5**

Property 3: Bug Condition – MVC Separation

_For any_ call to milestone verification or advisor feedback submission
(isBugCondition_MVCViolation returns true), the fixed code SHALL handle `$_POST` reading,
`$_SESSION` checking, and `header()` redirects inside `ProjectController`, and the `Project`
model methods SHALL accept only plain parameters and return plain results with no HTTP or session
side-effects.

**Validates: Requirements 2.6, 2.7, 2.8**

Property 4: Bug Condition – Correct Session Display Name

_For any_ successful login where `isBugCondition_SessionName` returns true, the fixed
`AuthController::login()` SHALL store `$user->full_name` in `$_SESSION['user_name']` so the
session always contains a non-null display name.

**Validates: Requirements 2.9**

Property 5: Bug Condition – CSRF Token Validation

_For any_ POST request where `isBugCondition_CSRF` returns true (no valid token submitted), the
fixed code SHALL reject the request with a 403 response and SHALL NOT process the form data.
_For any_ POST form rendered by the fixed code, a hidden CSRF token field SHALL be present.

**Validates: Requirements 2.10, 2.11**

Property 6: Bug Condition – Status Whitelist

_For any_ call to `CollabController::update_status($id, $status)` where
`isBugCondition_StatusInput` returns true (status not in allowed list), the fixed code SHALL
reject the request with a 400 response and SHALL NOT execute the UPDATE query.

**Validates: Requirements 2.12**

Property 7: Bug Condition – Single Authoritative DB Config

_For any_ environment (case-sensitive or case-insensitive filesystem) where
`isBugCondition_DBConfig` returns true, the fixed `core/Database.php` SHALL require
`../config/Database.php` (matching the actual filename on disk), and `config/db.php` SHALL be
removed so there is exactly one database configuration file in active use.

**Validates: Requirements 2.13, 2.14**

Property 8: Bug Condition – View Helper for Public Showcase

_For any_ working directory value where `isBugCondition_RelativeInclude` returns true, the fixed
`ProjectController::showPublic()` SHALL use `$this->view('projects/public_showcase', $data)` so
the view is resolved via the `APPROOT`-based path in `Controller::view()`, working correctly
regardless of the current working directory.

**Validates: Requirements 2.15**

Property 9: Preservation – All Existing Correct Flows

_For any_ input where none of the eight bug conditions hold (all `isBugCondition_*` functions
return false), the fixed code SHALL produce exactly the same observable behaviour as the original
code, preserving login, registration, project CRUD, application submission, application
management, routing dispatch, PDO singleton behaviour, and logout.

**Validates: Requirements 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 3.8, 3.9, 3.10, 3.11**

---

## Fix Implementation

### Changes Required

#### Bug 1 – Schema Mismatch

**File:** `models/User.php`

**Specific Changes:**
1. `register()`: change column list from `(name, email, password, skills)` to
   `(full_name, email, password_hash)` and remove the `$skills` parameter (skills are managed via
   the `user_skills` join table).
2. `login()`: change `password_verify($password, $user->password)` to
   `password_verify($password, $user->password_hash)`.
3. `getUserById()`: change `SELECT id, name, email, skills` to `SELECT id, full_name, email`.

**File:** `models/Project.php`

**Specific Changes:**
1. `create()`: change `(user_id, title, description, required_roles)` to
   `(owner_id, title, description)` and remove `$required_roles` parameter.
2. `getAll()`: change `p.user_id` → `p.owner_id`, `u.name` → `u.full_name`.
3. `getProjectsByUser()`: change `WHERE user_id = ?` → `WHERE owner_id = ?`.
4. `getProjectById()`: change `p.user_id` → `p.owner_id`, `u.name` → `u.full_name`.
5. `update()`: remove `required_roles` from the UPDATE statement.
6. `getRecommendedProjects()`: already uses correct names; no change needed.
7. Remove `verifyMilestone()` and `addFeedback()` methods (moved to controller — see Bug 3).
8. Add pure data-access methods: `doVerifyMilestone($milestoneId, $advisorId)` and
   `doAddFeedback($projectId, $advisorId, $feedbackText)`.

**File:** `models/Collaboration.php`

**Specific Changes:**
1. Rename class to `Application` (or keep `Collaboration` but update all queries).
2. `apply()`: change table to `applications`, columns to `(project_id, applicant_id, message)`.
3. `getApplicationsForProject()`: change table to `applications`, `c.user_id` → `a.applicant_id`,
   `u.name` → `u.full_name`, `u.skills` → remove (no skills column on users).
4. `updateStatus()`: change table to `applications`.
5. `getMyApplications()`: change table to `applications`, `c.user_id` → `a.applicant_id`.

**File:** `controllers/AuthController.php`

**Specific Changes:**
1. `register()`: remove `$skills` from POST read and model call.
2. `login()`: change `$_SESSION['user_name'] = $user->name` →
   `$_SESSION['user_name'] = $user->full_name`.

**File:** `controllers/ProjectController.php`

**Specific Changes:**
1. `create()`: remove `$required_roles` from POST read and model call.
2. `edit()`: remove `$required_roles` from POST read and model call; update ownership check from
   `$project->user_id` → `$project->owner_id`.
3. `delete()`: update ownership check from `$project->user_id` → `$project->owner_id`.

---

#### Bug 2 – Dead Code in Router

**File:** `public/index.php`

**Specific Changes:**
1. Delete the entire block after `call_user_func_array([$controller, $actionName], $params);`
   (lines starting with `// Example routing snippet…` through the closing `}`).

---

#### Bug 3 – Controller Logic in Model

**File:** `models/Project.php`

**Specific Changes:**
1. Remove `verifyMilestone()` and `addFeedback()` methods entirely.
2. Add `doVerifyMilestone(int $milestoneId, int $advisorId): bool` — pure UPDATE query.
3. Add `doAddFeedback(int $projectId, int $advisorId, string $feedbackText): bool` — pure INSERT.

**File:** `controllers/ProjectController.php`

**Specific Changes:**
1. Add `verifyMilestone()` method: reads `$_POST`, checks `$_SESSION['user_role'] === 'faculty'`,
   calls `$this->projectModel->doVerifyMilestone(…)`, then redirects.
2. Add `addFeedback()` method: reads `$_POST`, checks `$_SESSION['user_role'] === 'faculty'`,
   calls `$this->projectModel->doAddFeedback(…)`, then redirects.

---

#### Bug 4 – Session Column Name

**File:** `controllers/AuthController.php`

**Specific Changes:**
1. Change `$_SESSION['user_name'] = $user->name` → `$_SESSION['user_name'] = $user->full_name`.
   (This overlaps with Bug 1 fix; one change covers both.)

---

#### Bug 5 – CSRF Protection

**File:** `core/Controller.php`

**Specific Changes:**
1. Add `protected function generateCsrfToken(): string` — generates a random token, stores it in
   `$_SESSION['csrf_token']`, and returns it.
2. Add `protected function validateCsrfToken(): void` — compares `$_POST['csrf_token']` against
   `$_SESSION['csrf_token']` using `hash_equals`; calls `http_response_code(403); die()` on
   mismatch.

**Files:** All POST-handling views (login, register, create, edit, apply, manage_requests)

**Specific Changes:**
1. Add `<input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">` to each form.
2. Pass `$csrfToken` from each controller action that renders a form.

**Files:** `AuthController.php`, `ProjectController.php`, `CollabController.php`

**Specific Changes:**
1. Call `$this->validateCsrfToken()` at the top of every `if ($_SERVER['REQUEST_METHOD'] == 'POST')` block.
2. Pass `'csrf_token' => $this->generateCsrfToken()` in `$data` for every GET that renders a form.

---

#### Bug 6 – Status Whitelist

**File:** `controllers/CollabController.php`

**Specific Changes:**
1. Add whitelist check at the top of `update_status()`:
   ```php
   $allowed = ['Pending', 'Accepted', 'Rejected'];
   if (!in_array($status, $allowed, true)) {
       http_response_code(400);
       die('Invalid status value.');
   }
   ```

---

#### Bug 7 – Database Configuration

**File:** `core/Database.php`

**Specific Changes:**
1. Change `require_once '../config/database.php'` → `require_once '../config/Database.php'`
   (match the actual filename capitalisation).

**File:** `config/db.php`

**Specific Changes:**
1. Delete the file (or rename to `config/db.php.bak` and add a comment marking it as legacy).

---

#### Bug 8 – Relative Include in `showPublic`

**File:** `controllers/ProjectController.php`

**Specific Changes:**
1. Replace `include 'views/projects/public_showcase.php';` with
   `$this->view('projects/public_showcase', ['project' => $project, 'roles' => $roles]);`.
2. Remove the unused `$roles = $this->projectModel->getOpenRoles($projectId);` call (method does
   not exist; replace with an appropriate existing method or pass an empty array until implemented).

---

## Testing Strategy

### Validation Approach

The testing strategy follows a two-phase approach: first, surface counterexamples that demonstrate
each bug on the unfixed code to confirm the root cause analysis; then verify the fix works
correctly and preserves all existing behaviour.

Because this is a PHP application without an existing test framework, tests will be written using
PHPUnit. A minimal `phpunit.xml` bootstrap will be added to the project root.

---

### Exploratory Bug Condition Checking

**Goal:** Surface counterexamples that demonstrate each bug BEFORE implementing the fix. Confirm
or refute the root cause analysis.

**Test Plan:** Write PHPUnit tests that exercise each buggy code path against the unfixed code.
Run them on the unfixed codebase to observe failures and confirm root causes.

**Test Cases:**

1. **Schema – User INSERT** (Bug 1): Call `User::register()` with valid data; assert no SQL
   exception. Will fail on unfixed code with "Unknown column 'name'".
2. **Schema – Project INSERT** (Bug 1): Call `Project::create()` with valid data; assert no SQL
   exception. Will fail with "Unknown column 'user_id'".
3. **Schema – Collaboration INSERT** (Bug 1): Call `Collaboration::apply()` with valid data;
   assert no SQL exception. Will fail with "Table 'collaborations' doesn't exist".
4. **Dead Code – Fatal on Any Request** (Bug 2): Bootstrap `public/index.php` with a mock
   `$_GET['url'] = 'auth/login'`; assert no fatal error. Will fail with "Class 'Project' not
   found".
5. **MVC Violation – verifyMilestone** (Bug 3): Instantiate `Project` model and call
   `verifyMilestone()`; assert no "Call to member function on null" error. Will fail.
6. **Session Name – Null Display Name** (Bug 4): Mock a login response object with `full_name`
   set; assert `$_SESSION['user_name']` is not null after login. Will fail (stores null).
7. **CSRF – POST Accepted Without Token** (Bug 5): Send a POST to `auth/login` without a CSRF
   token; assert 403 response. Will fail (request is processed).
8. **Status – Arbitrary Value Accepted** (Bug 6): Call `update_status(1, 'DROP TABLE')` and
   assert 400 response. Will fail (query executes).
9. **DB Config – Wrong Path** (Bug 7): Instantiate `core/Database.php` on a case-sensitive FS;
   assert no "No such file" error. Will fail on Linux.
10. **Relative Include – Wrong CWD** (Bug 8): Call `ProjectController::showPublic(1)` with CWD
    set to project root; assert no "No such file or directory" error. Will fail.

**Expected Counterexamples:**

- SQL errors for every INSERT/SELECT on `users`, `projects`, and `collaborations` tables.
- Fatal PHP errors on every page load due to dead router code.
- Fatal "Call to member function on null" when milestone/feedback methods are called.
- Null session display name after login.
- POST requests processed without CSRF token.
- Arbitrary status values written to the database.
- Fatal include error for public showcase view.

---

### Fix Checking

**Goal:** Verify that for all inputs where a bug condition holds, the fixed code produces the
expected correct behaviour.

**Pseudocode:**

```
FOR ALL input WHERE isBugCondition_*(input) DO
  result := fixedFunction(input)
  ASSERT expectedBehavior(result)
END FOR
```

**Test Cases (run on FIXED code):**

1. `User::register()` with valid data → no SQL error, row inserted with `full_name` and
   `password_hash`.
2. `Project::create()` with valid data → no SQL error, row inserted with `owner_id`.
3. `Application::apply()` with valid data → no SQL error, row inserted in `applications`.
4. Any HTTP request → no fatal error from dead router block.
5. `ProjectController::verifyMilestone()` POST → milestone updated, redirect issued.
6. Login with valid credentials → `$_SESSION['user_name']` equals `full_name` value.
7. POST without CSRF token → 403 response.
8. POST with valid CSRF token → request processed normally.
9. `update_status(1, 'invalid')` → 400 response.
10. `update_status(1, 'Accepted')` → status updated in database.
11. `core/Database.php` instantiation → no file-not-found error.
12. `ProjectController::showPublic(1)` → view rendered via `$this->view()`, no include error.

---

### Preservation Checking

**Goal:** Verify that for all inputs where no bug condition holds, the fixed code produces the
same observable behaviour as the original code.

**Pseudocode:**

```
FOR ALL input WHERE NOT isBugCondition_*(input) DO
  ASSERT originalFunction(input) = fixedFunction(input)
END FOR
```

**Testing Approach:** Property-based testing is recommended for preservation checking because it
generates many test cases automatically across the input domain, catches edge cases that manual
unit tests might miss, and provides strong guarantees that behaviour is unchanged for all
non-buggy inputs.

**Test Cases:**

1. **Login Preservation**: Valid credentials → session created, redirect to dashboard (unchanged).
2. **Registration Preservation**: Valid new user → record inserted, redirect to login (unchanged).
3. **Project CRUD Preservation**: Create/edit/delete project → correct DB operations and redirects
   (unchanged).
4. **Application Preservation**: Apply to project → record inserted in `applications`, redirect
   (unchanged).
5. **Router Dispatch Preservation**: Valid `controller/action/params` URLs → correct controller
   method called with correct params (unchanged).
6. **PDO Singleton Preservation**: Multiple calls to `Database::getInstance()` → same object
   returned (unchanged).
7. **Logout Preservation**: Logout → session destroyed, redirect to login (unchanged).
8. **Explore Page Preservation**: GET explore → all projects displayed without auth (unchanged).
9. **CSRF Token Round-Trip**: GET form → token in hidden field; POST with that token → 200/redirect
   (new behaviour, but must not break existing flows).

---

### Unit Tests

- Test each model method (`User`, `Project`, `Application`) against a test database with the
  correct schema, asserting correct SQL execution and return values.
- Test `CollabController::update_status` with each allowed status value and with disallowed values.
- Test `Controller::generateCsrfToken()` returns a non-empty string and stores it in the session.
- Test `Controller::validateCsrfToken()` returns normally for matching tokens and calls
  `http_response_code(403)` for mismatched tokens.
- Test `Project::doVerifyMilestone()` and `Project::doAddFeedback()` accept parameters and return
  bool without accessing superglobals.
- Test `ProjectController::verifyMilestone()` and `addFeedback()` read `$_POST`/`$_SESSION` and
  call the correct model methods.

### Property-Based Tests

- Generate random valid user registration data (name, email, password) and assert that
  `User::register()` always inserts a row with `full_name` and `password_hash` columns.
- Generate random project data (title, description) and assert that `Project::create()` always
  inserts a row with `owner_id` matching the given user ID.
- Generate random status strings and assert that `CollabController::update_status` accepts only
  `Pending`, `Accepted`, `Rejected` and rejects all others with 400.
- Generate random CSRF token pairs (matching and mismatching) and assert that
  `validateCsrfToken()` accepts only matching pairs.
- Generate random URL segments and assert that the router never executes the dead code block
  (i.e., no fatal error is raised for any valid controller/action combination).

### Integration Tests

- Full login → dashboard → create project → edit project → delete project flow using a test
  database; assert each step succeeds and the final state is correct.
- Full registration → login → apply to project → owner views applications → owner accepts
  application flow; assert application status is `Accepted` in the database.
- Full CSRF flow: GET login form → extract token → POST with token → assert redirect to dashboard;
  POST without token → assert 403.
- Public showcase: GET `/?url=project/showPublic/1` → assert view renders without errors.
- Database singleton: bootstrap the app twice in the same request simulation; assert
  `Database::getInstance()` returns the same object both times.
