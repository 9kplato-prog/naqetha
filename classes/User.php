<?php
class User {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function getUserById($id) {
        $query = "SELECT * FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function updateBankInfo($user_id, $bank_name, $account_owner, $iban) {
        $query = "UPDATE users 
                  SET bank_name = :bank, 
                      bank_account_owner = :owner, 
                      iban = :iban 
                  WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":bank", $bank_name);
        $stmt->bindParam(":owner", $account_owner);
        $stmt->bindParam(":iban", $iban);
        $stmt->bindParam(":id", $user_id);
        return $stmt->execute();
    }
    
    public function getCompletedTasks($user_id) {
        $query = "SELECT COUNT(*) as count FROM user_tasks 
                  WHERE user_id = :user_id AND status = 'verified'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    public function getActiveTasks($user_id) {
        $query = "SELECT COUNT(*) as count FROM user_tasks 
                  WHERE user_id = :user_id AND status = 'booked'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
}
?>