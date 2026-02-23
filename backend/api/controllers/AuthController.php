<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $db;
    private $user;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->user = new User($this->db);
    }

    public function register() {
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->username) && !empty($data->email) && !empty($data->password)) {
            $this->user->username = $data->username;
            $this->user->email = $data->email;
            $this->user->password = $data->password;

            if($this->user->register()) {
                $token = $this->generateToken($this->user->id);
                
                http_response_code(201);
                echo json_encode([
                    "success" => true,
                    "message" => "Utilisateur créé avec succès",
                    "token" => $token,
                    "user" => [
                        "id" => $this->user->id,
                        "username" => $this->user->username,
                        "email" => $this->user->email,
                        "avatar" => $this->user->avatar
                    ]
                ]);
            } else {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Impossible de créer l'utilisateur"]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Données incomplètes"]);
        }
    }

    public function login() {
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->email) && !empty($data->password)) {
            $this->user->email = $data->email;
            $this->user->password = $data->password;

            if($this->user->login()) {
                $token = $this->generateToken($this->user->id);
                
                http_response_code(200);
                echo json_encode([
                    "success" => true,
                    "message" => "Connexion réussie",
                    "token" => $token,
                    "user" => [
                        "id" => $this->user->id,
                        "username" => $this->user->username,
                        "email" => $this->user->email,
                        "avatar" => $this->user->avatar
                    ]
                ]);
            } else {
                http_response_code(401);
                echo json_encode(["success" => false, "message" => "Email ou mot de passe incorrect"]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Données incomplètes"]);
        }
    }

    public function logout() {
        $headers = getallheaders();
        $token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');
        
        if($token) {
            $user_id = $this->validateToken($token);
            if($user_id) {
                $this->user->setOffline($user_id);
                http_response_code(200);
                echo json_encode(["success" => true, "message" => "Déconnexion réussie"]);
                return;
            }
        }
        
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Non autorisé"]);
    }

    private function generateToken($user_id) {
        $payload = [
            'user_id' => $user_id,
            'exp' => time() + (7 * 24 * 60 * 60)
        ];
        return base64_encode(json_encode($payload));
    }

    public function validateToken($token) {
        try {
            $payload = json_decode(base64_decode($token), true);
            if($payload && $payload['exp'] > time()) {
                return $payload['user_id'];
            }
        } catch(Exception $e) {
            return false;
        }
        return false;
    }
}
?>