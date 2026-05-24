<?php
class AuthController extends Controller {
    private $userModel;

    public function __construct() {
        $this->userModel = $this->model('User');
    }

    public function login() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->validateCsrfToken();
            $email    = $_POST['email']    ?? '';
            $password = $_POST['password'] ?? '';
            $user = $this->userModel->login($email, $password);
            if ($user) {
                $_SESSION['user_id']   = $user->id;
                $_SESSION['user_name'] = $user->full_name;
                $_SESSION['user_role'] = $user->role ?? 'student';
                $this->redirect('project/dashboard');
            } else {
                $this->view('auth/login', ['error' => 'Invalid credentials', 'csrf_token' => $this->generateCsrfToken()]);
            }
        } else {
            $this->view('auth/login', ['csrf_token' => $this->generateCsrfToken()]);
        }
    }

    public function register() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->validateCsrfToken();
            $name     = trim($_POST['name']     ?? '');
            $email    = trim($_POST['email']    ?? '');
            $password = $_POST['password']      ?? '';
            if ($this->userModel->register($name, $email, $password)) {
                $this->redirect('auth/login');
            } else {
                $this->view('auth/register', ['error' => 'Registration failed. Email might already exist.', 'csrf_token' => $this->generateCsrfToken()]);
            }
        } else {
            $this->view('auth/register', ['csrf_token' => $this->generateCsrfToken()]);
        }
    }

    public function logout() {
        session_destroy();
        $this->redirect('auth/login');
    }
}
