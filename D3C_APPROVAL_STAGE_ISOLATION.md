# Phase D3C: Approval Stage Isolation Report

This report outlines the current issues, root causes, modifications made, and verification details for implementing strict Approval Queue stage isolation based on user roles.

---

## Current Issue

Prior to the fix, any user with access to the approval queue endpoint (`/approval`) could see all pending document versions waiting for approval, regardless of their role. Additionally:
- **Kabag** was allowed to view the approval queue.
- Users with other roles (like **Viewer** or **Auditor**) could see everything in the queue because the stage fallback defaults to `null` (no stage filter).
- An **MR** user could perform approval actions on a version that was currently in the **Director** stage.
- A **Director** user could perform approval actions on a version that was currently in the **MR** stage.

---

## Root Cause

1. **Weak Queue Query Filtering:** The `ApprovalController::index()` method checked roles sequentially, setting `$stage = 'KABAG'`, `$stage = 'MR'`, or `$stage = 'DIRECTOR'`. However, any roles not explicitly matched (like `viewer` or `auditor`) bypassed the filter entirely, resulting in seeing all pending versions.
2. **Missing Stage Validation on Action Endpoints:** The `ApprovalController::approve()` and `ApprovalController::reject()` methods did not validate whether the version's current `approval_stage` matched the user's role:
   - It only checked if the user possessed one of the allowed roles (e.g., `mr`, `director`, `admin`), allowing an `mr` user to trigger approvals for versions at the `DIRECTOR` stage.
3. **Database Constraint Violation on SQLite:** The migration for `approval_logs` defined the `action` field as `enum('submit', 'approve', 'reject')`. However, the MR approval handler attempted to write `forward_to_director` to the `action` column, throwing integrity constraint errors under SQLite testing.

---

## Role Matrix (Enforced Permissions)

| Role | Access Queue (`/approval`) | Visible Stage | Can Approve MR Stage | Can Approve DIRECTOR Stage |
| :--- | :---: | :---: | :---: | :---: |
| **Admin** | Yes | All (Unfiltered) | Yes | Yes |
| **MR** | Yes | `MR` | Yes | No |
| **Director** | Yes | `DIRECTOR` | No | Yes |
| **Kabag** | No (403 Forbidden) | N/A | No | No |
| **Viewer** | No (403 Forbidden) | N/A | No | No |
| **Auditor** | No (403 Forbidden) | N/A | No | No |

---

## Files Modified

