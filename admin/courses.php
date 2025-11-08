<?php
require_once '../includes/db.php';

// Strict Admin Authorization Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /login.php');
    exit();
}

$action = $_GET['action'] ?? 'list';
$course_id = $_GET['id'] ?? null;
$message = [];
$course = null;

// Helper function to generate a URL slug
function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

// --- CRUD Operations ---

// CREATE/UPDATE Logic
if ($_SERVER["REQUEST_METHOD"] == "POST" && in_array($action, ['create', 'edit'])) {
    $title = trim($_POST['title']);
    $short_desc = trim($_POST['short_desc']);
    $description = trim($_POST['description']);
    $published = isset($_POST['published']) ? 1 : 0;
    $slug = slugify($title);
    $cover_image_path = null; // Initialize image path

    // Basic Validation
    if (empty($title) || empty($description)) {
        $message[] = ['type' => 'danger', 'text' => 'Title and Description are required.'];
    } else {
        
        // --- 1. File Upload Logic ---
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['cover_image'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 5 * 1024 * 1024; // 5MB
            $upload_dir = __DIR__ . '/../uploads/course_covers/'; // Relative path from admin/
            
            // Create directory if it doesn't exist
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            if (!in_array($file['type'], $allowed_types)) {
                $message[] = ['type' => 'danger', 'text' => 'Invalid file type. Only JPG, PNG, and GIF are allowed.'];
            } elseif ($file['size'] > $max_size) {
                $message[] = ['type' => 'danger', 'text' => 'File size exceeds the 5MB limit.'];
            } else {
                // Generate a unique file name
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $new_file_name = $slug . '-' . time() . '.' . $extension;
                $target_file = $upload_dir . $new_file_name;
                
                if (move_uploaded_file($file['tmp_name'], $target_file)) {
                    // Path to save in DB is relative to the project root
                    $cover_image_path = 'uploads/course_covers/' . $new_file_name;
                } else {
                    $message[] = ['type' => 'warning', 'text' => 'Error uploading image file.'];
                }
            }
        }
        // --- End File Upload Logic ---

        // If no file upload errors occurred, proceed with DB update
        if (empty($message)) {
            try {
                if ($action === 'create') {
                    $sql = "INSERT INTO courses (title, slug, short_desc, description, published, cover_image) VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$title, $slug, $short_desc, $description, $published, $cover_image_path]);
                    $message[] = ['type' => 'success', 'text' => 'Course created successfully!'];
                    $action = 'list';
                } else if ($action === 'edit' && $course_id) {
                    $sql = "UPDATE courses SET title = ?, slug = ?, short_desc = ?, description = ?, published = ?" 
                            . ($cover_image_path ? ", cover_image = ?" : "")
                            . " WHERE id = ?";
                    
                    $params = [$title, $slug, $short_desc, $description, $published];
                    if ($cover_image_path) {
                        // Add image path and then course ID to the params array
                        $params[] = $cover_image_path;
                        
                        // NOTE: If an old image exists, you should delete it here for cleanup.
                        // For simplicity, we skip deletion, but it's vital in production.
                    }
                    $params[] = $course_id;

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $message[] = ['type' => 'success', 'text' => 'Course updated successfully!'];
                    $action = 'list';
                }
            } catch (\PDOException $e) {
                if ($e->getCode() == 23000) { 
                    $message[] = ['type' => 'warning', 'text' => 'Course title already exists. Try a different one.'];
                } else {
                    $message[] = ['type' => 'danger', 'text' => 'Database error: ' . $e->getMessage()];
                    error_log("Course CRUD Error: " . $e->getMessage());
                }
            }
        }
    }
}

// READ (Fetch single course for edit)
if ($action === 'edit' && $course_id) {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
    if (!$course) {
        $message[] = ['type' => 'danger', 'text' => 'Course not found.'];
        $action = 'list';
    }
}

