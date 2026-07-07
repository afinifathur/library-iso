# R1A Review Program Workflow Audit Report

## 1. Routes
The Review Program uses the following route definitions in [web.php](file:///c:/laragon/www/Library-ISO/routes/web.php):

| Route Name | HTTP Method | URL Path | Controller & Method |
| :--- | :--- | :--- | :--- |
| `reviews.due` | `GET` | `/reviews/due` | `ReviewController@due` |
| `reviews.stillRelevant` | `POST` | `/reviews/{document}/still-relevant` | `ReviewController@stillRelevant` |
| `reviews.needsRevision` | `POST` | `/reviews/{document}/needs-revision` | `ReviewController@needsRevision` |

---

## 2. Controllers & Methods
All review-related endpoints are handled by [ReviewController.php](file:///c:/laragon/www/Library-ISO/app/Http/Controllers/ReviewController.php):

### `due(Request $request)`
- **Access Control:** Verifies the authenticated user has one of the following roles: `kabag`, `admin`, `mr`, `director`.
- **Query Logic:** Queries `Document` models where `current_version_id` is not null and `next_review_date` is null OR `next_review_date <= Carbon::now()`.
- **Response:** Renders the `reviews.due` Blade view.

### `stillRelevant(Request $request, Document $document)`
- **Access Control:** Verifies the authenticated user has one of the following roles: `kabag`, `admin`, `mr`, `director`.
- **Request Validation:** Validates that `note` is a nullable string (max 1,000 characters).
- **Execution Path:**
  1. Creates a new record in the `review_events` table (outcome: `still_relevant`).
  2. Updates `next_review_date` in the `documents` table by adding `$document->review_frequency` (defaults to 12) months.
  3. Writes to the `audit_logs` table (event: `document_review_still_relevant`).
- **Response:** Redirects back with a success message.

### `needsRevision(Request $request, Document $document)`
- **Access Control:** Verifies the authenticated user has one of the following roles: `kabag`, `admin`, `mr`, `director`.
- **Request Validation:** Validates that `note` is a nullable string (max 1,000 characters).
- **Execution Path:**
  1. Creates a new record in the `review_events` table (outcome: `needs_revision`).
  2. Writes to the `audit_logs` table (event: `document_review_needs_revision`).
  3. **No updates** are made to the `documents` or `document_versions` tables at this step.
- **Response:** Redirects to `documents.show` with query parameter `edit=1`.

---

## 3. Blade Files
The front-end interface is implemented across two Blade template files:

### [due.blade.php](file:///c:/laragon/www/Library-ISO/resources/views/reviews/due.blade.php)
- **Review List:** Displays a table of documents that have passed their review date.
- **Action Buttons:** Renders "Still Relevant" and "Needs Revision" buttons.
- **Confirmation Modal:** Both buttons trigger a JavaScript modal (`openReviewModal`) that accepts an optional review note and submits a `POST` form to `reviews.stillRelevant` or `reviews.needsRevision`.

### [show.blade.php](file:///c:/laragon/www/Library-ISO/resources/views/documents/show.blade.php)
- **Edit Metadata Modal:** Contains the `editModal` form, posting to the route `documents.updateCombined`.
- **Modal Trigger Script:** Contains a JavaScript snippet at lines 1035–1041:
  ```javascript
  if (new URLSearchParams(window.location.search).get('edit') === '1') {
    var modalEl = document.getElementById('editModal');
    if (modalEl) modalEl.style.display = 'block';
  }
  ```
  This script automatically pops open the "Edit Document Metadata" form when redirected here via the `needsRevision` path.

---

## 4. Database Fields Updated

### A. When "Still Relevant" is Clicked
Clicking "Still Relevant" updates and creates the following database records:

* **`documents` Table:**
  - `next_review_date` (set to `Carbon::now()->addMonths($review_frequency ?? 12)`)
  - `updated_at` (automatic timestamp update)
* **`review_events` Table (New Record Created):**
  - `document_id`
  - `user_id` (id of the logged-in user who performed the review)
  - `outcome` (set to `'still_relevant'`)
  - `note` (optional comment from the user)
  - `review_date` (set to `Carbon::now()`)
  - `created_at` / `updated_at` (automatic timestamps)
* **`audit_logs` Table (New Record Created):**
  - `event` (set to `'document_review_still_relevant'`)
  - `user_id`
  - `document_id`
  - `document_version_id` (id of the current active version)
  - `detail` (json containing snapshot of `doc_code`, `document_title`, `version_label`, and `action_summary` with user's note)
  - `ip`
  - `created_at` / `updated_at` (automatic timestamps)

---

### B. When "Needs Revision" is Clicked
Clicking "Needs Revision" updates and creates the following database records:

* **`documents` Table:**
  - **None.** No fields are updated in the document model directly.
* **`review_events` Table (New Record Created):**
  - `document_id`
  - `user_id` (id of the logged-in user)
  - `outcome` (set to `'needs_revision'`)
  - `note` (optional reason/comment)
  - `review_date` (set to `Carbon::now()`)
  - `created_at` / `updated_at` (automatic timestamps)
* **`audit_logs` Table (New Record Created):**
  - `event` (set to `'document_review_needs_revision'`)
  - `user_id`
  - `document_id`
  - `document_version_id` (id of the current active version)
  - `detail` (json containing snapshot of `doc_code`, `document_title`, `version_label`, and `action_summary` with user's note)
  - `ip`
  - `created_at` / `updated_at` (automatic timestamps)

---

### C. When the Metadata Form is Subsequently Saved (Post-Needs Revision)
After redirecting to `documents/show?edit=1`, if the user saves the "Edit Document Metadata" form, the form submits to `updateCombined` which performs the following database updates:

* **`documents` Table:**
  - `title`
  - `department_id`
  - `category_id`
  - `review_frequency` (if provided)
  - `next_review_date` (user-selected value)
  - `related_links` (if updated)
  - `updated_at` (automatic)
* **`document_versions` Table (Directly Overwrites Active Version):**
  - `version_label` (set to next increment, e.g. `v4`, resolved by `resolveVersionLabelForNewVersion()`)
  - `updated_at` (automatic)
  > [!WARNING]
  > This is a severe database mutation: `updateCombined` edits the *existing* active version record (the one corresponding to `version_id` sent as a hidden field in the modal) instead of creating a new version! Because status remains `'approved'`, it renames the version label of the current approved version in-place.
* **`audit_logs` Table (New Record Created):**
  - `event` (set to `'document_metadata_updated'`)
  - `user_id`, `document_id`, `detail`, `ip`, `created_at`, `updated_at`

---

## 5. Current Workflow Diagram

Below is the sequence diagram illustrating how the two paths execute and interact under the current system architecture:

```mermaid
sequenceDiagram
    autonumber
    actor User as User (Kabag/MR/Admin)
    participant V as reviews.due (Blade View)
    participant C as ReviewController
    participant DB as Database (MySQL)
    participant Show as documents.show (Blade View)
    participant DocC as DocumentController

    %% Path 1: Still Relevant
    Note over User, V: Path 1: Still Relevant
    User->>V: Click "Still Relevant"
    V->>User: Show confirmation modal
    User->>V: Submit modal form with optional note
    V->>C: POST /reviews/{id}/still-relevant
    C->>DB: Insert ReviewEvent (outcome: still_relevant)
    C->>DB: Update Document (next_review_date += frequency)
    C->>DB: Insert AuditLog (document_review_still_relevant)
    C->>V: Redirect back (Success message)
    V->>User: Render page (Document removed from due queue)

    %% Path 2: Needs Revision
    Note over User, V: Path 2: Needs Revision
    User->>V: Click "Needs Revision"
    V->>User: Show confirmation modal
    User->>V: Submit modal form with optional note
    V->>C: POST /reviews/{id}/needs-revision
    C->>DB: Insert ReviewEvent (outcome: needs_revision)
    C->>DB: Insert AuditLog (document_review_needs_revision)
    C->>Show: Redirect to /documents/{id}?edit=1
    Note over Show: JS runs on load: detects ?edit=1<br/>Auto-opens Edit Metadata Modal
    Show->>User: Render Detail Page with Modal open
    
    %% Path 2a: Metadata Saving
    Note over User, Show: Saving Metadata Form (Submits to updateCombined)
    User->>Show: Modify "Next Review Date" & Click "Save Metadata"
    Show->>DocC: PUT /documents/{id} (updateCombined)
    DocC->>DB: Update Document metadata (title, next_review_date, frequency, etc.)
    DocC->>DB: Overwrite active DocumentVersion (renames version_label in-place)
    DocC->>DB: Insert AuditLog (document_metadata_updated)
    DocC->>Show: Redirect to /documents/{id}
    Show->>User: Render Detail Page (Document removed from due queue)
```

---

## 6. Answers to Key Audit Questions

### Task 2: Why does the user end up on "Edit Metadata" instead of "Create Revision"?
`ReviewController@needsRevision` redirects to `route('documents.show', [$document->id, 'edit' => '1'])`. The document show page contains a script that checks for `edit=1` in the URL query string and automatically calls `modalEl.style.display = 'block';`. This modal (`editModal`) is the **Edit Document Metadata** form rather than the **Create Revision** screen.

---

### Task 5: Does the Review Program create any Review Event?
**YES.** Both outcomes (`still_relevant` and `needs_revision`) create a record in the `review_events` table in the database.

---

### Task 6: Does clicking "Needs Revision" eventually create a DocumentVersion?
**NO.** 
Clicking "Needs Revision" and subsequently saving the Edit Metadata Modal does **not** create a new `DocumentVersion` record. Instead, the `updateCombined` method in `DocumentController` updates the document's metadata directly and overwrites the existing active `DocumentVersion` in place. 

Even if the user wants to upload a file to represent the revision, they cannot do so through this path because the `editModal` has **no file inputs** (it only has inputs for Category, Title, Department, Review Frequency, Next Review Date, and Related Links).

---

### Task 7: Can an auditor later answer the five audit trail questions?

1. **Who reviewed?**
   - **Yes (Partially):** The database records the `user_id` in the `review_events` and `audit_logs` tables.
2. **When?**
   - **Yes:** The `review_date` and timestamp fields store the date and time of the event.
3. **Why declared Still Relevant?**
   - **Yes (If provided):** The `note` text field is recorded in both tables, but it is **optional** (nullable) in the UI. If left blank, there is no explanation.
4. **Why requested revision?**
   - **Yes (If provided):** The `note` field records the user's reasons, but like "Still Relevant", it is **optional** in the UI.
5. **What evidence exists?**
   - **In the Database:** Only the raw database entries in the `review_events` and `audit_logs` tables exist.
   - **In the User Interface:** **No.** There is no page, tab, or table anywhere in the application interface that displays `ReviewEvent` history. An auditor cannot view these events unless they have administrative access to read raw database tables or navigate through the general audit log list.

---

## 7. Critical Risks & Inconsistencies

### A. Bypass of Controlled Document Lifecycle
When a document is marked as "Needs Revision", the system redirects the user to edit document metadata. A user can bypass the entire draft, review, and approval process by simply choosing a new date for `next_review_date` and saving it. The document will immediately disappear from the "Review Due" queue, even though **no new version was ever drafted, reviewed, or approved**.

---

### B. In-Place Approved Version Renaming (Sequence Corruption)
If a user saves the metadata modal after clicking "Needs Revision", `updateCombined` resolves the version label (e.g. from `v3` to `v4`) and saves it on the *existing* active version record:
```php
$version->version_label = $versionLabel;
$version->save();
```
This renames the current approved version in the database in-place (e.g., changing its label from `v3` to `v4` while keeping its status as `approved`). This corrupts version history numbers, breaks downstream references, and leads to direct confusion for any external compliance audit.

---

### C. Missing Automation on Version Approval
When a new document version goes through the actual approval pipeline (via the Director's final approval), `DocumentVersion@approveByDirector` updates the document's current version, revision number, and revision date, but **does not recalculate or update `next_review_date`**.
Therefore, even if a user goes through the proper channel and creates a new version, the document's review schedule is not advanced. The review calendar remains out of date until the user goes to the reviews dashboard and manually clicks "Still Relevant".

---

### D. Dark Audit Trail
The `review_events` database table records periodic reviews, but this history is never surfaced anywhere in the document detail views or revision histories. An auditor looking at a document's details page cannot see how many times it was reviewed, who reviewed it, or what comments were left.
