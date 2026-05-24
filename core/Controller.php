<?php
abstract class Controller {

    // Load model
    protected function model($model) {
        require_once '../models/' . $model . '.php';
        return new $model();
    }

    // Load view — resolves via APPROOT so it works regardless of CWD
    protected function view($view, $data = []) {
        $viewFile = APPROOT . '/views/' . $view . '.php';
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            die("View not found: " . htmlspecialchars($view));
        }
    }

    // Redirect helper
    protected function redirect($url) {
        header('Location: ' . URLROOT . '/' . $url);
        exit();
    }

    // Fix Bug 5: generate a cryptographically random CSRF token and store in session
    protected function generateCsrfToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // Fix Bug 5: validate submitted CSRF token against session token
    protected function validateCsrfToken(): void {
        $submitted = $_POST['csrf_token'] ?? '';
        $stored    = $_SESSION['csrf_token'] ?? '';

        if (empty($stored) || !hash_equals($stored, $submitted)) {
            http_response_code(403);
            die('Invalid or missing CSRF token.');
        }
    }
}
