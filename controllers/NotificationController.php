<?php
class NotificationController extends Controller {
    private $notifModel;

    public function __construct() {
        $this->notifModel = $this->model('Notification');
    }

    public function index() {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        $notifications = $this->notifModel->getForUser($_SESSION['user_id']);
        $this->notifModel->markAllRead($_SESSION['user_id']);
        $this->view('notifications/index', ['notifications' => $notifications]);
    }

    public function markRead($id) {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        $this->notifModel->markRead((int)$id, $_SESSION['user_id']);
        $this->redirect('notification/index');
    }
}
