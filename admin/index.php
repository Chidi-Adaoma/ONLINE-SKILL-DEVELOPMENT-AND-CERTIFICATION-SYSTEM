<?php
require_once '../includes/db.php';

// Strict Admin Authorization Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

require_once 'header.php';
?>

<h1 class="mb-4 text-danger"><i class="fas fa-cogs me-2"></i>Administrator Panel</h1>
<p class="lead">Manage courses, lessons, quizzes, and users from here.</p>
<hr>

<div class="row">
    <div class="col-md-3">
        <div class="admin-sidebar shadow-sm rounded">
            <h4 class="px-3 pt-3 text-warning">Management</h4>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link text-white" href="index.php"><i class="fas fa-home me-2"></i>Dashboard</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="courses.php"><i class="fas fa-book me-2"></i>Manage Courses</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="users.php"><i class="fas fa-users me-2"></i>Manage Users</a></li>
                </ul>
        </div>
    </div>

    <div class="col-md-9">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card text-white bg-primary shadow">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-book-open me-2"></i>Total Courses</h5>
                        <p class="card-text display-4">12</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card text-white bg-success shadow">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-graduation-cap me-2"></i>Total Students</h5>
                        <p class="card-text display-4">450</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card text-white bg-warning shadow">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-certificate me-2"></i>Certificates Issued</h5>
                        <p class="card-text display-4">80</p>
                    </div>
                </div>
            </div>
        </div>
        
        <h3 class="mt-5 mb-3 text-danger">Quick Actions</h3>
        <a href="courses.php?action=create" class="btn btn-lg btn-danger me-3"><i class="fas fa-plus-circle me-2"></i>Create New Course</a>
        <a href="../index.php" class="btn btn-lg btn-outline-secondary"><i class="fas fa-eye me-2"></i>View Public Site</a>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>