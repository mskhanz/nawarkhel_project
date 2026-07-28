# Dispute / Jirga Management System

## 📋 Overview

A comprehensive **Dispute/Jirga Management System** built in **Core PHP** for the nawarkhel_project. This module handles complaints and disputes that can be resolved through Jirga (traditional arbitration) or administrative review.

## 🎯 Key Features

### Public Features
- ✅ **Submit Disputes** - Citizens can submit disputes using their CNIC
- 🔍 **Track Status** - Track dispute progress using CNIC or tracking number
- 📄 **View Decisions** - Access final decisions and download PDFs

### Admin Features
- 📊 **Dispute Management Dashboard** - View, filter, and manage all disputes
- ✅ **Approve/Reject** - Review and approve or reject submitted disputes
- 👥 **Assign Jirga Panel** - Assign panel members to handle disputes
- 📅 **Schedule Hearings** - Set hearing dates, times, and venues
- 📎 **Evidence Upload** - Upload and manage hearing evidence
- ⚖️ **Record Decisions** - Document jirga decisions
- ✔️ **Approve Decisions** - Final approval workflow for decisions
- 📈 **Reports & Statistics** - Comprehensive analytics dashboard

## 🗂️ Database Tables

### Core Tables Created

1. **`disputes`** - Main dispute records
2. **`jirga_panel`** - Master list of jirga panel members
3. **`dispute_jirga_members`** - Assignment of panel members to disputes
4. **`jirga_hearings`** - Hearing schedules
5. **`hearing_attachments`** - Evidence files uploaded during hearings
6. **`dispute_decisions`** - Final decisions
7. **`dispute_audit_logs`** - Complete audit trail

### Database Views

- **`v_disputes_full`** - Full dispute details with complainant info
- **`v_upcoming_hearings`** - Scheduled hearings overview

## 📁 File Structure

```
nawarkhel_project/
├── sql/
│   └── dispute_jirga_schema.sql       # Complete database schema
├── uploads/
│   └── disputes/                       # Evidence and decision PDFs
├── dispute_submit.php                  # Public: Submit new dispute
├── citizen_tracking.php                # Public: Track dispute status
├── admin_disputes.php                  # Admin: Dispute management dashboard
├── dispute_details.php                 # View complete dispute details
├── assign_jirga.php                    # Assign jirga panel members
├── jirga_schedule.php                  # Schedule hearings
├── hearing_details.php                 # Hearing details & evidence upload
├── decision_entry.php                  # Record jirga decisions
├── decision_review.php                 # Admin review & approve decisions
├── jirga_panel_manage.php              # Manage jirga panel members
├── reports_dashboard.php               # Statistics & reports
└── get_person_by_cnic.php              # AJAX helper for CNIC lookup
```

## 🚀 Installation & Setup

### Step 1: Import Database Schema

```sql
-- Run this SQL file in your nawarkhel_apps database
SOURCE sql/dispute_jirga_schema.sql;
```

Or manually import via phpMyAdmin:
1. Open phpMyAdmin
2. Select `nawarkhel_apps` database
3. Go to Import tab
4. Choose `sql/dispute_jirga_schema.sql`
5. Click "Go"

### Step 2: Verify Directory Permissions

The system automatically creates the uploads directory, but ensure it's writable:

```bash
# Windows (if needed)
icacls "c:\xampp\htdocs\nawarkhel_project\uploads\disputes" /grant Everyone:F

# Linux (if needed)
chmod -R 755 uploads/disputes
```

### Step 3: Add Sample Jirga Panel Members

Navigate to: `jirga_panel_manage.php`

Add panel members with:
- Full Name
- CNIC (optional)
- Designation (e.g., Elder, Malik, Religious Scholar)
- Contact Number

### Step 4: Configure Permissions (Optional)

The system automatically adds these permissions to your existing permissions table:

- `disputes.view` - View disputes
- `disputes.submit` - Submit disputes
- `disputes.approve` - Approve/reject disputes
- `disputes.assign_jirga` - Assign jirga panels
- `disputes.schedule` - Schedule hearings
- `disputes.record_decision` - Record decisions
- `disputes.approve_decision` - Approve decisions
- `disputes.track` - Track disputes (public)
- `disputes.reports` - View reports
- `jirga.manage_panel` - Manage jirga panel

Assign these to roles as needed via your existing permissions system.

## 📖 User Guide

### For Citizens (Public)

#### Submitting a Dispute

1. Navigate to `dispute_submit.php`
2. Enter your 13-digit CNIC (without dashes)
3. System will auto-populate your details from the persons table
4. Enter dispute description
5. Upload evidence file (optional - JPG, PNG, PDF, DOC, DOCX)
6. Submit form
7. **Save your tracking number!** (Format: DSP-2025-XXXXX)

#### Tracking a Dispute

1. Navigate to `citizen_tracking.php`
2. Search using:
   - Tracking Number, OR
   - CNIC (shows most recent dispute)
3. View:
   - Current status
   - Scheduled hearings
   - Final decisions
   - Timeline of activities

### For Administrators

#### Dispute Workflow

```
1. SUBMITTED
   ↓ (Admin Reviews)
2. APPROVED → Assign Jirga Panel
   ↓
3. FORWARDED TO JIRGA → Schedule Hearing
   ↓
4. JIRGA SCHEDULED → Conduct Hearing
   ↓
5. UNDER HEARING → Record Decision
   ↓
6. DECISION PENDING APPROVAL → Admin Reviews
   ↓
7. RESOLVED (or REOPENED)
```

