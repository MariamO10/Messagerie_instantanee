<?php
require_once __DIR__ . '/config/headers.php';
require_once __DIR__ . '/controllers/MessageController.php';

$messageController = new MessageController();
$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        $action = $_GET['action'] ?? '';
        
        if($action === 'users') {
            $messageController->getUsers();
        } elseif($action === 'unread') {
            $messageController->getUnreadCount();
        } elseif(isset($_GET['user_id'])) {
            $messageController->getMessages($_GET['user_id']);
        } else {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Action non trouvée"]);
        }
        break;
        
    case 'POST':
        $action = $_GET['action'] ?? '';
        
        if($action === 'send') {
            $messageController->sendMessage();
        } else {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Action non trouvée"]);
        }
        break;
        
    case 'PUT':
        if(isset($_GET['read']) && isset($_GET['user_id'])) {
            $messageController->markAsRead($_GET['user_id']);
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