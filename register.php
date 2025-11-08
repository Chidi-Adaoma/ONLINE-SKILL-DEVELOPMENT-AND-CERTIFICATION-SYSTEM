<?php
require_once 'includes/db.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'] === 'admin' ? 'admin' : 'student'; // Simple role selection/safeguard

    if (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Hash Password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // Insert User using PDO Prepared Statement
        $sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
        
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $email, $password_hash, $role]);
            
            header('Location: login.php?success=1');
            exit();

        } catch (\PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate email
                $error = "This email is already registered.";
            } else {
                $error = "An unexpected error occurred. Please try again.";
                error_log("Registration PDO Error: " . $e->getMessage());
            }
        }
    }
}
?>
<?php require_once 'includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-lg p-4">
            <h2 class="card-title text-center text-primary mb-4"><i class="fas fa-user-plus me-2"></i>Join SkillCert Today</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            
            <form action="register.php" method="POST">
                <div class="mb-3">
                    <label for="name" class="form-label">Full Name</label>
                    <input type="text" class="form-control" id="name" name="name" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="admin_role" name="role" value="admin">
                    <label class="form-check-label" for="admin_role">Register as Administrator (Setup Only)</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 mt-3">Register</button>
                <p class="text-center mt-3">Already have an account? <a href="login.php">Login here</a></p>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>