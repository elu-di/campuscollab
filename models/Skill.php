<?php
class Skill extends Model {

    public function getAll(): array {
        $stmt = $this->db->query("SELECT id, name FROM skills ORDER BY name");
        return $stmt->fetchAll();
    }

    public function getUserSkills(int $userId): array {
        $stmt = $this->db->prepare("SELECT skill_id FROM user_skills WHERE user_id = ?");
        $stmt->execute([$userId]);
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'skill_id');
    }

    public function syncUserSkills(int $userId, array $skillIds): bool {
        $this->db->prepare("DELETE FROM user_skills WHERE user_id = ?")->execute([$userId]);
        if (empty($skillIds)) return true;
        $stmt = $this->db->prepare("INSERT IGNORE INTO user_skills (user_id, skill_id) VALUES (?, ?)");
        foreach ($skillIds as $sid) {
            $stmt->execute([$userId, (int)$sid]);
        }
        return true;
    }
}
