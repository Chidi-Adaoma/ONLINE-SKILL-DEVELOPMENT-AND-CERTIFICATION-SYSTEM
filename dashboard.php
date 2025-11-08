<?php
require_once 'includes/db.php';

// Authorization check: Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Fetch enrolled courses and their details
$sql = "SELECT c.id, c.title, c.short_desc
        FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        WHERE e.user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$enrolled_courses = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<h1 class="mb-4 text-success"><i class="fas fa-tachometer-alt me-2"></i>Student Dashboard</h1>
<p class="lead">Welcome back, **<?= htmlspecialchars($user_name) ?>**! Keep up the great work.</p>

<hr>

<h3 class="mb-4 text-primary">Your Enrolled Courses (Progress Tracking Placeholder)</h3>

<?php if (empty($enrolled_courses)): ?>
    <div class="alert alert-warning">
        You are not currently enrolled in any courses. <a href="index.php" class="alert-link">Explore the catalog</a> to start learning!
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($enrolled_courses as $course): 
            // NOTE: Full progress calculation (lessons completed / total lessons) is complex. 
            // This is a simplified visual placeholder.
            $progress = rand(10, 90); // Dummy progress for illustration 
        ?>
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title fw-bold"><?= htmlspecialchars($course['title']) ?></h5>
                    <p class="card-text text-muted"><?= htmlspecialchars($course['short_desc']) ?></p>
                    
                    <div class="mb-3">
                        <small class="text-muted">Progress: <?= $progress ?>%</small>
                        <div class="progress" role="progressbar" aria-label="Course Progress" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100" style="height: 15px;">
                            <div class="progress-bar progress-bar-striped bg-success progress-bar-custom" style="width: <?= $progress ?>%"></div>
                        </div>
                    </div>
                    
                    <a href="course_detail.php?id=<?= $course['id'] ?>" class="btn btn-outline-primary btn-sm">
                        Continue Learning <i class="fas fa-play ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>