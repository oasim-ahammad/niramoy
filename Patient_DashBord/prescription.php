<?php
session_start();
include "../Connection.php";

if (!isset($_SESSION['patient_id'])) {
    header("Location: ../patientLogin.php");
    exit();
}

$patient_id = $_SESSION['patient_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $doctor_id = intval($_POST['doctor_id']);
    $hospital_id = intval($_POST['hospital_id']);
    $rating = intval($_POST['rating']);
    $review_text = mysqli_real_escape_string($conn, $_POST['review_text']);
    $check_sql = "SELECT * FROM doctor_review WHERE doctor_id=$doctor_id AND patient_id=$patient_id";
    $check_res = mysqli_query($conn, $check_sql);
    if (mysqli_num_rows($check_res) == 0) {
        $insert_sql = "INSERT INTO doctor_review (doctor_id, patient_id, hospital_id, rating, review_text)
                       VALUES ($doctor_id, $patient_id, $hospital_id, $rating, '$review_text')";
        mysqli_query($conn, $insert_sql);
    }
}

$sql = "SELECT p.*, d.name AS doctor_name, h.name AS hospital_name, d.id AS doctor_id, h.id AS hospital_id
        FROM prescription_list p
        JOIN doctor_list d ON p.doctor_id = d.id
        JOIN hospital_list h ON p.hospital_id = h.id
        WHERE p.patient_id = $patient_id
        ORDER BY p.dates DESC";

$result = mysqli_query($conn, $sql);
if (!$result) {
    die("Query Failed: " . mysqli_error($conn));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['download_pdf'])) {
    require_once __DIR__ . '/../fpdf/fpdf.php';

    $hospital_name = $_POST['hospital_name'] ?? '';
    $doctor_name = $_POST['doctor_name'] ?? '';
    $appointment_date = $_POST['appointment_date'] ?? '';
    $disease = $_POST['disease'] ?? '';
    $allergies = $_POST['allergies'] ?? '';
    $prescription_text = $_POST['prescription_text'] ?? '';

    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, 'Prescription Report', 0, 1, 'C');

    $pdf->SetFont('Arial', '', 12);
    $pdf->Ln(5);
    $pdf->Cell(0, 10, "Hospital: " . $hospital_name, 0, 1);
    $pdf->Cell(0, 10, "Doctor: " . $doctor_name, 0, 1);
    $pdf->Cell(0, 10, "Appointment Date: " . $appointment_date, 0, 1);

    if (!empty($disease)) {
        $pdf->MultiCell(0, 10, "Disease: " . $disease);
    }

    if (!empty($allergies)) {
        $pdf->MultiCell(0, 10, "Allergies: " . $allergies);
    }

    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 10, 'Medicines:', 0, 1);
    $pdf->SetFont('Arial', '', 12);

    $medicines = explode("\n", $prescription_text);
    foreach ($medicines as $med) {
        $med = trim($med);
        if ($med !== '') {
            $pdf->Cell(0, 8, '- ' . $med, 0, 1);
        }
    }

    $pdf->Ln(10);
    $pdf->SetFont('Arial', 'I', 10);
    $pdf->Cell(0, 10, 'Generated on: ' . date('d M Y H:i'), 0, 1, 'R');

    $pdf->Output('I', 'Prescription_' . time() . '.pdf');
    exit;
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Prescriptions - নিরাময়</title>
  <link rel="stylesheet" href="Prescription.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <style>
    .review-form {
      margin-top: 15px;
      padding: 15px;
      background: #f5f5f5;
      border-radius: 8px;
    }
    .review-form textarea {
      width: 100%;
      height: 70px;
      padding: 8px;
      border-radius: 5px;
      border: 1px solid #ccc;
      resize: vertical;
    }
    .review-form label {
      font-weight: bold;
      margin-top: 10px;
      display: block;
    }
    .review-form select {
      padding: 6px;
      border-radius: 5px;
      border: 1px solid #ccc;
      width: 100px;
      margin-top: 5px;
    }
    .review-form button {
      margin-top: 10px;
      background: #00bfff;
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 5px;
      cursor: pointer;
      font-weight: bold;
    }
    .review-form button:hover {
      background: #0099cc;
    }
    .download-pdf-btn {
      margin-top: 10px;
      background: #00bfff;
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 5px;
      cursor: pointer;
      font-weight: bold;
    }
    .download-pdf-btn:hover {
      background: #0099cc;
    }
  </style>
