<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Notifications</h2>
        </div>
        <div class="glass-card">
            <?php if (empty($data['notifications'])): ?>
                <div class="p-5 text-center text-muted">You're all caught up — no notifications yet.</div>
            <?php else: ?>
                <?php foreach ($data['notifications'] as $n): ?>
                    <div class="d-flex align-items-start p-4 border-bottom <?php echo $n->is_read ? '' : 'bg-white bg-opacity-5'; ?>" style="border-color:var(--border-glass)!important;">
                        <div class="me-3 mt-1">
                            <?php if ($n->type === 'application_received'): ?>
                                <i class="fas fa-user-plus" style="color:var(--accent-primary);"></i>
                            <?php elseif ($n->type === 'status_changed'): ?>
                                <i class="fas fa-check-circle" style="color:var(--accent-secondary);"></i>
                            <?php else: ?>
                                <i class="fas fa-envelope" style="color:#aaa;"></i>
                            <?php endif; ?>
                        </div>
                        <div class="flex-grow-1">
                            <p class="mb-1 <?php echo $n->is_read ? 'text-muted' : 'text-white'; ?>"><?php echo htmlspecialchars($n->message); ?></p>
                            <small class="text-muted"><?php echo date('M j, Y g:i a', strtotime($n->created_at)); ?></small>
                        </div>
                        <?php if ($n->link): ?>
                            <a href="<?php echo htmlspecialchars($n->link); ?>" class="btn btn-outline-primary btn-sm ms-3">View</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
