<?php
require_once 'includes/db.php';

// Authorization check: Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$course_id = $_GET['course_id'] ?? null;
$user_id = $_SESSION['user_id'];
// Use coalesce operator to set a default for user_name if it's not set
$user_name = $_SESSION['user_name'] ?? 'Valued Student'; 
$message = [];

if (!$course_id || !is_numeric($course_id)) {
    header('Location: dashboard.php');
    exit();
}

// 1. Check Pass Status
$pass_check_sql = "SELECT 
    c.title AS course_title, 
    q.id AS quiz_id,
    MAX(a.score) AS high_score,
    MAX(a.passed) AS passed_status,
    c.description AS course_description 
    FROM courses c
    JOIN quizzes q ON c.id = q.course_id
    LEFT JOIN attempts a ON q.id = a.quiz_id AND a.user_id = ?
    WHERE c.id = ?
    GROUP BY c.id, c.title, c.description, q.id"; // Added non-aggregated columns to GROUP BY for stricter SQL modes

$stmt = $pdo->prepare($pass_check_sql);
$stmt->execute([$user_id, $course_id]);
$completion_data = $stmt->fetch();

if (!$completion_data || $completion_data['passed_status'] != 1) {
    // Student has not passed the quiz
    $message[] = ['type' => 'danger', 'text' => 'You must pass the final quiz to receive a certificate.'];
    $passed = false;
} else {
    $passed = true;
    
    // 2. Check if Certificate is already issued
    // Assumes 'issued_at' is the column name for the issue date
    $cert_stmt = $pdo->prepare("SELECT certificate_code, issued_at FROM certificates WHERE user_id = ? AND course_id = ?");
    $cert_stmt->execute([$user_id, $course_id]);
    $certificate = $cert_stmt->fetch();

    if (!$certificate) {
        // 3. Issue New Certificate
        // Generate a simple, unique code
        $certificate_code = 'CERT-' . substr(md5(uniqid(rand(), true)), 0, 10);
        $issue_date = date('Y-m-d H:i:s'); // Include time for 'issued_at' column

        try {
            // Note: If your 'certificates' table has an 'issued_at' column with a default value, 
            // you might not need to pass the date here. Using 'issued_at' for consistency.
            $sql = "INSERT INTO certificates (user_id, course_id, certificate_code) VALUES (?, ?, ?)";
            $insert_stmt = $pdo->prepare($sql);
            $insert_stmt->execute([$user_id, $course_id, $certificate_code]);
            
            // Set the data for display
            $certificate = ['certificate_code' => $certificate_code, 'issued_at' => $issue_date];
            $message[] = ['type' => 'success', 'text' => 'Congratulations! Your certificate has been successfully issued.'];
            
        } catch (\PDOException $e) {
            $message[] = ['type' => 'danger', 'text' => 'Error issuing certificate.'];
            error_log("Certificate Issue Error: " . $e->getMessage());
        }
    } else {
        $message[] = ['type' => 'info', 'text' => 'This certificate has already been issued.'];
    }
}

// Reformat the issue date for display, pulling from the issued_at column
$display_date = isset($certificate['issued_at']) ? date('F j, Y', strtotime($certificate['issued_at'])) : date('F j, Y');


require_once 'includes/header.php';
?>

<style>
    /* Custom styles for an alluring certificate design */
    .certificate-wrapper {
        background-color: #f7f9fc;
        padding: 50px;
        border: 1px solid #ddd;
    }
    .certificate-box {
        max-width: 950px;
        margin: 0 auto;
        /* Simulate landscape A4 dimensions */
        height: 650px; 
        border: 10px solid #a87f0b; /* Primary Gold Border */
        border-radius: 8px;
        background-color: #fff;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        position: relative;
        overflow: hidden;
        /* Ensure the contents align centrally and vertically */
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
    }
    .ornament-ribbon {
        background-color: #2c3e50; /* Deep Navy Header */
        color: #fff;
        width: 100%;
        padding: 15px 0;
        position: absolute;
        top: 0;
        left: 0;
    }
    .course-title-text {
        font-family: 'Times New Roman', serif;
        font-size: 2.5rem;
        color: #007bff; /* Primary Blue */
        border-bottom: 3px double #007bff;
        padding-bottom: 10px;
        margin-top: 20px;
    }
    .recipient-name {
        font-family: 'Brush Script MT', cursive, sans-serif; /* Highly stylized font for name */
        font-size: 5rem;
        color: #a87f0b; /* Gold Color */
        margin: 20px 0;
        padding: 0 30px;
        line-height: 1.1;
    }
    .verification-info {
        font-size: 0.9rem;
        color: #6c757d;
    }
</style>

<h1 class="mb-4 text-primary"><i class="fas fa-medal me-2"></i>Certificate Center</h1>

<?php foreach ($message as $msg): ?>
   
<?php endforeach; ?>

<?php if ($passed && isset($certificate)): ?>
    
    <div class="row justify-content-center certificate-wrapper">
        <div class="col-lg-12">
            <div class="certificate-box text-center">
                
                <div class="ornament-ribbon">
                    <h1 class="display-6 fw-bold">SKILL CERTIFICATION SYSTEM</h1>
                </div>

                <div class="px-5 mt-5 pt-5">
                    <h2 class="text-danger fw-bold display-5 mt-4 mb-3">CERTIFICATE OF ACHIEVEMENT</h2>
                    
                    <p class="lead text-muted my-3">Proudly Presented to</p>
                    
                    <h1 class="recipient-name">
                        <?= htmlspecialchars($user_name) ?>
                    </h1>
                    
                    <p class="lead text-dark fw-normal mx-5">
                        For successfully completing the comprehensive training and passing the final assessment for the course:
                    </p>
                    
                    <h2 class="course-title-text fw-bold mx-5">
                        "<?= htmlspecialchars($completion_data['course_title']) ?>"
                    </h2>

                    <div class="row mt-5">
                        <div class="col-md-4 text-center">
                            <p class="mb-0 fw-bold">High Score:</p>
                            <p class="fs-5 text-success"><?= $completion_data['high_score'] ?>%</p>
                        </div>
                        <div class="col-md-4 text-center">
                            <p class="mb-0 fw-bold">Issue Date:</p>
                            <p class="fs-5"><?= $display_date ?></p>
                        </div>
                        <div class="col-md-4 text-center verification-info">
                            <p class="mb-0 fw-bold">Verification Code:</p>
                          
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-4 mb-5">
                <button class="btn btn-primary btn-lg"><i class="fas fa-download me-2"></i> Download PDF (Requires FPDF/TCPDF)</button>
                <a href="dashboard.php" class="btn btn-secondary btn-lg"><i class="fas fa-home me-2"></i> Go to Dashboard</a>
            </div>
        </div>
    </div>



    <?php elseif (!$passed): ?>
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card p-5 shadow-lg text-center border-danger">
                <h3 class="text-danger mb-4"><i class="fas fa-times-circle me-2"></i> Not Yet Eligible</h3>
                
                <p class="lead">To earn the certificate for **
                    <?php 
                        // Check if data is available and then access the title
                        echo htmlspecialchars(is_array($completion_data) ? $completion_data['course_title'] : 'this course');
                    ?>
                **, you must achieve a passing score on the final quiz.</p>
                
                <a href="quiz.php?course_id=<?= htmlspecialchars($course_id) ?>" class="btn btn-danger btn-lg mt-3">Re-take Quiz</a>
            </div>
        </div>
    </div>
<?php endif; ?>
    

<?php require_once 'includes/footer.php'; ?>