<?php
require_once '../includes/db.php';

// Strict Admin Authorization Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /login.php');
    exit();
}

$course_id = $_GET['course_id'] ?? null;
$action = $_GET['action'] ?? 'list';
$lesson_id = $_GET['id'] ?? null;
$message = [];
$lesson = null;

if (!$course_id || !is_numeric($course_id)) {
    // If no course_id, redirect back to course list
    header('Location: courses.php');
    exit();
}

// Fetch the parent course title
$stmt = $pdo->prepare("SELECT title FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();
if (!$course) {
    header('Location: courses.php');
    exit();
}
$course_title = $course['title'];

// --- CRUD Operations ---

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $video_url = trim($_POST['video_url']);
    $position = (int)$_POST['position'];

    if ($action === 'create') {
        try {
            $sql = "INSERT INTO lessons (course_id, title, content, video_url, position) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$course_id, $title, $content, $video_url, $position]);
            $message[] = ['type' => 'success', 'text' => 'Lesson created successfully!'];
            $action = 'list';
        } catch (\PDOException $e) {
            $message[] = ['type' => 'danger', 'text' => 'Error creating lesson: ' . $e->getMessage()];
        }
    } else if ($action === 'edit' && $lesson_id) {
        try {
            $sql = "UPDATE lessons SET title = ?, content = ?, video_url = ?, position = ? WHERE id = ? AND course_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $content, $video_url, $position, $lesson_id, $course_id]);
            $message[] = ['type' => 'success', 'text' => 'Lesson updated successfully!'];
            $action = 'list';
        } catch (\PDOException $e) {
            $message[] = ['type' => 'danger', 'text' => 'Error updating lesson: ' . $e->getMessage()];
        }
    }
}

// READ single lesson for edit form
if ($action === 'edit' && $lesson_id) {
    $stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ? AND course_id = ?");
    $stmt->execute([$lesson_id, $course_id]);
    $lesson = $stmt->fetch();
    if (!$lesson) {
        $message[] = ['type' => 'danger', 'text' => 'Lesson not found.'];
        $action = 'list';
    }
}

// DELETE Logic
if ($action === 'delete' && $lesson_id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM lessons WHERE id = ? AND course_id = ?");
        $stmt->execute([$lesson_id, $course_id]);
        $message[] = ['type' => 'success', 'text' => 'Lesson deleted successfully!'];
        $action = 'list';
    } catch (\PDOException $e) {
        $message[] = ['type' => 'danger', 'text' => 'Error deleting lesson: ' . $e->getMessage()];
        $action = 'list';
    }
}

// READ (Fetch all lessons for list)
if ($action === 'list') {
    $lessons = $pdo->prepare("SELECT id, title, position, video_url FROM lessons WHERE course_id = ? ORDER BY position ASC");
    $lessons->execute([$course_id]);
    $lessons = $lessons->fetchAll();

    // Get the next available position for the create form
    $next_position = $pdo->prepare("SELECT MAX(position) + 1 AS next_pos FROM lessons WHERE course_id = ?");
    $next_position->execute([$course_id]);
    $next_position = $next_position->fetch()['next_pos'] ?? 1;
}

require_once 'header.php';
?>

<div class="row">
    <div class="col-md-3">
        <div class="admin-sidebar shadow-sm rounded">
            <h4 class="px-3 pt-3 text-warning">Management</h4>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link text-white" href="index.php"><i class="fas fa-home me-2"></i>Dashboard</a></li>
                <li class="nav-item"><a class="nav-link text-white bg-dark" href="courses.php"><i class="fas fa-book me-2"></i>Manage Courses</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="users.php"><i class="fas fa-users me-2"></i>Manage Users</a></li>
            </ul>
        </div>
    </div>

    <div class="col-md-9">
        <h2 class="mb-3 text-primary"><i class="fas fa-list-ol me-2"></i>Lessons for: <?= htmlspecialchars($course_title) ?></h2>
        <a href="courses.php" class="btn btn-sm btn-outline-secondary mb-4"><i class="fas fa-arrow-left me-1"></i> Back to Courses</a>

        <?php foreach ($message as $msg): ?>
            <div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
        <?php endforeach; ?>

        <?php if ($action === 'list'): ?>
            <a href="lessons.php?action=create&course_id=<?= $course_id ?>" class="btn btn-danger mb-4"><i class="fas fa-plus-circle me-2"></i>Add New Lesson</a>
            
            <table class="table table-striped table-hover">
                <thead class="bg-light">
                    <tr>
                        <th>Pos</th>
                        <th>Title</th>
                        <th>Content Type</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lessons)): ?>
                        <tr><td colspan="4" class="text-center">No lessons found. Start adding content!</td></tr>
                    <?php endif; ?>
                    <?php foreach ($lessons as $l): ?>
                    <tr>
                        <td class="fw-bold"><?= $l['position'] ?></td>
                        <td><?= htmlspecialchars($l['title']) ?></td>
                        <td><?= $l['video_url'] ? 'Video/Text' : 'Text Only' ?></td>
                        <td>
                            <a href="lessons.php?action=edit&course_id=<?= $course_id ?>&id=<?= $l['id'] ?>" class="btn btn-sm btn-info me-2 text-white" title="Edit Lesson"><i class="fas fa-edit"></i></a>
                            <a href="lessons.php?action=delete&course_id=<?= $course_id ?>&id=<?= $l['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this lesson?')" title="Delete Lesson"><i class="fas fa-trash-alt"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        
        <?php elseif (in_array($action, ['create', 'edit'])): ?>
            <div class="card shadow p-4">
                <h3 class="card-title text-primary"><?= $action === 'create' ? 'Create New Lesson' : 'Edit Lesson: ' . htmlspecialchars($lesson['title']) ?></h3>
                
                <form method="POST" action="lessons.php?action=<?= $action ?>&course_id=<?= $course_id ?><?= $lesson_id ? '&id=' . $lesson_id : '' ?>">
                    <div class="row">
                        <div class="mb-3 col-md-9">
                            <label for="title" class="form-label">Lesson Title</label>
                            <input type="text" class="form-control" id="title" name="title" value="<?= htmlspecialchars($lesson['title'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3 col-md-3">
                            <label for="position" class="form-label">Position</label>
                            <input type="number" class="form-control" id="position" name="position" value="<?= $lesson['position'] ?? $next_position ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="video_url" class="form-label">Video Embed URL (e.g., YouTube embed link)</label>
                        <input type="url" class="form-control" id="video_url" name="video_url" value="<?= htmlspecialchars($lesson['video_url'] ?? '') ?>">
                        <small class="form-text text-muted">Leave blank for text-only lessons.</small>
                    </div>
                    <div class="mb-3">
                        <label for="content" class="form-label">Lesson Content (Text/Instructions)</label>
                        <textarea class="form-control" id="content" name="content" rows="10" required><?= htmlspecialchars($lesson['content'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary me-2"><i class="fas fa-save me-1"></i>Save Lesson</button>
                    <a href="lessons.php?course_id=<?= $course_id ?>" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>