# UX1A Revision vs Digital Version Terminology Report

## Overview
During the External ISO Audit, terminology confusion was noted where the interface showed the official document "Revision" (e.g. `Rev.01`) alongside the digital lifecycle version (e.g. `v3`) without sufficient contextual distinction. While both numbers are correct, the lack of labeling distinction caused potential confusion.

This sprint strictly addresses this UI ambiguity by renaming column headers and detail page panels to distinguish the official **Revision** from the **Digital Version** (internal Library-ISO lifecycle) and adding clarifying tooltips and descriptions.

---

## Files Modified

1. **Documents List View**
   - **File:** [index.blade.php](file:///c:/laragon/www/Library-ISO/resources/views/documents/index.blade.php)
   - **Changes:**
     - Header `Revisi` → `Revision`
     - Header `Status Terbaru` → `Digital Version`

2. **Department Documents List View**
   - **File:** [show.blade.php](file:///c:/laragon/www/Library-ISO/resources/views/departments/show.blade.php)
   - **Changes:**
     - Header `Revisi` → `Revision`
     - Header `Status Terbaru` → `Digital Version`

3. **Document Detail Page View**
   - **File:** [show.blade.php](file:///c:/laragon/www/Library-ISO/resources/views/documents/show.blade.php)
   - **Changes:**
     - Active Version Panel label: `Current Version` → `Digital Version`
     - Added info icon (`material-symbols-outlined`) with a native HTML `title` tooltip containing:
       `Digital Version represents the internal Library-ISO document lifecycle (drafts, rejections, approvals, and uploads).`
       `It is different from the official Revision Number printed inside the controlled document.`
     - Added secondary description `Internal Library-ISO lifecycle.` in small muted gray text under the version badge value.
     - Added secondary description `Official document revision.` in small muted gray text below the `Revision Number` value in the Document Information sidebar card.

---

## Integrity Confirmations

- **Database Integrity:** No migrations, database schemas, or database tables were changed.
- **Business Logic Integrity:** No controllers, models, routes, authorization rules, or approval workflow code was modified. The version and revision numbering systems remain fully functional and unchanged.

---

## Visual Verification and Screenshots

Below are the screenshots captured from the live application running locally showing the updated interface:

### 1. Documents List
Renamed columns to clearly show the distinction between Revision and Digital Version.
![Documents List](C:\Users\ppic2\.gemini\antigravity\brain\76f8d47e-f348-4128-805a-6808193bec1c\artifacts\documents_list.png)

### 2. Department Document Listing
Renamed columns applied consistently to department-specific lists.
![Department Documents](C:\Users\ppic2\.gemini\antigravity\brain\76f8d47e-f348-4128-805a-6808193bec1c\artifacts\department_documents.png)

### 3. Document Details
Active Version Panel shows "Digital Version" with secondary explanation. Sidebar contains "Revision Number" with "Official document revision" explanation.
![Document Details](C:\Users\ppic2\.gemini\antigravity\brain\76f8d47e-f348-4128-805a-6808193bec1c\artifacts\document_details.png)

### 4. Interactive Info Tooltip
Hovering over the info icon adjacent to "Digital Version" presents the explanatory tooltip.
![Tooltip Hover](C:\Users\ppic2\.gemini\antigravity\brain\76f8d47e-f348-4128-805a-6808193bec1c\artifacts\tooltip_hover.png)
