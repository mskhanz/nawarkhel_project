# Community Funding Module - Complete Guide

## Overview
The Community Funding Module allows citizens to contribute financially to various community initiatives. The system provides a secure workflow for submitting contributions, tracking payments, and administrative verification.

## Features

### User Features
- **CNIC-Based Authentication**: Users identify themselves using their CNIC number
- **Multiple Funding Purposes**: 
  - Medical Camp
  - Masjid
  - Cleanliness Drive
  - Ramzan Package
  - Zakat
- **Flexible Payment Methods**:
  - Bank of Khyber (Bank Transfer)
  - EasyPaisa (Mobile Wallet)
- **Transaction Documentation**: Users submit transaction references and payment proofs
- **Contribution History**: View previous contributions and their status

### Admin Features
- **Comprehensive Dashboard**: View all funding submissions with statistics
- **Filtering & Search**: Filter by status (Pending/Approved/Rejected) and search by name, CNIC, or reference
- **Approval Workflow**: Review, approve, or reject contributions with remarks
- **Analytics**: View funding statistics by purpose and payment method
- **Activity Logging**: All actions are logged for audit trail

## File Structure

```
nawarkhel_project/
├── community_funding.php          # User-facing funding submission page
├── funding_admin.php              # Admin verification and approval page
├── sql/
│   └── general_funding_schema.sql # Database schema
├── uploads/
│   └── funding/                   # Payment proof uploads directory
└── readme/
    └── COMMUNITY_FUNDING_GUIDE.md # This documentation
```

## Installation & Setup

### Step 1: Database Setup

Run the SQL schema to create the required table:

```sql
-- Location: sql/general_funding_schema.sql
```

This creates:
- `general_funding` table with all necessary fields
- Indexes for performance optimization
- Foreign key relationships
- Optional `funding_summary` view for analytics

Execute in phpMyAdmin or MySQL command line:
```bash
mysql -u root -p nawarkhel_apps < sql/general_funding_schema.sql
```

### Step 2: Directory Permissions

Ensure the uploads directory has proper write permissions:

```bash
mkdir -p uploads/funding
chmod 755 uploads/funding
```

### Step 3: Verify Integration

The module is already integrated into the navigation menu:
- **Public Access**: Available in main navigation for all users
- **Admin Access**: Available in "Management" dropdown for administrators

## Database Schema

### Main Table: `general_funding`

| Field | Type | Description |
|-------|------|-------------|
| id | INT(11) | Primary key, auto-increment |
| person_id | INT(11) | Foreign key to `persons` table |
| funding_purpose | ENUM | Purpose: Medical Camp, Masjid, etc. |
| amount | DECIMAL(10,2) | Contribution amount in PKR |
| payment_method | ENUM | Bank of Khyber or EasyPaisa |
| transaction_reference | VARCHAR(255) | Transaction ID/reference |
| payment_proof | VARCHAR(255) | Path to uploaded proof file |
| status | ENUM | Pending, Approved, Rejected |
| created_at | TIMESTAMP | Submission timestamp |
| updated_at | TIMESTAMP | Last update timestamp |
| approved_by | INT(11) | Foreign key to `users` table |
| approved_at | TIMESTAMP | Approval/rejection timestamp |
| remarks | TEXT | Admin notes/comments |

### Indexes
- `person_id` - Fast lookup by person
- `funding_purpose` - Filter by purpose
- `status` - Filter by status
- `payment_method` - Filter by payment method
- `idx_person_status_purpose` - Composite index for complex queries
- `idx_created_at` - Sort by submission date

## User Workflow

### 1. Access the Page
- Navigate to: `http://localhost/nawarkhel_project/community_funding.php`
- Or click "💰 Community Funding" in the navigation menu

### 2. CNIC Verification
- Enter CNIC (with or without dashes)
- System retrieves user information from database
- View previous contributions (if any)

### 3. Submit Contribution
- Select funding purpose (Medical Camp, Masjid, etc.)
- Enter contribution amount
- Choose payment method (Bank or EasyPaisa)
- View payment account details:
  - **Bank of Khyber**: 
    - Account Title: Jalal Ahmad Khan
    - IBAN: PK34KHYB5077003008093074
  - **EasyPaisa**: 
    - Account Number: 03451939299
