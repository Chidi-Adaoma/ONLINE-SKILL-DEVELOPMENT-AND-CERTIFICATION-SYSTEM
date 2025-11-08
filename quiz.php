<?php
require_once 'includes/db.php';

// Authorization check: Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$course_id = $_GET['course_id'] ?? null;
$user_id = $_SESSION['user_id'];
$message = [];

if (!$course_id || !is_numeric($course_id)) {
    header('Location: dashboard.php');
    exit();
}

// 1. Fetch Quiz for the Course
$quiz_stmt = $pdo->prepare("SELECT id, title, pass_mark FROM quizzes WHERE course_id = ?");
$quiz_stmt->execute([$course_id]);
$quiz = $quiz_stmt->fetch();

if (!$quiz) {
    $message[] = ['type' => 'info', 'text' => 'No quiz is currently available for this course.'];
    require_once 'includes/header.php';
    echo '<div class="alert alert-info text-center">No Quiz found. <a href="course_detail.php?id=' . $course_id . '">Back to Course</a></div>';
    require_once 'includes/footer.php';
    exit();
}

$quiz_id = $quiz['id'];
$pass_mark = $quiz['pass_mark'];

// 2. Enrollment Check (Must be enrolled)
$enroll_stmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
$enroll_stmt->execute([$user_id, $course_id]);
if (!$enroll_stmt->fetch()) {
    $message[] = ['type' => 'danger', 'text' => 'You must be enrolled to take this quiz.'];
    // ... display error and exit ...
}

// 3. Fetch Previous Attempt (Best Score)
$attempt_stmt = $pdo->prepare("SELECT score, passed FROM attempts WHERE user_id = ? AND quiz_id = ? ORDER BY score DESC, taken_at DESC LIMIT 1");
$attempt_stmt->execute([$user_id, $quiz_id]);
$last_attempt = $attempt_stmt->fetch();

$questions = [];
$score = null;

// --- Quiz Submission/Scoring Logic ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_quiz'])) {
    // A. Fetch all correct answers and total marks
    $correct_stmt = $pdo->prepare("SELECT id, answer FROM questions WHERE quiz_id = ?");
    $correct_stmt->execute([$quiz_id]);
    $correct_answers = $correct_stmt->fetchAll(PDO::FETCH_KEY_PAIR); // [question_id => correct_answer_index]
    
    $total_questions = count($correct_answers);
    $correct_count = 0;
    
    // B. Compare submissions to correct answers
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'question_') === 0) {
            $question_id = (int)substr($key, 9);
            $user_answer = (int)$value;
            
            if (isset($correct_answers[$question_id]) && $user_answer === $correct_answers[$question_id]) {
                $correct_count++;
            }
        }
    }
    
    // C. Calculate Score and Status
    $score = $total_questions > 0 ? round(($correct_count / $total_questions) * 100) : 0;
    $passed = $score >= $pass_mark;
    
    // D. Record Attempt
    try {
        $sql = "INSERT INTO attempts (user_id, quiz_id, score, passed) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $quiz_id, $score, $passed]);
        
        $message[] = ['type' => $passed ? 'success' : 'warning', 
                      'text' => "Quiz submitted! Your score: **{$score}%**. You " . ($passed ? 'PASSED!' : 'did not pass.')];

        // Refetch attempt to update display
        $attempt_stmt->execute([$user_id, $quiz_id]);
        $last_attempt = $attempt_stmt->fetch();
        
        if ($passed) {
             // Redirect to certificate page for generation (next step)
             header("Location: certificate.php?course_id={$course_id}");
             exit();
        }

    } catch (\PDOException $e) {
        $message[] = ['type' => 'danger', 'text' => 'Error recording attempt.'];
    }

} else {
    // 4. Fetch Questions for the Quiz Display
    $q_stmt = $pdo->prepare("SELECT id, question, choices FROM questions WHERE quiz_id = ?");
    $q_stmt->execute([$quiz_id]);
    $questions = $q_stmt->fetchAll();
}

require_once 'includes/header.php';
?>

<h1 class="mb-4 text-primary"><i class="fas fa-question-circle me-2"></i><?= htmlspecialchars($quiz['title']) ?></h1>
<a href="course_detail.php?id=<?= $course_id ?>" class="btn btn-sm btn-outline-secondary mb-4"><i class="fas fa-arrow-left me-1"></i> Back to Course</a>

<?php foreach ($message as $msg): ?>
    <div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
<?php endforeach; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow-lg p-4">
            <h3 class="text-success">Take the Assessment</h3>
            <p class="lead">Answer all questions below. You need **<?= $pass_mark ?>%** to pass.</p>
            <hr>

            <?php if ($questions): ?>
                <form method="POST">
                    <?php foreach ($questions as $index => $q): ?>
                        <?php $choices = json_decode($q['choices'], true); ?>
                        <div class="mb-5 p-3 border rounded bg-light">
                            <p class="fw-bold fs-5">Q<?= $index + 1 ?>: <?= htmlspecialchars($q['question']) ?></p>
                            <div class="ms-3">
                                <?php foreach ($choices as $c_index => $choice): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="question_<?= $q['id'] ?>" id="choice_<?= $q['id'] ?>_<?= $c_index ?>" value="<?= $c_index ?>" required>
                                        <label class="form-check-label" for="choice_<?= $q['id'] ?>_<?= $c_index ?>">
                                            <?= chr(65 + $c_index) ?>) <?= htmlspecialchars($choice) ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <button type="submit" name="submit_quiz" class="btn btn-primary btn-lg w-100 mt-4"><i class="fas fa-paper-plane me-2"></i>Submit Quiz</button>
                </form>
            <?php else: ?>
                <div class="alert alert-warning">The instructor has not added any questions yet.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm sticky-top" style="top: 80px;">
            <div class="card-body">
                <h4 class="card-title text-center text-secondary">Summary</h4>
                <ul class="list-unstyled">
                    <li><i class="fas fa-list-ol me-2"></i> Total Questions: **<?= count($questions) ?>**</li>
                    <li><i class="fas fa-percent me-2"></i> Passing Score: **<?= $pass_mark ?>%**</li>
                </ul>
                <hr>
                <h5 class="text-center">Last Attempt:</h5>
                <?php if ($last_attempt): ?>
                    <p class="display-6 text-center text-<?= $last_attempt['passed'] ? 'success' : 'danger' ?> fw-bold"><?= $last_attempt['score'] ?>%</p>
                    <p class="text-center fw-bold text-<?= $last_attempt['passed'] ? 'success' : 'danger' ?>"><?= $last_attempt['passed'] ? 'PASSED!' : 'FAILED' ?></p>
                <?php else: ?>
                    <p class="text-center text-muted">No attempts recorded.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>