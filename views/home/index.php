<?php require APPROOT . '/views/layout/header.php'; ?>

<div class="hero-section text-center py-5" style="min-height: 80vh; display: flex; align-items: center; justify-content: center; background: radial-gradient(circle at center, rgba(69, 162, 158, 0.15), transparent);">
    <div class="container pb-5">
        <h1 class="display-3 fw-bold mb-4">Find the <span style="background: var(--gradient-brand); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Skill</span> You Need,<br>Build the Project You Love</h1>
        <p class="lead text-secondary mx-auto mb-5" style="max-width: 700px;">CampusCollab is the university ecosystem engineered to connect student project visionaries with skilled developers, UI/UX designers, and AI specialists.</p>
        
        <div class="d-flex justify-content-center gap-3">
            <a href="<?php echo URLROOT; ?>/auth/register" class="btn btn-primary btn-lg px-5 py-3 rounded-pill shadow">Join the Community</a>
            <a href="<?php echo URLROOT; ?>/project/index" class="btn btn-outline-primary btn-lg px-5 py-3 rounded-pill">Explore Projects</a>
        </div>
    </div>
</div>

<div class="features-section py-5" style="background: rgba(0,0,0,0.2); border-top: 1px solid var(--border-glass); border-bottom: 1px solid var(--border-glass);">
    <div class="container py-5">
        <div class="row text-center mb-5">
            <div class="col-12">
                <h2 class="fw-bold display-6">How It Works</h2>
                <p class="text-secondary fs-5">Empowering collaboration through skill-based matching.</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="glass-card h-100 text-center p-5">
                    <div class="mb-4" style="font-size: 3rem; color: var(--accent-primary);">
                        <i class="fas fa-rocket"></i>
                    </div>
                    <h4 class="mb-3">Pitch Your Idea</h4>
                    <p class="text-secondary">Define your vision and specify the exact skills your team is missing to get started.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="glass-card h-100 text-center p-5">
                    <div class="mb-4" style="font-size: 3rem; color: var(--accent-secondary);">
                        <i class="fas fa-search"></i>
                    </div>
                    <h4 class="mb-3">Discover Talent</h4>
                    <p class="text-secondary">Search for open roles based on your specific technical expertise and interests.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="glass-card h-100 text-center p-5">
                    <div class="mb-4" style="font-size: 3rem; color: var(--accent-primary);">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h4 class="mb-3">Build Together</h4>
                    <p class="text-secondary">Match with a team, break out of departmental silos, and start building reality.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="showcase-section py-5 my-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-5">
            <div>
                <h2 class="fw-bold mb-0">Recent Postings</h2>
                <p class="text-secondary mb-0">Latest opportunities looking for collaborators.</p>
            </div>
            <a href="<?php echo URLROOT; ?>/project/index" class="btn btn-secondary">View All</a>
        </div>
        
        <div class="row g-4">
            <?php if(empty($data['projects'])): ?>
                <div class="col-12 text-center text-muted">No projects currently open.</div>
            <?php else: ?>
                <?php foreach($data['projects'] as $project): ?>
                    <div class="col-md-4">
                        <div class="glass-card h-100 p-4 d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($project->title); ?></h5>
                            <p class="text-secondary mb-4" style="font-size: 0.9rem;">
                                <?php echo htmlspecialchars(substr($project->description, 0, 80)) . '...'; ?>
                            </p>
                            <div class="mb-4">
                                <?php if (!empty($project->category)): ?>
                                    <span class="badge bg-secondary me-1 mb-1"><?php echo htmlspecialchars($project->category); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="mt-auto">
                                <a href="<?php echo URLROOT; ?>/project/detail/<?php echo $project->id; ?>" class="btn btn-outline-primary btn-sm w-100 py-2">View Project</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="text-center py-4 mt-5" style="border-top: 1px solid var(--border-glass); background: rgba(0,0,0,0.4);">
    <p class="mb-0 text-secondary">&copy; <?php echo date('Y'); ?> CampusCollab. Built for the ambitious.</p>
</div>

<?php require APPROOT . '/views/layout/footer.php'; ?>