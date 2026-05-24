<?php
class User extends Model {

    public function register($name, $email, $password) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare(
            "INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)"
        );
        return $stmt->execute([$name, $email, $hash]);
    }

    public function login($email, $password) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user->password_hash)) {
            return $user;
        }
        return false;
    }

    public function getUserById($id) {
        $stmt = $this->db->prepare(
            "SELECT id, full_name, email, bio, university, avatar, role, created_at FROM users WHERE id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getFullProfile(int $id): object|false {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.full_name, u.email, u.bio, u.university, u.avatar, u.role, u.created_at,
                    GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR ', ') AS skill_names
             FROM users u
             LEFT JOIN user_skills us ON u.id = us.user_id
             LEFT JOIN skills s ON us.skill_id = s.id
             WHERE u.id = ?
             GROUP BY u.id"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function updateProfile(int $id, string $bio, string $university, string $avatar): bool {
        $stmt = $this->db->prepare(
            "UPDATE users SET bio = ?, university = ?, avatar = ? WHERE id = ?"
        );
        return $stmt->execute([$bio, $university, $avatar, $id]);
    }
}
