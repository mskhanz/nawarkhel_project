# FPDF Urdu Font Limitation - Important Notice

## ⚠️ Current Status: Urdu Text Not Supported

**Last Updated:** October 15, 2025  
**Issue:** FPDF library cannot render Urdu text properly  
**Impact:** Warning letters with Urdu text will show boxes/placeholders  
**Status:** Using Arial font (English only)

---

## The Problem

### Fatal Error Encountered
```
Fatal error: Uncaught Exception: FPDF error: Unsupported font type: TrueTypeUnicode
```

### Root Cause

FPDF library has **strict font format requirements** and cannot use:
- ❌ TCPDF fonts (TrueTypeUnicode format)
- ❌ DejaVu Sans fonts from TCPDF
- ❌ Most modern UTF-8 fonts
- ❌ Unicode fonts without proper conversion

FPDF only supports:
- ✅ Standard fonts (Arial, Times, Courier, etc.)
- ✅ Custom fonts in **FPDF-specific format** only
- ✅ Fonts generated with FPDF's makefont tool

### Why DejaVu Didn't Work

The DejaVu Sans font files copied from "fpdf old" directory were:
```php
$type='TrueTypeUnicode';  // ← TCPDF format
```

When FPDF tried to output the PDF, it explicitly rejected this format:
```php
// In fpdf.php line 267:
if($type=='TrueTypeUnicode')
    $this->Error('Unsupported font type: TrueTypeUnicode');
```

**Result:** Fatal error, PDF generation fails completely.

---

## Current Solution

### What Was Changed

**File:** `warning_letter_pdf.php`

**Before (Failed):**
```php
// Tried to use DejaVu Sans for Urdu
error_reporting(E_ALL & ~E_WARNING);
@$this->AddFont('dejavusans','','dejavusans.php');
@$this->SetFont('dejavusans','',11);
// Result: Fatal error on Output()
```

**After (Working):**
```php
// Use only Arial (FPDF standard font)
function MultiCellUTF8($w, $h, $txt, $border=0, $align='J', $fill=false) {
    $this->SetFont('Arial','',11);
    $this->MultiCell($w, $h, $txt, $border, $align, $fill);
}
// Result: PDF generates, but Urdu shows as boxes
```

### What This Means

✅ **PDF Generation:** Works perfectly  
✅ **English Text:** Displays correctly  
✅ **No Errors:** Clean execution  
❌ **Urdu Text:** Shows as boxes/question marks/placeholders  
❌ **Arabic Script:** Not rendered  
❌ **RTL Text:** Not supported  

### Example Output

**Input:**
```php
Reason: حاضری میں کمی (Attendance issue)
Description: آپ کی حاضری 60% سے کم ہے
```

**Output in PDF:**
```
Reason: ▢▢▢▢ ▢▢ ▢▢▢ (Attendance issue)
Description: ▢▢ ▢▢ ▢▢▢▢ 60% ▢▢ ▢▢ ▢▢
```
*(Urdu characters appear as empty boxes)*

---

## Long-Term Solutions

### Option 1: Generate FPDF-Compatible Fonts ⭐ Recommended

**How It Works:**
1. Download TTF font file (e.g., Noto Nastaliq Urdu)
2. Use FPDF's makefont tool to convert
3. Copy generated files to fpdf/font/
4. Update code to use new font

**Steps:**

```bash
# 1. Download Urdu font (Noto Nastaliq Urdu)
# Download from: https://fonts.google.com/noto/specimen/Noto+Nastaliq+Urdu

# 2. Use FPDF makefont utility
cd lib/fpdf/makefont
php makefont.php path/to/NotoNastaliqUrdu-Regular.ttf

# 3. Copy generated files to font directory
# Files created: notonastaliqurdu.php, notonastaliqurdu.z
cp notonastaliqurdu.* ../font/

# 4. Update code
```

**Code Changes:**
```php
function MultiCellUTF8($w, $h, $txt, $border=0, $align='J', $fill=false) {
    static $fontAdded = false;
    if (!$fontAdded) {
        $this->AddFont('NotoNastaliq','','notonastaliqurdu.php');
        $fontAdded = true;
    }
    $this->SetFont('NotoNastaliq','',11);
    $this->MultiCell($w, $h, $txt, $border, $align, $fill);
}
```

**Pros:**
- ✅ Works with FPDF
- ✅ Proper Urdu rendering
- ✅ No fatal errors
- ✅ Professional output

**Cons:**
- ⏳ Requires font conversion process
- ⏳ Need makefont dependencies (may require installation)
- ⏳ One-time setup effort

