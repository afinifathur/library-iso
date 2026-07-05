<?php
// app/Http/Controllers/ApprovalController.php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Schema;
use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ApprovalController extends Controller
{
    /**
     * Canonical approval stage tokens used across controllers/views.
     * Keep these consistent: 'KABAG', 'MR', 'DIRECTOR', 'DONE'
     */

    /**
     * Show approval queue (filtered by role/stage).
     */
    /**
     * Show approval queue (filtered by role/stage).
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user) abort(403);

        if (! method_exists($user, 'hasAnyRole')) {
            abort(403, 'Unauthorized access to approval queue.');
        }

        // Determine stage by role:
        // - Admin: see all queues (null filter)
        // - Director: only DIRECTOR
        // - MR: only MR
        // - Others (Kabag, Viewer, Auditor): 403 Forbidden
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

        $query = DocumentVersion::with(['document', 'creator'])
            ->where('status', 'submitted');

        if (! is_null($stage)) {
            $query->where('approval_stage', $stage);
        }

        $pending = $query->orderByDesc('created_at')->paginate(25);

        return view('approval.index', [
            'pendingVersions' => $pending,
            'stage' => $userRoleLabel,
            'userRoleLabel' => $userRoleLabel,
        ]);
    }

    /**
     * View single version in approval flow
     */
    public function view(Request $request, DocumentVersion $version)
    {
        $user = $request->user();
        if (! $user) abort(403);

        return redirect()->route('versions.show', $version->id);
    }

    /**
     * Approve / forward a version.
     *
     * Flow implemented (MVP / canonical tokens):
     * - MR     -> forward to DIRECTOR   (approval_stage = 'DIRECTOR', keep status='submitted')
     * - DIRECTOR or ADMIN -> finalize approval (status = 'approved', approval_stage = 'DONE', promote)
     *
     * Returns JSON when requested, otherwise redirects back with flash message.
     */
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

        // Role-based handling
        try {
            // MR (or Admin acting as MR) -> forward to DIRECTOR
            if ($actingRole === 'mr') {
                if ($version->created_by === $user->id && !$user->hasRole('admin')) {
                    $error = 'Self-approval is prohibited for MR reviews.';
                    if ($request->wantsJson()) {
                        return response()->json(['message' => $error], 403);
                    }
                    return redirect()->back()->with('error', $error);
                }

                DB::transaction(function () use ($version, $user, $request) {
                    $version->update([
                        'approval_stage' => 'DIRECTOR',
                        'status' => 'submitted',
                        'submitted_by' => $user->id,
                        'submitted_at' => Carbon::now(),
                    ]);

                    $this->insertApprovalLog($version->id, $user->id, 'mr', 'approve', 'Forwarded to Director');
                    $this->maybeAudit('mr_forward_version', $user->id, $version->document_id, $version->id, $request->ip(), ['stage' => 'DIRECTOR']);
                });

                $message = 'Version forwarded to Director.';
                if ($request->wantsJson()) {
                    return response()->json(['message' => $message, 'version_id' => $version->id]);
                }
                return redirect()->back()->with('success', $message);
            }

            // Director (or Admin acting as Director) -> finalize approval
            if ($actingRole === 'director') {
                if ($version->created_by === $user->id && !$user->hasRole('admin')) {
                    $error = 'Self-approval is prohibited for Director reviews.';
                    if ($request->wantsJson()) {
                        return response()->json(['message' => $error], 403);
                    }
                    return redirect()->back()->with('error', $error);
                }

                DB::transaction(function () use ($version, $user, $request) {
                    $version->approveByDirector($user->id);
                    $this->maybeAudit('director_approve_version', $user->id, $version->document_id, $version->id, $request->ip());
                });

                $message = 'Version approved and promoted.';
                if ($request->wantsJson()) {
                    return response()->json(['message' => $message, 'version_id' => $version->id]);
                }
                return redirect()->back()->with('success', $message);
            }

            return $this->respondDenied($request, 'Unauthorized action.');

        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Error processing approval', 'error' => $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Error processing approval: ' . $e->getMessage());
        }
    }

    /**
     * Reject a version (called from JS).
     * Expects 'rejected_reason' (string) in request body.
     */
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

        $reason = $request->input('rejected_reason', null);
        if (! $reason) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'rejected_reason is required'], 422);
            }
            return redirect()->back()->with('error', 'Alasan reject wajib diisi.');
        }

        try {
            DB::transaction(function () use ($version, $user, $reason, $request) {
                $version->rejectByRole($reason, $user->id);
                $this->maybeAudit('reject_version', $user->id, $version->document_id, $version->id, $request->ip(), ['reason' => $reason]);
            });

            $message = 'Version rejected.';
            if ($request->wantsJson()) {
                return response()->json(['message' => $message, 'version_id' => $version->id]);
            }
            return redirect()->back()->with('success', $message);
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Error rejecting version', 'error' => $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Error rejecting version: ' . $e->getMessage());
        }
    }

    /**
     * Common denied response
     */
    protected function respondDenied(Request $request, string $message = 'Unauthorized')
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message], 403);
        }
        return back()->with('error', $message);
    }

    protected function incRevision($rev)
    {
        if (is_numeric($rev)) {
            return (int) $rev + 1;
        }
        return 1;
    }

    protected function getCurrentRoleName($user): string
    {
        if (! $user) return 'unknown';
        if (method_exists($user, 'getRoleNames')) {
            try { $names = $user->getRoleNames()->toArray(); return $names[0] ?? 'unknown'; } catch (\Throwable) {}
        }
        if (method_exists($user, 'roles')) {
            try { return $user->roles()->pluck('name')->first() ?? 'unknown'; } catch (\Throwable) {}
        }
        if (isset($user->roles) && is_iterable($user->roles)) {
            return collect($user->roles)->pluck('name')->first() ?? 'unknown';
        }
        return 'unknown';
    }

    protected function insertApprovalLog(int $versionId, int $userId, string $role, string $action, ?string $note = null): void
    {
        if (! Schema::hasTable('approval_logs')) return;
        DB::table('approval_logs')->insert([
            'document_version_id' => $versionId,
            'user_id'             => $userId,
            'role'                => $role,
            'action'              => $action,
            'note'                => $note,
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);
    }

    protected function maybeAudit(string $event, $userId = null, $documentId = null, $documentVersionId = null, $ip = null, $detail = [])
    {
        if (! class_exists(\App\Models\AuditLog::class)) return;
        try {
            $docCode = null;
            $docTitle = null;
            $versionLabel = null;

            if ($documentId) {
                $doc = \App\Models\Document::find($documentId);
                if ($doc) {
                    $docCode = $doc->doc_code;
                    $docTitle = $doc->title;
                }
            }

            if ($documentVersionId) {
                $ver = \App\Models\DocumentVersion::find($documentVersionId);
                if ($ver) {
                    $versionLabel = $ver->version_label;
                    if (!$docCode && $ver->document) {
                        $docCode = $ver->document->doc_code;
                        $docTitle = $ver->document->title;
                    }
                }
            }

            // Build action_summary
            $actionSummary = null;
            if (is_array($detail)) {
                $extra = [];
                foreach ($detail as $k => $v) {
                    if (in_array(strtolower($k), ['path', 'file', 'filename'])) {
                        continue;
                    }
                    if (is_array($v)) $v = json_encode($v);
                    elseif (is_bool($v)) $v = $v ? 'true' : 'false';

                    $friendlyK = match(strtolower($k)) {
                        'note' => 'Catatan',
                        'reason' => 'Alasan',
                        'stage' => 'Tahap',
                        'from' => 'Status Awal',
                        'summary' => 'Ringkasan',
                        'action_summary' => 'Ringkasan',
                        default => ucwords(str_replace('_', ' ', $k))
                    };
                    $extra[] = "{$friendlyK}: {$v}";
                }
                if (!empty($extra)) {
                    $actionSummary = implode(', ', $extra);
                }
            } elseif (is_string($detail)) {
                $actionSummary = $detail;
            }

            if (empty($actionSummary)) {
                $actionSummary = match($event) {
                    'create_baseline_publish' => 'Baseline document published',
                    'create_baseline_draft' => 'Baseline draft version created',
                    'create_replace_draft' => 'Replace draft version created',
                    'version_created' => 'New document version created',
                    'version_updated' => 'Document version updated',
                    'version_submitted' => 'Version submitted for approval',
                    'mr_forward_version' => 'Version forwarded to Director by MR',
                    'director_approve_version' => 'Version approved by Director',
                    'reject_version' => 'Version rejected',
                    'trash_version' => 'Version moved to Recycle Bin',
                    'restore_version' => 'Version restored from Recycle Bin',
                    'destroy_version' => 'Version permanently deleted',
                    'document_metadata_updated' => 'Metadata updated',
                    'document_review_still_relevant' => 'Document reviewed - still relevant',
                    'document_review_needs_revision' => 'Document reviewed - needs revision',
                    'move_to_recycle' => 'Moved to Recycle Bin',
                    'submit_draft' => 'Draft submitted for approval',
                    'reopen_draft' => 'Draft reopened',
                    default => ucwords(str_replace('_', ' ', $event))
                };
            }

            \App\Models\AuditLog::create([
                'event' => $event,
                'user_id' => $userId,
                'document_id' => $documentId,
                'document_version_id' => $documentVersionId,
                'detail' => json_encode([
                    'doc_code' => $docCode,
                    'document_title' => $docTitle,
                    'version_label' => $versionLabel,
                    'action_summary' => $actionSummary,
                ]),
                'ip' => $ip,
            ]);
        } catch (\Throwable) { /* ignore */ }
    }
}
