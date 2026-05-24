<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row justify-content-center">
    <div class="col-md-8">
        <?php
            $isOwner   = $data['thread']->owner_id == $_SESSION['user_id'];
            $otherName = $isOwner ? $data['thread']->collaborator_name : $data['thread']->owner_name;
        ?>
        <div class="d-flex align-items-center mb-4 gap-3">
            <a href="<?php echo URLROOT; ?>/message/inbox" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i></a>
            <h4 class="mb-0"><?php echo htmlspecialchars($otherName); ?> <small class="text-muted fs-6">— <?php echo htmlspecialchars($data['thread']->project_title ?? ''); ?></small></h4>
        </div>

        <div class="glass-card p-4 mb-3" style="max-height:60vh;overflow-y:auto;" id="messageList">
            <?php if (empty($data['messages'])): ?>
                <p class="text-muted text-center">No messages yet. Say hello!</p>
            <?php else: ?>
                <?php foreach ($data['messages'] as $msg): ?>
                    <?php $isMine = $msg->sender_id == $_SESSION['user_id']; ?>
                    <div class="d-flex <?php echo $isMine ? 'justify-content-end' : 'justify-content-start'; ?> mb-3">
                        <div style="max-width:70%;">
                            <div class="px-3 py-2 rounded-3" style="background:<?php echo $isMine ? 'rgba(69,162,158,0.3)' : 'rgba(255,255,255,0.08)'; ?>;">
                                <p class="mb-1 text-white"><?php echo nl2br(htmlspecialchars($msg->body)); ?></p>
                            </div>
                            <small class="text-muted d-block <?php echo $isMine ? 'text-end' : ''; ?> mt-1">
                                <?php echo htmlspecialchars($msg->sender_name); ?> · <?php echo date('M j, g:i a', strtotime($msg->created_at)); ?>
                            </small>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="glass-card p-3">
            <form action="<?php echo URLROOT; ?>/message/send/<?php echo $data['thread']->id; ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($data['csrf_token'] ?? ''); ?>">
                <div class="d-flex gap-2">
                    <textarea name="body" class="form-control" rows="2" placeholder="Type a message..." required style="resize:none;"></textarea>
                    <button type="submit" class="btn btn-primary px-4"><i class="fas fa-paper-plane"></i></button>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
<script>
    // Auto-scroll to bottom of message list
    const ml = document.getElementById('messageList');
    if (ml) ml.scrollTop = ml.scrollHeight;
</script>
<?php require APPROOT . '/views/layout/footer.php'; ?>
