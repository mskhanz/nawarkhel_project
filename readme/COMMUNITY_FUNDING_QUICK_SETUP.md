# Community Funding Module - Quick Setup

## 🚀 Quick Start (5 Minutes)

### Step 1: Import Database Schema
Open phpMyAdmin or MySQL client and run:
```bash
# Navigate to SQL tab in phpMyAdmin
# Or use MySQL command line:
mysql -u root -p nawarkhel_apps < sql/general_funding_schema.sql
```

### Step 2: Verify Files
Ensure these files exist:
- ✅ `community_funding.php` - User page
- ✅ `funding_admin.php` - Admin page
- ✅ `sql/general_funding_schema.sql` - Database
- ✅ `readme/COMMUNITY_FUNDING_GUIDE.md` - Full documentation

### Step 3: Create Upload Directory
The system will auto-create this, but you can create it manually:
```bash
mkdir uploads/funding
chmod 755 uploads/funding
```

### Step 4: Test the Module

#### For Users:
1. Visit: `http://localhost/nawarkhel_project/community_funding.php`
2. Enter a valid CNIC from your database
3. Fill out the funding form
4. Submit contribution

#### For Admins:
1. Login to admin panel
2. Visit: `http://localhost/nawarkhel_project/funding_admin.php`
3. Review pending contributions
4. Approve or reject submissions

## 📋 Navigation Links Added

### Public Menu (No Login Required):
- 💰 Community Funding → `community_funding.php`

### Admin Menu (Logged In):
**Management Dropdown:**
- 💵 Community Funding Admin → `funding_admin.php`

**Public Access Dropdown (Logged In):**
- 💰 Community Funding → `community_funding.php`

## 🏦 Payment Account Details

### Bank Transfer (Bank of Khyber)
```
Account Title: Jalal Ahmad Khan
Bank: Bank of Khyber
IBAN: PK34KHYB5077003008093074
```

### Mobile Wallet (EasyPaisa)
```
Account Title: Jalal Ahmad Khan
Account Number: 03451939299
```

## ✨ Features Summary

### User Features:
- CNIC-based person lookup
- 5 funding purposes: Medical Camp, Masjid, Cleanliness Drive, Ramzan Package, Zakat
- 2 payment methods: Bank transfer & EasyPaisa
- Transaction reference submission
- Payment proof upload (JPG, PNG, PDF)
- View previous contributions

### Admin Features:
- Dashboard with statistics
- Filter by status (Pending/Approved/Rejected)
- Search by name, CNIC, or reference
- Approve/reject with remarks
- View payment proofs
- Funding analytics by purpose
- Activity logging

## 🔧 Troubleshooting

### Issue: "No record found with this CNIC"
**Fix**: Person must be registered in the system first. Use the main registration page.

### Issue: File upload fails
**Fix**: 
```bash
# Check directory exists
ls -la uploads/funding

# If not, create it
mkdir -p uploads/funding
chmod 755 uploads/funding
```

### Issue: Admin page shows "Permission denied"
**Fix**: User needs 'admin' permission. Check `users` table or update permissions.

### Issue: Payment proof not showing
**Fix**: Check the file path in database `general_funding.payment_proof` column

## 📊 Database Tables

### Main Table: `general_funding`
Stores all funding contributions with:
- Person details (linked to `persons` table)
- Purpose, amount, payment method
- Transaction reference & proof
- Status (Pending/Approved/Rejected)
- Admin approval details

### Related Tables:
- `persons` - Contributor information
- `users` - Admin who approved/rejected
- `user_logs` - Activity audit trail

## 🎯 Test Scenarios

### Test Case 1: New Contribution
1. User enters CNIC
2. System loads person data
3. User selects "Medical Camp"
4. User enters Rs. 5,000
5. User selects "EasyPaisa"
6. User enters transaction reference
7. User uploads payment screenshot
8. System saves and shows success

### Test Case 2: Admin Approval
1. Admin logs in
2. Opens funding admin page
3. Sees pending contribution
4. Reviews payment proof
5. Clicks "Approve"
6. Adds optional remark
7. Status changes to "Approved"
8. Activity logged

### Test Case 3: Admin Rejection
1. Admin identifies invalid payment
2. Clicks "Reject"
3. Enters rejection reason
4. Confirms rejection
5. Status changes to "Rejected"
6. Contributor can see status

## 📈 Statistics Available

### Dashboard Metrics:
- Total submissions & amount
- Pending review count
- Approved contributions & total amount
- Rejected contributions

### Funding by Purpose:
- Submission count per purpose
- Total amount per purpose
- Approved amount per purpose

## 🔐 Security Features

- ✅ CNIC validation against database
- ✅ File type validation (only images/PDF)
- ✅ File size limit (5MB max)
- ✅ SQL injection protection
- ✅ XSS prevention
- ✅ Permission-based admin access
- ✅ Activity logging for audit

## 📱 Responsive Design

The module is fully responsive and works on:
- 💻 Desktop
- 📱 Mobile
- 📱 Tablet

## 🎨 UI Features

- Gradient color schemes matching system
- Interactive purpose selector
- Visual payment option cards
- Hover effects and animations
- Success animations
- Modal dialogs for approval/rejection
- Payment proof image preview

## 📧 Next Steps

To enhance the module, consider:
1. Adding SMS notifications
2. Generating PDF receipts
3. Exporting reports to Excel
4. Adding goal trackers
5. Creating donor certificates

## 📞 Support

For issues or questions:
1. Check full documentation: `readme/COMMUNITY_FUNDING_GUIDE.md`
2. Review activity logs in `user_logs` table
3. Check PHP error logs
4. Contact system administrator

---

**Module created**: February 8, 2026  
**Status**: ✅ Ready for Production  
**Compatible with**: NawarKhel Apps System v1.0+
