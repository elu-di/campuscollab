<?php
class HomeController extends Controller {
    private $projectModel;

    public function __construct() {
        $this->projectModel = $this->model('Project');
    }

    public function index() {
        // Fetch 3 most recent projects for the home page showcase
        $projects = $this->projectModel->getAll();
        $recentProjects = array_slice($projects, 0, 3);
        
        $this->view('home/index', ['projects' => $recentProjects]);
    }
}