- Enter transaction reference number
- Upload payment proof (optional but recommended)
- Submit contribution

### 4. Confirmation
- Receive success message
- Contribution marked as "Pending"
- Activity logged in system

## Admin Workflow

### 1. Access Admin Panel
- Navigate to: `http://localhost/nawarkhel_project/funding_admin.php`
- Or click "Community Funding Admin" in Management dropdown
- Requires admin permissions

### 2. Dashboard Overview
View statistics:
- Total submissions and amount
- Pending review count
- Approved contributions and total amount
- Rejected contributions
- Breakdown by funding purpose

### 3. Review Submissions
- Filter by status: All, Pending, Approved, Rejected
- Search by name, CNIC, or transaction reference
- View contributor details
- Review payment proof (click to enlarge images)
- Check transaction reference

### 4. Approve Contribution
- Click "Approve" button
- Add optional remarks
- Confirm approval
- Status updated to "Approved"
- Activity logged

### 5. Reject Contribution
- Click "Reject" button
- Enter reason for rejection (required)
- Confirm rejection
- Status updated to "Rejected"
- Activity logged with reason

## Payment Details

### Bank of Khyber Transfer
```
Account Title: Jalal Ahmad Khan
Bank: Bank of Khyber
IBAN: PK34KHYB5077003008093074
```

### EasyPaisa Transfer
```
Account Title: Jalal Ahmad Khan
Account Number: 03451939299
```

## Security Features

1. **CNIC Validation**: Only registered persons can contribute
2. **File Upload Security**:
   - Allowed formats: JPG, PNG, PDF only
   - Maximum file size: 5MB
   - Files stored in dedicated directory
   - Unique filenames to prevent conflicts
3. **SQL Injection Protection**: All queries use prepared statements
4. **XSS Prevention**: All output is HTML-escaped
5. **Activity Logging**: All submissions and admin actions logged
6. **Permission-Based Access**: Admin panel requires admin permissions

## Activity Logging

All actions are logged to `user_logs` table:

### User Submission Log
```
Activity Type: create
Description: Funding contribution submitted by [Name] (CNIC: [CNIC])
             Purpose: [Purpose], Amount: Rs. [Amount]
Page URL: community_funding.php
```

### Admin Approval Log
```
Activity Type: update
Description: Approved funding contribution #[ID] by [Name]
             Purpose: [Purpose], Amount: Rs. [Amount]
Page URL: funding_admin.php
```

### Admin Rejection Log
```
Activity Type: update
Description: Rejected funding contribution #[ID] by [Name]
             Reason: [Reason]
Page URL: funding_admin.php
```

## Reporting & Analytics

### Available Metrics
1. **Total Contributions**: Count and sum by status
2. **Funding by Purpose**: Breakdown of all funding purposes
3. **Payment Method Distribution**: Bank vs EasyPaisa usage
4. **Approval Rate**: Percentage of approved contributions
5. **Contributor History**: Track individual contribution patterns

### SQL Query Examples

#### Total Approved Amount
```sql
SELECT SUM(amount) as total_approved
FROM general_funding
WHERE status = 'Approved';
```

#### Top Contributors
```sql
SELECT 
    p.full_name,
    p.cnic,
    COUNT(*) as contribution_count,
    SUM(gf.amount) as total_amount
FROM general_funding gf
INNER JOIN persons p ON gf.person_id = p.id
WHERE gf.status = 'Approved'
GROUP BY p.id
ORDER BY total_amount DESC
LIMIT 10;
```

#### Funding by Purpose
```sql
SELECT 
    funding_purpose,
    COUNT(*) as count,
    SUM(amount) as total,
    AVG(amount) as average
FROM general_funding
WHERE status = 'Approved'
GROUP BY funding_purpose
ORDER BY total DESC;
```

## Troubleshooting

### Common Issues

#### 1. "No record found with this CNIC"
**Solution**: Ensure the person is registered in the `persons` table first.

#### 2. "Failed to upload file"
**Solution**: 
- Check `uploads/funding/` directory exists
- Verify directory has write permissions (755)
- Ensure file size is under 5MB

