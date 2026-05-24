<?php
class Message extends Model {

    public function findOrCreateThread(int $projectId, int $ownerId, int $collaboratorId): int {
        $this->db->prepare(
            "INSERT IGNORE INTO message_threads (project_id, owner_id, collaborator_id) VALUES (?, ?, ?)"
        )->execute([$projectId, $ownerId, $collaboratorId]);

        $stmt = $this->db->prepare(
            "SELECT id FROM message_threads WHERE project_id = ? AND owner_id = ? AND collaborator_id = ?"
        );
        $stmt->execute([$projectId, $ownerId, $collaboratorId]);
        return (int)$stmt->fetchColumn();
    }

    public function getThread(int $threadId): object|false {
        $stmt = $this->db->prepare("SELECT * FROM message_threads WHERE id = ?");
        $stmt->execute([$threadId]);
        return $stmt->fetch();
    }

    public function getThreadsForUser(int $userId): array {
        $stmt = $this->db->prepare(
            "SELECT mt.*,
                    p.title AS project_title,
                    ou.full_name AS owner_name,
                    cu.full_name AS collaborator_name,
                    (SELECT body FROM messages WHERE thread_id = mt.id ORDER BY created_at DESC LIMIT 1) AS last_message,
                    (SELECT COUNT(*) FROM messages WHERE thread_id = mt.id AND sender_id != ? AND is_read = 0) AS unread_count
             FROM message_threads mt
             JOIN projects p ON mt.project_id = p.id
             JOIN users ou ON mt.owner_id = ou.id
             JOIN users cu ON mt.collaborator_id = cu.id
             WHERE mt.owner_id = ? OR mt.collaborator_id = ?
             ORDER BY mt.created_at DESC"
        );
        $stmt->execute([$userId, $userId, $userId]);
        return $stmt->fetchAll();
    }

    public function getMessages(int $threadId): array {
        $stmt = $this->db->prepare(
            "SELECT m.*, u.full_name AS sender_name
             FROM messages m
             JOIN users u ON m.sender_id = u.id
             WHERE m.thread_id = ?
             ORDER BY m.created_at ASC"
        );
        $stmt->execute([$threadId]);
        return $stmt->fetchAll();
    }

    public function sendMessage(int $threadId, int $senderId, string $body): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO messages (thread_id, sender_id, body) VALUES (?, ?, ?)"
        );
        return $stmt->execute([$threadId, $senderId, $body]);
    }

    public function markThreadRead(int $threadId, int $userId): bool {
        $stmt = $this->db->prepare(
            "UPDATE messages SET is_read = 1 WHERE thread_id = ? AND sender_id != ?"
        );
        return $stmt->execute([$threadId, $userId]);
    }
}
