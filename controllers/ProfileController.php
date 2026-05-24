<?php
class ProfileController extends Controller {
    private $userModel;
    private $skillModel;
    private $projectModel;

    public function __construct() {
        $this->userModel   = $this->model('User');
        $this->skillModel  = $this->model('Skill');
        $this->projectModel = $this->model('Project');
    }

    public function index() {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        $this->redirect('profile/show/' . $_SESSION['user_id']);
    }

    public function show($userId) {
        $userId  = (int)$userId;
        $profile = $this->userModel->getFullProfile($userId);
        if (!$profile) $this->redirect('project/index');

        $projects = $this->projectModel->getProjectsByUser($userId);
        $this->view('profile/view', [
            'profile'  => $profile,
            'projects' => $projects,
        ]);
    }

    public function edit() {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');

        $allSkills    = $this->skillModel->getAll();
        $userSkillIds = $this->skillModel->getUserSkills($_SESSION['user_id']);
        $profile      = $this->userModel->getFullProfile($_SESSION['user_id']);

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->validateCsrfToken();

            $bio        = trim($_POST['bio']        ?? '');
            $university = trim($_POST['university'] ?? '');
            $skillIds   = $_POST['skills']          ?? [];
            $avatar     = $profile->avatar ?? 'default_avatar.png';

            // Handle avatar upload
            if (!empty($_FILES['avatar']['name'])) {
                $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
                $finfo   = finfo_open(FILEINFO_MIME_TYPE);
                $mime    = finfo_file($finfo, $_FILES['avatar']['tmp_name']);
                finfo_close($finfo);

                if (!in_array($mime, $allowed)) {
                    $this->view('profile/edit', [
                        'profile'      => $profile,
                        'allSkills'    => $allSkills,
                        'userSkillIds' => $userSkillIds,
                        'error'        => 'Invalid image type. Use JPG, PNG, GIF or WebP.',
                        'csrf_token'   => $this->generateCsrfToken(),
                    ]);
                    return;
                }
                if ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
                    $this->view('profile/edit', [
                        'profile'      => $profile,
                        'allSkills'    => $allSkills,
                        'userSkillIds' => $userSkillIds,
                        'error'        => 'Image must be under 2MB.',
                        'csrf_token'   => $this->generateCsrfToken(),
                    ]);
                    return;
                }
                $ext    = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
                $avatar = 'avatar_' . $_SESSION['user_id'] . '.' . $ext;
                $dest   = APPROOT . '/public/assets/uploads/avatars/' . $avatar;
                if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
                move_uploaded_file($_FILES['avatar']['tmp_name'], $dest);
            }

            $this->userModel->updateProfile($_SESSION['user_id'], $bio, $university, $avatar);
            $this->skillModel->syncUserSkills($_SESSION['user_id'], $skillIds);
            $this->redirect('profile/show/' . $_SESSION['user_id']);
        } else {
            $this->view('profile/edit', [
                'profile'      => $profile,
                'allSkills'    => $allSkills,
                'userSkillIds' => $userSkillIds,
                'csrf_token'   => $this->generateCsrfToken(),
            ]);
        }
    }
}