**Resources:**
- FPDF Font Tutorial: http://www.fpdf.org/en/tutorial/tuto7.htm
- Makefont Documentation: http://www.fpdf.org/en/doc/index.php
- Urdu Fonts: https://fonts.google.com/noto/specimen/Noto+Nastaliq+Urdu

---

### Option 2: Migrate to TCPDF Library ⭐⭐ Best Long-Term

**How It Works:**
Replace FPDF with TCPDF library which has native UTF-8/Unicode support.

**Installation:**
```bash
# Download TCPDF
composer require tecnickcom/tcpdf

# Or manual download from:
# https://github.com/tecnickcom/TCPDF
```

**Code Changes:**
```php
// Replace: require_once 'lib/fpdf/fpdf.php';
require_once 'vendor/autoload.php'; // or 'lib/tcpdf/tcpdf.php'

// Replace: class PDF extends FPDF
class PDF extends TCPDF {
    // Most methods are similar, minor API differences
}

// Urdu text works out of the box:
$pdf->SetFont('dejavusans','',11);
$pdf->MultiCell($w, $h, 'حاضری میں کمی', 0, 'L', 0, 1);
```

**Migration Effort:**
- ⏳ Update class inheritance
- ⏳ Adjust method calls (minor API differences)
- ⏳ Test all PDF generation pages
- ⏳ Update margins/positioning (TCPDF uses different defaults)

**Pros:**
- ✅ Native UTF-8/Unicode support
- ✅ Better Urdu/Arabic handling
- ✅ RTL text support built-in
- ✅ More features (bookmarks, watermarks, etc.)
- ✅ Active development/support
- ✅ Works with existing TCPDF fonts

