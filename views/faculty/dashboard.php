<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
    <h1 class="display-5 fw-bold mb-2">Faculty Dashboard</h1>
    <p class="text-muted mb-5">Review projects, verify milestones, and leave feedback.</p>

    <?php if (empty($data['projects'])): ?>
        <div class="glass-card p-5 text-center text-muted">No projects to review yet.</div>
    <?php else: ?>
        <div class="accordion" id="projectAccordion">
            <?php foreach ($data['projects'] as $i => $project): ?>
                <div class="glass-card mb-3">
                    <div class="p-4 d-flex justify-content-between align-items-center" style="cursor:pointer;" data-bs-toggle="collapse" data-bs-target="#proj_<?php echo $project->id; ?>">
                        <div>
                            <h5 class="mb-1"><?php echo htmlspecialchars($project->title); ?></h5>
                            <small class="text-muted">by <?php echo htmlspecialchars($project->owner_name); ?></small>
                        </div>
                        <span class="badge <?php echo $project->status === 'Open' ? 'bg-success' : 'bg-secondary'; ?>"><?php echo htmlspecialchars($project->status); ?></span>
                    </div>

                    <div id="proj_<?php echo $project->id; ?>" class="collapse px-4 pb-4">
                        <p class="text-secondary mb-4"><?php echo htmlspecialchars($project->description); ?></p>

                        <!-- Milestones -->
                        <h6 class="mb-3" style="color:var(--accent-secondary);">Milestones</h6>
                        <?php if (empty($project->milestones)): ?>
                            <p class="text-muted small mb-4">No milestones set.</p>
                        <?php else: ?>
                            <?php foreach ($project->milestones as $ms): ?>
                                <div class="d-flex justify-content-between align-items-center py-2 border-bottom mb-2" style="border-color:var(--border-glass)!important;">
                                    <div>
                                        <span class="text-white"><?php echo htmlspecialchars($ms->title); ?></span>
                                        <?php if ($ms->target_date): ?>
                                            <small class="text-muted ms-2"><?php echo date('M j, Y', strtotime($ms->target_date)); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($ms->is_verified): ?>
                                        <span class="badge bg-success"><i class="fas fa-check me-1"></i>Endorsed</span>
                                    <?php else: ?>
                                        <form action="<?php echo URLROOT; ?>/faculty/verifyMilestone" method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($data['csrf_token']); ?>">
                                            <input type="hidden" name="milestone_id" value="<?php echo $ms->id; ?>">
                                            <input type="hidden" name="project_id" value="<?php echo $project->id; ?>">
                                            <button type="submit" class="btn btn-outline-success btn-sm">Endorse</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Feedback -->
                        <h6 class="mt-4 mb-3" style="color:var(--accent-secondary);">Advisor Feedback</h6>
                        <?php foreach ($project->feedback as $fb): ?>
                            <div class="p-3 mb-2 rounded" style="background:rgba(255,255,255,0.05);">
                                <p class="mb-1 text-white"><?php echo nl2br(htmlspecialchars($fb->feedback_text)); ?></p>
                                <small class="text-muted">— <?php echo htmlspecialchars($fb->advisor_name); ?>, <?php echo date('M j, Y', strtotime($fb->created_at)); ?></small>
                            </div>
                        <?php endforeach; ?>

                        <form action="<?php echo URLROOT; ?>/faculty/addFeedback" method="POST" class="mt-3">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($data['csrf_token']); ?>">
                            <input type="hidden" name="project_id" value="<?php echo $project->id; ?>">
                            <div class="d-flex gap-2">
                                <textarea name="feedback_text" class="form-control" rows="2" placeholder="Leave feedback for this project..." required></textarea>
                                <button type="submit" class="btn btn-primary px-4">Post</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
