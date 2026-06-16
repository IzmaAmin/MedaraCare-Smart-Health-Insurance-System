# Health Insurance CCP Management System

A comprehensive Claims and Coverage Processing (CCP) system for health insurance management.

## Features
- User authentication (Admin, Hospital, Officer, Policyholder)
- Claims submission and processing
- Fraud analysis and detection
- Audit logging
- Claim approval/rejection workflow
- Round-robin claim assignment
- Claim notifications

## Installation

1. Clone the repository
   ```bash
   git clone https://github.com/ImzaAmin/health-insurance.git
   ```

2. Set up database: Import `setup_audit_log.sql`
   ```bash
   mysql -u your_user -p your_database < setup_audit_log.sql
   ```

3. Configure database connection in `includes/db.php` with your database credentials

4. Place in web root (htdocs for XAMPP) and access via browser
   ```
   http://localhost/health-insurance
   ```

5. Use `.env.example` as a template for environment variables

## Tech Stack
- PHP 7.4+
- MySQL/MariaDB
- HTML/CSS/JavaScript
- Bootstrap (CSS Framework)

## Project Structure
```
├── admin/               # Admin panel
├── hospital/            # Hospital management
├── officer/             # Claims officer portal
├── policyholder/        # Policyholder dashboard
├── includes/            # Shared PHP files (auth, db, fraud engine)
├── assets/              # CSS, JS, images
├── uploads/             # User uploads (claims documents)
├── setup_audit_log.sql  # Database setup script
└── DEVELOPER_GUIDE.md   # Development documentation
```

## User Roles
- **Admin**: System administration and oversight
- **Hospital**: Submit insurance claims
- **Officer**: Review and process claims
- **Policyholder**: View claims and coverage

## Security
- Password hashing implemented
- Audit logging for all critical actions
- Input validation and sanitization
- SQL injection prevention

## License
This project is licensed under the MIT License - see the LICENSE file for details.

## Support
For issues or questions, please refer to the DEVELOPER_GUIDE.md file.
