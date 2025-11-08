<?php
require_once 'includes/db.php';

// Authorization check: Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$lesson_id = $_GET['lesson_id'] ?? null;
$user_id = $_SESSION['user_id'];
$message = [];

if (!$lesson_id || !is_numeric($lesson_id)) {
    header('Location: dashboard.php');
    exit();
}

// 1. Fetch Lesson and Parent Course Details
$stmt = $pdo->prepare("SELECT l.*, c.id as course_id, c.title as course_title, c.slug 
                       FROM lessons l JOIN courses c ON l.course_id = c.id WHERE l.id = ?");
$stmt->execute([$lesson_id]);
$lesson = $stmt->fetch();

if (!$lesson) {
    // Lesson not found
    header('Location: dashboard.php');
    exit();
}
$course_id = $lesson['course_id'];

// 2. Enrollment Check (Security: Must be enrolled to view content)
$enroll_stmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
$enroll_stmt->execute([$user_id, $course_id]);
if (!$enroll_stmt->fetch()) {
    $message[] = ['type' => 'danger', 'text' => 'You must be enrolled in this course to view the content.'];
    require_once 'includes/header.php';
    echo '<div class="alert alert-danger text-center">Not Enrolled. Please enroll first. <a href="course_detail.php?id=' . $course_id . '">Go to Course Details</a></div>';
    require_once 'includes/footer.php';
    exit();
}

// 3. Fetch all Lessons for Sidebar Navigation
$nav_stmt = $pdo->prepare("SELECT id, title FROM lessons WHERE course_id = ? ORDER BY position ASC");
$nav_stmt->execute([$course_id]);
$lessons_nav = $nav_stmt->fetchAll();

// Note: Lesson completion tracking and Next/Previous buttons would be implemented here,
// likely requiring an additional table (e.g., lesson_progress) to mark completion.

// Function to safely embed YouTube video
function get_youtube_embed($url) {
    if (empty($url)) return null;
    $parts = parse_url($url);
    if (isset($parts['query'])) {
        parse_str($parts['query'], $query);
        if (isset($query['v'])) {
            return 'https://www.youtube.com/embed/' . $query['v'];
        }
    }
    // Handle short URLs or direct embed links if necessary
    return $url; 
}
$embed_url = get_youtube_embed($lesson['video_url']);

require_once 'includes/header.php';
?>

<h1 class="mb-4 text-primary"><i class="fas fa-chalkboard-teacher me-2"></i><?= htmlspecialchars($lesson['course_title']) ?></h1>
<a href="dashboard.php" class="btn btn-sm btn-outline-secondary mb-4"><i class="fas fa-arrow-left me-1"></i> Back to Dashboard</a>

<div class="row">
    <div class="col-md-3">
        <div class="card shadow-sm sticky-top" style="top: 80px;">
            <div class="card-header bg-primary text-white fw-bold">
                Course Outline
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($lessons_nav as $nav_lesson): ?>
                    <a href="lesson_view.php?lesson_id=<?= $nav_lesson['id'] ?>" 
                       class="list-group-item list-group-item-action <?= ($nav_lesson['id'] == $lesson_id) ? 'active bg-light text-primary fw-bold' : '' ?>">
                        <?= htmlspecialchars($nav_lesson['title']) ?>
                    </a>
                <?php endforeach; ?>
                <a href="quiz.php?course_id=<?= $course_id ?>" class="list-group-item list-group-item-action bg-warning fw-bold text-dark">
                    <i class="fas fa-question-circle me-2"></i> Take Final Quiz
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-9">
        <div class="card shadow-lg p-4">
            <h2 class="card-title text-success"><?= htmlspecialchars($lesson['title']) ?></h2>
            <hr>

            <?php if ($embed_url): ?>
                <div class="ratio ratio-16x9 mb-4 rounded overflow-hidden shadow">
                    <iframe src="<?= htmlspecialchars($embed_url) ?>" 
                            title="Video Player" 
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                            allowfullscreen>
                    </iframe>
                </div>
            <?php endif; ?>

            <div class="lesson-content mt-4">
                <h3 class="text-secondary">Lesson Text</h3>
                <div class="p-3 border rounded bg-light">
                    <?= nl2br(htmlspecialchars($lesson['content'])) ?>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-5">
                <a href="#" class="btn btn-outline-primary disabled">Previous Lesson</a>
                <a href="#" class="btn btn-success">Mark Complete & Next &rarr;</a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>