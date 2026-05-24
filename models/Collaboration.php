<?php
class Collaboration extends Model {

    // Fix Bug 1: use 'applications' table and correct column names (applicant_id, message)
    public function apply($project_id, $user_id, $message) {
        $stmt = $this->db->prepare(
            "INSERT INTO applications (project_id, applicant_id, message) VALUES (?, ?, ?)"
        );
        return $stmt->execute([$project_id, $user_id, $message]);
    }

    public function getApplicationsForProject($project_id) {
        // Fix Bug 1: applications table, applicant_id, full_name
        $stmt = $this->db->prepare(
            "SELECT a.*, u.full_name AS applicant_name
             FROM applications a
             JOIN users u ON a.applicant_id = u.id
             WHERE a.project_id = ?"
        );
        $stmt->execute([$project_id]);
        return $stmt->fetchAll();
    }

    public function updateStatus($id, $status) {
        // Fix Bug 1: applications table
        $stmt = $this->db->prepare(
            "UPDATE applications SET status = ? WHERE id = ?"
        );
        return $stmt->execute([$status, $id]);
    }

    public function getApplicationById($id) {
        $stmt = $this->db->prepare("SELECT * FROM applications WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getMyApplications($user_id) {
        // Fix Bug 1: applications table, applicant_id
        $stmt = $this->db->prepare(
            "SELECT a.*, p.title AS project_title
             FROM applications a
             JOIN projects p ON a.project_id = p.id
             WHERE a.applicant_id = ?"
        );
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    }
}
