<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row mb-4 align-items-end">
    <div class="col-md-8">
        <h1 class="display-5 fw-bold mb-2">Explore Projects</h1>
        <p class="text-muted fs-5 mb-0">Discover teams looking for your skills.</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="<?php echo URLROOT; ?>/project/create" class="btn btn-primary px-4 py-2"><i class="fas fa-plus me-2"></i>Launch Project</a>
        <?php endif; ?>
    </div>
</div>

<!-- Search & Filter -->
<form method="GET" action="<?php echo URLROOT; ?>/project/index" class="glass-card p-3 mb-5">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <input type="text" name="q" class="form-control" placeholder="Search projects..." value="<?php echo htmlspecialchars($data['q'] ?? ''); ?>">
        </div>
        <div class="col-md-3">
            <select name="category" class="form-select">
                <option value="">All Categories</option>
                <?php foreach (['Tech','Design','Business','Science','Arts','Other'] as $cat): ?>
                    <option value="<?php echo $cat; ?>" <?php echo ($data['category'] ?? '') === $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Open Only</option>
                <option value="Closed"    <?php echo ($data['status'] ?? '') === 'Closed'    ? 'selected' : ''; ?>>Closed</option>
                <option value="Completed" <?php echo ($data['status'] ?? '') === 'Completed' ? 'selected' : ''; ?>>Completed</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100">Search</button>
            <?php if (!empty($data['q']) || !empty($data['category']) || !empty($data['status'])): ?>
                <a href="<?php echo URLROOT; ?>/project/index" class="btn btn-secondary"><i class="fas fa-times"></i></a>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="row">
    <?php if (empty($data['projects'])): ?>
        <div class="col-12 text-center py-5">
            <h4 class="text-muted">No projects match your search.</h4>
            <a href="<?php echo URLROOT; ?>/project/index" class="btn btn-secondary mt-3">Clear filters</a>
        </div>
    <?php else: ?>
        <?php foreach ($data['projects'] as $project): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="glass-card h-100 d-flex flex-column">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h4 class="card-title mb-0"><?php echo htmlspecialchars($project->title); ?></h4>
                            <span class="badge bg-success ms-2 flex-shrink-0"><?php echo htmlspecialchars($project->status); ?></span>
                        </div>
                        <h6 class="text-muted mb-3 fs-6">by <?php echo htmlspecialchars($project->owner_name); ?></h6>
                        <p class="card-text text-secondary mb-4"><?php echo htmlspecialchars(substr($project->description, 0, 120)); ?>...</p>
                        <?php if (!empty($project->category)): ?>
                            <span class="badge bg-secondary me-1 mb-3"><?php echo htmlspecialchars($project->category); ?></span>
                        <?php endif; ?>
                        <div class="mt-auto pt-3 border-top" style="border-color:var(--border-glass)!important;">
                            <a href="<?php echo URLROOT; ?>/project/detail/<?php echo $project->id; ?>" class="btn btn-outline-primary w-100">View Project</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if (($data['totalPages'] ?? 1) > 1): ?>
<nav class="mt-4 d-flex justify-content-center">
    <ul class="pagination">
        <?php for ($i = 1; $i <= $data['totalPages']; $i++):
            $params = http_build_query(['q' => $data['q'], 'category' => $data['category'], 'status' => $data['status'], 'page' => $i]);
        ?>
            <li class="page-item <?php echo $i == $data['page'] ? 'active' : ''; ?>">
                <a class="page-link" href="<?php echo URLROOT; ?>/project/index?<?php echo $params; ?>"><?php echo $i; ?></a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>

</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
