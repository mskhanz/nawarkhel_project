# Funding Submission Type Feature

## Overview
The community funding submission form now allows users to submit contributions either for themselves or on behalf of another person.

## Database Changes
**File:** `sql/add_submission_type_fields.sql`

Added three new columns to `general_funding` table:
- `submission_type` ENUM('self', 'on_behalf') - Default: 'self'
- `submitter_name` VARCHAR(255) - Name of person submitting on behalf (NULL if self)
- `submitter_contact` VARCHAR(20) - Contact number of submitter (NULL if self)

## User Interface Changes

### Community Funding Form (community_funding.php)
**Location:** After contributor information, before funding purpose selection

**Features:**
1. **Radio Button Selection:**
   - "For Self" - User is contributing for themselves
   - "On Behalf Of" - User is submitting for someone else

2. **Conditional Fields (shown when "On Behalf Of" is selected):**
   - Information alert showing who the contribution is for
   - "Your Name" field - Name of person submitting
   - "Your Contact Number" field - Contact of person submitting

3. **JavaScript Functionality:**
   - Automatically shows/hides conditional fields based on radio selection
   - Dynamically adds/removes 'required' attribute on fields
   - Validates submission before allowing form submit

### Admin Review Page (funding_admin.php)

**Table Display:**
- Contributor column now shows a yellow "Submitted On Behalf" badge
- Displays submitter name and contact below the badge
- Only visible when submission_type is 'on_behalf'

**Approval/Rejection Modals:**
- Both modals show submission type with badge
- Display submitter name and contact when applicable
- Helps admin verify the legitimacy of the contribution

**CSV Export:**
- Added three new columns:
  - "Submission Type" (Self/On Behalf)
  - "Submitter Name" (N/A if self)
  - "Submitter Contact" (N/A if self)

## Validation Rules

### Client-Side (JavaScript):
- When "On Behalf Of" is selected, name and contact fields become required
- When "For Self" is selected, fields are hidden and not required

### Server-Side (PHP):
- If submission_type is 'on_behalf':
  - submitter_name must not be empty
  - submitter_contact must not be empty
- Returns error message if validation fails

## Use Cases

### Scenario 1: Self Contribution
1. User verifies their CNIC
2. Selects "For Self" radio button (default)
3. Fills out funding details (purpose, amount, payment)
4. Submits contribution directly

### Scenario 2: On Behalf Contribution
1. Family member/friend verifies contributor's CNIC
2. Selects "On Behalf Of" radio button
3. System shows alert: "Submitting on behalf of: [Name] (CNIC: [Number])"
4. Enters their own name and contact number
5. Fills out funding details
6. Submits contribution with submitter information

## Benefits

### For Users:
- Flexibility to help others contribute remotely
- Family members can help elderly or those unable to access internet
- Friends can assist with documentation and submission

### For Admins:
- Clear visibility of who actually submitted the form
- Contact information for verification if needed
- Helps detect potential fraud or duplicate submissions
- Better tracking and accountability

## Technical Notes

- Default submission type is 'self' for backward compatibility
- Existing records without submission_type are treated as 'self'
- Badge color uses Bootstrap's warning (yellow) for visibility
- Icon: `bi-person-plus` to represent "on behalf of"
- All changes logged in user_logs with full activity description

---

**Implementation Date:** February 9, 2026  
**Database Migration:** sql/add_submission_type_fields.sql  
**Modified Files:** 
- community_funding.php
- funding_admin.php
