<?php
class Project extends Model {

    public function create($owner_id, $title, $description, $category = '') {
        $stmt = $this->db->prepare(
            "INSERT INTO projects (owner_id, title, description, category) VALUES (?, ?, ?, ?)"
        );
        return $stmt->execute([$owner_id, $title, $description, $category ?: null]);
    }

    public function getAll() {
        $stmt = $this->db->query(
            "SELECT p.*, u.full_name AS owner_name
             FROM projects p JOIN users u ON p.owner_id = u.id
             WHERE p.status = 'Open'
             ORDER BY p.created_at DESC"
        );
        return $stmt->fetchAll();
    }

   public function search(string $q, string $category, string $status, int $page = 1, int $perPage = 12): array {
        $allowed_status = ['Open','Closed','Completed'];
        $where  = [];
        $params = [];

        if ($q !== '') {
            $where[]  = "(p.title LIKE ? OR p.description LIKE ?)";
            $params[] = "%$q%";
            $params[] = "%$q%";
        }
        if ($category !== '') {
            $where[]  = "p.category = ?";
            $params[] = $category;
        }
        if (in_array($status, $allowed_status)) {
            $where[]  = "p.status = ?";
            $params[] = $status;
        } else {
            $where[] = "p.status = 'Open'";
        }

        $whereSQL = $where ? " WHERE " . implode(" AND ", $where) : "";

        // Total count (This remains unaffected and works perfectly fine)
        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM projects p" . $whereSQL);
        $countStmt->execute($params);
        $this->lastSearchTotal = (int)$countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT p.*, u.full_name AS owner_name
                FROM projects p JOIN users u ON p.owner_id = u.id"
             . $whereSQL
             . " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";

        $stmt = $this->db->prepare($sql);
        
        // 1. Bind the dynamic WHERE filters first (using 1-based indexing)
        $bindIndex = 1;
        foreach ($params as $param) {
            $stmt->bindValue($bindIndex, $param, PDO::PARAM_STR);
            $bindIndex++;
        }

        // 2. Explicitly bind LIMIT and OFFSET as actual integers
        $stmt->bindValue($bindIndex, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($bindIndex + 1, $offset, PDO::PARAM_INT);

        // 3. Execute without passing an array arguments
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public int $lastSearchTotal = 0;

    public function getProjectsByUser($owner_id) {
        $stmt = $this->db->prepare(
            "SELECT * FROM projects WHERE owner_id = ? ORDER BY created_at DESC"
        );
        $stmt->execute([$owner_id]);
        return $stmt->fetchAll();
    }

    public function getProjectById($id) {
        $stmt = $this->db->prepare(
            "SELECT p.*, u.full_name AS owner_name
             FROM projects p JOIN users u ON p.owner_id = u.id
             WHERE p.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function update($id, $title, $description, $category = '') {
        $stmt = $this->db->prepare(
            "UPDATE projects SET title = ?, description = ?, category = ? WHERE id = ?"
        );
        return $stmt->execute([$title, $description, $category ?: null, $id]);
    }

    public function updateStatus(int $id, string $status): bool {
        $stmt = $this->db->prepare("UPDATE projects SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM projects WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function updateEmbedLink($projectId, $embedLink) {
        $stmt = $this->db->prepare("UPDATE projects SET embed_link = ? WHERE id = ?");
        return $stmt->execute([$embedLink, $projectId]);
    }

    public function getProjectMembers($projectId) {
        $stmt = $this->db->prepare(
            "SELECT u.full_name AS username, u.id AS user_id, a.message AS role
             FROM users u
             JOIN applications a ON u.id = a.applicant_id
             WHERE a.project_id = ? AND a.status = 'Accepted'"
        );
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    public function getRecommendedProjects($userId) {
        $stmt = $this->db->prepare(
            "SELECT DISTINCT p.*, u.full_name AS owner_name
             FROM projects p
             JOIN users u ON p.owner_id = u.id
             JOIN project_skills ps ON p.id = ps.project_id
             JOIN user_skills us ON ps.skill_id = us.skill_id
             WHERE us.user_id = ? AND p.owner_id != ? AND p.status = 'Open'
             LIMIT 6"
        );
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll();
    }

    public function getMilestonesForProject(int $projectId): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM project_milestones WHERE project_id = ? ORDER BY target_date ASC"
        );
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    public function getFeedbackForProject(int $projectId): array {
        $stmt = $this->db->prepare(
            "SELECT paf.*, u.full_name AS advisor_name
             FROM project_advisor_feedback paf
             JOIN users u ON paf.advisor_id = u.id
             WHERE paf.project_id = ?
             ORDER BY paf.created_at DESC"
        );
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    public function getAllWithDetails(): array {
        $stmt = $this->db->query(
            "SELECT p.*, u.full_name AS owner_name
             FROM projects p JOIN users u ON p.owner_id = u.id
             ORDER BY p.created_at DESC"
        );
        return $stmt->fetchAll();
    }

    public function addMilestone(int $projectId, string $title, string $desc, ?string $targetDate): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO project_milestones (project_id, title, description, target_date) VALUES (?, ?, ?, ?)"
        );
        return $stmt->execute([$projectId, $title, $desc ?: null, $targetDate]);
    }

    public function getMilestoneById(int $id): object|false {
        $stmt = $this->db->prepare("SELECT * FROM project_milestones WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function deleteMilestone(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM project_milestones WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function doVerifyMilestone(int $milestoneId, int $advisorId): bool {
        $stmt = $this->db->prepare(
            "UPDATE project_milestones SET is_verified=1, verified_by=?, verified_at=NOW() WHERE id=?"
        );
        return $stmt->execute([$advisorId, $milestoneId]);
    }

    public function doAddFeedback(int $projectId, int $advisorId, string $feedbackText): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO project_advisor_feedback (project_id, advisor_id, feedback_text) VALUES (?, ?, ?)"
        );
        return $stmt->execute([$projectId, $advisorId, $feedbackText]);
    }
}
