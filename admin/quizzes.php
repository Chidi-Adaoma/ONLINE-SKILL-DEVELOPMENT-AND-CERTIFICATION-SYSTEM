<?php
require_once '../includes/db.php';

// Strict Admin Authorization Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /login.php');
    exit();
}

$course_id = $_GET['course_id'] ?? null;
$quiz_id = $_GET['quiz_id'] ?? null;
$action = $_GET['action'] ?? 'list';
$message = [];

if (!$course_id || !is_numeric($course_id)) {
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

// --- Quiz CRUD Logic ---
if ($action === 'create_quiz' || $action === 'edit_quiz') {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $title = trim($_POST['title']);
        $pass_mark = (int)$_POST['pass_mark'];

        if ($action === 'create_quiz') {
            $sql = "INSERT INTO quizzes (course_id, title, pass_mark) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$course_id, $title, $pass_mark]);
            $quiz_id = $pdo->lastInsertId();
            $message[] = ['type' => 'success', 'text' => 'Quiz created! Now add questions.'];
            $action = 'manage_questions';
        } else if ($action === 'edit_quiz' && $quiz_id) {
            $sql = "UPDATE quizzes SET title = ?, pass_mark = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $pass_mark, $quiz_id]);
            $message[] = ['type' => 'success', 'text' => 'Quiz updated!'];
            $action = 'manage_questions';
        }
    }
    
    // Fetch quiz data for edit form
    if ($action === 'edit_quiz' && $quiz_id) {
        $stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
        $stmt->execute([$quiz_id]);
        $quiz = $stmt->fetch();
        if (!$quiz) { $action = 'list'; }
    }
}

// --- Question CRUD Logic (Add/Edit) ---
if (($action === 'add_question' || $action === 'edit_question') && $quiz_id) {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $question_text = trim($_POST['question']);
        $choices = [];
        $valid_choices = true;
        
        // Collect choices and validate they aren't empty
        for ($i = 0; $i < 4; $i++) { // Assuming 4 choices (A, B, C, D)
            $choice_text = trim($_POST['choice_' . $i]);
            if (empty($choice_text)) { $valid_choices = false; break; }
            $choices[] = $choice_text;
        }
        
        $answer = (int)$_POST['answer']; // 0-based index of correct answer

        if (!$valid_choices || empty($question_text)) {
            $message[] = ['type' => 'danger', 'text' => 'Question and all four choices must be filled out.'];
        } else {
            $choices_json = json_encode($choices);
            
            if ($action === 'add_question') {
                $sql = "INSERT INTO questions (quiz_id, question, choices, answer) VALUES (?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$quiz_id, $question_text, $choices_json, $answer]);
                $message[] = ['type' => 'success', 'text' => 'Question added successfully.'];
            } else if ($action === 'edit_question' && isset($_GET['q_id'])) {
                $q_id = $_GET['q_id'];
                $sql = "UPDATE questions SET question = ?, choices = ?, answer = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$question_text, $choices_json, $answer, $q_id]);
                $message[] = ['type' => 'success', 'text' => 'Question updated successfully.'];
            }
            $action = 'manage_questions'; // Go back to managing questions
        }
    }
    
    // Fetch question data for edit form
    if ($action === 'edit_question' && isset($_GET['q_id'])) {
        $q_id = $_GET['q_id'];
        $stmt = $pdo->prepare("SELECT * FROM questions WHERE id = ?");
        $stmt->execute([$q_id]);
        $question = $stmt->fetch();
        $question['choices'] = json_decode($question['choices'], true);
        if (!$question) { $action = 'manage_questions'; }
    }
}

// --- Question CRUD Logic (Delete) ---
if ($action === 'delete_question' && isset($_GET['q_id']) && $quiz_id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
        $stmt->execute([$_GET['q_id']]);
        $message[] = ['type' => 'success', 'text' => 'Question deleted.'];
    } catch (\PDOException $e) {
        $message[] = ['type' => 'danger', 'text' => 'Error deleting question.'];
    }
    $action = 'manage_questions';
}

