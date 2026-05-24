<?php require APPROOT . '/views/layout/header.php'; ?>
<div class="container pb-5">
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="glass-card mt-5">
            <div class="card-header border-0 text-center pb-0">
                <h3 class="mb-0">Welcome Back</h3>
                <p class="text-muted mt-2">Login to access your dashboard</p>
            </div>
            <div class="card-body">
                <?php if(isset($data['error'])) echo '<div class="alert alert-danger" style="background: rgba(220,53,69,0.2); border: 1px solid rgba(220,53,69,0.5); color:#ff6b6b;">'.$data['error'].'</div>'; ?>
                <form action="<?php echo URLROOT; ?>/auth/login" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($data['csrf_token'] ?? ''); ?>">
                    <div class="mb-4">
                        <label class="mb-2">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="name@university.edu" required>
                    </div>
                    <div class="mb-4">
                        <label class="mb-2">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 mt-2">Sign In</button>
                    <div class="text-center mt-4">
                        <span class="text-muted">Don't have an account? </span>
                        <a href="<?php echo URLROOT; ?>/auth/register" style="color: var(--accent-secondary); text-decoration: none;">Register</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</div>
<?php require APPROOT . '/views/layout/footer.php'; ?>