#### 3. "Database error"
**Solution**:
- Verify database connection in `config.php` and `db.php`
- Ensure `general_funding` table exists
- Check MySQL error logs

#### 4. Admin page shows "Permission denied"
**Solution**: User must have 'admin' permission in the system

#### 5. Payment proof images not displaying
**Solution**: 
- Verify file upload was successful
- Check file path in database
- Ensure web server has read access to uploads directory

## Customization

### Adding New Funding Purposes
Edit the ENUM in the database and update the form:

```sql
ALTER TABLE general_funding 
MODIFY funding_purpose ENUM(
    'Medical Camp', 
    'Masjid', 
    'Cleanliness Drive', 
    'Ramzan Package', 
    'Zakat',
    'New Purpose Here'  -- Add your new purpose
) NOT NULL;
```

Then update `community_funding.php`:
```html
<div class="purpose-option" data-purpose="New Purpose Here">
    <i class="bi bi-icon-name"></i>
    <div>New Purpose Here</div>
</div>
```

### Changing Payment Details
Edit the payment details section in `community_funding.php` (around line 310-340).

### Modifying Approval Workflow
Edit the approval logic in `funding_admin.php` (POST handlers starting around line 10).

## Best Practices

### For Users
1. Always keep proof of payment
2. Enter accurate transaction references
3. Upload clear, legible payment proofs
4. Double-check contribution amount before submitting

### For Administrators
1. Verify transaction reference matches payment proof
2. Provide clear reasons when rejecting contributions
3. Review pending contributions regularly
4. Export reports for record-keeping

### For Developers
1. Regularly backup the database
2. Monitor the `uploads/funding/` directory size
3. Review activity logs for suspicious patterns
4. Keep payment account details updated

## Integration Points

### With Existing System
- **Authentication**: Uses existing session management
- **Permissions**: Integrates with `require_permission()` function
- **Database**: Uses existing `$pdo` connection
- **Logging**: Uses existing `user_logs` table
- **Header/Footer**: Uses existing header.php and footer.php
- **Styling**: Follows existing Bootstrap 5 patterns

### External Systems
The module can be extended to integrate with:
- SMS notifications for status updates
- Email notifications for approvals/rejections
- Payment gateway APIs for automated verification
- Reporting dashboards for analytics

## Future Enhancements

### Potential Features
1. **SMS Notifications**: Notify contributors about approval status
2. **PDF Receipts**: Generate downloadable contribution receipts
3. **Payment Gateway Integration**: Direct online payment
4. **Recurring Contributions**: Set up monthly/yearly contributions
5. **Donor Certificates**: Generate appreciation certificates
6. **Public Leaderboard**: Display top contributors (with consent)
7. **Goal Tracking**: Track funding goals for each purpose
8. **Multi-Currency**: Support for other currencies

## Support & Maintenance

### Regular Maintenance Tasks
- Weekly: Review pending contributions
- Monthly: Export financial reports
- Quarterly: Clean up old files in uploads directory
- Annually: Audit approval/rejection patterns

### Logs Location
- **Activity Logs**: `user_logs` table
- **PHP Errors**: Check PHP error log
- **MySQL Errors**: Check MySQL error log

## Testing Checklist

### User Flow Testing
- [ ] CNIC verification works correctly
- [ ] Form validation prevents invalid submissions
- [ ] File upload accepts valid formats
- [ ] Success message displays after submission
- [ ] Previous contributions load correctly

### Admin Flow Testing
- [ ] Statistics display accurately
- [ ] Filtering works for all statuses
- [ ] Search functionality returns correct results
- [ ] Approval updates status and logs activity
- [ ] Rejection requires remarks
- [ ] Payment proof displays correctly

### Security Testing
- [ ] SQL injection attempts are blocked
- [ ] XSS attempts are sanitized
- [ ] File upload validates file types
- [ ] Admin access requires proper permissions
- [ ] Session management works correctly

## Version History

### Version 1.0 (Current)
- Initial release
- Core funding submission functionality
- Admin approval workflow
- Basic statistics and reporting
- Activity logging
- File upload support
- Integration with existing system

## Credits
Developed for the NawarKhel Community Management System
Date: February 8, 2026

---

**For additional support or questions, contact the system administrator.**