#### Managing Disputes

1. **View All Disputes**: `admin_disputes.php`
   - Filter by status, CNIC, name, or tracking number
   - Quick actions: Approve, Reject, Assign, Schedule

2. **Approve/Reject**: Click action buttons directly from list
   - Approve: Moves to "Approved" status
   - Reject: Requires reason, sets status to "Rejected"

3. **Assign Jirga Panel**: `assign_jirga.php?dispute_id=X`
   - Select multiple members
   - Designate one as Chairperson
   - Status changes to "Forwarded to Jirga"

4. **Schedule Hearing**: `jirga_schedule.php?dispute_id=X`
   - Set date, time, venue
   - Add agenda/notes
   - Status changes to "Jirga Scheduled"

5. **Manage Hearing**: `hearing_details.php?id=X`
   - Upload evidence files
   - Update hearing status (Completed, Postponed, Cancelled)
   - Add remarks

6. **Record Decision**: `decision_entry.php?dispute_id=X`
   - Enter decision text
   - Set decision date
   - Status changes to "Decision Pending Approval"

7. **Review Decision**: `decision_review.php?dispute_id=X`
   - Approve: Marks dispute as "Resolved"
   - Reopen: Sends back for review (status: "Reopened")

#### Managing Jirga Panel

Navigate to `jirga_panel_manage.php`:
- Add new panel members
- Activate/deactivate members
- View assignment history

#### Reports & Statistics

Navigate to `reports_dashboard.php`:
- Total disputes count
- Status breakdown (Submitted, Resolved, Pending, etc.)
- Average resolution time
- Monthly trends
- Active panel members
- Upcoming hearings
- Filter by date range

## 🔐 Security Features

1. **Authentication Required**: All admin functions check user session
2. **Role-Based Access**: Uses existing RBAC system
3. **SQL Injection Protection**: All queries use prepared statements (PDO)
4. **File Upload Security**:
   - MIME type validation
   - File size limits (10MB)
   - Unique file naming (prevents overwrites)
5. **Audit Trail**: Every action logged in `dispute_audit_logs`
6. **Input Sanitization**: All user inputs validated and escaped

## 📊 Database Schema Highlights

### Dispute Status Flow

```
Submitted → Under Review → Approved → Forwarded to Jirga → 
Jirga Scheduled → Under Hearing → Decision Pending Approval → 
Resolved
```

Alternative paths:
- `Submitted` → `Rejected`
- `Decision Pending Approval` → `Reopened`

### Audit Log Actions

- `submit_dispute` - Dispute submitted
- `approve_dispute` - Admin approved
- `reject_dispute` - Admin rejected
- `assign_jirga` - Panel assigned
- `schedule_hearing` - Hearing scheduled
- `record_decision` - Decision recorded
- `approve_decision` - Decision approved
- `reopen_dispute` - Dispute reopened

## 🔧 Customization

### Adding Custom Dispute Types

Edit the `disputes` table to add a `type` column:

```sql
ALTER TABLE disputes 
ADD COLUMN dispute_type ENUM('Land', 'Family', 'Financial', 'Other') 
AFTER dispute_description;
```

### Email Notifications (Future Enhancement)

To add email notifications:
1. Configure SMTP in `config.php`
2. Create email templates
3. Add email sending in audit log insertion

### PDF Generation (Future Enhancement)

The schema includes `decision_file_path` for PDFs. To implement:

```php
// Install TCPDF or DOMPDF
composer require tecnickcom/tcpdf

// In decision_review.php after approval:
require_once('lib/tcpdf/tcpdf.php');
// Generate PDF and save to uploads/disputes/
```

## 📱 Mobile Responsiveness

All pages use Bootstrap 5 and are fully responsive:
- Mobile-friendly forms
- Responsive tables with horizontal scroll
- Touch-friendly buttons
- Optimized card layouts

## 🐛 Troubleshooting

### Issue: "Table doesn't exist"
**Solution**: Import `sql/dispute_jirga_schema.sql`

### Issue: "CNIC not found"
**Solution**: Register the person in the main persons table first

### Issue: "Failed to upload file"
**Solution**: 
- Check `uploads/disputes/` directory exists
- Verify directory permissions (writable)
- Check file size (max 10MB)

### Issue: "Permission denied"
**Solution**: Ensure user has proper role (admin/editor)

## 📞 Support & Contact

For issues or questions:
- Review the code comments in each file
- Check the audit logs for debugging
- Refer to existing nawarkhel_project patterns

## 🎓 Learning Resources

This system demonstrates:
- ✅ Core PHP (no framework)
- ✅ PDO with prepared statements
- ✅ RBAC (Role-Based Access Control)
- ✅ Audit logging
- ✅ File upload handling
- ✅ Bootstrap 5 UI
- ✅ AJAX for dynamic content
- ✅ Complex SQL queries and joins
- ✅ Transaction management
- ✅ MVC-like separation (views + logic)

## 📄 License

Part of the nawarkhel_project system.

---

**Created**: November 13, 2025  
**Version**: 1.0  
**Database**: nawarkhel_apps  
**PHP Version**: 7.3+  
**Bootstrap**: 5.3.3
