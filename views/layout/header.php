<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITENAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="<?php echo URLROOT; ?>/assets/css/custom.css" rel="stylesheet">
</head>
<body>
<?php
// Load unread counts for authenticated users
$_navUnreadNotifs   = 0;
$_navUnreadMessages = 0;
if (isset($_SESSION['user_id'])) {
    try {
        require_once APPROOT . '/models/Notification.php';
        require_once APPROOT . '/models/Message.php';
        require_once APPROOT . '/core/Database.php';
        require_once APPROOT . '/core/Model.php';
        $_navNotifModel   = new Notification();
        $_navMessageModel = new Message();
        $_navUnreadNotifs   = $_navNotifModel->getUnreadCount($_SESSION['user_id']);
        $threads = $_navMessageModel->getThreadsForUser($_SESSION['user_id']);
        foreach ($threads as $t) $_navUnreadMessages += (int)$t->unread_count;
    } catch (Exception $e) { /* silently skip if tables not yet created */ }
}
?>
    <nav class="navbar navbar-expand-lg navbar-glass mb-5">
        <div class="container">
            <a class="navbar-brand" href="<?php echo URLROOT; ?>"><span><?php echo SITENAME; ?></span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" style="border-color:rgba(255,255,255,0.1);">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo URLROOT; ?>/project/index">Explore</a>
                    </li>
                </ul>
                <ul class="navbar-nav ms-auto align-items-center gap-1">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo URLROOT; ?>/project/dashboard">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo URLROOT; ?>/collab/myApplications">My Applications</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link position-relative" href="<?php echo URLROOT; ?>/message/inbox">
                                <i class="fas fa-envelope"></i>
                                <?php if ($_navUnreadMessages > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.6rem;"><?php echo $_navUnreadMessages; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link position-relative" href="<?php echo URLROOT; ?>/notification/index">
                                <i class="fas fa-bell"></i>
                                <?php if ($_navUnreadNotifs > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.6rem;"><?php echo $_navUnreadNotifs; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo URLROOT; ?>/profile/show/<?php echo $_SESSION['user_id']; ?>">
                                <i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($_SESSION['user_name']); ?>
                            </a>
                        </li>
                        <?php if (($_SESSION['user_role'] ?? '') === 'faculty'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo URLROOT; ?>/faculty/dashboard"><i class="fas fa-chalkboard-teacher me-1"></i>Faculty</a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo URLROOT; ?>/auth/logout">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo URLROOT; ?>/auth/login">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo URLROOT; ?>/auth/register">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
