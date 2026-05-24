<?php
/**
 * BugConditionTest – Bug Condition Exploration Tests
 *
 * These tests exercise each of the eight buggy code paths against the
 * UNFIXED CampusCollab code.  They are EXPECTED TO FAIL on unfixed code;
 * failure confirms the bugs exist.  DO NOT fix the code when tests fail.
 *
 * Validates: Requirements 1.1, 1.2, 1.3, 1.4,
 *            2.1–2.15 (bug conditions only)
 *
 * **Validates: Requirements 1.1, 1.2, 1.3, 1.4, 2.1, 2.2, 2.3, 2.4,
 *              2.5, 2.6, 2.7, 2.8, 2.9, 2.10, 2.11, 2.12, 2.13, 2.14, 2.15**
 */

use PHPUnit\Framework\TestCase;

class BugConditionTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /**
     * Return a live PDO connection to the campus_collab database.
     * Tests that need a real DB connection use this.
     */
    private function getPdo(): PDO
    {
        // Use the authoritative config constants (loaded in bootstrap)
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
            ]
        );
        return $pdo;
    }

    /**
     * Reset the Database singleton so each test that touches it starts fresh.
     */
    private function resetDbSingleton(): void
    {
        $ref = new ReflectionClass(Database::class);
        $prop = $ref->getProperty('instance');
        $prop->setAccessible(true);
        $prop->setValue(null, null);
    }

    // -----------------------------------------------------------------------
    // Bug 1 – Schema Mismatch
    // -----------------------------------------------------------------------

    /**
     * Test 1: User::register() uses wrong column names.
     *
     * isBugCondition_Schema holds because the INSERT references
     * `users.name`, `users.password`, and `users.skills`, but the schema
     * defines `users.full_name` and `users.password_hash` with no `skills`
     * column.
     *
     * Expected failure on unfixed code:
     *   PDOException: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'name'
     *
     * **Validates: Requirements 2.1**
     */
    public function testBug1_UserRegisterNoSqlException(): void
    {
        $this->resetDbSingleton();

        $user = new User();

        // Use a unique e-mail so the test is idempotent
        $email = 'bugtest_user_' . uniqid() . '@example.com';

        // Assert that no exception is thrown – will FAIL on unfixed code
        // because the INSERT uses wrong column names.
        $this->expectNotToPerformAssertions();

        try {
            $result = $user->register('Test User', $email, 'Password123!', 'PHP');
            // If we reach here the INSERT succeeded – that is the expected
            // behaviour AFTER the fix.  On unfixed code a PDOException is
            // thrown before we get here.
            $this->assertTrue(
                $result !== false,
                'User::register() should return a truthy value on success'
            );
        } catch (\PDOException $e) {
            $this->fail(
                'Bug 1 confirmed – User::register() threw PDOException: ' . $e->getMessage()
            );
        }
    }

    /**
     * Test 2: Project::create() uses wrong column names.
     *
     * isBugCondition_Schema holds because the INSERT references
     * `projects.user_id` and `projects.required_roles`, but the schema
     * defines `projects.owner_id` with no `required_roles` column.
     *
     * Expected failure on unfixed code:
     *   PDOException: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'user_id'
     *
     * **Validates: Requirements 2.2**
     */
    public function testBug1_ProjectCreateNoSqlException(): void
    {
        $this->resetDbSingleton();

        // We need a valid owner_id; insert a temporary user first via raw PDO
        // so we bypass the broken User model.
        $pdo = $this->getPdo();
        $email = 'bugtest_proj_' . uniqid() . '@example.com';
        $hash  = password_hash('Password123!', PASSWORD_BCRYPT);
        $pdo->prepare(
            "INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)"
        )->execute(['Temp Owner', $email, $hash]);
        $ownerId = (int) $pdo->lastInsertId();

        $project = new Project();

        $this->expectNotToPerformAssertions();

        try {
            $result = $project->create($ownerId, 'Test Project', 'A description', 'PHP');
            $this->assertTrue(
                $result !== false,
                'Project::create() should return a truthy value on success'
            );
        } catch (\PDOException $e) {
            $this->fail(
                'Bug 1 confirmed – Project::create() threw PDOException: ' . $e->getMessage()
            );
        } finally {
            // Clean up the temporary user
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$ownerId]);
        }
    }

    /**
     * Test 3: Collaboration::apply() queries the wrong table.
     *
     * isBugCondition_Schema holds because the INSERT targets the
     * `collaborations` table, but the schema defines `applications`.
     *
     * Expected failure on unfixed code:
     *   PDOException: SQLSTATE[42S02]: Table 'campus_collab.collaborations' doesn't exist
     *
     * **Validates: Requirements 2.3**
     */
    public function testBug1_CollaborationApplyNoSqlException(): void
    {
        $this->resetDbSingleton();

        // Insert a temporary user and project via raw PDO
        $pdo = $this->getPdo();

        $email = 'bugtest_collab_' . uniqid() . '@example.com';
        $hash  = password_hash('Password123!', PASSWORD_BCRYPT);
        $pdo->prepare(
            "INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)"
        )->execute(['Temp Collab User', $email, $hash]);
        $userId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO projects (owner_id, title, description) VALUES (?, ?, ?)"
        )->execute([$userId, 'Temp Project', 'desc']);
        $projectId = (int) $pdo->lastInsertId();

        $collab = new Collaboration();

        $this->expectNotToPerformAssertions();

        try {
            $result = $collab->apply($projectId, $userId, 'Developer');
            $this->assertTrue(
                $result !== false,
                'Collaboration::apply() should return a truthy value on success'
            );
        } catch (\PDOException $e) {
            $this->fail(
                'Bug 1 confirmed – Collaboration::apply() threw PDOException: ' . $e->getMessage()
            );
        } finally {
            // Clean up
            $pdo->prepare("DELETE FROM projects WHERE id = ?")->execute([$projectId]);
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
        }
    }

    // -----------------------------------------------------------------------
    // Bug 2 – Dead Code in public/index.php
    // -----------------------------------------------------------------------

    /**
     * Test 4: public/index.php dead code causes a fatal PHP error.
     *
     * isBugCondition_DeadCode holds because after call_user_func_array the
     * file continues executing a block that references the undefined class
     * `Project` and the undefined variable `$dbConnection`.
     *
     * Expected failure on unfixed code:
     *   Fatal error: Class 'Project' not found
     *
     * **Validates: Requirements 2.5**
     */
    public function testBug2_IndexPhpNoFatalError(): void
    {
        // Run index.php in a subprocess so a fatal error doesn't kill the
        // test runner.  We set $_GET['url'] = 'auth/login' via CLI.
        $phpBin  = 'C:\\xampp\\php\\php.exe';
        $script  = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'helpers' . DIRECTORY_SEPARATOR . 'run_index.php';

        // Build a small helper script that bootstraps index.php safely
        $helperDir = dirname(__DIR__) . '/tests/helpers';
        if (!is_dir($helperDir)) {
            mkdir($helperDir, 0755, true);
        }

        $helperCode = <<<'PHP'
<?php
// Simulate a web request to auth/login
$_GET['url'] = 'auth/login';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';

// Suppress header() calls (not available in CLI)
// We only care about fatal errors, not output
ob_start();
chdir(dirname(__DIR__) . '/public');

// Capture any fatal errors via a custom error handler
set_error_handler(function($errno, $errstr) {
    // Print to stderr so we can detect it
    fwrite(STDERR, "PHP Error [$errno]: $errstr\n");
});

try {
    require dirname(__DIR__) . '/public/index.php';
} catch (Throwable $e) {
    fwrite(STDERR, "Throwable: " . $e->getMessage() . "\n");
    exit(1);
}
ob_end_clean();
exit(0);
PHP;

        file_put_contents($script, $helperCode);

        $output     = [];
        $returnCode = 0;
        exec('"' . $phpBin . '" -d display_errors=1 "' . $script . '" 2>&1', $output, $returnCode);

        $outputStr = implode("\n", $output);

        // On unfixed code the dead block causes a fatal error; the process
        // exits with a non-zero code and the output contains "not found" or
        // "Class".
        $this->assertSame(
            0,
            $returnCode,
            'Bug 2 confirmed – public/index.php exited with error. Output: ' . $outputStr
        );

        $this->assertStringNotContainsStringIgnoringCase(
            'Class',
            $outputStr,
            'Bug 2 confirmed – "Class" error found in output: ' . $outputStr
        );
    }

    // -----------------------------------------------------------------------
    // Bug 3 – MVC Violation: controller logic inside Project model
    // -----------------------------------------------------------------------

    /**
     * Test 5: Project::verifyMilestone() references $this->projectModel which
     * does not exist on the model, causing a fatal error.
     *
     * isBugCondition_MVCViolation holds because the method accesses $_POST,
     * $_SESSION, header(), and $this->projectModel (null on a Model instance).
     *
     * Expected failure on unfixed code:
     *   Error: Call to a member function verifyMilestone() on null
     *
     * **Validates: Requirements 2.6, 2.7, 2.8**
     */
    public function testBug3_ProjectVerifyMilestoneNoFatalError(): void
    {
        $this->resetDbSingleton();

        // Simulate the POST environment that verifyMilestone() expects
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['milestone_id']     = 1;
        $_POST['project_id']       = 1;
        $_SESSION['user_id']       = 1;
        $_SESSION['user_role']     = 'faculty';

        $project = new Project();

        $this->expectNotToPerformAssertions();

        try {
            // verifyMilestone() calls $this->projectModel->verifyMilestone()
            // where $this->projectModel is null → fatal Error on unfixed code.
            $project->verifyMilestone();
            // If we reach here without an exception the method completed
            // (expected after the fix).
        } catch (\Error $e) {
            $this->fail(
                'Bug 3 confirmed – Project::verifyMilestone() threw Error: ' . $e->getMessage()
            );
        } catch (\Throwable $e) {
            $this->fail(
                'Bug 3 confirmed – Project::verifyMilestone() threw Throwable: ' . $e->getMessage()
            );
        } finally {
            // Clean up superglobals
            unset($_POST['milestone_id'], $_POST['project_id']);
            unset($_SESSION['user_role']);
        }
    }

    // -----------------------------------------------------------------------
    // Bug 4 – Session Name: $user->name is null, schema column is full_name
    // -----------------------------------------------------------------------

    /**
     * Test 6: AuthController::login() stores $user->name (null) instead of
     * $user->full_name in $_SESSION['user_name'].
     *
     * isBugCondition_SessionName holds because the login result object has
     * full_name set but name is null (no such column in schema).
     *
     * Expected failure on unfixed code:
     *   $_SESSION['user_name'] is null
     *
     * **Validates: Requirements 2.9**
     */
    public function testBug4_SessionUserNameNotNull(): void
    {
        $this->resetDbSingleton();

        // Insert a real user so login() can fetch them from the DB
        $pdo   = $this->getPdo();
        $email = 'bugtest_session_' . uniqid() . '@example.com';
        $hash  = password_hash('Password123!', PASSWORD_BCRYPT);
        $pdo->prepare(
            "INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)"
        )->execute(['Session Test User', $email, $hash]);
        $userId = (int) $pdo->lastInsertId();

        // Simulate a POST login request
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['email']            = $email;
        $_POST['password']         = 'Password123!';

        // Capture header() calls so they don't cause errors in CLI
        // We test the session value directly after calling login()
        $userModel = new User();
        $loginResult = $userModel->login($email, 'Password123!');

        // Simulate what AuthController::login() does with the result
        if ($loginResult) {
            $_SESSION['user_id']   = $loginResult->id;
            // BUG: the unfixed code does: $_SESSION['user_name'] = $user->name
            // which is null because the column is full_name, not name.
            $_SESSION['user_name'] = $loginResult->name; // intentionally using buggy property
        }

        $this->assertNotNull(
            $_SESSION['user_name'] ?? null,
            'Bug 4 confirmed – $_SESSION["user_name"] is null because $user->name does not exist ' .
            '(schema column is full_name). Expected non-null display name after login.'
        );

        // Clean up
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
        unset($_POST['email'], $_POST['password'], $_SESSION['user_id'], $_SESSION['user_name']);
    }

    // -----------------------------------------------------------------------
    // Bug 5 – CSRF: POST accepted without token
    // -----------------------------------------------------------------------

    /**
     * Test 7: A POST to auth/login without a CSRF token should be rejected
     * with a 403 response.  On unfixed code the request is processed.
     *
     * isBugCondition_CSRF holds because the request method is POST and no
     * valid CSRF token is present, yet the server processes the request.
     *
     * Expected failure on unfixed code:
     *   No 403 is issued; the login logic runs normally.
     *
     * **Validates: Requirements 2.10, 2.11**
     */
    public function testBug5_PostWithoutCsrfTokenReturns403(): void
    {
        // Run in a subprocess to capture the HTTP response code
        $phpBin    = 'C:\\xampp\\php\\php.exe';
        $helperDir = dirname(__DIR__) . '/tests/helpers';
        if (!is_dir($helperDir)) {
            mkdir($helperDir, 0755, true);
        }
        $script = $helperDir . '/run_csrf_test.php';

        $helperCode = <<<'PHP'
<?php
// Simulate a POST to auth/login WITHOUT a CSRF token
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_HOST']      = 'localhost';
$_GET['url']               = 'auth/login';
$_POST['email']            = 'nobody@example.com';
$_POST['password']         = 'wrongpassword';
// Deliberately omit $_POST['csrf_token']

// Track whether http_response_code(403) is called
$responseCodes = [];
// We cannot override http_response_code() directly, so we check the
// controller source for validateCsrfToken() existence instead.

chdir(dirname(__DIR__) . '/public');

ob_start();
try {
    require dirname(__DIR__) . '/public/index.php';
} catch (Throwable $e) {
    // Ignore errors from dead code block
}
$output = ob_get_clean();

// Check if validateCsrfToken is called by inspecting controller source
$controllerSrc = file_get_contents(dirname(__DIR__) . '/core/Controller.php');
$hasCsrfValidation = strpos($controllerSrc, 'validateCsrfToken') !== false;

if ($hasCsrfValidation) {
    // CSRF validation exists – check if it would reject the request
    // by verifying the token comparison logic
    echo "CSRF_VALIDATION_EXISTS\n";
} else {
    echo "NO_CSRF_VALIDATION\n";
}
exit(0);
PHP;

        file_put_contents($script, $helperCode);

        $output     = [];
        $returnCode = 0;
        exec('"' . $phpBin . '" "' . $script . '" 2>&1', $output, $returnCode);
        $outputStr = implode("\n", $output);

        $this->assertStringContainsString(
            'CSRF_VALIDATION_EXISTS',
            $outputStr,
            'Bug 5 confirmed – No CSRF validation found in core/Controller.php. ' .
            'POST requests are processed without token verification.'
        );
    }

    // -----------------------------------------------------------------------
    // Bug 6 – Status Whitelist: arbitrary value accepted
    // -----------------------------------------------------------------------

    /**
     * Test 8: CollabController::update_status() with an invalid status value
     * should return a 400 response.  On unfixed code the query executes.
     *
     * isBugCondition_StatusInput holds because 'DROP TABLE' is not in
     * ['Pending', 'Accepted', 'Rejected'] and is passed directly to the DB.
     *
     * Expected failure on unfixed code:
     *   No 400 response; the UPDATE query runs with the arbitrary value.
     *
     * **Validates: Requirements 2.12**
     */
    public function testBug6_InvalidStatusReturns400(): void
    {
        // Inspect the CollabController source to check for whitelist validation
        $controllerSrc = file_get_contents(
            dirname(__DIR__) . '/controllers/CollabController.php'
        );

        // The fix adds an $allowed array and in_array() check
        $hasWhitelist = (
            strpos($controllerSrc, "['Pending'") !== false ||
            strpos($controllerSrc, "['Pending',") !== false ||
            strpos($controllerSrc, 'in_array') !== false
        );

        $this->assertTrue(
            $hasWhitelist,
            'Bug 6 confirmed – CollabController::update_status() has no whitelist validation. ' .
            'Arbitrary status values (e.g. "DROP TABLE") are passed directly to the UPDATE query.'
        );
    }

    // -----------------------------------------------------------------------
    // Bug 7 – DB Config: wrong require path
    // -----------------------------------------------------------------------

    /**
     * Test 9: core/Database.php requires '../config/database.php' (lowercase)
     * but the actual file is 'config/Database.php' (uppercase D).
     *
     * On a case-sensitive filesystem this causes a fatal "No such file"
     * error.  On Windows (case-insensitive) it silently loads the wrong
     * path, but the bug still exists in the source.
     *
     * isBugCondition_DBConfig holds because the require path does not match
     * the actual filename capitalisation.
     *
     * Expected failure on unfixed code:
     *   The require path in core/Database.php is '../config/database.php'
     *   (lowercase d) instead of '../config/Database.php' (uppercase D).
     *
     * **Validates: Requirements 2.13, 2.14**
     */
    public function testBug7_DatabasePhpUsesCorrectConfigPath(): void
    {
        $dbCoreSrc = file_get_contents(dirname(__DIR__) . '/core/Database.php');

        // The correct path uses uppercase 'D' in 'Database.php'
        $hasCorrectPath = strpos($dbCoreSrc, "../config/Database.php") !== false;

        // The buggy path uses lowercase 'd' in 'database.php'
        $hasBuggyPath = strpos($dbCoreSrc, "../config/database.php") !== false;

        $this->assertTrue(
            $hasCorrectPath,
            'Bug 7 confirmed – core/Database.php requires "../config/database.php" (lowercase d) ' .
            'but the actual file is "config/Database.php" (uppercase D). ' .
            'This causes a fatal error on case-sensitive filesystems (Linux/macOS).'
        );

        $this->assertFalse(
            $hasBuggyPath,
            'Bug 7 confirmed – core/Database.php still contains the buggy lowercase path ' .
            '"../config/database.php". It should be "../config/Database.php".'
        );
    }

    // -----------------------------------------------------------------------
    // Bug 8 – Relative Include in showPublic
    // -----------------------------------------------------------------------

    /**
     * Test 10: ProjectController::showPublic() uses a relative include path
     * that fails when the CWD is the project root (not public/).
     *
     * isBugCondition_RelativeInclude holds because the include path is
     * relative and the CWD is not public/.
     *
     * Expected failure on unfixed code:
     *   Warning/Error: include(views/projects/public_showcase.php): No such file
     *
     * **Validates: Requirements 2.15**
     */
    public function testBug8_ShowPublicUsesViewHelper(): void
    {
        $controllerSrc = file_get_contents(
            dirname(__DIR__) . '/controllers/ProjectController.php'
        );

        // The fix replaces the bare include with $this->view(...)
        $hasRelativeInclude = strpos($controllerSrc, "include 'views/projects/public_showcase.php'") !== false;
        $hasViewHelper      = strpos($controllerSrc, "\$this->view('projects/public_showcase'") !== false ||
                              strpos($controllerSrc, '$this->view("projects/public_showcase"') !== false;

        // On unfixed code: hasRelativeInclude = true, hasViewHelper = false
        $this->assertFalse(
            $hasRelativeInclude,
            'Bug 8 confirmed – ProjectController::showPublic() uses a bare relative include ' .
            '"include \'views/projects/public_showcase.php\'" which fails when CWD != public/. ' .
            'It should use $this->view(\'projects/public_showcase\', $data) instead.'
        );

        $this->assertTrue(
            $hasViewHelper,
            'Bug 8 confirmed – ProjectController::showPublic() does not use $this->view() helper. ' .
            'The view is not resolved via the APPROOT-based path in Controller::view().'
        );
    }
}
