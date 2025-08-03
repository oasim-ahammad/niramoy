<?php
session_start();
include "../Connection.php";

if (!isset($_SESSION['patient_id'])) {
    header("Location: ../patientLogin.php");
    exit();
}

$patient_id = $_SESSION['patient_id'];
$sql = "
SELECT 
  sr.id AS request_id,
  sr.test_name,
  sr.preferred_date,
  sr.city
FROM sample_requests sr
WHERE sr.patient_id = ?
ORDER BY sr.preferred_date DESC
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$requests = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Sample Requests - নিরাময়</title>
  <link rel="stylesheet" href="ReportList.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <style>
    .btn-chat {
      display: inline-block;
      margin-left: 10px;
      padding: 6px 12px;
      border-radius: 6px;
      text-decoration: none;
      font-size: 0.9rem;
      cursor: pointer;
      background-color: #00bfff;
      color: white;
    }
    .btn-chat:hover {
      background-color: #009acd;
    }
    ul.hospital-list {
      list-style: none;
      padding-left: 0;
      margin-top: 10px;
    }
    ul.hospital-list li {
      margin-bottom: 8px;
    }
    .status {
      font-weight: 600;
      margin-left: 5px;
    }
    .status.Pending { color: #ff9800; }
    .status.Accepted { color: #28a745; }
    .status.Rejected { color: #dc3545; }
      .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        width: 220px;
        background: #00bfff;
        color: white;
        padding: 30px 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        z-index: 1000;
      }
      .main-content {
        margin-left: 220px; 
        padding: 30px;
        width: calc(100% - 220px);
        min-height: 100vh;
      }

      .main-content h1 {
        margin-bottom: 30px;
        color: #333;
      }
  </style>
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
          <li><a href="prescription.php">Prescriptions</a></li>
          <li class="active"><a href="reportlist.php">Sample Request</a></li>
        </ul>
      </nav>
      <button class="logout-btn"><a href="../logout.php" style="color: black; text-decoration: none;">Logout</a></button>
    </aside>

    <main class="main-content" style="margin-left: 220px; padding: 30px; height: 100vh; overflow-y: auto; flex: 1;">
      <a href="../index.php" class="back-btn"><i class="fa fa-arrow-left"></i> Back</a>
      <h1>Your Sample Requests</h1>

      <?php if ($requests->num_rows > 0): ?>
        <?php while ($request = $requests->fetch_assoc()): ?>

          <?php
          $stmtHosp = $conn->prepare("SELECT srh.id AS request_hospital_id, h.name AS hospital_name, srh.status, srh.report_file FROM sample_request_hospitals srh JOIN hospital_list h ON srh.hospital_id = h.id WHERE srh.request_id = ?");
          $stmtHosp->bind_param("i", $request['request_id']);
          $stmtHosp->execute();
          $allHospitals = $stmtHosp->get_result();

          $acceptedOnly = [];
          while ($row = $allHospitals->fetch_assoc()) {
            if ($row['status'] === 'Accepted') {
              $acceptedOnly[] = $row;
              break;
            }
          }
          $hospitals = count($acceptedOnly) > 0 ? $acceptedOnly : [];
          if (empty($hospitals)) {
            $stmtHosp->execute();
            $hospitals = $stmtHosp->get_result()->fetch_all(MYSQLI_ASSOC);
          }
          ?>

          <section class="report-section">
            <div class="report-card" style="border: 1px solid #ddd; padding: 20px; margin-bottom: 20px; border-radius: 10px; background: #fff;">
              <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3><?= htmlspecialchars($request['test_name']) ?></h3>
                <span class="date"><?= date("d M Y", strtotime($request['preferred_date'])) ?></span>
              </div>
              <p><strong>City:</strong> <?= htmlspecialchars($request['city']) ?></p>

              <?php if (!empty($hospitals)): ?>
                <p><strong>Hospitals Status:</strong></p>
                <ul class="hospital-list">
                  <?php foreach ($hospitals as $h): ?>
                    <li>
                      <?= htmlspecialchars($h['hospital_name']) ?>
                      <span class="status <?= htmlspecialchars($h['status']) ?>">
                        (<?= htmlspecialchars($h['status']) ?>)
                      </span>
                      <a href="chat.php?request_hospital_id=<?= urlencode($h['request_hospital_id']) ?>" class="btn-chat" title="Chat with Hospital">
                        <i class="fa fa-comments"></i> Chat
                      </a>
                      <?php if (!empty($h['report_file'])): ?>
                        <a href="../<?= htmlspecialchars($h['report_file']) ?>" target="_blank" class="btn-chat" style="background-color: green;">
                          <i class="fa fa-file-medical"></i> View Report
                        </a>
                      <?php endif; ?>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php else: ?>
                <p><em>No hospitals have responded yet.</em></p>
              <?php endif; ?>
            </div>
          </section>

        <?php endwhile; ?>
      <?php else: ?>
        <p>No sample requests found.</p>
      <?php endif; ?>

    </main>
  </div>
</body>
</html>