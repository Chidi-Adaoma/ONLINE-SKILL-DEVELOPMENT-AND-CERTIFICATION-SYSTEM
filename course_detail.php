<?php
require_once 'includes/db.php';
$course_id = $_GET['id'] ?? null;

if (!$course_id || !is_numeric($course_id)) {
    header('Location: index.php'); // Redirect if no valid ID
    exit();
}

$message = [];
$is_enrolled = false;
$user_id = $_SESSION['user_id'] ?? null;

// 1. Fetch Course Details
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND published = 1");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    // If course isn't found or isn't published
    require_once 'includes/header.php';
    echo '<div class="alert alert-danger text-center">Sorry, this course is not available or does not exist.</div>';
    require_once 'includes/footer.php';
    exit();
}

// 2. Check Enrollment Status
if ($user_id) {
    $enroll_stmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
    $enroll_stmt->execute([$user_id, $course_id]);
    $is_enrolled = $enroll_stmt->fetch() !== false;
}

// 3. Handle Enrollment POST Request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'enroll' && $user_id) {
    if (!$is_enrolled) {
        try {
            $sql = "INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $course_id]);
            
            $message[] = ['type' => 'success', 'text' => 'Enrollment successful! You can now access the lessons.'];
            $is_enrolled = true; // Update status immediately
        } catch (\PDOException $e) {
            // Handle duplicate enrollment if checks failed (shouldn't happen with logic above, but safe)
            if ($e->getCode() == 23000) {
                 $message[] = ['type' => 'info', 'text' => 'You are already enrolled in this course.'];
                 $is_enrolled = true;
            } else {
                 $message[] = ['type' => 'danger', 'text' => 'Enrollment failed: An unexpected error occurred.'];
            }
        }
    } else {
         $message[] = ['type' => 'info', 'text' => 'You are already enrolled in this course.'];
    }
}

// 4. Fetch Lessons and Quiz Details (Needed for Course Outline)
$lessons = $pdo->prepare("SELECT id, title, position FROM lessons WHERE course_id = ? ORDER BY position ASC");
$lessons->execute([$course_id]);
$lessons = $lessons->fetchAll();

$quiz_stmt = $pdo->prepare("SELECT id, title FROM quizzes WHERE course_id = ?");
$quiz_stmt->execute([$course_id]);
$quiz = $quiz_stmt->fetch();


require_once 'includes/header.php';
?>

<div class="row">
    <div class="col-lg-8">
        <h1 class="display-4 fw-bold text-primary"><?= htmlspecialchars($course['title']) ?></h1>
        <p class="lead text-muted"><?= htmlspecialchars($course['short_desc']) ?></p>
        
        <?php foreach ($message as $msg): ?>
            <div class="alert alert-<?= $msg['type'] ?> mt-3"><?= $msg['text'] ?></div>
        <?php endforeach; ?>

        <div class="mb-4 rounded shadow-sm overflow-hidden">
       
        </div>

        <h3 class="mt-5 mb-3 text-secondary">About this Course</h3>
        <div class="card p-4 shadow-sm">
            <?= nl2br(htmlspecialchars($course['description'])) ?>
        </div>
        
        <h3 class="mt-5 mb-3 text-secondary">Course Content Overview (<?= count($lessons) ?> Lessons)</h3>
        <div class="list-group shadow-sm">
            <?php if (empty($lessons)): ?>
                <div class="list-group-item text-center text-muted">No lessons have been added yet.</div>
            <?php else: ?>
                <?php foreach ($lessons as $index => $lesson): ?>
                    <a href="<?= $is_enrolled ? 'lesson_view.php?lesson_id=' . $lesson['id'] : '#' ?>" 
                       class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= !$is_enrolled ? 'disabled text-muted' : '' ?>">
                        <span class="fw-bold me-3">Lesson <?= $index + 1 ?>:</span> <?= htmlspecialchars($lesson['title']) ?>
                        <?php if ($is_enrolled): ?>
                            <span class="badge bg-success rounded-pill">View</span>
                        <?php else: ?>
                            <span class="badge bg-secondary rounded-pill">Locked</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <?php if ($quiz): ?>
            <a href="<?= $is_enrolled ? 'quiz.php?course_id=' . $course['id'] : '#' ?>" 
               class="list-group-item list-group-item-action bg-warning fw-bold text-dark <?= !$is_enrolled ? 'disabled text-muted' : '' ?>">
                <i class="fas fa-question-circle me-2"></i> Final Assessment: <?= htmlspecialchars($quiz['title']) ?>
            </a>
            <?php endif; ?>
        </div>


    </div>

    <div class="col-lg-4">
        <div class="card shadow-lg sticky-top" style="top: 80px;">
            <div class="card-body">
                <h4 class="card-title text-center mb-4">Course Access</h4>
                
                <?php if ($user_id): ?>
                    <?php if ($is_enrolled): ?>
                        <div class="alert alert-success text-center fw-bold">ENROLLED!</div>
                        <a href="dashboard.php" class="btn btn-success btn-lg w-100"><i class="fas fa-play me-2"></i> Continue Learning</a>
                    <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="action" value="enroll">
                            <button type="submit" class="btn btn-primary btn-lg w-100 animate__animated animate__pulse animate__infinite">
                                <i class="fas fa-graduation-cap me-2"></i> **Enroll Now**
                            </button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-info text-center">
                        <a href="login.php" class="alert-link">Login</a> to enroll and begin learning!
                    </div>
                    <a href="register.php" class="btn btn-warning w-100 mt-2">Create Account</a>
                <?php endif; ?>

                <ul class="list-unstyled mt-4">
                    <li><i class="fas fa-clock me-2 text-primary"></i> Self-Paced Learning</li>
                    <li><i class="fas fa-globe me-2 text-primary"></i> 100% Online</li>
                    <li><i class="fas fa-certificate me-2 text-primary"></i> Certificate Included</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>