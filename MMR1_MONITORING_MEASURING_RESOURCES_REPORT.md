# MMR-1: Monitoring & Measuring Resources (ISO 9001:2015 Clause 7.1.5) Report

## Overview
This module replaces the legacy Microsoft Excel-based calibration register with a lightweight, clean, web-based register built directly into the Library-ISO system. The primary purpose is to address the external audit Minor Nonconformity regarding ISO 9001:2015 Clause 7.1.5 (Monitoring & Measuring Resources).

### Success Criteria
1. **Instant Visibility**: MR, QC, and Purchasing can immediately view expired/due calibration items.
2. **Simplified Operational Flow**: Easily identify overdue assets, remaining days, and responsible PICs under a single operational grid, reducing manual tracking overhead.
3. **No Over-engineering**: Zero workflow automations, zero uploads, and zero complex history logs in Phase 1 to guarantee simplicity and fast performance.

---

## Files Created & Modified

### New Database Migration
- [2026_07_09_000001_create_measurement_assets_table.php](file:///c:/laragon/www/Library-ISO/database/migrations/2026_07_09_000001_create_measurement_assets_table.php)

### New Eloquent Model
- [MeasurementAsset.php](file:///c:/laragon/www/Library-ISO/app/Models/MeasurementAsset.php)

### New Controller
- [MeasurementAssetController.php](file:///c:/laragon/www/Library-ISO/app/Http/Controllers/MeasurementAssetController.php)

### Route Changes
- [web.php](file:///c:/laragon/www/Library-ISO/routes/web.php) — Nested MMR resource routes under the `auth` middleware group.

### Sidebar Link
- [iso.blade.php](file:///c:/laragon/www/Library-ISO/resources/views/layouts/iso.blade.php) — Created a standalone **MEASUREMENT** sidebar navigation group.

### Frontend Views
- [index.blade.php](file:///c:/laragon/www/Library-ISO/resources/views/measurement-assets/index.blade.php) — Master Register with search, status/department filters, overall KPI statistics cards, and color-coded remaining days indicators.
- [create.blade.php](file:///c:/laragon/www/Library-ISO/resources/views/measurement-assets/create.blade.php) — Asset creation form.
- [edit.blade.php](file:///c:/laragon/www/Library-ISO/resources/views/measurement-assets/edit.blade.php) — Edit form with `asset_code` locked as read-only.
- [show.blade.php](file:///c:/laragon/www/Library-ISO/resources/views/measurement-assets/show.blade.php) — Organized detail page showing all fields and calibration details.

### Testing Suite
- [MeasurementAssetTest.php](file:///c:/laragon/www/Library-ISO/tests/Feature/MeasurementAssetTest.php) — Comprehensive feature test suite written in Pest.

---

## Database Schema (`measurement_assets`)

| Column Name | Type | Key | Description / Rules |
| :--- | :--- | :--- | :--- |
| `id` | bigint | Primary | Unique identifier |
| `asset_code` | string | Unique | Permanent asset identifier (Read-only after creation) |
| `equipment_name` | string | | Human-readable name of the equipment |
| `equipment_category` | string | | Category: `Dimensional`, `Pressure`, `Temperature`, `Mass`, `Chemical`, `Viscosity`, `Electrical`, `Hardness`, `Other` |
| `equipment_type` | string | | Type: `Master Reference`, `Working Equipment`, `Reference Standard`, `Inspection Equipment` |
| `department_id` | foreignId | FK | Belongs to `departments` table (nullable, null on delete) |
| `owner_id` | foreignId | FK | PIC / Responsible Person; belongs to `users` table (nullable, null on delete) |
| `location` | string | | Storage or placement location |
| `provider` | string | | Third-party calibration service provider |
| `calibration_method`| string | | Method: `External Calibration`, `Internal Verification`, `Reference Comparison`, `Functional Check`, `Visual Inspection` |
| `calibration_interval_months` | integer | | Default `12` months |
| `last_calibration_date` | date | | Date calibration was last executed |
| `next_calibration_date` | date | | Scheduled next calibration date |
| `certificate_number` | string | | Reference number of calibration certificate |
| `status` | string | | Status: `Active` (Default), `Under Calibration`, `Inactive`, `Retired` |
| `remarks` | text | | Remarks or notes |
| `created_at` / `updated_at` | timestamps | | Laravel creation and update logs |

---

## Verification Results

### Automated Feature Tests
We created a Pest test suite checking guest redirects, CRUD operations, searching by code/name, filtering by department/status, next calibration date sorting ASC (nulls last), remaining days accession calculations, and read-only code validation.
All 12 feature tests passed successfully (59 assertions, 1.09 seconds):

```bash
PASS  Tests\Feature\MeasurementAssetTest
✓ guest is redirected to login for measurement assets                                                          0.48s  
✓ authenticated user can view index page with default Active filter                                            0.05s  
✓ authenticated user can filter index page by status or department                                             0.03s  
✓ authenticated user can search by asset code or equipment name                                                0.03s  
✓ index sorting defaults to next_calibration_date ASC with nulls last                                          0.03s  
✓ authenticated user can view create form                                                                      0.03s  
✓ authenticated user can store a new asset                                                                     0.03s  
✓ authenticated user can view asset detail page                                                                0.03s  
✓ authenticated user can view edit form                                                                        0.03s  
✓ authenticated user can update asset but asset_code is ignored                                                0.02s  
✓ authenticated user can delete an asset                                                                       0.02s  
✓ remaining days status accessors calculate correctly                                                          0.02s  

Tests:    12 passed (59 assertions)
Duration: 1.09s
```

### Manual Verification Walkthrough
1. **Active Filter Check**: Accessing `/measurement-assets` defaults status filter to "Active".
2. **Asset Creation**: We successfully added `EQ-QA-001` (Digital Caliper, Active status, next cal in 327 days).
3. **Under Calibration & Search**: We added `EQ-QA-002` (Micrometer, Under Calibration).
   - Changing status filter to "All" displayed both.
   - Searching "Micrometer" dynamically isolated `EQ-QA-002`.
   - Remaining Days badge displayed `🟢 327 hari` for the Caliper, indicating a correct accessor calculation.

---

## Verification Screenshots & Recording

### Master Register with Active Asset
Below shows the Master Register index page containing KPI statistics cards (Total, Overdue, Due Soon, Under Calibration) and a list of active equipment:
![Master Register Active Asset](C:\Users\ppic2\.gemini\antigravity\brain\9e955c42-b9da-4550-9d61-74bc7edc0c73\active_asset_list_1783589414219.png)

### Filtered Register View
Below shows search and filter results after querying for "Micrometer" under "All" statuses:
![Filtered Search Register](C:\Users\ppic2\.gemini\antigravity\brain\9e955c42-b9da-4550-9d61-74bc7edc0c73\search_filter_results_1783589464745.png)

### Recording of Completed Workflow
Here is a recording of the user flow starting from login, navigating the sidebar, creating assets, and utilizing filters:
![Workflow Recording](C:\Users\ppic2\.gemini\antigravity\brain\9e955c42-b9da-4550-9d61-74bc7edc0c73\mmr_workflow_v2_1783589338526.webp)

---

## Known Limitations (Phase 1)
- **Single Calibration Record**: Tracks current state only; does not log historical calibration records.
- **No Document Uploads**: Calibration certificates, quotations, or purchase orders cannot be uploaded.
- **No Email Reminders / Alerts**: MR must manually check this page for upcoming calibrations.

---

## Future Roadmap (MMR-2 to MMR-6)
- **MMR-2**: Add Calibration History tracking, certificate attachments, and PDF/photo uploads.
- **MMR-3**: Build executive dashboards and automated email reminders/notifications.
- **MMR-4**: Integrate assets with the QMS Internal Audit module.
- **MMR-5**: Integrate with Corrective and Preventive Actions (CAPA) module.
- **MMR-6**: Add Management Review integration dashboard.