// DELETE Logic
// (No change needed here)
if ($action === 'delete' && $course_id) {
    try {
        // Optional: Delete the actual cover file from the server before deleting the DB record
        if ($course && $course['cover_image']) {
             $file_path = '../' . $course['cover_image'];
             if (file_exists($file_path)) {
                 unlink($file_path);
             }
        }
        
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
        $stmt->execute([$course_id]);
        $message[] = ['type' => 'success', 'text' => 'Course deleted successfully (and all associated lessons/quizzes)!'];
        $action = 'list';
    } catch (\PDOException $e) {
        $message[] = ['type' => 'danger', 'text' => 'Error deleting course: ' . $e->getMessage()];
        $action = 'list';
    }
}

// READ (Fetch all courses for list)
if ($action === 'list') {
    $courses = $pdo->query("SELECT id, title, short_desc, published, created_at, cover_image FROM courses ORDER BY created_at DESC")->fetchAll();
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
        <h2 class="mb-4 text-primary"><i class="fas fa-book me-2"></i>Course Management</h2>

        <?php foreach ($message as $msg): ?>
            <div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
        <?php endforeach; ?>

        <?php if ($action === 'list'): ?>
            <a href="courses.php?action=create" class="btn btn-danger mb-4"><i class="fas fa-plus-circle me-2"></i>Add New Course</a>
            
            <table class="table table-striped table-hover">
                <thead class="bg-light">
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Published</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $c): ?>
                    <tr>
                        <td><?= $c['id'] ?></td>
                        <td><?= htmlspecialchars($c['title']) ?></td>
                        <td>
                            <span class="badge bg-<?= $c['published'] ? 'success' : 'secondary' ?>">
                                <?= $c['published'] ? 'Yes' : 'No' ?>
                            </span>
                        </td>
                        <td><?= date('Y-m-d', strtotime($c['created_at'])) ?></td>
                        <td>
                            <a href="courses.php?action=edit&id=<?= $c['id'] ?>" class="btn btn-sm btn-info me-2 text-white" title="Edit Course"><i class="fas fa-edit"></i></a>
                            <a href="lessons.php?course_id=<?= $c['id'] ?>" class="btn btn-sm btn-warning me-2 text-dark" title="Manage Lessons"><i class="fas fa-list-ol"></i></a>
                            <a href="courses.php?action=delete&id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this course and ALL related content?')" title="Delete Course"><i class="fas fa-trash-alt"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        
        <?php elseif (in_array($action, ['create', 'edit'])): ?>
            <div class="card shadow p-4">
                <h3 class="card-title text-primary"><?= $action === 'create' ? 'Create New Course' : 'Edit Course: ' . htmlspecialchars($course['title']) ?></h3>
                
                <form method="POST" action="courses.php?action=<?= $action ?><?= $course_id ? '&id=' . $course_id : '' ?>" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="title" class="form-label">Course Title</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?= htmlspecialchars($course['title'] ?? '') ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="cover_image" class="form-label">Course Thumbnail (JPG, PNG, GIF Max 5MB)</label>
                        <input type="file" class="form-control" id="cover_image" name="cover_image" accept="image/jpeg,image/png,image/gif" <?= $action === 'create' ? 'required' : '' ?>>
                        <?php if ($action === 'edit' && $course['cover_image']): ?>
                            <small class="form-text text-muted mt-2 d-block">Current Image: <a href="/<?= htmlspecialchars($course['cover_image']) ?>" target="_blank">View Current</a> (Upload new image to replace)</small>
                            <img src="/<?= htmlspecialchars($course['cover_image']) ?>" alt="Current Thumbnail" style="width: 150px; height: 100px; object-fit: cover;" class="rounded mt-2 border">
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="short_desc" class="form-label">Short Description (Max 150 chars)</label>
                        <textarea class="form-control" id="short_desc" name="short_desc" rows="2" maxlength="150"><?= htmlspecialchars($course['short_desc'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Full Course Description</label>
                        <textarea class="form-control" id="description" name="description" rows="5" required><?= htmlspecialchars($course['description'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="published" name="published" value="1" <?= ($course['published'] ?? 0) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="published">Publish Course (Visible in catalog)</label>
                    </div>

                    <button type="submit" class="btn btn-primary me-2"><i class="fas fa-save me-1"></i>Save Course</button>
                    <a href="courses.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>