# Youth Convention Registration System

## Overview
The NawarKhel Youth Convention 2025 is a comprehensive registration and management system for organizing the community's youth convention event. The system enables online registration with payment verification, admin approval workflow, and automatic invitation letter generation.

## Event Details
- **Event Name:** NawarKhel Youth Convention 2025
- **Event Date:** 22nd October 2025
- **Venue:** NawarKhel Community Center
- **Age Limit:** 45 years or below
- **Participation Fee:** Rs. 1000/- (via EasyPaisa)
- **Payment Account:** 03005159939

## Database Schema

### Table: `youth_convention_registrations`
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
```

## System Files

### 1. Registration Flow
- **`youth_convention_register.php`** - Main registration page with CNIC search
- **`youth_convention_payment.php`** - Payment proof upload page
- **`youth_convention_admin.php`** - Admin approval dashboard
- **`youth_convention_invitation.php`** - PDF invitation generator

### 2. Database Schema
- **`sql/youth_convention_schema.sql`** - Database table creation script

## Features

### For Participants

#### Step 1: CNIC Search & Age Validation
- Enter 13-digit CNIC number
- System validates:
  - CNIC exists in the database
  - Person is 45 years or below
- Displays comprehensive information about the convention

#### Step 2: Information Verification
- Shows participant details:
  - Photo
  - Full Name
  - Father's Name
  - Age
  - CNIC
  - Phone Number
  - Village
  - Current Address
- Agreement checkbox: "I agree to the terms and wish to participate"
- Next button enabled only after checkbox is checked

#### Step 3: Payment Upload
- Displays EasyPaisa payment instructions
- Account Number: **03005159939**
- Amount: **Rs. 1000/-**
- Upload payment proof (JPG, PNG, PDF - Max 5MB)
- Submit for admin approval

#### Step 4: Status Check
- Re-search CNIC to view registration status:
  - **Pending Approval** - Yellow alert with waiting message
  - **Approved** - Green alert with download invitation button
  - **Rejected** - Red alert with rejection reason

#### Step 5: Download Invitation (After Approval)
- Professional PDF invitation letter with:
  - NawarKhel logo
  - Participant photo and details
  - Event information
  - Registration ID
  - Approval date
  - Important notes

### For Administrators

#### Admin Dashboard (`youth_convention_admin.php`)
Access: Admin and Editor roles only

**Features:**
1. **Statistics Dashboard**
   - Total Registrations
   - Pending Approval count
   - Approved count
   - Rejected count
   - Clickable cards to filter

2. **Registration Management**
   - View all registrations with filters
   - See participant details
   - View payment proof
   - Approve/Reject with remarks
   - Track who approved and when

3. **Approval Workflow**
   - Click "Approve" or "Reject" button
   - Add optional remarks for approval
   - Required reason for rejection
   - Updates status and timestamp
   - Records admin user who processed

4. **View Options**
   - Filter by: All, Pending, Approved, Rejected
   - View payment proof images
   - Download approved invitation letters
   - See processing history

## Installation Instructions

### Step 1: Database Setup
Run the SQL schema to create the table:
```bash
mysql -u root -p nawarkhel_apps < sql/youth_convention_schema.sql
```

Or execute in phpMyAdmin:
```sql
-- Copy contents from sql/youth_convention_schema.sql and execute
```

### Step 2: Create Upload Directory
```bash
mkdir uploads/youth_convention
chmod 755 uploads/youth_convention
```

### Step 3: Verify File Permissions
Ensure the following files are accessible:
- `youth_convention_register.php`
- `youth_convention_payment.php`
- `youth_convention_admin.php`
- `youth_convention_invitation.php`

### Step 4: Update Menu (Already Done)
The menu links have been added to `header.php`:
- Public dropdown menu: Youth Convention Registration
- Admin/Editor menu: Youth Convention admin link

## Access URLs

### Public Access (No Login Required)
- **Registration Form:** `youth_convention_register.php`
- Opens in new tab from Public menu

### Admin Access (Login Required)
- **Admin Dashboard:** `youth_convention_admin.php`
- Requires Admin or Editor role
- Accessible from main navigation menu

## User Workflow

### Registration Process
```
1. Visit youth_convention_register.php
   ↓
