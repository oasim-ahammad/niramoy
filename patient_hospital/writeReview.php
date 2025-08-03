<?php
session_start();
include "../Connection.php";

$patientLoggedIn = $_SESSION['patient_logged_in'] ?? false;
$patientId = $_SESSION['patient_id'] ?? null;
$hospitalId = $_SESSION['hospital_id'] ?? null;
$successMessage = "";
$errorMessage = "";

if ($patientLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = $_POST['rating'] ?? null;
    $review_text = $_POST['review'] ?? null;

    if (!$rating || !$review_text) {
        $errorMessage = "Please fill out all fields.";
    } else {
        $stmt = $conn->prepare("INSERT INTO hospital_review (hospital_id, patient_id, rating, review_text) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $hospitalId, $patientId, $rating, $review_text);

        if ($stmt->execute()) {
            $successMessage = " Thank you for your review!";
        } else {
            $errorMessage = " Error submitting review: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Write Review - নিরাময়</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="writeReview.css" />
</head>
<body>
<div class="container">
  <aside class="sidebar">
    <a href="../index.php" class="back-btn"><i class="fa fa-arrow-left"></i> Back</a>
    <div class="logo">🩺 নিরাময়</div>
    <nav>
      <ul>
        <li><a class="nav-link" href="dashboard.php">Dashboard</a></li>
        <li><a class="nav-link" href="doctorlist.php">Doctor List</a></li>
        <li><a class="nav-link" href="bookAppointment.php">Book Appointment</a></li>
        <li><a class="nav-link active" href="writeReview.php">Write a Review</a></li>
      </ul>
    </nav>

    <div class="auth-btn">
      <?php if($patientLoggedIn): ?>
        <a href="../logout.php" class="logout-btn"><i class="fa fa-sign-out-alt"></i> Logout</a>
      <?php else: ?>
        <a href="../login.php" class="login-btn"><i class="fa fa-sign-in-alt"></i> Login</a>
      <?php endif; ?>
    </div>
  </aside>

  <main class="main-content">
    <div class="form-container">
      <h2>Hospital Review</h2>

      <?php if (!$patientLoggedIn): ?>
        <div class="alert alert-warning">
          <i class="fas fa-exclamation-triangle"></i>
          <span>You need to <a href="../login.php">login</a> to write a review.</span>
        </div>
      <?php else: ?>
        <?php if ($successMessage): ?>
          <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $successMessage ?></div>
        <?php elseif ($errorMessage): ?>
          <div class="alert alert-danger"><i class="fas fa-times-circle"></i> <?= $errorMessage ?></div>
        <?php endif; ?>

        <form action="writeReview.php" method="POST">
          <label for="rating">Rating:</label>
          <select id="rating" name="rating" required>
            <option value="">Rate from 1 to 5</option>
            <option value="5">⭐⭐⭐⭐⭐</option>
            <option value="4">⭐⭐⭐⭐</option>
            <option value="3">⭐⭐⭐</option>
            <option value="2">⭐⭐</option>
            <option value="1">⭐</option>
          </select>

          <label for="review">Your Review:</label>
          <textarea id="review" name="review" rows="5" placeholder="Write your feedback about the hospital..." required></textarea>

          <button type="submit" class="btn-submit">Submit Review</button>
        </form>
      <?php endif; ?>
    </div>
  </main>

</div>
</body>
</html>
