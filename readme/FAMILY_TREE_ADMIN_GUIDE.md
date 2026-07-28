# Family Tree Admin Viewer - Quick Guide

## Overview
The Family Tree Admin Viewer is a comprehensive tool for administrators to view, generate, and manage the complete Nawarkhel family tree from the database.

## Access
**URL:** `family_tree_admin.php`

**Permission Required:** Admin role only

**Navigation:**
- Dashboard → "Family Tree" button
- Management Menu → Family Tree Viewer

---

## Features

### 1. **Statistics Dashboard**
View key metrics at a glance:
- Total relationship records processed
- Unique individuals (no duplicates)
- Root ancestors connected
- Name overlap percentage

### 2. **Three Viewing Tabs**

#### Tab 1: Family Tree Structure
- Complete hierarchical tree visualization
- Real-time search by name or CNIC
- Color-coded tree levels:
  - 👑 Root (red) - Common ancestor
  - Branch nodes (blue) - Main family heads
  - Leaf nodes (black) - Descendants
  - CNIC badges (green) - Verification numbers

#### Tab 2: Common Names
- Display of most common first names
- Shows top 40% of names (308 names)
- These names are shared by 69.9% of individuals
- Visual badge display for quick overview

#### Tab 3: All Individuals Registry
- Sortable table of all 1,540 unique individuals
- Columns: ID, Name, CNIC, Village, Children Count, Parents Count
- Real-time search functionality
- No duplicates - each person appears once

### 3. **Action Buttons**

**Regenerate Tree**
- Rebuilds family tree from current database
- Updates all relationships
- Confirms before execution

**Download JSON**
- Machine-readable format
- Complete data export
- Includes all relationships and metadata

**Download Text View**
- ASCII art tree visualization
- 1,549 lines of complete structure
- Suitable for printing

**View Full Visualization**
- Opens enhanced HTML visualization
- Interactive web interface
- Better for presentations

**Print**
- Print-friendly format
- Removes navigation elements
- Optimized for paper

### 4. **Search Functionality**
- **Tree Search:** Highlights matching lines in family tree
- **Individual Search:** Filters table rows instantly
- Case-insensitive matching
- Search by name, CNIC, or village

---

## How to Use

### First Time Setup
1. Navigate to Family Tree Admin page
2. Click "Generate Family Tree Now" button
3. Wait for generation to complete (processes 3,223 records)
4. View the unified tree structure

### Viewing the Tree
1. Use the "Family Tree" tab to see hierarchical structure
2. Search for specific individuals using search box
3. Scroll through tree levels to explore relationships
4. CNIC numbers help verify individual identity

### Exploring Data
1. Switch to "Common Names" tab to see naming patterns
2. View "All Individuals" tab for complete registry
3. Export data using download buttons
4. Print for offline reference

### Updating the Tree
1. Click "Regenerate Tree" when database changes
2. Confirm the action
3. New tree reflects latest database state
4. All cached files are updated

---

## Technical Details

### Database Source
- **Table:** relatives
- **Database:** apps_nawarkhel
- **Records:** 3,223 relationship entries
- **Output:** 1,540 unique individuals

### Generation Algorithm
1. Extract all relatives data with person details
2. Create unique individual registry (remove duplicates)
3. Parse generation-based relationships (2nd-9th generation)
4. Build parent-child connections
5. Create super-root to unify all branches
6. Export to multiple formats

### File Outputs
- `unified_family_tree.json` - Complete data (JSON)
- `family_tree_view.txt` - Tree visualization (TEXT)
- `family_tree_visualization.html` - Interactive web view (HTML)

### Performance
- Generation time: ~5-10 seconds
- Page load: Instant (cached data)
- Search: Real-time (client-side)
- Memory efficient using pagination

---

## Use Cases

### 1. Genealogy Research
- Trace family lineages
- Verify relationships
- Identify common ancestors
- Document family history

### 2. Data Verification
- Check for duplicate entries
- Validate CNIC numbers
- Confirm village associations
- Review relationship accuracy

### 3. Statistical Analysis
- Analyze naming patterns
- Study family branch sizes
- Calculate generation depths
- Identify most common surnames

### 4. Reports & Documentation
- Generate family reports
- Export for external use
- Print family charts
- Share with stakeholders

---

## Troubleshooting

### "No Family Tree Data Available"
**Solution:** Click "Generate Family Tree Now" to create initial tree

### "Failed to generate family tree"
**Possible causes:**
- Database connection issue
- PHP execution timeout
- Insufficient permissions
**Solution:** Check database configuration in config.php

### Tree not updating after database changes
**Solution:** Click "Regenerate Tree" to refresh data

### Search not working
**Solution:** Ensure JavaScript is enabled in browser

---

## Best Practices

1. **Regular Updates:** Regenerate tree monthly or after bulk data imports
2. **Backup:** Download JSON files as backup before regeneration
3. **Verification:** Cross-check CNIC numbers for accuracy
4. **Documentation:** Export to PDF for archival purposes
5. **Performance:** Clear browser cache if page loads slowly

---

## Security

- ✅ Admin-only access (role-based)
- ✅ Session-based authentication
- ✅ SQL injection protection (PDO prepared statements)
- ✅ XSS prevention (htmlspecialchars on output)
- ✅ File permission checks

---

## Statistics Overview

```
┌─────────────────────────────────────────────┐
│ Total Relationship Records:           3,223 │
│ Unique Individuals:                   1,540 │
│ Root Ancestors:                       1,055 │
│ Name Overlap:                         69.9% │
│ Common Names (Top 40%):                 308 │
│ Tree Structure:           SINGLE UNIFIED    │
└─────────────────────────────────────────────┘
```

---

## Future Enhancements

Potential features for future versions:
- Interactive tree diagram with drag/zoom
- Export to PDF format
- Family tree comparison tool
- Relationship path finder
- Photo integration from person records
- Generation statistics by village
- Spouse relationship tracking
- Timeline view by birth dates

---

**Page Created:** February 10, 2026  
**Last Updated:** February 10, 2026  
**Version:** 1.0
