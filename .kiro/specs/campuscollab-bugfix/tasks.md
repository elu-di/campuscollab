# Implementation Plan

## Overview

This plan fixes all eight bugs in the CampusCollab PHP MVC application using the exploratory bugfix workflow: write bug condition tests first (to confirm bugs exist), write preservation tests (to capture baseline behavior), implement all fixes, then verify both test suites pass.

## Tasks

- [x] 1. Write bug condition exploration test
  - **Property 1: Bug Condition** - Schema Mismatch, Dead Code, MVC Violation, Session Name, CSRF, Status Whitelist, DB Config, Relative Include
  - **CRITICAL**: This test MUST FAIL on unfixed code - failure confirms the bugs exist
  - **DO NOT attempt to fix the test or the code when it fails**
  - **NOTE**: This test encodes the expected behavior - it will validate the fix when it passes after implementation
  - **GOAL**: Surface counterexamples that demonstrate each bug exists
  - **Scoped PBT Approach**: Scope each property to the concrete failing case(s) to ensure reproducibility
  - Set up PHPUnit with a minimal `phpunit.xml` bootstrap at the project root; create a `tests/` directory
  - **Bug 1 – Schema Mismatch**: Call `User::register()` with valid data (name, email, password); assert no SQL exception — will fail with "Unknown column 'name'" because `isBugCondition_Schema` holds (query references `users.name` but schema defines `users.full_name`)
  - **Bug 1 – Schema Mismatch**: Call `Project::create()` with valid data; assert no SQL exception — will fail with "Unknown column 'user_id'" because `isBugCondition_Schema` holds (query references `projects.user_id` but schema defines `projects.owner_id`)
  - **Bug 1 – Schema Mismatch**: Call `Collaboration::apply()` with valid data; assert no SQL exception — will fail with "Table 'collaborations' doesn't exist" because `isBugCondition_Schema` holds (query references table `collaborations` but schema defines `applications`)
  - **Bug 2 – Dead Code**: Bootstrap `public/index.php` with `$_GET['url'] = 'auth/login'`; assert no fatal PHP error — will fail with "Class 'Project' not found" because `isBugCondition_DeadCode` holds (execution reaches dead block after dispatch)
  - **Bug 3 – MVC Violation**: Instantiate `Project` model and call `verifyMilestone()`; assert no "Call to member function on null" error — will fail because `isBugCondition_MVCViolation` holds (`$this->projectModel` does not exist on the model)
  - **Bug 4 – Session Name**: Mock a login result object with `full_name` set; assert `$_SESSION['user_name']` is not null after `AuthController::login()` — will fail because `isBugCondition_SessionName` holds (`$user->name` is null, schema column is `full_name`)
  - **Bug 5 – CSRF**: Send a POST to `auth/login` without a CSRF token; assert 403 response — will fail (request is processed) because `isBugCondition_CSRF` holds (POST with no valid token is accepted)
  - **Bug 6 – Status Whitelist**: Call `CollabController::update_status(1, 'DROP TABLE')` and assert 400 response — will fail (query executes) because `isBugCondition_StatusInput` holds (status not in `['Pending','Accepted','Rejected']`)
  - **Bug 7 – DB Config**: Instantiate `core/Database.php` on a case-sensitive filesystem; assert no "No such file" error — will fail on Linux because `isBugCondition_DBConfig` holds (require path `../config/database.php` does not match actual file `config/Database.php`)
  - **Bug 8 – Relative Include**: Call `ProjectController::showPublic(1)` with CWD set to project root; assert no "No such file or directory" error — will fail because `isBugCondition_RelativeInclude` holds (relative include path fails when CWD is not `public/`)
  - Run all tests on UNFIXED code
  - **EXPECTED OUTCOME**: Tests FAIL (this is correct — it proves the bugs exist)
  - Document all counterexamples found (e.g., "User::register() throws PDOException: Unknown column 'name'")
  - Mark task complete when tests are written, run, and failures are documented
  - _Requirements: 1.1, 1.2, 1.3, 1.4, 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7, 2.8, 2.9, 2.10, 2.11, 2.12, 2.13, 2.14, 2.15_

