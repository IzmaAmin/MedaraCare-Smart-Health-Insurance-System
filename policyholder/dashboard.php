<?php
session_start();
include("../includes/db.php");
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'policyholder') {
    header("Location: ../login.php"); exit();
}
$name = $_SESSION['name'] ?? 'Policyholder';

$stmt = $conn->prepare("SELECT * FROM claims WHERE patient_name=? ORDER BY claim_id DESC");
$stmt->bind_param("s", $name);
$stmt->execute();
$claims = $stmt->get_result();

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM claims WHERE patient_name=?");
$stmt->bind_param("s", $name);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM claims WHERE patient_name=? AND status='approved'");
$stmt->bind_param("s", $name);
$stmt->execute();
$approved = $stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM claims WHERE patient_name=? AND (status='pending' OR status='pending_review')");
$stmt->bind_param("s", $name);
$stmt->execute();
$pending = $stmt->get_result()->fetch_assoc()['cnt'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Claims – MedaraCare</title>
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
      <div class="role">Policyholder</div>
    </div>
    <nav>
      <a href="dashboard.php" class="active"><span class="icon">📄</span> My Claims</a>
      <a href="../logout.php"><span class="icon">🚪</span> Logout</a>
    </nav>
  </div>
  <div class="main-content">
    <div class="page-header">
      <h1>My Insurance Claims</h1>
      <p>Track the status of your submitted health insurance claims</p>
    </div>
    <div class="stats-grid">
      <div class="stat-card blue"><div class="stat-label">Total Claims</div><div class="stat-value"><?= $total ?></div></div>
      <div class="stat-card green"><div class="stat-label">Approved</div><div class="stat-value"><?= $approved ?></div></div>
      <div class="stat-card gold"><div class="stat-label">Pending</div><div class="stat-value"><?= $pending ?></div></div>
    </div>
    <div class="mc-card">
      <div class="mc-card-title">Claim History</div>
      <?php if (mysqli_num_rows($claims) == 0): ?>
        <p style="color:#8a9bb0;text-align:center;padding:30px 0">No claims found for your account.</p>
      <?php else: ?>
      <table class="mc-table">
        <thead><tr><th>Claim ID</th><th>Treatment</th><th>Hospital</th><th>Amount</th><th>Fraud Score</th><th>Status</th></tr></thead>
        <tbody>
        <?php while($r = mysqli_fetch_assoc($claims)):
          $fs = (int)$r['fraud_score'];
          $fc = $fs > 70 ? 'fraud-high' : ($fs > 30 ? 'fraud-mid' : 'fraud-low');
        ?>
          <tr>
            <td>#<?= $r['claim_id'] ?></td>
            <td><?= htmlspecialchars($r['treatment']) ?></td>
            <td><?= htmlspecialchars($r['hospital_name']) ?></td>
            <td>Rs. <?= number_format($r['amount']) ?></td>
            <td><div class="fraud-bar-wrap <?= $fc ?>">
              <div class="fraud-bar"><div class="fraud-bar-fill" style="width:<?= min($fs,100) ?>%"></div></div>
              <span class="fraud-score-num"><?= $fs ?></span>
            </div></td>
            <td><span class="badge-status badge-<?= $r['status'] ?>"><?= ucfirst(str_replace('_',' ',$r['status'])) ?></span></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>