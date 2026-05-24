<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="glass-card mt-4">
            <div class="card-header border-0 pb-0">
                <h3 class="mb-0">Edit Project</h3>
                <p class="text-muted mt-2">Update your project specifications.</p>
            </div>
            <div class="card-body">
                <?php if(isset($data['error'])) echo '<div class="alert alert-danger" style="background: rgba(220,53,69,0.2); border: 1px solid rgba(220,53,69,0.5); color:#ff6b6b;">' . htmlspecialchars($data['error']) . '</div>'; ?>
                <form action="<?php echo URLROOT; ?>/project/edit/<?php echo $data['project']->id; ?>" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($data['csrf_token'] ?? ''); ?>">
                    <div class="mb-4">
                        <label class="mb-2">Project Title</label>
                        <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($data['project']->title); ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="mb-2">Description</label>
                        <textarea name="description" class="form-control" rows="5" required><?php echo htmlspecialchars($data['project']->description); ?></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="mb-2">Category</label>
                        <select name="category" class="form-select">
                            <option value="">— Select a category —</option>
                            <?php foreach (['Tech','Design','Business','Science','Arts','Other'] as $cat): ?>
                                <option value="<?php echo $cat; ?>" <?php echo ($data['project']->category ?? '') === $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="d-flex gap-3 mt-4">
                        <button type="submit" class="btn btn-warning px-5">Save Changes</button>
                        <a href="<?php echo URLROOT; ?>/project/dashboard" class="btn btn-secondary px-4">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
