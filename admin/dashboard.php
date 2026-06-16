<?php
session_start();
include("../includes/db.php");
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php"); exit();
}
$name = $_SESSION['name'] ?? 'Admin';

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM claims");
$stmt->execute();
$totalClaims = $stmt->get_result()->fetch_assoc()['cnt'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM claims WHERE status='pending' OR status='pending_review'");
$stmt->execute();
$pending = $stmt->get_result()->fetch_assoc()['cnt'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM claims WHERE status='approved'");
$stmt->execute();
$approved = $stmt->get_result()->fetch_assoc()['cnt'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM claims WHERE status='rejected'");
$stmt->execute();
$rejected = $stmt->get_result()->fetch_assoc()['cnt'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM claims WHERE fraud_score > 70");
$stmt->execute();
$highFraud = $stmt->get_result()->fetch_assoc()['cnt'];
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM claims ORDER BY claim_id DESC LIMIT 20");
$stmt->execute();
$claims = $stmt->get_result();
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM audit_log WHERE timestamp >= NOW() - INTERVAL 1 HOUR");
$stmt->execute();
$notifCount = $stmt->get_result()->fetch_assoc()['cnt'];
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard – MedaraCare</title>
<link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
  <a href="#" class="topbar-brand">
    <div class="logo-icon">MC</div>
    MedaraCare
  </a>
  <div class="topbar-right">
    <a href="audit_log.php" style="position: relative; margin-right: 20px; text-decoration: none;">
      <span style="font-size: 1.2rem;">🔔</span>
      <?php if($notifCount > 0): ?>
      <span style="position: absolute; top: -5px; right: -8px; background: #e74c3c; color: white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: bold;"><?= min($notifCount, 99) ?></span>
      <?php endif; ?>
    </a>
    <a href="../logout.php" class="btn-logout">Logout</a>
  </div>
</div>

<div class="page-layout">
  <!-- SIDEBAR -->
  <div class="sidebar">
    <div class="sidebar-user">
      <div class="avatar"><?= strtoupper(substr($name,0,1)) ?></div>
      <div class="name"><?= htmlspecialchars($name) ?></div>
      <div class="role">Administrator</div>
    </div>
    <nav>
      <a href="dashboard.php" class="active"><span class="icon">📊</span> Dashboard</a>
      <a href="audit_log.php"><span class="icon">📋</span> Audit Log</a>
      <a href="../logout.php"><span class="icon">🚪</span> Logout</a>
    </nav>
  </div>

  <!-- MAIN -->
  <div class="main-content">
    <div class="page-header">
      <h1>Admin Dashboard</h1>
      <p>System overview and all claims at a glance</p>
    </div>

    <div class="stats-grid">
      <div class="stat-card blue">
        <div class="stat-label">Total Claims</div>
        <div class="stat-value"><?= $totalClaims ?></div>
      </div>
      <div class="stat-card gold">
        <div class="stat-label">Pending Review</div>
        <div class="stat-value"><?= $pending ?></div>
      </div>
      <div class="stat-card green">
        <div class="stat-label">Approved</div>
        <div class="stat-value"><?= $approved ?></div>
      </div>
      <div class="stat-card red">
        <div class="stat-label">Rejected</div>
        <div class="stat-value"><?= $rejected ?></div>
      </div>
      <div class="stat-card red">
        <div class="stat-label">High Fraud Risk</div>
        <div class="stat-value"><?= $highFraud ?></div>
      </div>
    </div>

    <div class="mc-card">
      <div class="mc-card-title">All Claims</div>
      <table class="mc-table">
        <thead>
          <tr>
            <th>ID</th><th>Policy No.</th><th>Patient</th><th>Treatment</th>
            <th>Amount</th><th>Fraud Score</th><th>Status</th>
          </tr>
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
            <td><?= htmlspecialchars($r['treatment']) ?></td>
            <td>Rs. <?= number_format($r['amount']) ?></td>
            <td>
              <div class="fraud-bar-wrap <?= $fc ?>">
                <div class="fraud-bar"><div class="fraud-bar-fill" style="width:<?= min($fs,100) ?>%"></div></div>
                <span class="fraud-score-num"><?= $fs ?></span>
              </div>
            </td>
            <td><span class="badge-status badge-<?= $r['status'] ?>"><?= ucfirst(str_replace('_',' ',$r['status'])) ?></span></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>