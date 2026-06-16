<?php
session_start();
include("../includes/db.php");
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php"); exit();
}
$name = $_SESSION['name'] ?? 'Admin';

$stmt = $conn->prepare("SELECT al.id, u.name as user_name, al.action, al.timestamp FROM audit_log al JOIN users u ON al.user_id = u.id ORDER BY al.timestamp DESC LIMIT 100");
$stmt->execute();
$logs = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Audit Log – MedaraCare</title>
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
      <div class="role">Administrator</div>
    </div>
    <nav>
      <a href="dashboard.php"><span class="icon">📊</span> Dashboard</a>
      <a href="audit_log.php" class="active"><span class="icon">📋</span> Audit Log</a>
      <a href="../logout.php"><span class="icon">🚪</span> Logout</a>
    </nav>
  </div>
  <div class="main-content">
    <div class="page-header">
      <h1>System Audit Log</h1>
      <p>Track all user actions and system activities</p>
    </div>
    <div class="mc-card">
      <div class="mc-card-title">Recent Activities</div>
      <table class="mc-table">
        <thead>
          <tr><th>ID</th><th>User</th><th>Action</th><th>Timestamp</th></tr>
        </thead>
        <tbody>
        <?php while($row = $logs->fetch_assoc()): ?>
          <tr>
            <td>#<?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['user_name']) ?></td>
            <td><span class="badge-status badge-pending"><?= htmlspecialchars($row['action']) ?></span></td>
            <td><?= date('M d, Y H:i:s', strtotime($row['timestamp'])) ?></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>