- [ ] 2. Write preservation property tests (BEFORE implementing fix)
  - **Property 2: Preservation** - All Existing Correct Flows
  - **IMPORTANT**: Follow observation-first methodology
  - Observe behavior on UNFIXED code for inputs where none of the eight `isBugCondition_*` predicates hold
  - **Observe**: `Database::getInstance()` returns the same PDO object on repeated calls within a request — record this as the baseline
  - **Observe**: Router dispatches `controller/action/params` URLs to the correct controller method with correct params — record dispatch table as baseline
  - **Observe**: `Controller::view()` resolves views via `APPROOT`-based path for all views other than `public_showcase` — record as baseline
  - **Observe**: `CollabController::update_status(1, 'Accepted')` with a valid whitelisted value executes the UPDATE query — record as baseline (this is a non-buggy input since `isBugCondition_StatusInput` is false for `'Accepted'`)
  - Write property-based test: for all valid `controller/action` combinations (where `isBugCondition_DeadCode` is false), the router dispatches to the correct method and raises no fatal error
  - Write property-based test: for all calls to `Database::getInstance()` within the same request, the returned object is always the same instance (singleton invariant)
  - Write property-based test: for all status values in `['Pending', 'Accepted', 'Rejected']` (where `isBugCondition_StatusInput` is false), `update_status` does NOT return a 400 response
  - Write property-based test: for all CSRF token pairs where submitted token equals session token (where `isBugCondition_CSRF` is false), `validateCsrfToken()` does not reject the request
  - Write unit-style preservation tests: login with valid credentials → session created and redirect issued; registration with unique email → record inserted; project CRUD → correct DB operations; apply to project → record inserted; logout → session destroyed; explore page → projects displayed without auth
  - Run all preservation tests on UNFIXED code
  - **EXPECTED OUTCOME**: Tests PASS (this confirms baseline behavior to preserve)
  - Mark task complete when tests are written, run, and passing on unfixed code
  - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 3.8, 3.9, 3.10, 3.11_

