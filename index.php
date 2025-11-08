<?php
require_once 'includes/db.php';
require_once 'includes/header.php';


$stmt = $pdo->query("SELECT id, title, short_desc, cover_image FROM courses WHERE published = 1 ORDER BY created_at DESC");
$courses = $stmt->fetchAll();
?>

<header class="hero-section text-center" style="    padding: 40px 10px;
    margin-bottom: 40px;
    background: #e9ecef;">
    <h1 class="display-3 fw-bold">Unlock Your Potential. Get Certified.</h1>
    <p class="lead mb-4">Explore our curated catalog of in-demand skills and start your journey today.</p>
    <a href="#course-catalog-section" class="btn btn-warning btn-lg fw-bold text-dark">Start Learning</a>
</header>

<section id="course-catalog-section">
    <h2 class="mb-4 text-center text-primary fw-bold">Popular Courses</h2>

    <?php if (empty($courses)): ?>
        <div class="alert alert-info text-center">No courses are currently published. Check back later!</div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($courses as $course): ?>
            <div class="col">
                <div class="card course-card h-100">
                  
                    
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title fw-bold text-truncate"><?= htmlspecialchars($course['title']) ?></h5>
                        <p class="card-text text-muted flex-grow-1"><?= htmlspecialchars($course['short_desc']) ?></p>
                        <a href="course_detail.php?id=<?= $course['id'] ?>" class="btn btn-primary mt-3 align-self-start">
                            View Details <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>