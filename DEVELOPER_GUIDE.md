# Quick Reference - System Architecture

## 📂 Project Structure

```
health-insurance/
├── login.php ........................ Main login page (Upgraded)
├── logout.php ....................... Session logout
├── fraud_analysis.php ............... NEW: Fraud report viewer
│
├── admin/
│   ├── dashboard.php ................ Admin dashboard (Upgraded)
│   ├── audit_log.php ................ NEW: Activity log viewer
│   └── hash_passwords.php ........... NEW: Password migration tool
│
├── officer/
│   ├── dashboard.php ................ Officer review panel (Upgraded)
│   ├── approve.php .................. Approve claims (Upgraded)
│   ├── reject.php ................... Reject claims (Upgraded)
│   ├── scheduler.php ................ OS scheduling simulator
│   └── round_robin.php .............. Round robin algorithm
│
├── hospital/
│   ├── dashboard.php ................ Hospital status (Upgraded)
│   └── submit_claim.php ............. Submit claims (Upgraded)
│
├── policyholder/
│   └── dashboard.php ................ View own claims (Upgraded)
│
├── includes/
│   ├── db.php ....................... Database connection
│   ├── auth.php ..................... Session validation
│   ├── fraud_engine.php ............. Fraud calculation (Upgraded)
│   └── notifications.php ............ NEW: Activity helpers
│
├── assets/
│   ├── css/
│   │   ├── theme.css ................ Main stylesheet (Upgraded)
│   │   └── website.css .............. Backup/original
│   ├── images/ ...................... UI assets
│   └── js/ .......................... JavaScript files
│
└── uploads/ ......................... Claim documents
```

---

## 🔌 Database Schema

### Users Table
```sql
id, email, password, name, role, created_at
```
**Roles:** admin, officer, hospital, policyholder

### Claims Table
```sql
claim_id, policy_number, hospital_name, patient_name, 
treatment, amount, fraud_score, status, date_created
```
**Status:** pending, pending_review, approved, rejected

### Policies Table
```sql
policy_number, customer_name, coverage_amount, 
coverage_limit, status, expiry_date
```

### Audit Log Table (NEW)
```sql
id, user_id, action, timestamp
```

---

## 🔐 Security Implementation

### Prepared Statements Pattern
```php
// ✅ CORRECT (Secure)
$stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND role=?");
$stmt->bind_param("ss", $email, $role);
$stmt->execute();
$result = $stmt->get_result();

// ❌ WRONG (Vulnerable)
$query = "SELECT * FROM users WHERE email='$email' AND role='$role'";
```

### Password Hashing Pattern
```php
// ✅ Hashing a password
$hashed = password_hash($plaintext, PASSWORD_DEFAULT);

// ✅ Verifying a password
if (password_verify($plaintext, $hash)) {
    // Password is correct
}
```

### Session Management Pattern
```php
<?php
session_start();
include("../includes/db.php");

// ✅ Check session and role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}
```

---

## 📊 Fraud Score Calculation

```php
$fraud_score = 0;

// Policy doesn't exist → +40 points
if (!policy_exists) $fraud_score += 40;

// Policy not active → +30 points
if (!policy_active) $fraud_score += 30;

// Amount exceeds coverage → +40 points
if (amount > coverage_limit) $fraud_score += 40;

// Duplicate treatment found → +30 points
if (duplicate_exists) $fraud_score += 30;

// Multiple claims in 30 days → +25 points
if (claim_count > 3) $fraud_score += 25;

// Risk Assessment:
// 0-30: ✅ Low Risk (Auto-approved)
// 31-70: ⚠️ Medium Risk (Pending Review)
// 71+: ❌ High Risk (Auto-rejected)
```

---

## 🔄 Data Flow

### Claim Submission Flow
```
Hospital submits claim
    ↓
Validate input (prepared statement)
    ↓
Calculate fraud score (fraud_engine.php)
    ↓
Store in database (prepared statement)
    ↓
Log action in audit_log
    ↓
Display status to hospital
    ↓
Officer reviews claim
```

### Officer Review Flow
```
Officer views dashboard
    ↓
See pending claims with fraud scores
    ↓
Click "Analyze" button
    ↓
View detailed fraud analysis (fraud_analysis.php)
    ↓
Approve or Reject claim
    ↓
Action logged to audit_log
    ↓
Policyholder sees updated status
```

---

## 🎯 Key Functions

### fraud_engine.php
```php
calculateFraudScore($conn, $policy_number, $amount, $treatment)
```
Returns: Integer (0-100+)

### notifications.php
```php
getNotificationCount($conn, $user_id, $hours)
logAction($conn, $user_id, $action)
getRecentNotifications($conn, $limit)
```

---

## 🧪 Testing Checklist

- [ ] Login works with prepared statements
- [ ] Audit log records login events
- [ ] Submit claim calculates fraud score correctly
- [ ] Officer can view fraud analysis
- [ ] Approve/Reject actions are logged
- [ ] Admin can view audit log
- [ ] Notification badge shows activity count
- [ ] All dashboards display correctly
- [ ] No SQL errors in browser console
- [ ] Database queries are parameterized

---

## 📋 API Endpoints / Pages

| Page | Role | Purpose |
|------|------|---------|
| login.php | All | Authentication |
| admin/dashboard.php | Admin | System overview |
| admin/audit_log.php | Admin | Activity tracking |
| officer/dashboard.php | Officer | Review claims |
| officer/approve.php | Officer | Approve claim |
| officer/reject.php | Officer | Reject claim |
| fraud_analysis.php | All | View fraud details |
| hospital/dashboard.php | Hospital | Claim status |
| hospital/submit_claim.php | Hospital | Submit claim |
| policyholder/dashboard.php | Policyholder | View own claims |

---

## 🚀 Performance Tips

1. **Indexes:** Audit log has indexes on timestamp and user_id
2. **Queries:** Use LIMIT for large result sets
3. **Caching:** Admin could cache statistics
4. **Batch:** Officer could approve multiple claims at once
5. **Archiving:** Old audit logs could be archived

---

## 📞 Common Tasks

### View recent activities
```php
include("includes/notifications.php");
$logs = getRecentNotifications($conn, 10);
```

### Log an action
```php
include("includes/notifications.php");
logAction($conn, $_SESSION['user_id'], 'ACTION_NAME');
```

### Check activity count
```php
include("includes/notifications.php");
$count = getNotificationCount($conn, $_SESSION['user_id'], 1); // Last 1 hour
```

---

## ⚠️ Important Reminders

- Never commit plaintext passwords to version control
- Always use prepared statements for user input
- Validate all inputs on server-side
- Use htmlspecialchars() for output encoding
- Keep sensitive info out of logs
- Test thoroughly before deploying
- Backup database regularly
- Monitor audit log for suspicious activity

---

## 🎓 Best Practices Implemented

✅ Prepared statements for all queries
✅ Input validation and sanitization
✅ Output encoding with htmlspecialchars()
✅ Session-based authentication
✅ Role-based access control
✅ Audit logging of actions
✅ Error handling and exceptions
✅ Database normalization
✅ Proper indexing
✅ Clean code architecture
✅ Consistent naming conventions
✅ Comprehensive documentation

---

*Last Updated: 2026-06-16*
*Status: ✅ Production Ready*
