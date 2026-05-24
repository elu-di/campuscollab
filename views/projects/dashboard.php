<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row mb-5 align-items-end">
    <div class="col-md-8">
        <h1 class="display-5 fw-bold mb-2">My Dashboard</h1>
        <p class="text-muted fs-5 mb-0">Welcome back, <span style="color:var(--accent-secondary);"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>!</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="<?php echo URLROOT; ?>/project/create" class="btn btn-primary px-4 py-2"><i class="fas fa-plus me-2"></i>Launch Project</a>
    </div>
</div>

<!-- My Projects -->
<h4 class="mb-4">Projects I'm Managing</h4>
<div class="row mb-5">
    <?php if (empty($data['projects'])): ?>
        <div class="col-12"><div class="glass-card p-4 text-center text-muted">You haven't launched any projects yet.</div></div>
    <?php else: ?>
        <?php foreach ($data['projects'] as $project): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="glass-card h-100 d-flex flex-column">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h4 class="card-title mb-0"><?php echo htmlspecialchars($project->title); ?></h4>
                            <span class="badge <?php echo $project->status === 'Open' ? 'bg-success' : 'bg-secondary'; ?> ms-2"><?php echo htmlspecialchars($project->status); ?></span>
                        </div>
                        <p class="card-text text-secondary mb-3"><?php echo htmlspecialchars(substr($project->description, 0, 100)); ?>...</p>

                        <!-- Feature 4: status management -->
                        <form action="<?php echo URLROOT; ?>/project/updateStatus/<?php echo $project->id; ?>" method="POST" class="mb-3 d-flex gap-2">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($data['csrf_token'] ?? ''); ?>">
                            <select name="status" class="form-select form-select-sm">
                                <?php foreach (['Open','Closed','Completed'] as $s): ?>
                                    <option value="<?php echo $s; ?>" <?php echo $project->status === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-outline-secondary btn-sm px-3">Update</button>
                        </form>

                        <div class="mt-auto d-flex justify-content-between align-items-center pt-3 border-top" style="border-color:var(--border-glass)!important;">
                            <a href="<?php echo URLROOT; ?>/collab/applications/<?php echo $project->id; ?>" class="btn btn-outline-primary btn-sm px-3">Applicants</a>
                            <div class="d-flex gap-2">
                                <a href="<?php echo URLROOT; ?>/project/edit/<?php echo $project->id; ?>" class="btn btn-warning btn-sm px-3">Edit</a>
                                <a href="<?php echo URLROOT; ?>/project/delete/<?php echo $project->id; ?>" class="btn btn-danger btn-sm px-3" onclick="return confirm('Delete this project?')">Delete</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Feature 5: Skill-based recommendations -->
<?php if (!empty($data['recommended'])): ?>
<h4 class="mb-4">Recommended for You <small class="text-muted fs-6">based on your skills</small></h4>
<div class="row mb-5">
    <?php foreach ($data['recommended'] as $project): ?>
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="glass-card h-100 d-flex flex-column" style="border-color:rgba(69,162,158,0.3)!important;">
                <div class="card-body">
                    <h5 class="card-title mb-1"><?php echo htmlspecialchars($project->title); ?></h5>
                    <h6 class="text-muted mb-3 fs-6">by <?php echo htmlspecialchars($project->owner_name); ?></h6>
                    <p class="card-text text-secondary mb-4"><?php echo htmlspecialchars(substr($project->description, 0, 100)); ?>...</p>
                    <div class="mt-auto pt-3 border-top" style="border-color:var(--border-glass)!important;">
                        <a href="<?php echo URLROOT; ?>/project/detail/<?php echo $project->id; ?>" class="btn btn-outline-primary w-100">View Project</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
