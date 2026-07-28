# Youth Convention - Quick Setup Guide

## Installation Steps

### 1. Create Database Table
Open phpMyAdmin or MySQL command line and execute:

```sql
CREATE TABLE IF NOT EXISTS `youth_convention_registrations` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `person_id` INT(11) NOT NULL,
  `payment_proof` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Pending Approval', 'Approved', 'Rejected') DEFAULT 'Pending Approval',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `approved_by` INT(11) DEFAULT NULL,
  `approved_at` TIMESTAMP NULL DEFAULT NULL,
  `remarks` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `person_id` (`person_id`),
  KEY `status` (`status`),
  FOREIGN KEY (`person_id`) REFERENCES `persons`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE INDEX idx_person_status ON youth_convention_registrations(person_id, status);
```

### 2. Create Upload Directory
The system will auto-create, but you can manually create:
```
uploads/youth_convention/
```

### 3. Test the System

#### Test Registration Flow:
1. Open: `http://localhost/nawarkhel_project/youth_convention_register.php`
2. Enter a valid CNIC of someone 45 years or below
3. Verify information displays correctly
4. Check the agreement box
5. Proceed to payment page
6. Upload a test image as payment proof
7. Submit registration

#### Test Admin Approval:
1. Login as Admin or Editor
2. Click "Youth Convention" in the menu
3. View pending registration
4. Click "View Payment Proof" to verify
5. Click "Approve" and add optional remarks
6. Confirm approval

#### Test Invitation Download:
1. Go back to registration page
2. Search the same CNIC
3. See "Approved" status with green background
4. Click "Download Invitation Letter"
5. Verify PDF downloads with all details

## Menu Access

### For Public (Anyone):
- **Public Menu → Youth Convention Registration**
  - Opens in new tab (no login required)

### For Admin/Editor:
- **Main Menu → Youth Convention**
  - View and manage all registrations
  - Approve/reject requests
  - View statistics

## Troubleshooting

### Issue: "No record found with this CNIC"
**Solution:** The CNIC must exist in the `persons` table first. Add the person through "New Registration" menu.

### Issue: "Only individuals aged 45 years or below are eligible"
**Solution:** Check the person's date of birth in the database. Only those ≤45 years can register.

### Issue: "Failed to upload file"
**Solution:** 
- Check uploads/youth_convention/ directory exists
- Verify directory has write permissions (755)
- Ensure file is JPG, PNG, or PDF under 5MB

### Issue: Can't see admin menu
**Solution:** Login with Admin or Editor role. Viewer role cannot access admin features.

### Issue: PDF invitation doesn't show logo
**Solution:** Ensure `img/nk-logo.png` exists in the project root.

## Event Configuration

To change event details, edit these files:

### Event Date:
- `youth_convention_register.php` - Line with "22nd October 2025"
- `youth_convention_invitation.php` - Event details section

### Payment Amount:
- `youth_convention_payment.php` - Change "Rs. 1000/-"
- `youth_convention_register.php` - Update amount in text

### EasyPaisa Account:
- `youth_convention_payment.php` - Change "03005159939"

### Age Limit:
- `youth_convention_register.php` - Change `$person['age'] > 45`

## File Checklist

Make sure these files exist:
- ✅ youth_convention_register.php
- ✅ youth_convention_payment.php
- ✅ youth_convention_admin.php
- ✅ youth_convention_invitation.php
- ✅ sql/youth_convention_schema.sql
- ✅ readme/YOUTH_CONVENTION_GUIDE.md
- ✅ readme/YOUTH_CONVENTION_SETUP.md (this file)

## Quick Test Checklist

- [ ] Database table created successfully
- [ ] Can access registration form without login
- [ ] CNIC search works correctly
- [ ] Age validation works (45 or below only)
- [ ] Agreement checkbox enables Next button
- [ ] Payment upload page displays EasyPaisa details
- [ ] File upload works (JPG/PNG/PDF)
- [ ] Registration submission creates record
- [ ] Admin can see pending registrations
- [ ] Admin can view payment proof
- [ ] Admin can approve registration
- [ ] Approved status shows on re-search
- [ ] PDF invitation downloads correctly
- [ ] PDF contains logo and all details
- [ ] Menu links work properly

## Success Indicators

✅ **Registration Working:** User can submit and see "Pending Approval" status
✅ **Admin Working:** Admin sees registration and can approve/reject
✅ **PDF Working:** Approved users can download invitation letter
✅ **Menu Working:** Links appear in correct menus based on user role

## Need Help?

Check the full documentation: `readme/YOUTH_CONVENTION_GUIDE.md`

---
Last Updated: November 2025
