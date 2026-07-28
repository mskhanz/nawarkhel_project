# Warning System Setup Instructions

## Database Setup

1. **Run the SQL schema** to create required tables:
   - Open phpMyAdmin or MySQL command line
   - Navigate to your database
   - Execute the SQL file: `sql/warning_system_schema.sql`
   
   This will create:
   - `violation_types` table (with sample data)
   - `warnings` table
   - `actions` table with foreign key relationships

## File Upload Directory

2. **Create upload directory** for action attachments:
   ```
   mkdir uploads/actions
   ```
   
   Set proper permissions (Windows):
   - Right-click folder → Properties → Security
   - Give IIS/Apache user write permissions
   
   OR via command line:
   ```powershell
   New-Item -Path "uploads/actions" -ItemType Directory -Force
   ```

## Files Created

### Core Warning System Files:
1. **warning_letter.php** - Issue new warning letters
2. **warning_letter_pdf.php** - Generate PDF warning letters
3. **warnings_list.php** - View and manage all warnings
4. **warning_action.php** - Record actions taken on warnings
5. **warning_edit.php** - Edit existing warnings
6. **warnings_report.php** - Analytics and reports with Chart.js
7. **warning_export.php** - Export warnings to PDF/Excel/CSV

### Database Schema:
- **sql/warning_system_schema.sql** - Complete database structure

### Menu Integration:
- **header.php** - Added "Warnings" dropdown menu

## Features Overview

### 1. Warning Letter Page (warning_letter.php)
- Select person from dropdown
- Choose violation type
- Set severity level (Minor, Major, Final Warning)
- Add detailed description
- Preview PDF before saving
- Auto-generate formal warning letter

### 2. Warnings List (warnings_list.php)
- Filter by person, violation type, severity, date range
- View action count for each warning
- Edit/Delete warnings
- Download PDF copy
- "Take Action" button
- Responsive card-based layout

### 3. Action Tracking (warning_action.php)
- Record corrective actions
- Upload supporting documents (PDF, images, docs)
- Set action status (Pending/In Progress/Completed)
- View action timeline
- Track follow-up dates

### 4. Warning Reports (warnings_report.php)
- Monthly trend charts
- Severity distribution (pie chart)
- Violation type breakdown (bar chart)
- Statistical summaries
- Export to PDF/Excel/CSV
- Print-friendly layout

### 5. Edit Warning (warning_edit.php)
- Modify existing warnings
- Update all fields
- Maintain data integrity

## Access Control

**Required Roles:**
- Admin: Full access to all features
- Editor: Can issue, view, and manage warnings
- Viewer: No access to warning system

## How to Use

### Issue a Warning:
1. Navigate to Warnings → Issue Warning
2. Select the person receiving the warning
3. Choose violation type and severity
4. Enter detailed description
5. Click "Preview PDF" to review
6. Click "Save & Download" to finalize

### Take Action on Warning:
1. Go to Warnings → View All Warnings
2. Click "Take Action" on any warning
3. Enter action description
4. Upload supporting documents (optional)
5. Set status and follow-up date
6. Save action

### View Reports:
1. Navigate to Warnings → Warning Reports
2. Select year to view statistics
3. View interactive charts
4. Export data using the dropdown
5. Print reports for meetings

## Customization

### Add More Violation Types:
Edit `violation_types` table or add via SQL:
```sql
INSERT INTO violation_types (title, description) 
VALUES ('New Violation', 'Description here');
```

### Modify PDF Template:
Edit `warning_letter_pdf.php` to customize:
- Header/footer
- Colors and styling
- Text content
- Layout

### Add More Severity Levels:
1. Update dropdown options in forms
2. Modify chart colors in `warnings_report.php`
3. Update badge colors in `warnings_list.php`

## Troubleshooting

**Problem:** File upload fails
- **Solution:** Check uploads/actions/ directory exists and has write permissions

**Problem:** PDF doesn't download
- **Solution:** Ensure FPDF library is in lib/fpdf/ directory

**Problem:** Charts don't display
- **Solution:** Check internet connection (Chart.js loads from CDN)

**Problem:** Person dropdown is empty
- **Solution:** Ensure persons table has data

**Problem:** SQL errors on installation
- **Solution:** Run schema in correct order, check for existing tables

## Testing Checklist

- [ ] Run SQL schema successfully
- [ ] Create uploads/actions directory
- [ ] Access warning_letter.php page
- [ ] Issue a test warning
- [ ] Download warning PDF
- [ ] View warnings list with filters
- [ ] Take action on a warning
- [ ] Upload a test file
- [ ] View warning reports
- [ ] Export data (PDF/Excel/CSV)
- [ ] Edit an existing warning
- [ ] Delete a warning
- [ ] Check menu integration

## Notes

- All pages include role-based access control
- Foreign key relationships ensure data integrity
- PDF generation uses existing FPDF library
- Bootstrap 5 styling matches existing project theme
- PHP 7.4+ compatible
- Prepared statements prevent SQL injection
- File upload validation prevents malicious files
