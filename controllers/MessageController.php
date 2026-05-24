<?php
class MessageController extends Controller {
    private $messageModel;
    private $notifModel;
    private $collabModel;

    public function __construct() {
        $this->messageModel = $this->model('Message');
        $this->notifModel   = $this->model('Notification');
        $this->collabModel  = $this->model('Collaboration');
    }

    public function inbox() {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        $threads = $this->messageModel->getThreadsForUser($_SESSION['user_id']);
        $this->view('messages/inbox', ['threads' => $threads]);
    }

    public function thread($threadId) {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        $threadId = (int)$threadId;
        $thread   = $this->messageModel->getThread($threadId);

        if (!$thread || ($thread->owner_id != $_SESSION['user_id'] && $thread->collaborator_id != $_SESSION['user_id'])) {
            $this->redirect('message/inbox');
        }

        $this->messageModel->markThreadRead($threadId, $_SESSION['user_id']);
        $messages = $this->messageModel->getMessages($threadId);
        $this->view('messages/thread', [
            'thread'     => $thread,
            'messages'   => $messages,
            'csrf_token' => $this->generateCsrfToken(),
        ]);
    }

    public function send($threadId) {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('message/inbox');
        $this->validateCsrfToken();

        $threadId = (int)$threadId;
        $thread   = $this->messageModel->getThread($threadId);

        if (!$thread || ($thread->owner_id != $_SESSION['user_id'] && $thread->collaborator_id != $_SESSION['user_id'])) {
            $this->redirect('message/inbox');
        }

        $body = trim($_POST['body'] ?? '');
        if ($body !== '') {
            $this->messageModel->sendMessage($threadId, $_SESSION['user_id'], $body);

            // Notify the other party
            $recipientId = ($thread->owner_id == $_SESSION['user_id']) ? $thread->collaborator_id : $thread->owner_id;
            $this->notifModel->create(
                $recipientId,
                'message_received',
                htmlspecialchars($_SESSION['user_name']) . ' sent you a message.',
                URLROOT . '/message/thread/' . $threadId
            );
        }
        $this->redirect('message/thread/' . $threadId);
    }

    public function startThread() {
        if (!isset($_SESSION['user_id'])) $this->redirect('auth/login');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('message/inbox');
        $this->validateCsrfToken();

        $projectId      = (int)($_POST['project_id']      ?? 0);
        $ownerId        = (int)($_POST['owner_id']        ?? 0);
        $collaboratorId = (int)($_POST['collaborator_id'] ?? 0);

        // Verify an accepted application exists
        $apps = $this->collabModel->getApplicationsForProject($projectId);
        $accepted = false;
        foreach ($apps as $app) {
            if ($app->applicant_id == $collaboratorId && $app->status === 'Accepted') {
                $accepted = true;
                break;
            }
        }
        if (!$accepted) $this->redirect('project/detail/' . $projectId);

        $threadId = $this->messageModel->findOrCreateThread($projectId, $ownerId, $collaboratorId);
        $this->redirect('message/thread/' . $threadId);
    }
}