- [ ] 3. Fix all eight bugs in CampusCollab

  - [ ] 3.1 Fix Bug 1 – Schema mismatch in `models/User.php`
    - In `register()`: change column list from `(name, email, password, skills)` to `(full_name, email, password_hash)`; remove `$skills` parameter
    - In `login()`: change `password_verify($password, $user->password)` to `password_verify($password, $user->password_hash)`
    - In `getUserById()`: change `SELECT id, name, email, skills` to `SELECT id, full_name, email`
    - _Bug_Condition: isBugCondition_Schema(query) where query references `users.name`, `users.password`, or `users.skills`_
    - _Expected_Behavior: All user INSERT/SELECT queries use `full_name` and `password_hash` matching `init_db.sql`; no unknown-column SQL error_
    - _Preservation: All authenticated flows that currently work once schema is aligned must be unaffected_
    - _Requirements: 2.1, 3.1, 3.2_

  - [ ] 3.2 Fix Bug 1 – Schema mismatch in `models/Project.php`
    - In `create()`: change `(user_id, title, description, required_roles)` to `(owner_id, title, description)`; remove `$required_roles` parameter
    - In `getAll()`: change `p.user_id` → `p.owner_id`, `u.name` → `u.full_name`
    - In `getProjectsByUser()`: change `WHERE user_id = ?` → `WHERE owner_id = ?`
    - In `getProjectById()`: change `p.user_id` → `p.owner_id`, `u.name` → `u.full_name`
    - In `update()`: remove `required_roles` from the UPDATE statement
    - `getRecommendedProjects()` already uses correct names — no change needed
    - Remove `verifyMilestone()` and `addFeedback()` methods (moved to controller in task 3.4)
    - Add pure data-access method `doVerifyMilestone(int $milestoneId, int $advisorId): bool` — pure UPDATE query, no superglobal access
    - Add pure data-access method `doAddFeedback(int $projectId, int $advisorId, string $feedbackText): bool` — pure INSERT, no superglobal access
    - _Bug_Condition: isBugCondition_Schema(query) where query references `projects.user_id`, `projects.required_roles`; isBugCondition_MVCViolation(call) where call.class == 'Project' AND call.method IN ['verifyMilestone','addFeedback']_
    - _Expected_Behavior: All project INSERT/SELECT queries use `owner_id` matching `init_db.sql`; `doVerifyMilestone` and `doAddFeedback` accept plain parameters and return bool with no HTTP/session side-effects_
    - _Preservation: Project CRUD flows (create, edit, delete, list) must continue to work correctly_
    - _Requirements: 2.2, 2.6, 2.7, 2.8, 3.3, 3.4, 3.5, 3.6_

  - [ ] 3.3 Fix Bug 1 – Schema mismatch in `models/Collaboration.php`
    - In `apply()`: change table to `applications`, columns to `(project_id, applicant_id, message)`
    - In `getApplicationsForProject()`: change table to `applications`, `c.user_id` → `a.applicant_id`, `u.name` → `u.full_name`; remove `u.skills` reference
    - In `updateStatus()`: change table to `applications`
    - In `getMyApplications()`: change table to `applications`, `c.user_id` → `a.applicant_id`
    - _Bug_Condition: isBugCondition_Schema(query) where query references table `collaborations` or `applications.user_id` or `applications.role`_
    - _Expected_Behavior: All collaboration/application queries use the `applications` table and `applicant_id`/`message` columns matching `init_db.sql`; no table-not-found SQL error_
    - _Preservation: Application submission and management flows must continue to work correctly_
    - _Requirements: 2.3, 3.7, 3.8_

  - [ ] 3.4 Fix Bug 1 & Bug 4 – Schema mismatch and session column name in `controllers/AuthController.php`
    - In `register()`: remove `$skills` from POST read and model call
    - In `login()`: change `$_SESSION['user_name'] = $user->name` → `$_SESSION['user_name'] = $user->full_name`
    - _Bug_Condition: isBugCondition_Schema(query) for user INSERT; isBugCondition_SessionName(loginResult) where loginResult.name IS NULL and loginResult.full_name IS NOT NULL_
    - _Expected_Behavior: Registration uses correct column names; after successful login `$_SESSION['user_name']` equals the `full_name` value (non-null)_
    - _Preservation: Login and registration flows must continue to authenticate/register users and redirect correctly_
    - _Requirements: 2.1, 2.9, 3.1, 3.2_

  - [ ] 3.5 Fix Bug 1 – Schema mismatch in `controllers/ProjectController.php` (ownership checks)
    - In `create()`: remove `$required_roles` from POST read and model call
    - In `edit()`: remove `$required_roles` from POST read and model call; update ownership check from `$project->user_id` → `$project->owner_id`
    - In `delete()`: update ownership check from `$project->user_id` → `$project->owner_id`
    - _Bug_Condition: isBugCondition_Schema(query) where controller references `project->user_id` or `required_roles`_
    - _Expected_Behavior: Ownership checks use `owner_id`; project create/edit/delete operations succeed without schema errors_
    - _Preservation: Project CRUD flows must continue to work correctly for authenticated owners_
    - _Requirements: 2.2, 3.3, 3.4, 3.5_

  - [ ] 3.6 Fix Bug 2 – Remove dead code from `public/index.php`
    - Delete the entire block after `call_user_func_array([$controller, $actionName], $params);` (the dead showcase routing snippet including the `new Project(...)` and `new ProjectController(...)` instantiations and the undefined `$dbConnection` reference)
    - _Bug_Condition: isBugCondition_DeadCode(request) where PHP execution reaches the line after `call_user_func_array` block AND 'Project' class is not loaded AND '$dbConnection' is not defined_
    - _Expected_Behavior: `public/index.php` terminates execution after the dispatch call; no fatal "Class not found" or "Undefined variable" error is raised on any request_
    - _Preservation: Router dispatch for all valid `controller/action/params` URLs must continue to work correctly_
    - _Requirements: 2.5, 3.9_

  - [ ] 3.7 Fix Bug 3 – Extract controller logic from `Project` model into `ProjectController`
    - Add `verifyMilestone()` method to `ProjectController`: reads `$_POST['milestone_id']`, checks `$_SESSION['user_role'] === 'faculty'`, calls `$this->projectModel->doVerifyMilestone(...)`, then redirects
    - Add `addFeedback()` method to `ProjectController`: reads `$_POST['project_id']`, `$_POST['feedback']`, checks `$_SESSION['user_role'] === 'faculty'`, calls `$this->projectModel->doAddFeedback(...)`, then redirects
    - (Model-side changes — removing old methods and adding pure methods — are covered in task 3.2)
    - _Bug_Condition: isBugCondition_MVCViolation(call) where call.class == 'Project' AND call.method IN ['verifyMilestone','addFeedback'] AND call accesses $_POST/$_SESSION/header() AND call references $this->projectModel_
    - _Expected_Behavior: `$_POST` reading, `$_SESSION` checking, and `header()` redirects are handled inside `ProjectController`; `Project` model methods accept only plain parameters and return plain results with no HTTP or session side-effects_
    - _Preservation: Milestone verification and feedback submission flows must continue to work end-to-end_
    - _Requirements: 2.6, 2.7, 2.8_

  - [ ] 3.8 Fix Bug 5 – Add CSRF protection to `core/Controller.php` and all POST forms
    - Add `protected function generateCsrfToken(): string` to `core/Controller.php`: generates a cryptographically random token via `bin2hex(random_bytes(32))`, stores it in `$_SESSION['csrf_token']`, and returns it
    - Add `protected function validateCsrfToken(): void` to `core/Controller.php`: compares `$_POST['csrf_token']` against `$_SESSION['csrf_token']` using `hash_equals`; calls `http_response_code(403); die('CSRF token mismatch.')` on mismatch or missing token
    - In every controller action that renders a POST form (login, register, create project, edit project, apply, manage_requests): pass `'csrf_token' => $this->generateCsrfToken()` in `$data`
    - In every controller action that handles a POST request: call `$this->validateCsrfToken()` at the top of the `if ($_SERVER['REQUEST_METHOD'] == 'POST')` block
    - In every POST form view (`views/auth/login.php`, `views/auth/register.php`, `views/projects/create.php`, `views/projects/edit.php`, `views/projects/apply.php`, `views/projects/manage_requests.php`): add `<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($data['csrf_token'] ?? '') ?>">`
    - _Bug_Condition: isBugCondition_CSRF(request) where request.method == 'POST' AND request does not contain valid CSRF token AND server processes the request anyway_
    - _Expected_Behavior: POST without valid CSRF token → 403 response, request not processed; POST form rendered → hidden CSRF token field present; POST with valid token → request processed normally_
    - _Preservation: All existing POST flows (login, register, project CRUD, apply, manage applications) must continue to work when a valid CSRF token is submitted_
    - _Requirements: 2.10, 2.11, 3.1, 3.2, 3.3, 3.4, 3.7_

  - [ ] 3.9 Fix Bug 6 – Add status whitelist validation in `controllers/CollabController.php`
    - At the top of `update_status($id, $status)`, add:
      ```php
      $allowed = ['Pending', 'Accepted', 'Rejected'];
      if (!in_array($status, $allowed, true)) {
          http_response_code(400);
          die('Invalid status value.');
      }
      ```
    - _Bug_Condition: isBugCondition_StatusInput(status) where status NOT IN ['Pending','Accepted','Rejected'] AND status is passed directly to UPDATE query_
    - _Expected_Behavior: Any status value not in the whitelist → 400 response, UPDATE query not executed; whitelisted values → UPDATE executes normally_
    - _Preservation: `update_status` with `'Pending'`, `'Accepted'`, or `'Rejected'` must continue to update the record correctly_
    - _Requirements: 2.12, 3.8_

  - [ ] 3.10 Fix Bug 7 – Consolidate database configuration
    - In `core/Database.php`: change `require_once '../config/database.php'` → `require_once '../config/Database.php'` (match actual filename capitalisation)
    - Remove `config/db.php` from active use (delete the file or rename to `config/db.php.bak` with a comment marking it as legacy)
    - Verify `config/Database.php` defines `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME` constants pointing to the `campus_collab` database
    - _Bug_Condition: isBugCondition_DBConfig(environment) where filesystem is case-sensitive AND require path `../config/database.php` != actual file `config/Database.php`; OR two config files exist with different DB_NAME values_
    - _Expected_Behavior: `core/Database.php` loads `config/Database.php` successfully on both case-sensitive and case-insensitive filesystems; exactly one database configuration file is in active use_
    - _Preservation: PDO singleton behaviour — `Database::getInstance()` returns the same connection instance on subsequent calls within the same request — must be unchanged_
    - _Requirements: 2.13, 2.14, 3.11_

  - [ ] 3.11 Fix Bug 8 – Replace relative include with `$this->view()` in `ProjectController::showPublic()`
    - Replace `include 'views/projects/public_showcase.php';` with `$this->view('projects/public_showcase', ['project' => $project]);`
    - Remove or replace the call to `$this->projectModel->getOpenRoles($projectId)` (method does not exist); pass an empty array or use an appropriate existing method until implemented
    - _Bug_Condition: isBugCondition_RelativeInclude(cwd) where cwd != APPROOT.'/public' AND include path is relative AND file_exists(cwd.'/views/projects/public_showcase.php') == false_
    - _Expected_Behavior: `ProjectController::showPublic()` renders the public showcase view via `$this->view()` using the `APPROOT`-based path, working correctly regardless of the current working directory_
    - _Preservation: `Controller::view()` helper for all other views must be unaffected_
    - _Requirements: 2.15_

  - [ ] 3.12 Verify bug condition exploration test now passes
    - **Property 1: Expected Behavior** - Schema Alignment, No Fatal Errors, MVC Separation, Correct Session Name, CSRF Validation, Status Whitelist, Single DB Config, View Helper
    - **IMPORTANT**: Re-run the SAME tests from task 1 — do NOT write new tests
    - The tests from task 1 encode the expected behavior for all eight bug conditions
    - When these tests pass, it confirms the expected behavior is satisfied for each bug
    - Run all bug condition exploration tests from step 1 on the FIXED code
    - **EXPECTED OUTCOME**: All tests PASS (confirms all eight bugs are fixed)
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7, 2.8, 2.9, 2.10, 2.11, 2.12, 2.13, 2.14, 2.15_

  - [ ] 3.13 Verify preservation tests still pass
    - **Property 2: Preservation** - All Existing Correct Flows
    - **IMPORTANT**: Re-run the SAME tests from task 2 — do NOT write new tests
    - Run all preservation property tests from step 2 on the FIXED code
    - **EXPECTED OUTCOME**: All tests PASS (confirms no regressions in login, registration, project CRUD, application flows, routing, PDO singleton, logout, explore page)
    - Confirm all preservation tests still pass after all eight fixes (no regressions)

