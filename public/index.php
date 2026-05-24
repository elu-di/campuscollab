<?php
session_start();
require_once '../config/constants.php';
require_once '../core/Database.php';
require_once '../core/Model.php';
require_once '../core/Controller.php';

// Basic front-controller router: /?url=controller/action/param1/param2
$url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : '';
$url = filter_var($url, FILTER_SANITIZE_URL);
$url = explode('/', $url);

$controllerName = 'HomeController';
$actionName     = 'index';

if (isset($url[0]) && $url[0] !== '') {
    $controllerName = ucfirst($url[0]) . 'Controller';
    unset($url[0]);
}

$controllerFile = '../controllers/' . $controllerName . '.php';

if (file_exists($controllerFile)) {
    require_once $controllerFile;
    $controller = new $controllerName();

    if (isset($url[1]) && method_exists($controller, $url[1])) {
        // Only dispatch to public methods — block access to inherited helpers
        $reflection = new ReflectionMethod($controller, $url[1]);
        if ($reflection->isPublic()) {
            $actionName = $url[1];
            unset($url[1]);
        }
    }

    $params = $url ? array_values($url) : [];
    call_user_func_array([$controller, $actionName], $params);
    // Fix Bug 2: removed dead code block that was here — it caused fatal errors on every request
} else {
    http_response_code(404);
    die("Page not found.");
}
