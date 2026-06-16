<?php
session_start();
include("includes/db.php");
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit();
}

$claim_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($claim_id == 0) {
    header("Location: login.php"); exit();
}

$stmt = $conn->prepare("SELECT * FROM claims WHERE claim_id = ?");
$stmt->bind_param("i", $claim_id);
$stmt->execute();
$claim = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$claim) {
    header("Location: login.php"); exit();
}

$policy_number = $claim['policy_number'];
$stmt = $conn->prepare("SELECT * FROM policies WHERE policy_number = ?");
$stmt->bind_param("s", $policy_number);
$stmt->execute();
$policy = $stmt->get_result()->fetch_assoc();
$stmt->close();

$policy_valid = $policy && strtotime($policy['expiry_date']) > time() ? true : false;
$coverage_ok = $policy && $claim['amount'] <= $policy['coverage_limit'] ? true : false;

$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM claims WHERE patient_name = ? AND treatment = ? AND claim_id != ?");
$stmt->bind_param("ssi", $claim['patient_name'], $claim['treatment'], $claim_id);
$stmt->execute();
$dup = $stmt->get_result()->fetch_assoc();
$stmt->close();
$duplicate_found = $dup['cnt'] > 0 ? true : false;

$fraud_score = (int)$claim['fraud_score'];
$risk = $fraud_score > 70 ? "🔴 HIGH RISK" : ($fraud_score > 30 ? "🟡 MEDIUM RISK" : "🟢 LOW RISK");
$color = $fraud_score > 70 ? "#c0392b" : ($fraud_score > 30 ? "#f39c12" : "#27ae60");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Fraud Analysis – MedaraCare</title>
<link rel="stylesheet" href="assets/css/theme.css">
<style>
.fraud-card { background: #f8f9fa; border: 2px solid #e0e4e8; border-radius: 8px; padding: 16px; margin-bottom: 12px; }
.fraud-check-pass { color: #27ae60; font-weight: bold; }
.fraud-check-fail { color: #c0392b; font-weight: bold; }
.score-display { font-size: 3rem; font-weight: bold; text-align: center; margin: 20px 0; color: <?= $color ?>; }
</style>
</head>
<body>
<div class="topbar">
  <a href="#" class="topbar-brand"><div class="logo-icon">MC</div>MedaraCare</a>
  <div class="topbar-right">
    <a href="logout.php" class="btn-logout">Logout</a>
  </div>
</div>
<div class="page-layout">
  <div class="sidebar">
    <div class="sidebar-user">
      <div class="avatar"><?= strtoupper(substr($claim['patient_name'],0,1)) ?></div>
      <div class="name">Claim #<?= $claim_id ?></div>
      <div class="role">Analysis</div>
    </div>
    <nav>
      <a href="javascript:history.back()"><span class="icon">⬅️</span> Back</a>
      <a href="logout.php"><span class="icon">🚪</span> Logout</a>
    </nav>
  </div>
  <div class="main-content">
    <div class="page-header">
      <h1>Fraud Analysis Report</h1>
      <p>Claim #<?= $claim_id ?> – <?= htmlspecialchars($claim['patient_name']) ?></p>
    </div>
    
    <div class="score-display"><?= $fraud_score ?></div>
    <div style="text-align: center; font-size: 1.2rem; margin-bottom: 20px;"><?= $risk ?></div>
    
    <div class="fraud-card">
      <strong>📋 Claim Details</strong>
      <p>Policy: <?= htmlspecialchars($claim['policy_number']) ?></p>
      <p>Patient: <?= htmlspecialchars($claim['patient_name']) ?></p>
      <p>Treatment: <?= htmlspecialchars($claim['treatment']) ?></p>
      <p>Amount: Rs. <?= number_format($claim['amount']) ?></p>
      <p>Hospital: <?= htmlspecialchars($claim['hospital_name']) ?></p>
    </div>
    
    <div class="fraud-card">
      <strong>✅ Policy Validation</strong>
      <p><?= $policy_valid ? '<span class="fraud-check-pass">✓ PASSED – Policy is active and valid</span>' : '<span class="fraud-check-fail">✗ FAILED – Policy is expired or invalid</span>' ?></p>
      <?php if($policy): ?>
        <p style="font-size: 0.9rem; color: #666;">Expiry: <?= $policy['expiry_date'] ?> | Limit: Rs. <?= number_format($policy['coverage_limit']) ?></p>
      <?php endif; ?>
    </div>
    
    <div class="fraud-card">
      <strong>💰 Coverage Check</strong>
      <p><?= $coverage_ok ? '<span class="fraud-check-pass">✓ PASSED – Claim amount within coverage limit</span>' : '<span class="fraud-check-fail">✗ FAILED – Claim exceeds coverage limit</span>' ?></p>
      <?php if($policy): ?>
        <p style="font-size: 0.9rem; color: #666;">Claim: Rs. <?= number_format($claim['amount']) ?> | Limit: Rs. <?= number_format($policy['coverage_limit']) ?></p>
      <?php endif; ?>
    </div>
    
    <div class="fraud-card">
      <strong>🔄 Duplicate Check</strong>
      <p><?= !$duplicate_found ? '<span class="fraud-check-pass">✓ PASSED – No duplicate treatment found</span>' : '<span class="fraud-check-fail">✗ FAILED – Similar claim exists</span>' ?></p>
      <p style="font-size: 0.9rem; color: #666;">Duplicate count: <?= $dup['cnt'] ?></p>
    </div>
    
    <div class="fraud-card">
      <strong>📊 Final Verdict</strong>
      <p style="font-size: 1.1rem;"><strong style="color: <?= $color ?>"><?= $risk ?></strong></p>
      <p style="font-size: 0.9rem; color: #666;">Status: <strong><?= ucfirst(str_replace('_',' ',$claim['status'])) ?></strong></p>
    </div>
  </div>
</div>
</body>
</html>
