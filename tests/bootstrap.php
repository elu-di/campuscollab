<?php
/**
 * PHPUnit Bootstrap for CampusCollab
 *
 * Sets up the environment so that core classes can be loaded and tested
 * without a running web server. The working directory is set to the
 * project root so that relative paths in the application code resolve
 * correctly (e.g. '../config/...' from core/ becomes 'config/...').
 */

// Ensure we are always running from the project root
chdir(dirname(__DIR__));

// Start a session so that $_SESSION is available in tests
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load application constants (APPROOT, URLROOT, SITENAME)
require_once __DIR__ . '/../config/constants.php';

// Load core infrastructure
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Model.php';
require_once __DIR__ . '/../core/Controller.php';

// Load models
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Project.php';
require_once __DIR__ . '/../models/Collaboration.php';

// Load controllers
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/CollabController.php';
require_once __DIR__ . '/../controllers/ProjectController.php';