</head>
<body>
  <div class="container">
    <aside class="sidebar" style="position: fixed; top: 0; left: 0; width: 220px; height: 100vh; background: #00bfff; color: white; padding: 30px; display: flex; flex-direction: column; justify-content: space-between;">
      <div class="logo">🩺 নিরাময়</div>
      <nav>
        <ul>
          <li><a href="dashboard.php">Dashboard</a></li>
          <li><a href="appointment.php">Appointment Details</a></li>
          <li class="active"><a href="prescription.php">Prescriptions</a></li>
          <li><a href="reportlist.php">Sample Request</a></li>
        </ul>
      </nav>
      <button class="logout-btn"><a href="../logout.php">Logout</a></button>
    </aside>

    <main class="main-content" style="margin-left: 220px; padding: 30px; height: 100vh; overflow-y: auto; flex: 1;">
      <a href="../index.php" class="back-btn"><i class="fa fa-arrow-left"></i> Back</a>
      <h1>Your Prescriptions</h1>

      <?php if (mysqli_num_rows($result) > 0): ?>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
          <section class="hospital-section">
            <h2>🏥 <?php echo htmlspecialchars($row['hospital_name']); ?></h2>
            <div class="prescription-card">
              <div class="card-header">
                <h3><?php echo htmlspecialchars($row['doctor_name']); ?></h3>
                <span class="date"><?php echo htmlspecialchars(date("d M Y", strtotime($row['dates']))); ?></span>
              </div>
              <p><strong>Medicines:</strong></p>
              <ul>
                <?php
                  $medicines = explode("\n", $row['prescription']);
                  foreach ($medicines as $med) {
                    echo "<li>" . htmlspecialchars(trim($med)) . "</li>";
                  }
                ?>
              </ul>
              <?php if (!empty($row['allergies'])): ?>
                <p><strong>Allergies:</strong> <?php echo htmlspecialchars($row['allergies']); ?></p>
              <?php endif; ?>
              <?php if (!empty($row['disease'])): ?>
                <p><strong>Disease:</strong> <?php echo htmlspecialchars($row['disease']); ?></p>
              <?php endif; ?>
              <form method="post" action="">
                <input type="hidden" name="hospital_name" value="<?php echo htmlspecialchars($row['hospital_name']); ?>">
                <input type="hidden" name="doctor_name" value="<?php echo htmlspecialchars($row['doctor_name']); ?>">
                <input type="hidden" name="appointment_date" value="<?php echo htmlspecialchars(date("d M Y", strtotime($row['dates']))); ?>">
                <input type="hidden" name="disease" value="<?php echo htmlspecialchars($row['disease']); ?>">
                <input type="hidden" name="allergies" value="<?php echo htmlspecialchars($row['allergies']); ?>">
                <input type="hidden" name="prescription_text" value="<?php echo htmlspecialchars($row['prescription']); ?>">
                <button type="submit" name="download_pdf" class="download-pdf-btn">
                  <i class="fa fa-download"></i> Download PDF
                </button>
              </form>
              <form class="review-form" method="post" action="">
                <input type="hidden" name="doctor_id" value="<?php echo $row['doctor_id']; ?>" />
                <input type="hidden" name="hospital_id" value="<?php echo $row['hospital_id']; ?>" />
                <label for="rating_<?php echo $row['doctor_id']; ?>">Rate Doctor (1 to 5):</label>
                <select id="rating_<?php echo $row['doctor_id']; ?>" name="rating" required>
                  <option value="">Select</option>
                  <option value="1">1 - Poor</option>
                  <option value="2">2 - Fair</option>
                  <option value="3">3 - Good</option>
                  <option value="4">4 - Very Good</option>
                  <option value="5">5 - Excellent</option>
                </select>

                <label for="review_text_<?php echo $row['doctor_id']; ?>">Write your review:</label>
                <textarea id="review_text_<?php echo $row['doctor_id']; ?>" name="review_text" placeholder="Write your experience here..." required></textarea>

                <button type="submit" name="submit_review">Submit Review</button>
              </form>
            </div>
          </section>
        <?php endwhile; ?>
      <?php else: ?>
        <p>No prescriptions found.</p>
      <?php endif; ?>
    </main>
  </div>
</body>
</html>
