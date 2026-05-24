<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row mt-4">
    <div class="col-md-9 mx-auto">
        <a href="<?php echo URLROOT; ?>/project/index" class="btn btn-secondary btn-sm mb-4"><i class="fas fa-arrow-left"></i> Back to Explore</a>
        <div class="glass-card mb-4">
            <div class="card-body p-md-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 border-bottom pb-4" style="border-color:var(--border-glass)!important;">
                    <div>
                        <h1 class="display-6 fw-bold mb-2"><?php echo htmlspecialchars($data['project']->title); ?></h1>
                        <h6 class="text-muted fs-6 mb-0">
                            by <a href="<?php echo URLROOT; ?>/profile/show/<?php echo $data['project']->owner_id; ?>" class="text-white"><?php echo htmlspecialchars($data['project']->owner_name); ?></a>
                            &nbsp;•&nbsp;<?php echo date('F j, Y', strtotime($data['project']->created_at)); ?>
                        </h6>
                    </div>
                    <div class="mt-3 mt-md-0 d-flex gap-2 align-items-center">
                        <?php if (!empty($data['project']->category)): ?>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($data['project']->category); ?></span>
                        <?php endif; ?>
                        <span class="badge <?php echo $data['project']->status === 'Open' ? 'bg-success' : 'bg-secondary'; ?>"><?php echo htmlspecialchars($data['project']->status); ?></span>
                    </div>
                </div>

                <h5 class="mb-3 text-uppercase" style="color:var(--accent-secondary);font-size:0.9rem;letter-spacing:1px;">Project Vision</h5>
                <p class="fs-5 text-secondary" style="white-space:pre-wrap;line-height:1.8;"><?php echo htmlspecialchars($data['project']->description); ?></p>

                <?php if (!empty($data['project']->embed_link)): ?>
                    <div class="mt-4 ratio ratio-16x9">
                        <iframe src="<?php echo htmlspecialchars($data['project']->embed_link); ?>" allowfullscreen style="border:none;border-radius:8px;"></iframe>
                    </div>
                <?php endif; ?>

                <!-- Team members -->
                <?php if (!empty($data['members'])): ?>
                <div class="mt-5">
                    <h5 class="mb-3 text-uppercase" style="color:var(--accent-secondary);font-size:0.9rem;letter-spacing:1px;">Team</h5>
                    <div class="d-flex flex-wrap gap-3">
                        <?php foreach ($data['members'] as $m): ?>
                            <a href="<?php echo URLROOT; ?>/profile/show/<?php echo $m->user_id; ?>" class="d-flex align-items-center gap-2 text-decoration-none p-2 rounded" style="background:rgba(255,255,255,0.05);">
                                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($m->username); ?>&background=45a29e&color=fff&size=32" class="rounded-circle" width="32" height="32">
                                <span class="text-white"><?php echo htmlspecialchars($m->username); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="mt-5 text-center">
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $data['project']->owner_id): ?>
                        <?php if ($data['project']->status === 'Open'): ?>
                            <a href="<?php echo URLROOT; ?>/collab/apply/<?php echo $data['project']->id; ?>" class="btn btn-primary btn-lg px-5 py-3 fs-5">Apply to Join Team</a>
                        <?php else: ?>
                            <p class="text-muted">This project is no longer accepting applications.</p>
                        <?php endif; ?>
                    <?php elseif (!isset($_SESSION['user_id'])): ?>
                        <div class="alert alert-info border-0" style="background:rgba(102,252,241,0.1);color:var(--accent-secondary);">
                            <a href="<?php echo URLROOT; ?>/auth/login" class="fw-bold text-white">Login</a> or <a href="<?php echo URLROOT; ?>/auth/register" class="fw-bold text-white">register</a> to apply.
                        </div>
                    <?php else: ?>
                        <div class="d-flex gap-3 justify-content-center flex-wrap">
                            <a href="<?php echo URLROOT; ?>/collab/applications/<?php echo $data['project']->id; ?>" class="btn btn-outline-primary px-4">View Applications</a>
                            <a href="<?php echo URLROOT; ?>/project/showPublic/<?php echo $data['project']->id; ?>" class="btn btn-outline-secondary px-4" target="_blank">Public Showcase</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Milestones -->
        <div class="glass-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0" style="color:var(--accent-secondary);">Milestones</h5>
            </div>

            <?php if (empty($data['milestones'])): ?>
                <p class="text-muted">No milestones yet.</p>
            <?php else: ?>
                <?php foreach ($data['milestones'] as $ms): ?>
                    <div class="d-flex align-items-center gap-3 py-3 border-bottom" style="border-color:var(--border-glass)!important;">
                        <span class="badge <?php echo $ms->is_verified ? 'bg-success' : 'bg-secondary'; ?>">
                            <i class="fas <?php echo $ms->is_verified ? 'fa-check' : 'fa-clock'; ?>"></i>
                        </span>
                        <div class="flex-grow-1">
                            <div class="text-white"><?php echo htmlspecialchars($ms->title); ?></div>
                            <?php if ($ms->description): ?>
                                <small class="text-muted"><?php echo htmlspecialchars($ms->description); ?></small>
                            <?php endif; ?>
                        </div>
                        <?php if ($ms->target_date): ?>
                            <small class="text-muted"><?php echo date('M j, Y', strtotime($ms->target_date)); ?></small>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $data['project']->owner_id): ?>
                            <a href="<?php echo URLROOT; ?>/project/deleteMilestone/<?php echo $ms->id; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this milestone?')"><i class="fas fa-trash"></i></a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Add milestone form (owner only) -->
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $data['project']->owner_id): ?>
                <form action="<?php echo URLROOT; ?>/project/addMilestone/<?php echo $data['project']->id; ?>" method="POST" class="mt-4">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($data['csrf_token'] ?? ''); ?>">
                    <h6 class="mb-3 text-muted">Add Milestone</h6>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <input type="text" name="milestone_title" class="form-control" placeholder="Milestone title" required>
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="milestone_desc" class="form-control" placeholder="Description (optional)">
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="target_date" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">Add</button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>

    </div>
</div>
</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
