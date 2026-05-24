<?php
class FacultyController extends Controller {
    private $projectModel;

    public function __construct() {
        $this->projectModel = $this->model('Project');
    }

    private function requireFaculty() {
        if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'faculty') {
            $this->redirect('auth/login');
        }
    }

    public function dashboard() {
        $this->requireFaculty();
        $projects = $this->projectModel->getAllWithDetails();
        // Attach milestones and feedback to each project
        foreach ($projects as $project) {
            $project->milestones = $this->projectModel->getMilestonesForProject($project->id);
            $project->feedback   = $this->projectModel->getFeedbackForProject($project->id);
        }
        $this->view('faculty/dashboard', [
            'projects'   => $projects,
            'csrf_token' => $this->generateCsrfToken(),
        ]);
    }

    public function verifyMilestone() {
        $this->requireFaculty();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('faculty/dashboard');
        $this->validateCsrfToken();

        $milestoneId = (int)($_POST['milestone_id'] ?? 0);
        $projectId   = (int)($_POST['project_id']   ?? 0);
        if ($milestoneId) {
            $this->projectModel->doVerifyMilestone($milestoneId, $_SESSION['user_id']);
        }
        $this->redirect('faculty/dashboard');
    }

    public function addFeedback() {
        $this->requireFaculty();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('faculty/dashboard');
        $this->validateCsrfToken();

        $projectId    = (int)($_POST['project_id']    ?? 0);
        $feedbackText = trim($_POST['feedback_text']  ?? '');
        if ($projectId && $feedbackText !== '') {
            $this->projectModel->doAddFeedback($projectId, $_SESSION['user_id'], $feedbackText);
        }
        $this->redirect('faculty/dashboard');
    }
}
