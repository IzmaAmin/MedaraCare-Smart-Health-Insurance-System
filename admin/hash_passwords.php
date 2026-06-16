<?php
/**
 * Password Hashing Helper for User Migration
 * 
 * IMPORTANT: Run this only once to migrate existing plain-text passwords
 * to secure hashed passwords. After migration, delete this file.
 * 
 * Instructions:
 * 1. Open this file: http://localhost/health-insurance/admin/hash_passwords.php
 * 2. Enter admin password and click "Generate Hashes"
 * 3. Copy the SQL from output
 * 4. Go to phpMyAdmin and execute the SQL
 * 5. Delete this file for security
 */

session_start();
include("../includes/db.php");

$message = "";
$sql_output = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['migrate'])) {
        // Fetch all users with plain passwords
        $result = mysqli_query($conn, "SELECT id, email, password FROM users");
        $updates = [];
        
        while ($row = mysqli_fetch_assoc($result)) {
            // Skip if already hashed (hashed passwords start with $2)
            if (strpos($row['password'], '$2') === 0) {
                continue;
            }
            
            $hashed = password_hash($row['password'], PASSWORD_DEFAULT);
            $safe_email = mysqli_real_escape_string($conn, $row['email']);
            $updates[] = "UPDATE users SET password='{$hashed}' WHERE id={$row['id']};";
        }
        
        if (!empty($updates)) {
            $sql_output = implode("\n", $updates);
            $message = "✅ Generated SQL for " . count($updates) . " users";
        } else {
            $message = "ℹ️ All passwords are already hashed or no users found";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Password Migration Tool</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<style>
.migration-box { background: #fff; padding: 30px; border-radius: 12px; max-width: 600px; margin: 40px auto; box-shadow: 0 2px 12px rgba(26,60,110,0.1); }
.code-box { background: #f0f0f0; padding: 15px; border-radius: 8px; border: 1px solid #ddd; font-family: monospace; font-size: 0.8rem; overflow-x: auto; max-height: 300px; white-space: pre-wrap; word-break: break-all; }
.warning { background: #fff3cd; border: 1px solid #ffc107; color: #856404; padding: 15px; border-radius: 6px; margin-bottom: 20px; }
</style>
</head>
<body style="background: #f5f7fa;">
<div class="migration-box">
    <h1 style="color: #1a3c6e;">🔐 Password Hashing Migration</h1>
    
    <div class="warning">
        ⚠️ <strong>Security Warning:</strong> This tool migrates plain-text passwords to secure hashed passwords.
        Run this only once, then delete this file.
    </div>
    
    <?php if ($message): ?>
    <div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 6px; margin-bottom: 20px;">
        <?= $message ?>
    </div>
    <?php endif; ?>
    
    <form method="POST">
        <button type="submit" name="migrate" class="btn-mc btn-primary-mc" style="width: 100%; padding: 12px; font-size: 1rem;">
            🔄 Generate Password Hashes
        </button>
    </form>
    
    <?php if ($sql_output): ?>
    <div style="margin-top: 20px;">
        <h3 style="color: #1a3c6e;">📋 SQL to Execute in phpMyAdmin:</h3>
        <div class="code-box"><?= htmlspecialchars($sql_output) ?></div>
        
        <div style="background: #e8f5e9; border: 1px solid #4caf50; color: #2e7d32; padding: 15px; border-radius: 6px; margin-top: 20px;">
            <strong>Steps:</strong>
            <ol>
                <li>Copy the SQL above</li>
                <li>Go to phpMyAdmin → insurance_system → SQL tab</li>
                <li>Paste and click "Go"</li>
                <li>Delete this file for security</li>
            </ol>
        </div>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
