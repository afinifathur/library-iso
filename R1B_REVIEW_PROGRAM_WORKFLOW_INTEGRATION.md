# PHASE R1B — Review Program Workflow Integration

This document outlines the architectural changes, database updates, workflow logic, diagrams, and verification results for the completed **Phase R1B — Review Program Workflow Integration** sprint.

---

## 1. Files Modified & Created

*   **`database/migrations/2026_07_07_090310_add_last_review_date_to_documents_table.php`** [NEW]
*   **`app/Models/Document.php`** [MODIFY]
*   **`app/Models/DocumentVersion.php`** [MODIFY]
*   **`app/Http/Controllers/ReviewController.php`** [MODIFY]
*   **`app/Http/Controllers/DocumentController.php`** [MODIFY]
*   **`tests/Feature/ReviewProgramIntegrationTest.php`** [NEW]

---

## 2. Database Changes & Migration

### Added Database Fields

| Table | Column | Type | Nullable | Comment |
| :--- | :--- | :--- | :--- | :--- |
| `documents` | `last_review_date` | `timestamp` | `Yes` | Latest completed periodic review date. |

### Migration Schema Definition

```php
Schema::table('documents', function (Blueprint $table) {
    $table->timestamp('last_review_date')
        ->nullable()
        ->comment('Latest completed periodic review date.');
});
```

---

## 3. Before vs After Workflow Diagram

### Before (Vulnerable Loop)
```
[Review Program] -> Click "Needs Revision" -> [Edit Metadata Modal] -> Change "Next Review Date" -> Saved -> [Review Date Reset without Revision Draft]
```

### After (Compliance Loop)
```
[Review Program] -> Click "Needs Revision" -> Check Active Drafts?
                                                       |
                            +--------------------------+--------------------------+
                            | Yes                                                 | No
                            v                                                     v
                 [Redirect to Active Draft]                             [Create Review Event]
                                                                                  |
                                                                        [Create Audit Log Entry]
                                                                                  |
                                                                        [Redirect to versions.create]
                                                                                  |
                                                                        [User Submits Draft]
                                                                                  |
                                                                        [Formal Approval Queue (MR & Dir)]
                                                                                  |
                                                                        [Director Final Approval]
                                                                                  |
                                                                  [Update last_review_date & next_review_date]
```

---

## 4. Sequence Diagram & Controller Flow

```mermaid
sequenceDiagram
    autonumber
    actor Owner as Document Owner / Kabag
    actor MR as Management Representative
    actor Director as Director
    participant RC as ReviewController
    participant DV as DocumentVersion
    participant Doc as Document

    Note over Owner, RC: Needs Revision Flow
    Owner->>RC: post('{document}/needs-revision')
    RC->>RC: check if draft/submitted exists?
    alt Draft/Submitted Exists
        RC-->>Owner: redirect back with warnings
    else No Draft Exists
        RC->>RC: save ReviewEvent (outcome: needs_revision)
        RC->>RC: write AuditLog
        RC-->>Owner: redirect to route('versions.create')
    end

    Note over Owner, DV: New Draft to Approval
    Owner->>DV: save new Draft
    Owner->>DV: submit version
    MR->>DV: approve (forward)
    Director->>DV: approve (finalize)
    DV->>Doc: set last_review_date = approved_at
    DV->>Doc: set next_review_date = approved_at + review_frequency (default 12 mo)
    DV-->>Director: Success (Review Cycle Closed)
```

---

## 5. Controller Flow Details

### `ReviewController::stillRelevant()`
1. Authenticates & validates the note parameter.
2. Creates a `ReviewEvent` with `outcome = still_relevant`.
3. Sets `last_review_date = now()`.
4. Calculates `next_review_date = now() + review_frequency` (defaults to 12 months if null).
5. Writes an audit log entry for compliance trace.

### `ReviewController::needsRevision()`
1. Authenticates & validates the note parameter.
2. Checks if an active draft/submitted version exists for the document.
   - If yes: redirects directly to that version's detail page and shows warning message.
   - If no:
     - Creates a `ReviewEvent` with `outcome = needs_revision`.
     - Logs the event to the audit trail.
     - Redirects to `versions.create?document_id=...`.

### `DocumentController::updateCombined()` (Protection)
1. Checks the target version's status.
2. If the version is `'approved'` or `'superseded'`:
   - It sets `$version = null` to protect it from in-place updates.
   - If no files/text were uploaded (metadata-only update), it updates the document fields (e.g. category, title) and redirects back without altering the version details.

---

## 6. Verification & Test Results

### Automated Feature Tests (`ReviewProgramIntegrationTest.php`)
All 4 test scenarios passed:

```bash
   PASS  Tests\Feature\ReviewProgramIntegrationTest
  ✓ scenario 1: still relevant workflow updates last_review_date and next_review_date
  ✓ scenario 2: needs revision redirects to versions.create and does not duplicate drafts
  ✓ scenario 4: metadata updates do not modify approved version label or contents
  ✓ director approval automatically recalculates dates

  Tests:    4 passed (24 assertions)
```

### Full Key Feature Regression Check
```bash
   PASS  Tests\Feature\ApprovalStageIsolationTest
   PASS  Tests\Feature\DistributionRegisterTest
   PASS  Tests\Feature\DashboardTest
   PASS  Tests\Feature\AuditTrailCleanupTest

  Tests:    23 passed (121 assertions)
  Duration: 1.45s
```

### Manual Browser Integration Check
Verified via local server:
1. Navigated to `/reviews/due` page.
2. Clicked **Needs Revision**, added note `'Audit test: needs revision'`, and confirmed: it redirected successfully to `versions/create?document_id=61`.
3. Clicked **Still Relevant**, added note `'Audit test: still relevant'`, and confirmed: it refreshed back to `reviews/due` with success toast. Database confirmed correct dates recalculation.

---

## 7. Remaining Risks

*   **Empty/Null Frequencies**: Documents with missing `review_frequency` default to `12` months. In the next sprint, we should validate that documents always specify a frequency or enforce it at database/model level.
*   **Draft Clean-up**: If a user initiates a revision but never submits it, the document will remain in the "Draft" state indefinitely, blocking subsequent "Needs Revision" prompts until the draft is deleted or promoted.
