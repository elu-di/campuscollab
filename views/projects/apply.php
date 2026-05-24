<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="glass-card mt-5">
            <div class="card-header border-0 pb-0">
                <h3 class="mb-0">Join the Team</h3>
                <p class="text-muted mt-2">Submit your application for this project.</p>
            </div>
            <div class="card-body">
                <form action="<?php echo URLROOT; ?>/collab/apply/<?php echo $data['project_id']; ?>" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($data['csrf_token'] ?? ''); ?>">
                    <div class="mb-4">
                        <label class="mb-2">Why do you want to join? What role are you applying for?</label>
                        <textarea name="message" class="form-control" rows="4" placeholder="e.g. I'm a Frontend Developer with React experience..." required></textarea>
                    </div>
                    <div class="d-flex flex-column gap-3">
                        <button type="submit" class="btn btn-primary py-2">Submit Application</button>
                        <a href="<?php echo URLROOT; ?>/project/detail/<?php echo $data['project_id']; ?>" class="btn btn-secondary py-2">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
