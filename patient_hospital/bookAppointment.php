<?php
session_start();
include "../Connection.php";
$patientLoggedIn = $_SESSION['patient_logged_in'] ?? false;
$patientId = $_SESSION['patient_id'] ?? null;
$hospitalId = $_SESSION['hospital_id'] ?? null;

$successMessage = "";
$errorMessage = "";

if ($patientLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctorName = $_POST['doctor'] ?? null;
    $appointment_date = $_POST['appointment_date'] ?? null;

    if (!$doctorName || !$appointment_date) {
        $errorMessage = "Please fill in all required fields.";
    } else {
        $today = date('Y-m-d');
        if ($appointment_date < $today) {
            $errorMessage = "Appointment date cannot be in the past.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM doctor_list WHERE name = ? AND hospital_id = ?");
            $stmt->bind_param("si", $doctorName, $hospitalId);
            $stmt->execute();
            $result = $stmt->get_result();
            $doctor = $result->fetch_assoc();
            $stmt->close();

            if ($doctor) {
                $doctor_id = $doctor['id'];

                $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM appointment_patient WHERE doctor_id = ? AND hospital_id = ? AND appointment_date = ?");
                $stmt->bind_param("iis", $doctor_id, $hospitalId, $appointment_date);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                $count = $row['count'] ?? 0;
                $stmt->close();
                $serial_no = $count + 1;
                $stmt = $conn->prepare("INSERT INTO appointment_patient (doctor_id, hospital_id, patient_id, appointment_date, serial_no) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiisi", $doctor_id, $hospitalId, $patientId, $appointment_date, $serial_no);

                if ($stmt->execute()) {
                    $successMessage = "Appointment booked successfully! Your serial number is " . $serial_no;
                } else {
                    $errorMessage = "Error booking appointment: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $errorMessage = "Selected doctor not found.";
            }
        }
    }
}

$doctors = [];
if ($hospitalId) {
    $query = "SELECT * FROM doctor_list WHERE hospital_id = $hospitalId";
    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $doctors[] = $row;
    }
}

$today = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Doctor Dashboard - নিরাময়</title>
  
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="bookAppointment.css" />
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
        <li><a class="nav-link active" href="bookAppointment.php">Book Appointment</a></li>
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

    <div class="form-container">
      <h2>Create an Appointment</h2>

      <?php if (!$patientLoggedIn): ?>
        <div class="alert alert-warning">
          You need to login to book an appointment.
        </div>
      <?php else: ?>
        <?php if ($successMessage): ?>
          <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
        <?php elseif ($errorMessage): ?>
          <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>

        <form action="bookAppointment.php" method="POST" autocomplete="off">

          <label for="specialization">Specialization:</label>
          <select id="specialization" required>
            <option value="">Select Specialization</option>
            <?php
              $specializations = array_unique(array_column($doctors, 'specialization'));
              foreach ($specializations as $spec) {
                echo "<option value=\"" . htmlspecialchars($spec) . "\">" . htmlspecialchars($spec) . "</option>";
              }
            ?>
          </select>

          <label for="doctor">Doctor:</label>
          <select id="doctor" name="doctor" required>
            <option value="">Select Doctor</option>
          </select>

          <label for="fees">Consultancy Fees</label>
          <input type="text" id="fees" placeholder="Auto-filled" disabled>

          <label for="availability">Availability Time</label>
          <input type="text" id="availability" placeholder="Auto-filled" disabled>

          <label for="date">Appointment Date</label>
          <input type="date" id="date" name="appointment_date" min="<?php echo $today; ?>" required>

          <button type="submit" class="btn-submit">Create Appointment</button>
        </form>
      <?php endif; ?>
    </div>

  </main>
</div>

<script>
  const doctorData = <?php echo json_encode($doctors); ?>;

  document.getElementById('specialization')?.addEventListener('change', function () {
    const selectedSpec = this.value;
    const doctorDropdown = document.getElementById('doctor');
    const feeField = document.getElementById('fees');
    const availabilityField = document.getElementById('availability');

    doctorDropdown.innerHTML = '<option value="">Select Doctor</option>';
    feeField.value = '';
    availabilityField.value = '';

    doctorData.forEach(doctor => {
      if (doctor.specialization === selectedSpec) {
        const opt = document.createElement('option');
        opt.value = doctor.name;
        opt.dataset.fee = doctor.fees;
        opt.dataset.availability = doctor.availability;
        opt.textContent = doctor.name;
        doctorDropdown.appendChild(opt);
      }
    });
  });

  document.getElementById('doctor')?.addEventListener('change', function () {
    const selected = this.options[this.selectedIndex];
    document.getElementById('fees').value = selected.dataset.fee || '';
    document.getElementById('availability').value = selected.dataset.availability || '';
  });
</script>

</body>
</html>
