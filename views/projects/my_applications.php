<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row mt-4">
    <div class="col-12">
        <h2 class="mb-4">My Applications</h2>
        <div class="glass-card">
            <?php if (empty($data['applications'])): ?>
                <div class="p-5 text-center text-muted">You haven't applied to any projects yet. <a href="<?php echo URLROOT; ?>/project/index" class="text-white">Explore projects →</a></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th class="py-3 px-4">Project</th>
                                <th class="py-3 px-4">Your Message</th>
                                <th class="py-3 px-4">Applied</th>
                                <th class="py-3 px-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data['applications'] as $app): ?>
                                <tr>
                                    <td class="py-3 px-4">
                                        <a href="<?php echo URLROOT; ?>/project/detail/<?php echo $app->project_id; ?>" class="fw-bold text-white text-decoration-none">
                                            <?php echo htmlspecialchars($app->project_title); ?>
                                        </a>
                                    </td>
                                    <td class="py-3 px-4 text-secondary"><?php echo htmlspecialchars(substr($app->message, 0, 80)); ?>...</td>
                                    <td class="py-3 px-4 text-muted small"><?php echo date('M j, Y', strtotime($app->created_at)); ?></td>
                                    <td class="py-3 px-4">
                                        <?php
                                            $colors = ['Pending' => '#f0883e', 'Accepted' => '#06d6a0', 'Rejected' => '#ff6b6b'];
                                            $bgs    = ['Pending' => 'rgba(240,136,62,0.15)', 'Accepted' => 'rgba(6,214,160,0.15)', 'Rejected' => 'rgba(255,107,107,0.15)'];
                                            $c = $colors[$app->status] ?? '#aaa';
                                            $b = $bgs[$app->status]   ?? 'rgba(255,255,255,0.1)';
                                        ?>
                                        <span class="badge" style="background:<?php echo $b; ?>;color:<?php echo $c; ?>;border:1px solid <?php echo $c; ?>;padding:0.5em 0.8em;">
                                            <?php echo htmlspecialchars($app->status); ?>
                                        </span>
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
<?php require APPROOT . '/views/layout/footer.php'; ?>
