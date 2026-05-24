<?php
class CollabController extends Controller {
    private $collabModel;
    private $notifModel;
    private $projectModel;

    public function __construct() {
        $this->collabModel  = $this->model('Collaboration');
        $this->notifModel   = $this->model('Notification');
        $this->projectModel = $this->model('Project');
    }

    public function apply($project_id) {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->validateCsrfToken();
            $message = trim($_POST['message'] ?? '');
            if ($this->collabModel->apply($project_id, $_SESSION['user_id'], $message)) {
                // Feature 6: notify project owner
                $project = $this->projectModel->getProjectById($project_id);
                if ($project) {
                    $this->notifModel->create(
                        $project->owner_id,
                        'application_received',
                        htmlspecialchars($_SESSION['user_name']) . ' applied to your project "' . htmlspecialchars($project->title) . '".',
                        URLROOT . '/collab/applications/' . $project_id
                    );
                }
                $this->redirect('project/detail/' . $project_id);
            }
        } else {
            $this->view('projects/apply', [
                'project_id' => $project_id,
                'csrf_token' => $this->generateCsrfToken(),
            ]);
        }
    }

    public function applications($project_id) {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        $applications = $this->collabModel->getApplicationsForProject($project_id);
        $this->view('projects/applications', [
            'applications' => $applications,
            'project_id'   => $project_id,
            'csrf_token'   => $this->generateCsrfToken(),
        ]);
    }

    // Feature 3: my applications page
    public function myApplications() {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        $applications = $this->collabModel->getMyApplications($_SESSION['user_id']);
        $this->view('projects/my_applications', ['applications' => $applications]);
    }

    public function update_status($id, $status) {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');

        $allowed = ['Pending','Accepted','Rejected'];
        if (!in_array($status, $allowed, true)) {
            http_response_code(400);
            die('Invalid status value.');
        }

        $this->collabModel->updateStatus($id, $status);

        // Feature 6: notify the applicant
        $app = $this->collabModel->getApplicationById($id);
        if ($app) {
            $project = $this->projectModel->getProjectById($app->project_id);
            $msg = 'Your application for "' . htmlspecialchars($project->title ?? '') . '" was ' . $status . '.';
            $this->notifModel->create(
                $app->applicant_id,
                'status_changed',
                $msg,
                URLROOT . '/collab/myApplications'
            );
        }

        $this->redirect('project/dashboard');
    }
}
