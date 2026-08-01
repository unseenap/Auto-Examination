<?php
require_once __DIR__ . '/Database.php';

class User {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function login($username, $password) {
        $sql = "SELECT * FROM users WHERE username = ? AND status = 'active'";
        $user = $this->db->fetchOne($sql, [$username]);
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid username or password'];
        }
        
        if (password_verify($password, $user['password'])) {
            return ['success' => true, 'user' => $user];
        }
        
        return ['success' => false, 'message' => 'Invalid username or password'];
    }
    
    public function create($username, $name, $email, $password, $role, $status = 'active') {
        $data = [
            'username' => $username,
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'status' => $status,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->db->insert('users', $data);
    }
    
    public function getAll() {
        return $this->db->fetchAll("SELECT id, username, name, role, email, status, created_at FROM users ORDER BY created_at DESC");
    }
    
    public function getById($id) {
        return $this->db->fetchOne("SELECT id, username, name, role, email, status FROM users WHERE id = ?", [$id]);
    }
    
    public function getByUsername($username) {
        return $this->db->fetchOne("SELECT * FROM users WHERE username = ?", [$username]);
    }
    
    public function update($id, $data) {
        return $this->db->update('users', $data, 'id = ?', [$id]);
    }
    
    public function delete($id) {
        return $this->db->delete('users', 'id = ?', [$id]);
    }
}
?>
