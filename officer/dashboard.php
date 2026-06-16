<?php
session_start();
include("../includes/db.php");
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'officer') {
    header("Location: ../login.php"); exit();
}
$name = $_SESSION['name'] ?? 'Officer';

$stmt = $conn->prepare("SELECT * FROM claims ORDER BY claim_id DESC");
$stmt->execute();
$claims = $stmt->get_result();

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM claims");
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM claims WHERE status='pending_review'");
$stmt->execute();
$pending = $stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM claims WHERE fraud_score > 70");
$stmt->execute();
$flagged = $stmt->get_result()->fetch_assoc()['cnt'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Officer Dashboard – MedaraCare</title>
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
      <div class="role">Insurance Officer</div>
    </div>
    <nav>
      <a href="dashboard.php" class="active"><span class="icon">🔍</span> Review Claims</a>
      <a href="scheduler.php"><span class="icon">⚙️</span> Scheduler</a>
      <a href="round_robin.php"><span class="icon">🔄</span> Round Robin</a>
      <a href="../logout.php"><span class="icon">🚪</span> Logout</a>
    </nav>
  </div>
  <div class="main-content">
    <div class="page-header">
      <h1>Officer Review Panel</h1>
      <p>Review, approve, or reject insurance claims based on fraud scores</p>
    </div>
    <div class="stats-grid">
      <div class="stat-card blue"><div class="stat-label">Total Claims</div><div class="stat-value"><?= $total ?></div></div>
      <div class="stat-card gold"><div class="stat-label">Needs Review</div><div class="stat-value"><?= $pending ?></div></div>
      <div class="stat-card red"><div class="stat-label">Flagged Fraud</div><div class="stat-value"><?= $flagged ?></div></div>
    </div>
    <div class="mc-card">
      <div class="mc-card-title">All Claims – Action Required</div>
      <table class="mc-table">
        <thead>
          <tr><th>ID</th><th>Policy</th><th>Patient</th><th>Hospital</th><th>Amount</th><th>Fraud Score</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php while($r = mysqli_fetch_assoc($claims)):
          $fs = (int)$r['fraud_score'];
          $fc = $fs > 70 ? 'fraud-high' : ($fs > 30 ? 'fraud-mid' : 'fraud-low');
        ?>
          <tr>
            <td>#<?= $r['claim_id'] ?></td>
            <td><?= htmlspecialchars($r['policy_number']) ?></td>
            <td><?= htmlspecialchars($r['patient_name']) ?></td>
            <td><?= htmlspecialchars($r['hospital_name']) ?></td>
            <td>Rs. <?= number_format($r['amount']) ?></td>
            <td><div class="fraud-bar-wrap <?= $fc ?>">
              <div class="fraud-bar"><div class="fraud-bar-fill" style="width:<?= min($fs,100) ?>%"></div></div>
              <span class="fraud-score-num"><?= $fs ?></span>
            </div></td>
            <td><span class="badge-status badge-<?= $r['status'] ?>"><?= ucfirst(str_replace('_',' ',$r['status'])) ?></span></td>
            <td>
              <a href="../fraud_analysis.php?id=<?= $r['claim_id'] ?>" class="btn-mc btn-info-mc btn-sm-mc">📊 Analyze</a>
              <a href="approve.php?id=<?= $r['claim_id'] ?>" class="btn-mc btn-success-mc btn-sm-mc">✓ Approve</a>
              <a href="reject.php?id=<?= $r['claim_id'] ?>"  class="btn-mc btn-danger-mc btn-sm-mc">✗ Reject</a>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ADD HERE -->
<a href="round_robin.php" class="btn btn-dark mb-3">
  Round Robin Scheduler
</a>

</body>
</html>