<?php
// Utilisez __DIR__ pour avoir le chemin absolu
require_once __DIR__ . '/config/headers.php';
require_once __DIR__ . '/controllers/AuthController.php';

$auth = new AuthController();
$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'POST':
        $action = $_GET['action'] ?? '';
        
        if($action === 'register') {
            $auth->register();
        } elseif($action === 'login') {
            $auth->login();
        } elseif($action === 'logout') {
            $auth->logout();
        } else {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Action non trouvée"]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(["success" => false, "message" => "Méthode non autorisée"]);
        break;
}
?>