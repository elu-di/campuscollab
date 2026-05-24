<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row justify-content-center">
    <div class="col-md-8">
        <h2 class="mb-4">Messages</h2>
        <div class="glass-card">
            <?php if (empty($data['threads'])): ?>
                <div class="p-5 text-center text-muted">No conversations yet. Messages open automatically when a collaborator is accepted on a project.</div>
            <?php else: ?>
                <?php foreach ($data['threads'] as $t): ?>
                    <?php
                        $isOwner  = $t->owner_id == $_SESSION['user_id'];
                        $otherName = $isOwner ? $t->collaborator_name : $t->owner_name;
                    ?>
                    <a href="<?php echo URLROOT; ?>/message/thread/<?php echo $t->id; ?>" class="d-flex align-items-center p-4 border-bottom text-decoration-none <?php echo $t->unread_count > 0 ? 'bg-white bg-opacity-5' : ''; ?>" style="border-color:var(--border-glass)!important;">
                        <div class="me-3">
                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($otherName); ?>&background=45a29e&color=fff&size=48" class="rounded-circle" width="48" height="48">
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold text-white"><?php echo htmlspecialchars($otherName); ?></span>
                                <?php if ($t->unread_count > 0): ?>
                                    <span class="badge bg-danger"><?php echo $t->unread_count; ?></span>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted"><?php echo htmlspecialchars($t->project_title); ?></small>
                            <p class="text-secondary small mb-0 mt-1"><?php echo htmlspecialchars(substr($t->last_message ?? 'No messages yet', 0, 60)); ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
