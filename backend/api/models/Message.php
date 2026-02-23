<?php
class Message {
    private $conn;
    private $table_name = "messages";

    public $id;
    public $sender_id;
    public $receiver_id;
    public $content;
    public $type;
    public $is_read;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function send() {
        $query = "INSERT INTO " . $this->table_name . "
                (sender_id, receiver_id, content, type) VALUES
                (:sender_id, :receiver_id, :content, :type)";

        $stmt = $this->conn->prepare($query);

        $this->content = htmlspecialchars(strip_tags($this->content));

        $stmt->bindParam(":sender_id", $this->sender_id);
        $stmt->bindParam(":receiver_id", $this->receiver_id);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":type", $this->type);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return $this->getMessageById($this->id);
        }
        return false;
    }

    public function getMessageById($id) {
        $query = "SELECT m.*, 
                         u_sender.username as sender_name,
                         u_receiver.username as receiver_name
                  FROM " . $this->table_name . " m
                  JOIN users u_sender ON m.sender_id = u_sender.id
                  JOIN users u_receiver ON m.receiver_id = u_receiver.id
                  WHERE m.id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getConversation($user1_id, $user2_id) {
        $query = "SELECT m.*, 
                         u_sender.username as sender_name,
                         u_receiver.username as receiver_name
                  FROM " . $this->table_name . " m
                  JOIN users u_sender ON m.sender_id = u_sender.id
                  JOIN users u_receiver ON m.receiver_id = u_receiver.id
                  WHERE (m.sender_id = :user1_id AND m.receiver_id = :user2_id)
                     OR (m.sender_id = :user2_id AND m.receiver_id = :user1_id)
                  ORDER BY m.created_at ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user1_id", $user1_id);
        $stmt->bindParam(":user2_id", $user2_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markAsRead($sender_id, $receiver_id) {
        $query = "UPDATE " . $this->table_name . "
                 SET is_read = 1
                 WHERE sender_id = :sender_id 
                   AND receiver_id = :receiver_id 
                   AND is_read = 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":sender_id", $sender_id);
        $stmt->bindParam(":receiver_id", $receiver_id);
        
        return $stmt->execute();
    }

    public function getUnreadCount($user_id) {
        $query = "SELECT COUNT(*) as count
                 FROM " . $this->table_name . "
                 WHERE receiver_id = :user_id AND is_read = 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['count'];
    }
}
?>