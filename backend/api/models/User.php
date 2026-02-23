<?php
class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $username;
    public $email;
    public $password;
    public $avatar;
    public $is_online;
    public $last_seen;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function register() {
        $query = "INSERT INTO " . $this->table_name . "
                (username, email, password) VALUES
                (:username, :email, :password)";

        $stmt = $this->conn->prepare($query);

        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->password = password_hash($this->password, PASSWORD_BCRYPT);

        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":password", $this->password);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function login() {
        $query = "SELECT id, username, email, password, avatar, is_online 
                 FROM " . $this->table_name . " 
                 WHERE email = :email";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if(password_verify($this->password, $row['password'])) {
                $this->id = $row['id'];
                $this->username = $row['username'];
                $this->email = $row['email'];
                $this->avatar = $row['avatar'];
                $this->is_online = $row['is_online'];
                
                $this->setOnline($this->id);
                
                return true;
            }
        }
        return false;
    }

    public function setOnline($user_id) {
        $query = "UPDATE " . $this->table_name . "
                 SET is_online = 1, last_seen = CURRENT_TIMESTAMP
                 WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $user_id);
        return $stmt->execute();
    }

    public function setOffline($user_id) {
        $query = "UPDATE " . $this->table_name . "
                 SET is_online = 0, last_seen = CURRENT_TIMESTAMP
                 WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $user_id);
        return $stmt->execute();
    }

    public function getAllUsers($current_user_id) {
        $query = "SELECT id, username, email, avatar, is_online, last_seen
                 FROM " . $this->table_name . "
                 WHERE id != :current_user_id
                 ORDER BY is_online DESC, username ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":current_user_id", $current_user_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserById($id) {
        $query = "SELECT id, username, email, avatar, is_online, last_seen
                 FROM " . $this->table_name . "
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>