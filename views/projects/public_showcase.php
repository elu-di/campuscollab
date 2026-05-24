<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row mt-4">
    <div class="col-md-9 mx-auto">

        <!-- Project Header -->
        <div class="glass-card p-5 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h1 class="display-6 fw-bold mb-2"><?php echo htmlspecialchars($data['project']->title); ?></h1>
                    <p class="text-muted mb-0">by <?php echo htmlspecialchars($data['project']->owner_name); ?></p>
                </div>
                <span class="badge <?php echo $data['project']->status === 'Open' ? 'bg-success' : 'bg-secondary'; ?> fs-6"><?php echo htmlspecialchars($data['project']->status); ?></span>
            </div>
            <p class="fs-5 text-secondary mt-4" style="white-space:pre-wrap;line-height:1.8;"><?php echo htmlspecialchars($data['project']->description); ?></p>

            <?php if (!empty($data['project']->embed_link)): ?>
                <div class="mt-4 ratio ratio-16x9">
                    <iframe src="<?php echo htmlspecialchars($data['project']->embed_link); ?>" allowfullscreen style="border:none;border-radius:8px;"></iframe>
                </div>
            <?php endif; ?>

            <div class="mt-4">
                <a href="<?php echo URLROOT; ?>/auth/register" class="btn btn-primary btn-lg px-5">Join This Initiative</a>
            </div>
        </div>

        <!-- Team Members -->
        <?php if (!empty($data['members'])): ?>
        <div class="glass-card p-4 mb-4">
            <h5 class="mb-4" style="color:var(--accent-secondary);">Team</h5>
            <div class="row g-3">
                <?php foreach ($data['members'] as $member): ?>
                    <div class="col-md-4">
                        <div class="d-flex align-items-center gap-3 p-3 rounded" style="background:rgba(255,255,255,0.05);">
                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($member->username); ?>&background=45a29e&color=fff&size=40" class="rounded-circle" width="40" height="40">
                            <div>
                                <div class="fw-bold text-white"><?php echo htmlspecialchars($member->username); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars(substr($member->role, 0, 40)); ?></small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Milestones -->
        <?php if (!empty($data['milestones'])): ?>
        <div class="glass-card p-4 mb-4">
            <h5 class="mb-4" style="color:var(--accent-secondary);">Milestones</h5>
            <?php foreach ($data['milestones'] as $ms): ?>
                <div class="d-flex align-items-center gap-3 py-3 border-bottom" style="border-color:var(--border-glass)!important;">
                    <div class="flex-shrink-0">
                        <?php if ($ms->is_verified): ?>
                            <span class="badge bg-success"><i class="fas fa-check"></i></span>
                        <?php else: ?>
                            <span class="badge bg-secondary"><i class="fas fa-clock"></i></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div class="text-white"><?php echo htmlspecialchars($ms->title); ?></div>
                        <?php if ($ms->description): ?>
                            <small class="text-muted"><?php echo htmlspecialchars($ms->description); ?></small>
                        <?php endif; ?>
                    </div>
                    <?php if ($ms->target_date): ?>
                        <div class="ms-auto text-muted small"><?php echo date('M j, Y', strtotime($ms->target_date)); ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Advisor Feedback -->
        <?php if (!empty($data['feedback'])): ?>
        <div class="glass-card p-4">
            <h5 class="mb-4" style="color:var(--accent-secondary);">Advisor Notes</h5>
            <?php foreach ($data['feedback'] as $fb): ?>
                <div class="p-3 mb-3 rounded" style="background:rgba(255,255,255,0.05);">
                    <p class="mb-1 text-white"><?php echo nl2br(htmlspecialchars($fb->feedback_text)); ?></p>
                    <small class="text-muted">— <?php echo htmlspecialchars($fb->advisor_name); ?>, <?php echo date('M j, Y', strtotime($fb->created_at)); ?></small>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>
</div>
</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
