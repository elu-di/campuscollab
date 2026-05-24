<?php
class ProjectController extends Controller {
    private $projectModel;

    public function __construct() {
        $this->projectModel = $this->model('Project');
    }

    // Feature 2: search & filter
    public function index() {
        $q        = trim($_GET['q']        ?? '');
        $category = trim($_GET['category'] ?? '');
        $status   = trim($_GET['status']   ?? '');
        $page     = max(1, (int)($_GET['page'] ?? 1));
        $perPage  = 12;

        $projects = $this->projectModel->search($q, $category, $status, $page, $perPage);
        $total    = $this->projectModel->lastSearchTotal;
        $totalPages = (int)ceil($total / $perPage);

        $this->view('projects/explore', [
            'projects'   => $projects,
            'q'          => $q,
            'category'   => $category,
            'status'     => $status,
            'page'       => $page,
            'totalPages' => $totalPages,
        ]);
    }

    public function dashboard() {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');

        $projects    = $this->projectModel->getProjectsByUser($_SESSION['user_id']);
        $recommended = $this->projectModel->getRecommendedProjects($_SESSION['user_id']); // Feature 5

        $this->view('projects/dashboard', [
            'projects'    => $projects,
            'recommended' => $recommended,
            'csrf_token'  => $this->generateCsrfToken(),
        ]);
    }

    public function create() {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->validateCsrfToken();
            $title       = trim($_POST['title']       ?? '');
            $description = trim($_POST['description'] ?? '');
            $category    = trim($_POST['category']    ?? '');

            if ($this->projectModel->create($_SESSION['user_id'], $title, $description, $category)) {
                $this->redirect('project/dashboard');
            } else {
                $this->view('projects/create', ['error' => 'Failed to create project', 'csrf_token' => $this->generateCsrfToken()]);
            }
        } else {
            $this->view('projects/create', ['csrf_token' => $this->generateCsrfToken()]);
        }
    }

    public function edit($id) {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        $project = $this->projectModel->getProjectById($id);
        if (!$project || $project->owner_id != $_SESSION['user_id']) $this->redirect('project/dashboard');

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->validateCsrfToken();
            $title       = trim($_POST['title']       ?? '');
            $description = trim($_POST['description'] ?? '');
            $category    = trim($_POST['category']    ?? '');
            if ($this->projectModel->update($id, $title, $description, $category)) {
                $this->redirect('project/dashboard');
            } else {
                $this->view('projects/edit', ['project' => $project, 'error' => 'Failed to update', 'csrf_token' => $this->generateCsrfToken()]);
            }
        } else {
            $this->view('projects/edit', ['project' => $project, 'csrf_token' => $this->generateCsrfToken()]);
        }
    }

    public function delete($id) {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        $project = $this->projectModel->getProjectById($id);
        if ($project && $project->owner_id == $_SESSION['user_id']) {
            $this->projectModel->delete($id);
        }
        $this->redirect('project/dashboard');
    }

    // Feature 4: project status management
    public function updateStatus($id) {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('project/dashboard');
        $this->validateCsrfToken();

        $project = $this->projectModel->getProjectById($id);
        if (!$project || $project->owner_id != $_SESSION['user_id']) $this->redirect('project/dashboard');

        $allowed = ['Open','Closed','Completed'];
        $status  = $_POST['status'] ?? '';
        if (in_array($status, $allowed, true)) {
            $this->projectModel->updateStatus((int)$id, $status);
        }
        $this->redirect('project/dashboard');
    }

    public function detail($id) {
        $project    = $this->projectModel->getProjectById($id);
        if (!$project) $this->redirect('project/index');
        $milestones = $this->projectModel->getMilestonesForProject((int)$id);
        $members    = $this->projectModel->getProjectMembers((int)$id);
        $this->view('projects/detail', [
            'project'    => $project,
            'milestones' => $milestones,
            'members'    => $members,
            'csrf_token' => $this->generateCsrfToken(),
        ]);
    }

    // Feature 9: enhanced public showcase
    public function showPublic($projectId) {
        $project = $this->projectModel->getProjectById($projectId);
        if (!$project) $this->redirect('project/index');

        $members    = $this->projectModel->getProjectMembers($projectId);
        $milestones = $this->projectModel->getMilestonesForProject($projectId);
        $feedback   = $this->projectModel->getFeedbackForProject($projectId);

        $this->view('projects/public_showcase', [
            'project'    => $project,
            'members'    => $members,
            'milestones' => $milestones,
            'feedback'   => $feedback,
        ]);
    }

    public function addMilestone($id) {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('project/detail/' . $id);
        $this->validateCsrfToken();

        $project = $this->projectModel->getProjectById($id);
        if (!$project || $project->owner_id != $_SESSION['user_id']) $this->redirect('project/dashboard');

        $title      = trim($_POST['milestone_title'] ?? '');
        $desc       = trim($_POST['milestone_desc']  ?? '');
        $targetDate = trim($_POST['target_date']     ?? '') ?: null;

        if ($title) {
            $this->projectModel->addMilestone((int)$id, $title, $desc, $targetDate);
        }
        $this->redirect('project/detail/' . $id);
    }

    public function deleteMilestone($milestoneId) {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        // Verify ownership via the milestone's project
        $ms = $this->projectModel->getMilestoneById((int)$milestoneId);
        if ($ms) {
            $project = $this->projectModel->getProjectById($ms->project_id);
            if ($project && $project->owner_id == $_SESSION['user_id']) {
                $this->projectModel->deleteMilestone((int)$milestoneId);
            }
            $this->redirect('project/detail/' . $ms->project_id);
        }
        $this->redirect('project/dashboard');
    }

    // FIX: Added missing method signature below
    public function verifyMilestone() {
        if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'faculty') $this->redirect('auth/login');
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->validateCsrfToken();
            $milestoneId = (int)($_POST['milestone_id'] ?? 0);
            $projectId   = (int)($_POST['project_id']   ?? 0);
            if ($milestoneId) $this->projectModel->doVerifyMilestone($milestoneId, $_SESSION['user_id']);
            $this->redirect('project/detail/' . $projectId);
        }
    }

    public function addFeedback() {
        if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'faculty') $this->redirect('auth/login');
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->validateCsrfToken();
            $projectId    = (int)($_POST['project_id']   ?? 0);
            $feedbackText = trim($_POST['feedback_text'] ?? '');
            if ($projectId && $feedbackText !== '') $this->projectModel->doAddFeedback($projectId, $_SESSION['user_id'], $feedbackText);
            $this->redirect('project/detail/' . $projectId);
        }
    }
}