<?php
require_once 'vendor/autoload.php';
require_once 'api/config/database.php';

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;

class ChatServer implements MessageComponentInterface {
    private $clients;
    private $users;
    private $db;

    public function __construct() {
        $this->clients = new \SplObjectStorage;
        $this->users = [];
        
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function onOpen(ConnectionInterface $conn) {
        $this->clients->attach($conn);
        echo "Nouvelle connexion: {$conn->resourceId}\n";
    }

    public function onMessage(ConnectionInterface $from, $msg) {
        $data = json_decode($msg);
        
        if (!$data) {
            echo "Message invalide reçu\n";
            return;
        }
        
        switch($data->type) {
            case 'auth':
                $this->authenticateUser($from, $data);
                break;
                
            case 'message':
                $this->sendMessage($from, $data);
                break;
                
            case 'typing':
                $this->sendTypingStatus($from, $data);
                break;
                
            case 'read':
                $this->markAsRead($from, $data);
                break;
        }
    }

    public function onClose(ConnectionInterface $conn) {
        foreach($this->users as $userId => $connection) {
            if($connection === $conn) {
                unset($this->users[$userId]);
                $this->setUserOffline($userId);
                $this->broadcastUserStatus($userId, false);
                break;
            }
        }
        
        $this->clients->detach($conn);
        echo "Connexion fermée: {$conn->resourceId}\n";
    }

    public function onError(ConnectionInterface $conn, \Exception $e) {
        echo "Erreur: {$e->getMessage()}\n";
        $conn->close();
    }

    private function authenticateUser($conn, $data) {
        if (!isset($data->userId)) {
            echo "Tentative d'auth sans userId\n";
            return;
        }
        
        $userId = $data->userId;
        $this->users[$userId] = $conn;
        
        try {
            $query = "UPDATE users SET is_online = 1, last_seen = CURRENT_TIMESTAMP WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $userId);
            $stmt->execute();
            
            echo "Utilisateur $userId authentifié\n";
        } catch (Exception $e) {
            echo "Erreur DB auth: " . $e->getMessage() . "\n";
        }
        
        $this->broadcastUserStatus($userId, true);
        $this->sendOnlineUsers($conn);
    }

    private function sendMessage($from, $data) {
        if (!isset($data->receiver_id) || !isset($data->content) || !isset($data->sender_id)) {
            echo "Message incomplet\n";
            return;
        }

        $message = [
            'type' => 'new_message',
            'message' => [
                'id' => $data->messageId ?? time(),
                'sender_id' => $data->sender_id,
                'receiver_id' => $data->receiver_id,
                'content' => $data->content,
                'created_at' => date('Y-m-d H:i:s'),
                'is_read' => 0
            ]
        ];

        if(isset($this->users[$data->receiver_id])) {
            $this->users[$data->receiver_id]->send(json_encode($message));
            echo "Message envoyé à {$data->receiver_id}\n";
        }

        $from->send(json_encode([
            'type' => 'message_sent',
            'message_id' => $data->messageId ?? time(),
            'temp_id' => $data->temp_id ?? null
        ]));
    }

    private function sendTypingStatus($from, $data) {
        if (!isset($data->receiver_id) || !isset($data->sender_id)) {
            return;
        }
        
        if(isset($this->users[$data->receiver_id])) {
            $this->users[$data->receiver_id]->send(json_encode([
                'type' => 'typing',
                'sender_id' => $data->sender_id,
                'is_typing' => $data->is_typing ?? true
            ]));
        }
    }

    private function markAsRead($from, $data) {
        if (!isset($data->sender_id) || !isset($data->receiver_id)) {
            return;
        }
        
        try {
            $query = "UPDATE messages SET is_read = 1 
                      WHERE sender_id = :sender_id AND receiver_id = :receiver_id AND is_read = 0";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':sender_id', $data->sender_id);
            $stmt->bindParam(':receiver_id', $data->receiver_id);
            $stmt->execute();

            if(isset($this->users[$data->sender_id])) {
                $this->users[$data->sender_id]->send(json_encode([
                    'type' => 'messages_read',
                    'by_user_id' => $data->receiver_id
                ]));
            }
        } catch (Exception $e) {
            echo "Erreur markAsRead: " . $e->getMessage() . "\n";
        }
    }

    private function broadcastUserStatus($userId, $isOnline) {
        $status = [
            'type' => 'user_status',
            'user_id' => $userId,
            'is_online' => $isOnline
        ];

        foreach($this->clients as $client) {
            $client->send(json_encode($status));
        }
    }

    private function sendOnlineUsers($conn) {
        $onlineUsers = array_keys($this->users);
        $conn->send(json_encode([
            'type' => 'online_users',
            'users' => $onlineUsers
        ]));
    }

    private function setUserOffline($userId) {
        try {
            $query = "UPDATE users SET is_online = 0, last_seen = CURRENT_TIMESTAMP WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $userId);
            $stmt->execute();
        } catch (Exception $e) {
            echo "Erreur setUserOffline: " . $e->getMessage() . "\n";
        }
    }
}

use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;

$server = IoServer::factory(
    new HttpServer(
        new WsServer(
            new ChatServer()
        )
    ),
    8080
);

echo "====================================\n";
echo "Serveur WebSocket démarré sur le port 8080\n";
echo "Pour tester: ws://localhost:8080\n";
echo "Appuyez sur Ctrl+C pour arrêter\n";
echo "====================================\n";

$server->run();
?>