**Cons:**
- ❌ Requires code rewrite
- ❌ Different API (learning curve)
- ❌ Larger library (~5MB vs FPDF's ~200KB)
- ❌ Slightly slower performance

**Affected Files:**
- `warning_letter_pdf.php`
- `generate_pdf.php`
- `view_pdf.php`
- `blood_group_pdf.php`
- `warning_export.php`

---

### Option 3: Use Image-Based Urdu

**How It Works:**
Convert Urdu text to image and embed in PDF.

**Implementation:**
```php
// 1. Generate Urdu text as image
$image = imagecreatetruecolor(400, 50);
$font = 'path/to/NotoNastaliqUrdu.ttf';
imagettftext($image, 14, 0, 10, 30, $color, $font, 'حاضری میں کمی');
imagepng($image, 'temp/urdu_text.png');

// 2. Embed image in PDF
$pdf->Image('temp/urdu_text.png', $x, $y, 100);
```

**Pros:**
- ✅ Works with FPDF
- ✅ Proper Urdu display
- ✅ No font conversion needed

**Cons:**
- ❌ Complex implementation
- ❌ Not selectable text (image only)
- ❌ Larger file sizes
- ❌ Requires GD library with TTF support
- ❌ Position/alignment challenges

---

### Option 4: Use Transliteration

**How It Works:**
Provide Romanized Urdu instead of Arabic script.

**Example:**
```php
// Instead of: حاضری میں کمی
// Use: Haazri mein kami
```

**Pros:**
- ✅ Works with Arial
- ✅ No technical changes needed
- ✅ Readable by some users

**Cons:**
- ❌ Not authentic Urdu
- ❌ Not official/professional
- ❌ May not be acceptable for government use
- ❌ Readability issues for non-English speakers

---

## Recommended Action Plan

### Immediate (Current State) ✅
```
Status: PDF generation works with Arial
Action: Accept that Urdu shows as boxes
Note: Document limitation for users
```

### Short-Term (1-2 weeks) ⭐
```
Priority: HIGH
Task: Generate FPDF-compatible Urdu font
Steps:
  1. Download Noto Nastaliq Urdu TTF
  2. Run FPDF makefont tool
  3. Test font in warning_letter_pdf.php
  4. Deploy if successful
Estimated Time: 2-4 hours
```

### Long-Term (Future) ⭐⭐
```
Priority: MEDIUM
Task: Migrate to TCPDF library
Steps:
  1. Install TCPDF via Composer
  2. Create migration plan
  3. Update one PDF file (proof of concept)
  4. Migrate all PDF generation files
  5. Test thoroughly
Estimated Time: 1-2 days
```

---

## Technical Details

### FPDF Font Format Requirements

**Required Files:**
```
fontname.php    - Font definition (metrics, character widths)
fontname.z      - Compressed font program (optional)
fontname.ctg.z  - Compressed character-to-glyph mapping (optional)
```

**Required Properties in .php file:**
```php
$type = 'TrueType';  // NOT 'TrueTypeUnicode'
$name = 'FontName';
$desc = array(...);  // Font descriptor
$up = -100;          // Underline position
$ut = 50;            // Underline thickness
$cw = array(...);    // Character widths
$enc = 'cp1252';     // Encoding
$uv = array(...);    // Unicode values
$file = 'font.z';    // Font file
$originalsize = 12345;
$size1 = 12345;      // ← MUST be present
$size2 = 67890;      // ← MUST be present
```

### Why TCPDF Fonts Don't Work

**TCPDF Format:**
```php
$type = 'TrueTypeUnicode';  // ← FPDF rejects this
// Missing: size1, size2 properties
// Different: $desc structure
// Different: $cw array format
```

**FPDF's Check (fpdf.php:267):**
```php
if($type=='TrueTypeUnicode')
    $this->Error('Unsupported font type: TrueTypeUnicode');
```

**Result:** Hard stop, no workarounds possible.

---

## Testing After Font Implementation

### Test Case 1: English Only
```php
$reason = "Attendance issue";
$description = "Your attendance is below 60%";
```
**Expected:** ✅ Displays correctly

### Test Case 2: Urdu Only
```php
$reason = "حاضری میں کمی";
$description = "آپ کی حاضری 60% سے کم ہے";
```
**Current:** ❌ Shows as boxes  
**After Fix:** ✅ Should display Urdu text

### Test Case 3: Mixed Content
```php
$reason = "Attendance - حاضری میں کمی";
$description = "Your attendance آپ کی حاضری is below 60%";
```
**Current:** ❌ Only English visible  
**After Fix:** ✅ Both English and Urdu visible

### Test Case 4: Special Characters
```php
$reason = "Warning #123 حاضری";
$description = "Date: 15/10/2025 - مسئلہ";
```
**After Fix:** ✅ Numbers, symbols, and Urdu all visible

---

## FAQ

**Q: Can we use warning suppression to make TCPDF fonts work?**  
A: No. FPDF explicitly checks the font type and throws a fatal error. Suppression won't help.

**Q: Can we modify fpdf.php to accept TrueTypeUnicode?**  
A: Not recommended. The entire font handling logic is different. Would require extensive library modifications.

**Q: Why not just find "proper FPDF fonts" online?**  
A: FPDF-compatible UTF-8 fonts are rare. Most UTF-8 fonts online are TrueType/OpenType for general use, not FPDF-formatted. Easier to generate your own.

**Q: Will this affect other PDF pages?**  
A: Any page using FPDF with non-ASCII characters will have same limitation:
- `generate_pdf.php` - Person details (if Urdu in fields)
- `view_pdf.php` - Same issue
- `blood_group_pdf.php` - Same issue
- `warning_export.php` - Same issue

**Q: Is TCPDF migration worth it?**  
A: YES, if you need proper multilingual support. TCPDF is industry standard for UTF-8 PDFs in PHP.

**Q: Can we use both FPDF and TCPDF?**  
A: Yes, use FPDF for simple English PDFs, TCPDF for Urdu/multilingual. However, maintaining two libraries adds complexity.

---

## Summary

### Current State (October 15, 2025)

| Feature | Status | Note |
|---------|--------|------|
| PDF Generation | ✅ Working | Using Arial font |
| English Text | ✅ Working | Displays correctly |
| Numbers/Symbols | ✅ Working | Displays correctly |
| Urdu Text | ❌ Not Working | Shows as boxes |
| Arabic Script | ❌ Not Working | Shows as boxes |
| RTL Text | ❌ Not Working | Not supported |

### Path Forward

1. **Immediate:** Accept limitation, document for users
2. **Short-term:** Generate FPDF-compatible Urdu font (2-4 hours)
3. **Long-term:** Consider TCPDF migration (1-2 days)

### Files Documentation

- `warning_letter_pdf.php` - Simplified to use Arial only
- `FPDF_URDU_LIMITATION.md` - This file (complete documentation)
- `FIX_FONT_SIZE1_WARNING.md` - Previous attempt documentation

---

## Contact & Support

For questions or implementation help:
1. Refer to FPDF documentation: http://www.fpdf.org
2. TCPDF documentation: https://tcpdf.org
3. Urdu fonts: https://fonts.google.com/noto/specimen/Noto+Nastaliq+Urdu

**Remember:** This is not a bug, it's a library limitation. FPDF was designed primarily for Western languages. For proper multilingual support, TCPDF or similar libraries are required.

---

*Last Updated: October 15, 2025*  
*Warning Letter System - Nawarkhel Project*
