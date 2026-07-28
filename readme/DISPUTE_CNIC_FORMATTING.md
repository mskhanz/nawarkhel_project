# CNIC Formatting Enhancement

## Overview
Added automatic CNIC formatting with dashes in both `dispute_submit.php` and `citizen_tracking.php` to improve user experience and maintain the standard Pakistani CNIC format: **XXXXX-XXXXXXX-X**

## Changes Made

### 1. **dispute_submit.php**

#### Input Field Updates
- **Format**: Changed from 13 digits to formatted input with dashes
- **Placeholder**: Changed from `"Enter your CNIC (13 digits)"` to `"XXXXX-XXXXXXX-X"`
- **Max Length**: Increased from 13 to 15 characters (to accommodate dashes)
- **Hidden Field**: Added `cnic_raw` to store the unformatted CNIC value

#### JavaScript Enhancements
- **Auto-formatting**: As user types, automatically adds dashes at positions 5 and 12
- **Real-time Validation**: Formats input on-the-fly (e.g., typing "3520187654321" becomes "35201-8765432-1")
- **Auto-search**: Triggers search automatically when 13 digits are entered
- **Form Submission**: Removes dashes before submitting to ensure database compatibility

#### Backend Processing
- **CNIC Cleaning**: Added `preg_replace('/\D/', '', $cnic)` to remove all non-digit characters
- **Database Query**: Uses cleaned CNIC (without dashes) for database operations
- **Backward Compatible**: Works with both formatted and unformatted CNIC inputs

---

### 2. **citizen_tracking.php**

#### PHP Function Addition
```php
function formatCNIC($cnic) {
    if (empty($cnic)) return '';
    $cleaned = preg_replace('/\D/', '', $cnic);
    if (strlen($cleaned) === 13) {
        return substr($cleaned, 0, 5) . '-' . substr($cleaned, 5, 7) . '-' . substr($cleaned, 12, 1);
    }
    return $cnic;
}
```

#### Input Field Updates
- **Format**: Changed to accept formatted input with dashes
- **Placeholder**: Changed to `"XXXXX-XXXXXXX-X"`
- **Max Length**: Increased from 13 to 15 characters
- **Display**: Input field shows formatted CNIC if previously searched

#### Display Updates
- **Complainant CNIC**: Now displays with dashes using `formatCNIC()` function
- **Format**: Changed from `1234567890123` to `12345-6789012-3`

#### JavaScript Enhancements
- **Auto-formatting**: Real-time dash insertion as user types
- **Form Validation**: Validates 13-digit CNIC before submission
- **Auto-cleanup**: Removes dashes before form submission for database compatibility

#### Backend Processing
- **Search by CNIC**: Added `preg_replace('/\D/', '', $searchValue)` to clean input
- **Database Query**: Uses cleaned CNIC for accurate search results
- **Display**: Uses `formatCNIC()` to show properly formatted CNIC

---

## User Experience Improvements

### Before
- **Input**: User types `3520187654321` (no visual formatting)
- **Display**: Shows `3520187654321` (hard to read)
- **Validation**: Required exact 13 digits without dashes

### After
- **Input**: User types `3520187654321` → automatically formatted to `35201-8765432-1`
- **Display**: Shows `35201-8765432-1` (easy to read and verify)
- **Validation**: Accepts both formats, auto-cleans for database

---

## Technical Details

### Format Pattern
```
XXXXX-XXXXXXX-X
  5  -   7   -1
```
- **First 5 digits**: Area code
- **Next 7 digits**: Serial number
- **Last 1 digit**: Check digit

### JavaScript Formatting Function
```javascript
function formatCNIC(value) {
    const cleaned = value.replace(/\D/g, '');
    if (cleaned.length <= 5) {
        return cleaned;
    } else if (cleaned.length <= 12) {
        return cleaned.slice(0, 5) + '-' + cleaned.slice(5);
    } else {
        return cleaned.slice(0, 5) + '-' + cleaned.slice(5, 12) + '-' + cleaned.slice(12, 13);
    }
}
```

### PHP Cleaning Function
```php
$cnicClean = preg_replace('/\D/', '', $cnic);
```
- Removes all non-digit characters (dashes, spaces, etc.)
- Ensures compatibility with existing database records
- Allows flexible input from users

---

## Database Compatibility

### Storage Format
- **Database**: Stores CNIC as 13 digits without dashes (e.g., `3520187654321`)
- **Display**: Shows CNIC with dashes (e.g., `35201-8765432-1`)
- **Input**: Accepts both formats, automatically cleans before storage

### Query Processing
```php
// User input: "35201-8765432-1" or "3520187654321"
$cnicClean = preg_replace('/\D/', '', $_POST['cnic']); // Results in: "3520187654321"
$stmt = $pdo->prepare("SELECT * FROM persons WHERE cnic = ?");
$stmt->execute([$cnicClean]);
```

---

## Testing Recommendations

### Test Cases

1. **Format Test**
   - Input: `3520187654321`
   - Expected: Displays as `35201-8765432-1`

2. **Copy-Paste Test**
   - Input: Paste `35201-8765432-1` (with dashes)
   - Expected: Accepted and processed correctly

3. **Partial Entry Test**
   - Input: Type `35201`
   - Expected: Shows `35201` (no dash yet)
   - Input: Type `352018`
   - Expected: Shows `35201-8` (first dash added)

4. **Search Test**
   - Input: `35201-8765432-1` in tracking form
   - Expected: Finds matching records

5. **Backward Compatibility Test**
   - Input: `3520187654321` (without dashes)
   - Expected: Still works, gets formatted automatically

---

## Benefits

✅ **Improved Readability**: CNIC displayed in standard Pakistani format
✅ **Better UX**: Auto-formatting reduces user typing effort
✅ **Error Prevention**: Visual formatting helps users verify CNIC accuracy
✅ **Flexibility**: Accepts both formatted and unformatted input
✅ **Backward Compatible**: Works with existing database records
✅ **Consistent Display**: All CNICs shown uniformly across the system

---

## Files Modified

1. **dispute_submit.php**
   - Updated CNIC input field (lines ~157-168)
   - Enhanced JavaScript formatting (lines ~232-308)
   - Added backend CNIC cleaning (line ~20)

2. **citizen_tracking.php**
   - Added `formatCNIC()` PHP function (lines ~16-23)
   - Updated CNIC input field (lines ~126-135)
   - Updated CNIC display (line ~195)
   - Added JavaScript formatting (lines ~337-380)
   - Enhanced backend processing (line ~48)

---

## Future Enhancements

### Potential Improvements
1. **CNIC Validation**: Add checksum validation for Pakistani CNICs
2. **Date Extraction**: Parse birth date from CNIC (digits 7-12)
3. **Gender Detection**: Determine gender from last digit (odd=male, even=female)
4. **Area Code Lookup**: Show region name based on first 5 digits
5. **Smart Autocomplete**: Suggest previously used CNICs (with privacy considerations)

### Example: Birth Date Extraction
```php
function extractBirthDateFromCNIC($cnic) {
    $cleaned = preg_replace('/\D/', '', $cnic);
    if (strlen($cleaned) === 13) {
        $dateStr = substr($cleaned, 6, 6); // Positions 7-12
        return date('Y-m-d', strtotime($dateStr));
    }
    return null;
}
```

---

## Conclusion

The CNIC formatting enhancement provides a more professional and user-friendly interface for citizens submitting and tracking disputes. The implementation is backward compatible, flexible, and follows the standard Pakistani CNIC format conventions.
