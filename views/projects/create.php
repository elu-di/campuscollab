<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="glass-card mt-4">
            <div class="card-header border-0 pb-0">
                <h3 class="mb-0">Create New Project</h3>
                <p class="text-muted mt-2">Define your mission and the skills you need.</p>
            </div>
            <div class="card-body">
                <?php if(isset($data['error'])) echo '<div class="alert alert-danger" style="background: rgba(220,53,69,0.2); border: 1px solid rgba(220,53,69,0.5); color:#ff6b6b;">' . htmlspecialchars($data['error']) . '</div>'; ?>
                <form action="<?php echo URLROOT; ?>/project/create" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($data['csrf_token'] ?? ''); ?>">
                    <div class="mb-4">
                        <label class="mb-2">Project Title</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g., Sustainable Energy Dashboard" required>
                    </div>
                    <div class="mb-4">
                        <label class="mb-2">Description</label>
                        <textarea name="description" class="form-control" rows="5" placeholder="What are you building? What is the goal?" required></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="mb-2">Category</label>
                        <select name="category" class="form-select">
                            <option value="">— Select a category —</option>
                            <?php foreach (['Tech','Design','Business','Science','Arts','Other'] as $cat): ?>
                                <option value="<?php echo $cat; ?>"><?php echo $cat; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="mb-2">Presentation Pitch Deck Link <small class="text-muted">(optional)</small></label>
                        <input type="url" name="embed_link" class="form-control" placeholder="e.g., https://docs.google.com/presentation/d/.../embed">
                        <small class="text-muted d-block mt-1">Paste the public embed URL from Google Slides or Canva.</small>
                    </div>
                    <div class="d-flex gap-3 mt-4">
                        <button type="submit" class="btn btn-primary px-5">Publish Project</button>
                        <a href="<?php echo URLROOT; ?>/project/dashboard" class="btn btn-secondary px-4">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
