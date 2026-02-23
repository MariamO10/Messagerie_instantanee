<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Message.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/AuthController.php';

class MessageController {
    private $db;
    private $message;
    private $user;
    private $auth;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->message = new Message($this->db);
        $this->user = new User($this->db);
        $this->auth = new AuthController();
    }

    private function authenticate() {
        $headers = getallheaders();
        $token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');
        
        if(!$token) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Token manquant"]);
            exit();
        }

        $user_id = $this->auth->validateToken($token);
        if(!$user_id) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Token invalide"]);
            exit();
        }

        return $user_id;
    }

    public function getUsers() {
        $current_user_id = $this->authenticate();
        
        $users = $this->user->getAllUsers($current_user_id);
        
        http_response_code(200);
        echo json_encode(["success" => true, "users" => $users]);
    }

    public function getMessages($receiver_id) {
        $current_user_id = $this->authenticate();
        
        $messages = $this->message->getConversation($current_user_id, $receiver_id);
        
        http_response_code(200);
        echo json_encode(["success" => true, "messages" => $messages]);
    }

    public function sendMessage() {
        $current_user_id = $this->authenticate();
        
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->receiver_id) && !empty($data->content)) {
            $this->message->sender_id = $current_user_id;
            $this->message->receiver_id = $data->receiver_id;
            $this->message->content = $data->content;
            $this->message->type = $data->type ?? 'text';

            $message = $this->message->send();
            
            if($message) {
                http_response_code(201);
                echo json_encode(["success" => true, "message" => $message]);
            } else {
                http_response_code(500);
                echo json_encode(["success" => false, "message" => "Erreur lors de l'envoi"]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Données incomplètes"]);
        }
    }

    public function markAsRead($sender_id) {
        $current_user_id = $this->authenticate();
        
        $result = $this->message->markAsRead($sender_id, $current_user_id);
        
        if($result) {
            http_response_code(200);
            echo json_encode(["success" => true, "message" => "Messages marqués comme lus"]);
        } else {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Erreur"]);
        }
    }

    public function getUnreadCount() {
        $current_user_id = $this->authenticate();
        
        $count = $this->message->getUnreadCount($current_user_id);
        
        http_response_code(200);
        echo json_encode(["success" => true, "unread_count" => $count]);
    }
}
?>