1. **[ApprovalController.php](file:///c:/laragon/www/library-iso/app/Http/Controllers/ApprovalController.php)**
2. **[index.blade.php](file:///c:/laragon/www/library-iso/resources/views/approval/index.blade.php)**

---

## Before & After Code Comparisons

### 1. Queue Stage Filtering (`ApprovalController::index`)

#### Before:
```php
        $stage = null;
        if (method_exists($user, 'hasAnyRole')) {
            if ($user->hasAnyRole(['mr'])) {
                $stage = 'MR';
            } elseif ($user->hasAnyRole(['director'])) {
                $stage = 'DIRECTOR';
            } elseif ($user->hasAnyRole(['kabag'])) {
                $stage = 'KABAG';
            } else {
                // admins see everything
                if ($user->hasAnyRole(['admin'])) {
                    $stage = null;
                }
            }
        }
```

#### After:
```php
        $stage = null;
        if ($user->hasAnyRole(['admin'])) {
            $stage = null;
            $userRoleLabel = 'ALL';
        } elseif ($user->hasAnyRole(['director'])) {
            $stage = 'DIRECTOR';
            $userRoleLabel = 'DIRECTOR';
        } elseif ($user->hasAnyRole(['mr'])) {
            $stage = 'MR';
            $userRoleLabel = 'MR';
        } else {
            abort(403, 'Anda tidak memiliki hak akses ke antrean persetujuan.');
        }
```

---

### 2. Action Authorization & Validation (`ApprovalController::approve`)

#### Before:
```php
    public function approve(Request $request, $versionId)
    {
        $user = $request->user();
        if (! $user) abort(403);

        $version = DocumentVersion::with('document')->findOrFail($versionId);

        // basic permission: only these roles can act in this endpoint
        if (method_exists($user, 'hasAnyRole') && ! $user->hasAnyRole(['kabag','mr','director','admin'])) {
            return $this->respondDenied($request);
        }

        // Role-based handling
        try {
            // KABAG -> forward to MR
            ...
            // MR -> forward to DIRECTOR
            ...
            // Director or Admin -> finalize approval
            ...
```

#### After:
```php
    public function approve(Request $request, $versionId)
    {
        $user = $request->user();
        if (! $user) abort(403);

        $version = DocumentVersion::with('document')->findOrFail($versionId);

        if (! method_exists($user, 'hasAnyRole')) {
            return $this->respondDenied($request, 'Unauthorized');
        }

        $isUserMR = $user->hasAnyRole(['mr']);
        $isUserDirector = $user->hasAnyRole(['director']);
        $isUserAdmin = $user->hasAnyRole(['admin']);

        // Check permission and determine acting role stage
        $authorized = false;
        $actingRole = null;

        if ($isUserAdmin) {
            $authorized = true;
            $actingRole = ($version->approval_stage === 'MR') ? 'mr' : 'director';
        } elseif ($isUserMR && $version->approval_stage === 'MR') {
            $authorized = true;
            $actingRole = 'mr';
        } elseif ($isUserDirector && $version->approval_stage === 'DIRECTOR') {
            $authorized = true;
            $actingRole = 'director';
        }

        if (! $authorized) {
            return $this->respondDenied($request, 'Anda tidak memiliki wewenang untuk menyetujui dokumen pada tahap ini.');
        }
```

---

### 3. Action Authorization & Validation (`ApprovalController::reject`)

#### Before:
```php
    public function reject(Request $request, $versionId)
    {
        $user = $request->user();
        if (! $user) abort(403);

        $version = DocumentVersion::findOrFail($versionId);

        // basic permission check
        if (method_exists($user, 'hasAnyRole') && ! $user->hasAnyRole(['kabag','mr','director','admin'])) {
            return $this->respondDenied($request);
        }
        ...
```

#### After:
```php
    public function reject(Request $request, $versionId)
    {
        $user = $request->user();
        if (! $user) abort(403);

        $version = DocumentVersion::findOrFail($versionId);

        if (! method_exists($user, 'hasAnyRole')) {
            return $this->respondDenied($request, 'Unauthorized');
        }

        $isUserMR = $user->hasAnyRole(['mr']);
        $isUserDirector = $user->hasAnyRole(['director']);
        $isUserAdmin = $user->hasAnyRole(['admin']);

        $authorized = false;
        if ($isUserAdmin) {
            $authorized = true;
        } elseif ($isUserMR && $version->approval_stage === 'MR') {
            $authorized = true;
        } elseif ($isUserDirector && $version->approval_stage === 'DIRECTOR') {
            $authorized = true;
        }

        if (! $authorized) {
            return $this->respondDenied($request, 'Anda tidak memiliki wewenang untuk menolak dokumen pada tahap ini.');
        }
        ...
```

---

### 4. Logging Database Constraint Fix (`ApprovalController::approve`)

#### Before:
```php
$this->insertApprovalLog($version->id, $user->id, 'mr', 'forward_to_director', 'Forwarded to Director');
```

#### After:
```php
$this->insertApprovalLog($version->id, $user->id, 'mr', 'approve', 'Forwarded to Director');
```

---

### 5. UI Enhancement: Stage Badge (`index.blade.php`)

#### Before:
```html
<td>{{ $versionLabel }}</td>
```

#### After:
```html
<td>
    {{ $versionLabel }}
    @if(!empty($v->approval_stage))
        <span class="badge" style="font-size: 11px; padding: 2px 6px; background-color: #E5E7EB; color: #4B5563; border-radius: 4px; margin-left: 4px; font-weight: 600;">
            {{ $v->approval_stage }}
        </span>
    @endif
</td>
```

---

## Verification

A comprehensive test suite was written in `tests/Feature/ApprovalStageIsolationTest.php` to guarantee the correctness of the stage isolation rules:

1. **`viewer, kabag, and auditor cannot access approval queue`** (Passes)
2. **`mr role can only view mr stage in approval queue`** (Passes)
3. **`director role can only view director stage in approval queue`** (Passes)
4. **`admin role can view both stages in approval queue`** (Passes)
5. **`mr role cannot approve director stage and director role cannot approve mr stage`** (Passes)
6. **`admin role can approve any stage`** (Passes)

### Automated Test Output:
```bash
   PASS  Tests\Feature\ApprovalStageIsolationTest
  ✓ viewer, kabag, and auditor cannot access approval queue                                                      0.98s  
  ✓ mr role can only view mr stage in approval queue                                                             0.07s  
  ✓ director role can only view director stage in approval queue                                                 0.06s  
  ✓ admin role can view both stages in approval queue                                                            0.06s  
  ✓ mr role cannot approve director stage and director role cannot approve mr stage                              0.07s  
  ✓ admin role can approve any stage                                                                             0.06s  

  Tests:    6 passed (18 assertions)
  Duration: 1.63s
```
