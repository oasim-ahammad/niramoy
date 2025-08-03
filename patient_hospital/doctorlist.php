<?php
session_start();
include "../Connection.php";

$hospitalId = $_SESSION['hospital_id'] ?? null;
$doctors = [];

if ($hospitalId) {
    $sql = "SELECT * FROM doctor_list WHERE hospital_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $hospitalId);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $doctors[] = $row;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Doctor List - নিরাময়</title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="doctorlist.css" />
</head>
<body>

<div class="container">
  <aside class="sidebar">
    <a href="../index.php" class="back-btn"><i class="fa fa-arrow-left"></i> Back</a>
    <div class="logo">🩺 নিরাময়</div>

    <nav>
      <ul>
        <li><a class="nav-link" href="dashboard.php">Dashboard</a></li>
        <li><a class="nav-link active" href="doctorlist.php">Doctor List</a></li>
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

    <h2 class="text-center mb-4">List of Doctors</h2>

    <?php if (!empty($doctors)): ?>
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Name</th>
              <th>Specialization</th>
              <th>Availability</th>
              <th>Contact</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($doctors as $index => $doctor): ?>
              <tr>
                <td><?php echo $index + 1; ?></td>
                <td><?php echo htmlspecialchars($doctor['name']); ?></td>
                <td><?php echo htmlspecialchars($doctor['specialization']); ?></td>
                <td><?php echo htmlspecialchars($doctor['availability']); ?></td>
                <td><?php echo htmlspecialchars($doctor['phone_no']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="no-data">
        <i class="fa fa-exclamation-circle"></i>
        <p>No doctors found for this hospital.</p>
      </div>
    <?php endif; ?>
  </main>
</div>

</body>
</html>