- [ ] 4. Checkpoint – Ensure all tests pass
  - Run the full PHPUnit test suite (`vendor/bin/phpunit`) and confirm zero failures
  - Verify the bug condition exploration tests (Property 1) all pass on the fixed code
  - Verify the preservation property tests (Property 2) all pass on the fixed code
  - Manually smoke-test the critical user flows on a fresh XAMPP install: login, register, create project, apply to project, manage applications, logout
  - Ensure all tests pass; ask the user if questions arise

## Task Dependency Graph

```json
{
  "waves": [
    { "wave": 1, "tasks": ["1"] },
    { "wave": 2, "tasks": ["2"] },
    { "wave": 3, "tasks": ["3.1", "3.2", "3.3", "3.4", "3.5", "3.6", "3.7", "3.8", "3.9", "3.10", "3.11"] },
    { "wave": 4, "tasks": ["3.12", "3.13"] },
    { "wave": 5, "tasks": ["4"] }
  ]
}
```

## Notes

- Tasks 1 and 2 MUST be completed before any implementation tasks (3.x). The exploration tests confirm bugs exist; the preservation tests capture baseline behavior.
- Task 1 tests are expected to FAIL on unfixed code — this is correct and confirms the bugs.
- Task 2 tests are expected to PASS on unfixed code — this establishes the preservation baseline.
- PHPUnit must be set up (via Composer) before running any tests. Add `phpunit/phpunit` as a dev dependency and create `phpunit.xml` at the project root.
- Tasks 3.1–3.11 are independent of each other and can be worked in parallel, but all must be complete before running tasks 3.12 and 3.13.
- Task 3.2 and task 3.7 are related (both touch `Project.php` and `ProjectController.php`); coordinate changes to avoid conflicts.
- Task 3.4 overlaps with task 3.1 for the `AuthController` user INSERT fix — one change covers both Bug 1 and Bug 4 for that file.