2. Read about the convention
   ↓
3. Enter CNIC and search
   ↓
4. System validates age (≤45 years)
   ↓
5. Review personal information
   ↓
6. Check agreement box
   ↓
7. Proceed to payment page
   ↓
8. Upload payment proof
   ↓
9. Submit registration
   ↓
10. Status: Pending Approval
```

### Status Check Process
```
1. Visit youth_convention_register.php
   ↓
2. Enter CNIC and search
   ↓
3. System shows current status:
   - Pending → Wait for approval
   - Approved → Download invitation
   - Rejected → View reason
```

### Admin Approval Process
```
1. Login as Admin/Editor
   ↓
2. Go to Youth Convention menu
   ↓
3. View pending registrations
   ↓
4. Click on payment proof to verify
   ↓
5. Click Approve/Reject button
   ↓
6. Add remarks (required for rejection)
   ↓
7. Submit decision
   ↓
8. User can now check status
```

## PDF Invitation Features

The invitation letter (`youth_convention_invitation.php`) includes:
- **Header:** NawarKhel logo and convention title
- **Participant Information:**
  - Photo (if available)
  - Full name
  - Father's name
  - CNIC
  - Age
  - Village
  - Contact number
- **Event Details:**
  - Event date: 22nd October 2025
  - Venue: NawarKhel Community Center
  - Registration ID (YC-xxxxx)
  - Approval date
- **Important Notes:** Entry instructions
- **Footer:** Contact information

## Security Features

1. **Age Validation:** Only users ≤45 years can register
2. **Duplicate Prevention:** One registration per person
3. **Role-Based Access:** Admin approval requires login
4. **File Upload Validation:**
   - Allowed formats: JPG, PNG, PDF
   - Maximum size: 5MB
   - Stored in secure directory
5. **CNIC Validation:** 13-digit format required
6. **Status Tracking:** Complete audit trail

## Convention Description Text

The system displays this information on the registration page:

> **NawarKhel Youth Convention 2025**
> 
> The NawarKhel Youth Convention is a special gathering designed to bring together young members of our community to share ideas, promote unity, and encourage active participation in social development. It provides a platform for youth to connect, learn, and contribute toward building a stronger, more progressive NawarKhel.
> 
> The convention aims to highlight the potential and talent of our young generation, offering opportunities for leadership, learning, and collaboration. Every participant becomes part of a larger effort to strengthen community values and collective progress.
> 
> Participation in the NawarKhel Youth Convention is not just an event—it's a step toward empowerment, community building, and shared growth. Every registered member represents the spirit of unity and progress that defines NawarKhel.

## File Structure
```
nawarkhel_project/
├── youth_convention_register.php      # Main registration form
├── youth_convention_payment.php       # Payment upload page
├── youth_convention_admin.php         # Admin dashboard
├── youth_convention_invitation.php    # PDF generator
├── sql/
│   └── youth_convention_schema.sql    # Database schema
├── uploads/
│   └── youth_convention/              # Payment proofs storage
└── readme/
    └── YOUTH_CONVENTION_GUIDE.md      # This file
```

## Support & Contact
For technical issues or questions about the Youth Convention system:
- Contact: 03005159939
- Email: admin@nawarkhel.com (if available)

## Version History
- **v1.0 (November 2025)** - Initial release
  - CNIC search with age validation
  - Payment proof upload
  - Admin approval workflow
  - PDF invitation generation
  - Menu integration

---

**Built for NawarKhel Community**  
Empowering Youth, Building Unity, Strengthening Progress
