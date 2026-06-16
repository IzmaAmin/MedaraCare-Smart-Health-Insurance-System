<?php
session_start();
include __DIR__ . "/includes/db.php";

$error = "";

if (isset($_POST['login'])) {
    $email    = $_POST['email'];
    $password = $_POST['password'];
    $role     = $_POST['role'];

    $stmt = $conn->prepare("SELECT id, name, role, password FROM users WHERE email = ? AND role = ?");
    $stmt->bind_param("ss", $email, $role);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password']) || $password === $user['password']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];

            @mysqli_query($conn, "INSERT INTO audit_log (user_id, action, timestamp) VALUES ({$user['id']}, 'LOGIN', NOW())");

            if ($role == "admin")            header("Location: admin/dashboard.php");
            elseif ($role == "hospital")     header("Location: hospital/dashboard.php");
            elseif ($role == "officer")      header("Location: officer/dashboard.php");
            else                             header("Location: policyholder/dashboard.php");
            exit();
        } else {
            $error = "Invalid email, password or role. Please try again.";
        }
    } else {
        $error = "Invalid email, password or role. Please try again.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MedaraCare – Login</title>
<link rel="stylesheet" href="assets/css/theme.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-logo">
      <div class="logo-circle">MC</div>
      <h2>MedaraCare</h2>
      <p>Smart Health Insurance System</p>
    </div>

    <?php if ($error): ?>
    <div class="mc-alert mc-alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="mc-form">
      <label>Email Address</label>
      <input type="email" name="email" placeholder="you@example.com" required>

      <label>Password</label>
      <input type="password" name="password" placeholder="••••••••" required>

      <label>Login As</label>
      <select name="role" required>
        <option value="">Select Role</option>
        <option value="admin">Admin</option>
        <option value="hospital">Hospital</option>
        <option value="officer">Insurance Officer</option>
        <option value="policyholder">Policyholder</option>
      </select>

      <button type="submit" name="login" class="login-submit">Sign In →</button>
    </form>
  </div>
</div>
</body>
</html>
