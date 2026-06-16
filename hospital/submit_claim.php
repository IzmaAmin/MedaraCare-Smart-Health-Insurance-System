<?php
session_start();
include("../includes/db.php");
include("../includes/fraud_engine.php");
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'hospital') {
    header("Location: ../login.php"); exit();
}
$name    = $_SESSION['name'] ?? 'Hospital';
$message = "";
$msgType = "info";


if (isset($_POST['submit'])) {
    $patient   = $_POST['patient_name'];
    $policy    = $_POST['policy_number'];
    $treatment = $_POST['treatment'];
    $processing_time = $_POST['processing_time'];
    $amount    = (float)$_POST['amount'];
    $hospital  = $_SESSION['name'] ?? 'City Hospital';

    $fraud_score = calculateFraudScore($conn, $policy, $amount, $treatment);

    if ($fraud_score > 70)       $status = "rejected";
    elseif ($fraud_score > 30)   $status = "pending_review";
    else                          $status = "approved";

    $stmt = $conn->prepare("INSERT INTO claims (policy_number, hospital_name, patient_name, treatment, amount, fraud_score, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssidi", $policy, $hospital, $patient, $treatment, $amount, $fraud_score, $status);
    
    if ($stmt->execute()) {
        mysqli_query($conn, "INSERT INTO audit_log (user_id, action, timestamp) VALUES ({$_SESSION['user_id']}, 'CLAIM_SUBMITTED', NOW())");
        $message = "Claim submitted! Fraud Score: $fraud_score | Status: " . ucfirst(str_replace('_',' ',$status));
        $msgType = $fraud_score > 70 ? "danger" : ($fraud_score > 30 ? "info" : "success");
    } else {
        $message = "Error submitting claim: " . $stmt->error;
        $msgType = "danger";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Submit Claim – MedaraCare</title>
<link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>
<div class="topbar">
  <a href="#" class="topbar-brand"><div class="logo-icon">MC</div>MedaraCare</a>
  <div class="topbar-right">
    <a href="../logout.php" class="btn-logout">Logout</a>
  </div>
</div>
<div class="page-layout">
  <div class="sidebar">
    <div class="sidebar-user">
      <div class="avatar"><?= strtoupper(substr($name,0,1)) ?></div>
      <div class="name"><?= htmlspecialchars($name) ?></div>
      <div class="role">Hospital Portal</div>
    </div>
    <nav>
      <a href="dashboard.php"><span class="icon">🏥</span> Dashboard</a>
      <a href="submit_claim.php" class="active"><span class="icon">📋</span> Submit Claim</a>
      <a href="../logout.php"><span class="icon">🚪</span> Logout</a>
    </nav>
  </div>
  <div class="main-content">
    <div class="page-header">
      <h1>Submit Insurance Claim</h1>
      <p>Fill in the details below. Our fraud engine will score the claim automatically.</p>
    </div>

    <?php if ($message): ?>
    <div class="mc-alert mc-alert-<?= $msgType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="mc-card" style="max-width:600px">
      <div class="mc-card-title">Claim Details</div>
      <form method="POST" class="mc-form">
        <label>Patient Name</label>
        <input type="text" name="patient_name" placeholder="Full name of patient" required>

        <label>Policy Number</label>
        <input type="text" name="policy_number" placeholder="e.g. POL-2024-001" required>

        <div class="form-row">
          <div>
            <label>Treatment / Diagnosis</label>
            <input type="text" name="treatment" placeholder="e.g. Appendix Surgery" required>
          </div>
          <div>
            <label>Claim Amount (Rs.)</label>
            <input type="number" name="amount" placeholder="e.g. 50000" min="1" required>
          </div>
        </div>

        <label>Estimated Processing Time</label>

        <input type="number"
               name="processing_time"
               class="form-control mb-3"
               placeholder="Enter Processing Time"
               required>

        <button type="submit" name="submit" class="btn-mc btn-primary-mc" style="width:100%;padding:12px;font-size:1rem">
          Submit Claim →
        </button>
      </form>
    </div>

    <div class="mc-card" style="max-width:600px;background:#f7fbff">
      <div class="mc-card-title">How Fraud Scoring Works</div>
      <p style="font-size:.88rem;color:#4a6080;margin:0 0 10px">Our engine checks:</p>
      <ul style="font-size:.85rem;color:#4a6080;margin:0;padding-left:18px;line-height:1.9">
        <li>Policy exists and is active</li>
        <li>Claim amount vs. coverage limit</li>
        <li>Duplicate treatment for same policy</li>
        <li>Frequency of claims in last 30 days</li>
      </ul>
      <p style="font-size:.82rem;margin:12px 0 0;color:#8a9bb0">
        Score 0–30: Auto-approved &nbsp;|&nbsp; 31–70: Pending review &nbsp;|&nbsp; 71+: Auto-rejected
      </p>
    </div>
  </div>
</div>
</body>
</html>
PHPEOF