// Fetch quizzes for list/manage view
if ($action === 'list' || $action === 'manage_questions') {
    $quizzes = $pdo->prepare("SELECT q.*, COUNT(qn.id) as question_count 
                              FROM quizzes q 
                              LEFT JOIN questions qn ON q.id = qn.quiz_id
                              WHERE q.course_id = ? 
                              GROUP BY q.id");
    $quizzes->execute([$course_id]);
    $quizzes = $quizzes->fetchAll();
    
    // Fetch questions if managing a specific quiz
    if ($action === 'manage_questions' && $quiz_id) {
        $stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ?");
        $stmt->execute([$quiz_id]);
        $questions = $stmt->fetchAll();
        
        $quiz_data = $pdo->prepare("SELECT title FROM quizzes WHERE id = ?");
        $quiz_data->execute([$quiz_id]);
        $current_quiz = $quiz_data->fetch();
    }
}


require_once 'header.php';
?>

<div class="row">
    <div class="col-md-3">
        <div class="admin-sidebar shadow-sm rounded">
            <h4 class="px-3 pt-3 text-warning">Management</h4>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link text-white" href="index.php"><i class="fas fa-home me-2"></i>Dashboard</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="courses.php"><i class="fas fa-book me-2"></i>Manage Courses</a></li>
                <li class="nav-item"><a class="nav-link text-white bg-dark" href="quizzes.php?course_id=<?= $course_id ?>"><i class="fas fa-question me-2"></i>Manage Quizzes</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="users.php"><i class="fas fa-users me-2"></i>Manage Users</a></li>
            </ul>
        </div>
    </div>

    <div class="col-md-9">
        <h2 class="mb-3 text-primary"><i class="fas fa-question me-2"></i>Quizzes for: <?= htmlspecialchars($course_title) ?></h2>
        <a href="courses.php" class="btn btn-sm btn-outline-secondary mb-4"><i class="fas fa-arrow-left me-1"></i> Back to Courses</a>

        <?php foreach ($message as $msg): ?>
            <div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
        <?php endforeach; ?>

        <?php if ($action === 'list'): ?>
            <a href="quizzes.php?action=create_quiz&course_id=<?= $course_id ?>" class="btn btn-danger mb-4"><i class="fas fa-plus-circle me-2"></i>Create Quiz</a>
            
            <table class="table table-striped table-hover">
                <thead class="bg-light">
                    <tr>
                        <th>Title</th>
                        <th>Pass Mark</th>
                        <th>Questions</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($quizzes)): ?>
                        <tr><td colspan="4" class="text-center">No quizzes found.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($quizzes as $q): ?>
                    <tr>
                        <td><?= htmlspecialchars($q['title']) ?></td>
                        <td><?= $q['pass_mark'] ?>%</td>
                        <td><?= $q['question_count'] ?></td>
                        <td>
                            <a href="quizzes.php?action=manage_questions&course_id=<?= $course_id ?>&quiz_id=<?= $q['id'] ?>" class="btn btn-sm btn-warning me-2 text-dark" title="Manage Questions"><i class="fas fa-tasks"></i> Manage</a>
                            <a href="quizzes.php?action=edit_quiz&course_id=<?= $course_id ?>&quiz_id=<?= $q['id'] ?>" class="btn btn-sm btn-info text-white" title="Edit Quiz Settings"><i class="fas fa-cog"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php elseif ($action === 'create_quiz' || $action === 'edit_quiz'): ?>
            <div class="card shadow p-4">
                <h3 class="card-title text-primary"><?= $action === 'create_quiz' ? 'Create Quiz' : 'Edit Quiz Settings' ?></h3>
                <form method="POST">
                    <div class="mb-3">
                        <label for="title" class="form-label">Quiz Title</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?= htmlspecialchars($quiz['title'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="pass_mark" class="form-label">Pass Mark (%)</label>
                        <input type="number" class="form-control" id="pass_mark" name="pass_mark" min="1" max="100" value="<?= $quiz['pass_mark'] ?? 70 ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary me-2"><i class="fas fa-save me-1"></i>Save Quiz</button>
                    <a href="quizzes.php?course_id=<?= $course_id ?>" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
            
        <?php elseif ($action === 'manage_questions'): ?>
            <h3 class="mb-3 text-success">Questions for: <?= htmlspecialchars($current_quiz['title']) ?></h3>
            <a href="quizzes.php?action=add_question&course_id=<?= $course_id ?>&quiz_id=<?= $quiz_id ?>" class="btn btn-danger mb-4"><i class="fas fa-plus-circle me-2"></i>Add Question</a>
            <a href="quizzes.php?course_id=<?= $course_id ?>" class="btn btn-outline-secondary mb-4"><i class="fas fa-arrow-left me-1"></i> Back to Quizzes</a>

            <?php foreach ($questions as $q): ?>
                <div class="card mb-3 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title fw-bold text-dark">Q: <?= htmlspecialchars($q['question']) ?></h5>
                        <ul class="list-unstyled">
                            <?php $choices = json_decode($q['choices'], true); ?>
                            <?php foreach ($choices as $index => $choice): ?>
                                <li class="<?= $index == $q['answer'] ? 'text-success fw-bold' : 'text-muted' ?>">
                                    <?= chr(65 + $index) ?>) <?= htmlspecialchars($choice) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <a href="quizzes.php?action=edit_question&course_id=<?= $course_id ?>&quiz_id=<?= $quiz_id ?>&q_id=<?= $q['id'] ?>" class="btn btn-sm btn-info text-white me-2"><i class="fas fa-edit"></i> Edit</a>
                        <a href="quizzes.php?action=delete_question&course_id=<?= $course_id ?>&quiz_id=<?= $quiz_id ?>&q_id=<?= $q['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this question?')"><i class="fas fa-trash-alt"></i> Delete</a>
                    </div>
                </div>
            <?php endforeach; ?>

        <?php elseif ($action === 'add_question' || $action === 'edit_question'): ?>
            <div class="card shadow p-4">
                <h3 class="card-title text-primary"><?= $action === 'add_question' ? 'Add New Question' : 'Edit Question' ?></h3>
                <form method="POST">
                    <div class="mb-3">
                        <label for="question" class="form-label">Question Text</label>
                        <textarea class="form-control" id="question" name="question" rows="3" required><?= htmlspecialchars($question['question'] ?? '') ?></textarea>
                    </div>
                    <h4 class="text-secondary mt-4">Choices (4 required)</h4>
                    <?php 
                    $current_choices = $question['choices'] ?? ['', '', '', ''];
                    $correct_answer_index = $question['answer'] ?? 0;
                    ?>
                    <?php for ($i = 0; $i < 4; $i++): ?>
                    <div class="input-group mb-3">
                        <div class="input-group-text">
                            <input class="form-check-input mt-0" type="radio" name="answer" value="<?= $i ?>" <?= $i == $correct_answer_index ? 'checked' : '' ?> required>
                            <label class="ms-2">Correct Answer</label>
                        </div>
                        <input type="text" class="form-control" name="choice_<?= $i ?>" placeholder="Choice <?= chr(65 + $i) ?>" value="<?= htmlspecialchars($current_choices[$i] ?? '') ?>" required>
                    </div>
                    <?php endfor; ?>

                    <button type="submit" class="btn btn-primary me-2"><i class="fas fa-save me-1"></i>Save Question</button>
                    <a href="quizzes.php?action=manage_questions&course_id=<?= $course_id ?>&quiz_id=<?= $quiz_id ?>" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>