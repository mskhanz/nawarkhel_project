# 🚀 Quick Setup Guide - Dispute/Jirga Management System

## ⚡ 5-Minute Setup

### Step 1: Import Database Schema (2 minutes)

Open phpMyAdmin or MySQL command line:

```sql
-- Use your existing database
USE nawarkhel_apps;

-- Import the schema
SOURCE C:/xampp/htdocs/nawarkhel_project/sql/dispute_jirga_schema.sql;
```

**OR** via phpMyAdmin:
1. Open http://localhost/phpmyadmin
2. Click `nawarkhel_apps` database
3. Click **Import** tab
4. Choose file: `sql/dispute_jirga_schema.sql`
5. Click **Go**

✅ Expected result: 7 tables created, 10 permissions added

### Step 2: Add Sample Jirga Panel Members (1 minute)

Visit: http://localhost/nawarkhel_project/jirga_panel_manage.php

Add at least 3 members:
- **Member 1**: Malik Abdul Qadir (Elder)
- **Member 2**: Maulana Fazal Rahman (Religious Scholar)
- **Member 3**: Haji Mohammad Ayub (Village Elder)

### Step 3: Test the System (2 minutes)

#### Test Citizen Flow:
1. Visit: `dispute_submit.php`
2. Enter a CNIC from your persons table
3. Submit a test dispute
4. **Copy the tracking number** (e.g., DSP-2025-12345)

#### Test Admin Flow:
1. Visit: `admin_disputes.php`
2. Click **Approve** on your test dispute
3. Click **Assign Jirga** → Select 3 members, choose chairperson
4. Click **Schedule Hearing** → Set date/time/venue
5. Visit dispute details to see full info

#### Test Tracking:
1. Visit: `citizen_tracking.php`
2. Enter your tracking number
3. View complete status and timeline

---

## 📋 File Checklist

Ensure these files exist:

**Core Files:**
- ✅ `sql/dispute_jirga_schema.sql`
- ✅ `dispute_submit.php`
- ✅ `citizen_tracking.php`
- ✅ `admin_disputes.php`
- ✅ `dispute_details.php`
- ✅ `assign_jirga.php`
- ✅ `jirga_schedule.php`
- ✅ `hearing_details.php`
- ✅ `decision_entry.php`
- ✅ `decision_review.php`
- ✅ `jirga_panel_manage.php`
- ✅ `reports_dashboard.php`
- ✅ `get_person_by_cnic.php`

**Support Files:**
- ✅ `uploads/disputes/` (directory)
- ✅ `readme/DISPUTE_JIRGA_SYSTEM_GUIDE.md`

---

## 🔗 Quick Access URLs

Once setup is complete, bookmark these:

### Public Access:
- **Submit Dispute**: `http://localhost/nawarkhel_project/dispute_submit.php`
- **Track Status**: `http://localhost/nawarkhel_project/citizen_tracking.php`

### Admin Access:
- **Dispute Dashboard**: `http://localhost/nawarkhel_project/admin_disputes.php`
- **Reports**: `http://localhost/nawarkhel_project/reports_dashboard.php`
- **Manage Panel**: `http://localhost/nawarkhel_project/jirga_panel_manage.php`

---

## 🎯 Complete Workflow Example

### Scenario: Citizen "Ahmad Khan" submits land dispute

**1. Citizen Submits** (`dispute_submit.php`)
- Ahmad enters CNIC: 1234567890123
- Describes land boundary dispute
- Uploads scanned land document
- Receives tracking: **DSP-2025-00042**

**2. Admin Reviews** (`admin_disputes.php`)
- Admin sees new submission
- Reviews description
- Clicks "Approve"
- Status: `Submitted` → `Approved`

**3. Admin Assigns Panel** (`assign_jirga.php`)
- Selects 5 jirga members
- Makes Malik Abdul Qadir chairperson
- Status: `Approved` → `Forwarded to Jirga`

**4. Admin Schedules Hearing** (`jirga_schedule.php`)
- Date: November 20, 2025
- Time: 10:00 AM
- Venue: Community Hall, Nawarkhel
- Status: `Forwarded to Jirga` → `Jirga Scheduled`

**5. Hearing Conducted** (`hearing_details.php`)
- Upload witness statements
- Upload additional evidence photos
- Mark status as "Completed"
- Status: `Jirga Scheduled` → `Under Hearing`

**6. Decision Recorded** (`decision_entry.php`)
- Panel member enters decision
- Status: `Under Hearing` → `Decision Pending Approval`

**7. Admin Approves** (`decision_review.php`)
- Admin reviews decision
- Clicks "Approve & Resolve"
- Status: `Decision Pending Approval` → `Resolved`

**8. Citizen Checks** (`citizen_tracking.php`)
- Ahmad enters tracking number
- Sees "Resolved" status
- Views complete timeline
- Downloads decision PDF (if available)

---

## 🔐 Default Permissions

The system requires these user roles:

| Action | Required Role |
|--------|--------------|
| Submit Dispute | Public (no login) |
| Track Dispute | Public (no login) |
| View Disputes | admin, editor, viewer |
| Approve/Reject | admin, editor |
| Assign Jirga | admin, editor |
| Schedule Hearing | admin, editor |
| Record Decision | admin, editor |
| Approve Decision | admin only |
| View Reports | admin, editor, viewer |

---

## 🆘 Common First-Time Issues

### "CNIC not found in system"
**Fix**: Register the person in main system first via `index.php` or `user_form.php`

### "Permission denied"
**Fix**: Log in with admin account

### "Table disputes doesn't exist"
**Fix**: Import `sql/dispute_jirga_schema.sql` again

### "No jirga members available"
**Fix**: Add members via `jirga_panel_manage.php`

### Upload fails
**Fix**: Check `uploads/disputes/` directory exists and is writable

---

## 📊 Sample Data

For testing, the schema includes 3 sample jirga panel members:
- Malik Abdul Qadir (CNIC: 1234567890123)
- Maulana Fazal Rahman (CNIC: 9876543210987)
- Haji Mohammad Ayub (CNIC: 5555555555555)

---

## ✅ Verification Steps

After setup, verify:

1. **Database**: Run this query
   ```sql
   SELECT TABLE_NAME FROM information_schema.TABLES 
   WHERE TABLE_SCHEMA = 'nawarkhel_apps' 
   AND TABLE_NAME LIKE '%dispute%';
   ```
   Should show 7 tables

2. **Permissions**: Run this query
   ```sql
   SELECT * FROM permissions WHERE module = 'disputes';
   ```
   Should show 10 permissions

3. **Panel Members**: Run this query
   ```sql
   SELECT COUNT(*) FROM jirga_panel WHERE is_active = 1;
   ```
   Should show at least 3 members

4. **Test Submit**: Try submitting a dispute and check
   ```sql
   SELECT * FROM disputes ORDER BY id DESC LIMIT 1;
   ```

---

## 🎉 You're Ready!

The Dispute/Jirga Management System is now fully operational.

**Next Steps:**
- Add real jirga panel members
- Train staff on the workflow
- Customize status messages if needed
- Enable email notifications (future)
- Generate PDF decisions (future)

**Need Help?**
- Check `readme/DISPUTE_JIRGA_SYSTEM_GUIDE.md` for detailed documentation
- Review code comments in PHP files
- Check `dispute_audit_logs` table for debugging

---

**Setup Time**: ~5 minutes  
**Status**: ✅ Production Ready  
**Last Updated**: November 13, 2025
