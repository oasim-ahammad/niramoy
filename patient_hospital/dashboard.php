<?php
  session_start();
  include "../Connection.php";

  if (isset($_GET['id'])) {
    $_SESSION['hospital_id'] = $_GET['id'];
  }

  $hospitalId = $_SESSION['hospital_id'] ?? null;
  $hospitalName = "No Hospital Selected";

  if ($hospitalId) {
    $query = "SELECT * FROM hospital_list WHERE id = $hospitalId";
    $result = mysqli_query($conn, $query);
    if ($result && mysqli_num_rows($result) > 0) {
      $hospital = mysqli_fetch_assoc($result);
      $hospitalName = htmlspecialchars($hospital['name']);
    } else {
      $hospitalName = "Unknown Hospital";
    }
  }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Doctor Dashboard - নিরাময়</title>
  
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

  <link rel="stylesheet" href="dashboard.css" />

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
        <li><a class="nav-link" href="writeReview.php">Write a Review</a></li>
      </ul>
    </nav>

    <div class="auth-btn">
      <?php if(isset($_SESSION['patient_logged_in'])): ?>
        <a href="../logout.php" class="logout-btn"><i class="fa fa-sign-out-alt"></i> Logout</a>
      <?php else: ?>
        <a href="../login.php" class="login-btn"><i class="fa fa-sign-in-alt"></i> Login</a>
      <?php endif; ?>
    </div>
  </aside>

  <main class="main-content">
    <h2 class="text-center">Welcome to <?php echo $hospitalName; ?> Dashboard</h2>

    <div class="card-grid">
      <div class="card">
        <i class="fa-solid fa-user-doctor icon"></i>
        <h3>Doctor List</h3>
        <a href="doctorlist.php">Go</a>
      </div>
      <div class="card">
        <i class="fa-solid fa-calendar-check icon"></i>
        <h3>Book Appointment</h3>
        <a href="bookAppointment.php">Go</a>
      </div>
      <div class="card">
        <i class="fa-solid fa-pen-to-square icon"></i>
        <h3>Write a Review</h3>
        <a href="writeReview.php">Go</a>
      </div>
    </div>
  </main>

</div>

</body>
</html>
