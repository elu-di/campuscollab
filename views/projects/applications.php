<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row mt-4 mb-4">
    <div class="col-md-10 mx-auto">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Team Applications</h2>
            <a href="<?php echo URLROOT; ?>/project/dashboard" class="btn btn-secondary px-4">Back to Dashboard</a>
        </div>

        <div class="glass-card">
            <div class="card-body p-0">
                <?php if(empty($data['applications'])) : ?>
                    <div class="p-5 text-center text-muted">
                        No applications received yet.
                    </div>
                <?php else: ?>
                    <div class="table-responsive border-0 m-0" style="border-radius: 16px;">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th class="py-3 px-4">Applicant</th>
                                    <th class="py-3 px-4">Message</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($data['applications'] as $app) : ?>
                                    <tr>
                                        <td class="py-3 px-4 fw-bold"><?php echo htmlspecialchars($app->applicant_name); ?></td>
                                        <td class="py-3 px-4 text-secondary"><?php echo htmlspecialchars($app->message); ?></td>
                                        <td class="py-3 px-4">
                                            <?php
                                                $bg    = 'rgba(255,255,255,0.1)';
                                                $color = 'var(--text-secondary)';
                                                if ($app->status === 'Accepted') {
                                                    $bg    = 'rgba(25, 135, 84, 0.2)';
                                                    $color = '#06d6a0';
                                                } elseif ($app->status === 'Rejected') {
                                                    $bg    = 'rgba(220, 53, 69, 0.2)';
                                                    $color = '#ff6b6b';
                                                }
                                            ?>
                                            <span class="badge" style="background: <?php echo $bg; ?>; color: <?php echo $color; ?>; padding: 0.5em 0.8em; border: 1px solid <?php echo $color; ?>;">
                                                <?php echo htmlspecialchars($app->status); ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-end">
                                            <?php if($app->status === 'Pending'): ?>
                                                <div class="d-flex justify-content-end gap-2">
                                                    <a href="<?php echo URLROOT; ?>/collab/update_status/<?php echo $app->id; ?>/Accepted" class="btn btn-success btn-sm px-3">Accept</a>
                                                    <a href="<?php echo URLROOT; ?>/collab/update_status/<?php echo $app->id; ?>/Rejected" class="btn btn-danger btn-sm px-3">Reject</a>
                                                </div>
                                            <?php elseif($app->status === 'Accepted'): ?>
                                                <form action="<?php echo URLROOT; ?>/message/startThread" method="POST" class="d-inline">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($data['csrf_token'] ?? ''); ?>">
                                                    <input type="hidden" name="project_id" value="<?php echo $data['project_id']; ?>">
                                                    <input type="hidden" name="owner_id" value="<?php echo $_SESSION['user_id']; ?>">
                                                    <input type="hidden" name="collaborator_id" value="<?php echo $app->applicant_id; ?>">
                                                    <button type="submit" class="btn btn-outline-primary btn-sm px-3"><i class="fas fa-envelope me-1"></i>Message</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted"><small>Resolved</small></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
