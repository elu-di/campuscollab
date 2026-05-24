<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="glass-card mt-4 p-4">
            <h3 class="mb-4">Edit Profile</h3>
            <?php if (isset($data['error'])): ?>
                <div class="alert alert-danger" style="background:rgba(220,53,69,0.2);border:1px solid rgba(220,53,69,0.5);color:#ff6b6b;"><?php echo htmlspecialchars($data['error']); ?></div>
            <?php endif; ?>
            <form action="<?php echo URLROOT; ?>/profile/edit" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($data['csrf_token'] ?? ''); ?>">

                <div class="mb-4">
                    <label class="mb-2">Profile Photo</label>
                    <input type="file" name="avatar" class="form-control" accept="image/*">
                    <small class="text-muted">JPG, PNG, GIF or WebP. Max 2MB.</small>
                </div>
                <div class="mb-4">
                    <label class="mb-2">University / Institution</label>
                    <input type="text" name="university" class="form-control" value="<?php echo htmlspecialchars($data['profile']->university ?? ''); ?>" placeholder="e.g. MIT, Stanford">
                </div>
                <div class="mb-4">
                    <label class="mb-2">Bio</label>
                    <textarea name="bio" class="form-control" rows="4" placeholder="Tell others about yourself..."><?php echo htmlspecialchars($data['profile']->bio ?? ''); ?></textarea>
                </div>
                <div class="mb-4">
                    <label class="mb-3">Your Skills</label>
                    <div class="row g-2">
                        <?php foreach ($data['allSkills'] as $skill): ?>
                            <div class="col-6 col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="skills[]" value="<?php echo $skill->id; ?>" id="skill_<?php echo $skill->id; ?>"
                                        <?php echo in_array($skill->id, $data['userSkillIds']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="skill_<?php echo $skill->id; ?>"><?php echo htmlspecialchars($skill->name); ?></label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="d-flex gap-3">
                    <button type="submit" class="btn btn-primary px-5">Save Changes</button>
                    <a href="<?php echo URLROOT; ?>/profile/show/<?php echo $_SESSION['user_id']; ?>" class="btn btn-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
