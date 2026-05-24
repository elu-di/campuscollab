<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row mt-4">
    <div class="col-md-4 mb-4">
        <div class="glass-card p-4 text-center">
            <?php
                $avatar = $data['profile']->avatar ?? 'default_avatar.png';
                $avatarPath = URLROOT . '/assets/uploads/avatars/' . htmlspecialchars($avatar);
            ?>
            <img src="<?php echo $avatarPath; ?>" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($data['profile']->full_name); ?>&background=45a29e&color=fff&size=128'" class="rounded-circle mb-3" width="120" height="120" style="object-fit:cover;">
            <h3 class="mb-1"><?php echo htmlspecialchars($data['profile']->full_name); ?></h3>
            <?php if ($data['profile']->university): ?>
                <p class="text-muted mb-2"><i class="fas fa-university me-1"></i><?php echo htmlspecialchars($data['profile']->university); ?></p>
            <?php endif; ?>
            <p class="text-muted small mb-3">Member since <?php echo date('M Y', strtotime($data['profile']->created_at)); ?></p>
            <?php if (!empty($data['profile']->skill_names)): ?>
                <div class="mb-3">
                    <?php foreach (explode(', ', $data['profile']->skill_names) as $skill): ?>
                        <span class="badge bg-secondary me-1 mb-1"><?php echo htmlspecialchars(trim($skill)); ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $data['profile']->id): ?>
                <a href="<?php echo URLROOT; ?>/profile/edit" class="btn btn-outline-primary btn-sm w-100 mt-2">Edit Profile</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-8">
        <?php if ($data['profile']->bio): ?>
        <div class="glass-card p-4 mb-4">
            <h5 class="mb-3" style="color:var(--accent-secondary);">About</h5>
            <p class="text-secondary" style="white-space:pre-wrap;"><?php echo htmlspecialchars($data['profile']->bio); ?></p>
        </div>
        <?php endif; ?>

        <div class="glass-card p-4">
            <h5 class="mb-4" style="color:var(--accent-secondary);">Projects</h5>
            <?php if (empty($data['projects'])): ?>
                <p class="text-muted">No projects yet.</p>
            <?php else: ?>
                <?php foreach ($data['projects'] as $p): ?>
                    <div class="d-flex justify-content-between align-items-center py-3 border-bottom" style="border-color:var(--border-glass)!important;">
                        <div>
                            <a href="<?php echo URLROOT; ?>/project/detail/<?php echo $p->id; ?>" class="fw-bold text-white text-decoration-none"><?php echo htmlspecialchars($p->title); ?></a>
                            <p class="text-muted small mb-0"><?php echo htmlspecialchars(substr($p->description, 0, 80)); ?>...</p>
                        </div>
                        <span class="badge <?php echo $p->status === 'Open' ? 'bg-success' : 'bg-secondary'; ?>"><?php echo htmlspecialchars($p->status); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
