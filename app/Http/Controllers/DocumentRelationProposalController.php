<?php

namespace App\Http\Controllers;

use App\Enums\DocumentSemanticRole;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\DocumentRelationProposal;
use App\Services\DocumentRelationWorkflowService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class DocumentRelationProposalController extends Controller
{
    use AuthorizesRequests;

    public const ALLOWED_PER_PAGE = [25, 50, 100];

    public function __construct(
        protected DocumentRelationWorkflowService $workflowService
    ) {}

    /**
     * Display the Relationship Review Workspace.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $this->authorize('viewAnyProposal', DocumentRelationProposal::class);

        $filters = $request->only([
            'search',
            'relation_type',
            'semantic_role',
            'origin',
            'department',
            'status',
            'per_page',
        ]);

        $requestedPerPage = (int) ($filters['per_page'] ?? 25);
        $perPage = in_array($requestedPerPage, self::ALLOWED_PER_PAGE, true) ? $requestedPerPage : 25;

        // Summary counts strictly scoped to user visibility
        $scopedBase = DocumentRelationProposal::query()->visibleTo($user);
        $summary = [
            'pending_review'       => (clone $scopedBase)->where('status', 'pending_review')->count(),
            'clarification_needed' => (clone $scopedBase)->where('status', 'clarification_needed')->count(),
            'approved'             => (clone $scopedBase)->where('status', 'approved')->count(),
            'rejected'             => (clone $scopedBase)->where('status', 'rejected')->count(),
            'official_active'      => DocumentRelation::query()->active()->count(),
        ];

        $query = DocumentRelationProposal::query()
            ->visibleTo($user)
            ->with([
                'sourceDocument:id,doc_code,title,department_id',
                'sourceDocument.department:id,code,name',
                'targetDocument:id,doc_code,title,department_id',
                'targetDocument.department:id,code,name',
                'proposedBy:id,name',
                'reviewedBy:id,name',
            ]);

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->whereHas('sourceDocument', function (Builder $qs) use ($search) {
                    $qs->where('doc_code', 'like', "%{$search}%")
                       ->orWhere('title', 'like', "%{$search}%");
                })->orWhereHas('targetDocument', function (Builder $qt) use ($search) {
                    $qt->where('doc_code', 'like', "%{$search}%")
                       ->orWhere('title', 'like', "%{$search}%");
                });
            });
        }

        if (!empty($filters['relation_type']) && in_array($filters['relation_type'], DocumentRelationProposal::RELATION_TYPES, true)) {
            $query->where('proposed_relation_type', $filters['relation_type']);
        }

        if (!empty($filters['semantic_role']) && DocumentSemanticRole::tryFrom((string) $filters['semantic_role']) !== null) {
            $query->where('semantic_role', $filters['semantic_role']);
        }

        if (!empty($filters['origin']) && in_array($filters['origin'], DocumentRelationProposal::ORIGINS, true)) {
            $query->where('origin', $filters['origin']);
        }

        if (!empty($filters['status']) && in_array($filters['status'], DocumentRelationProposal::STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['department'])) {
            $dept = (string) $filters['department'];
            $query->where(function (Builder $q) use ($dept) {
                $q->whereHas('sourceDocument.department', fn (Builder $qd) => $qd->where('code', $dept))
                  ->orWhereHas('targetDocument.department', fn (Builder $qd) => $qd->where('code', $dept));
            });
        }

        $proposals = $query
            ->orderByRaw("CASE status WHEN 'pending_review' THEN 1 WHEN 'clarification_needed' THEN 2 WHEN 'approved' THEN 3 ELSE 4 END")
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $departments = Department::orderBy('code')->get(['id', 'code', 'name']);

        // Documents available for manual proposal creation (scoped for Kabag)
        $canCreateProposal = $user->can('createProposal', DocumentRelationProposal::class);
        $sourceDocuments = collect();
        $targetDocuments = collect();
        if ($canCreateProposal) {
            $targetDocuments = Document::orderBy('doc_code')->get(['id', 'doc_code', 'title', 'department_id']);
            $sourceDocuments = $user->hasRole('kabag') && !$user->hasAnyRole(['mr', 'admin'])
                ? $targetDocuments->whereIn('department_id', $user->accessibleDepartmentIds())->values()
                : $targetDocuments;
        }

        $semanticRoles = DocumentSemanticRole::options();

        return view('relations.proposals.index', compact(
            'proposals',
            'summary',
            'departments',
            'filters',
            'canCreateProposal',
            'sourceDocuments',
            'targetDocuments',
            'semanticRoles'
        ));
    }

    /**
     * Return JSON detail and audit history for a single proposal (for Review Drawer).
     */
    public function show(Request $request, DocumentRelationProposal $proposal): JsonResponse
    {
        $proposal->loadMissing([
            'sourceDocument:id,doc_code,title,department_id',
            'sourceDocument.department:id,code,name',
            'targetDocument:id,doc_code,title,department_id',
            'targetDocument.department:id,code,name',
            'proposedBy:id,name',
            'reviewedBy:id,name',
            'approvedRelation:id,proposal_id,relation_type,semantic_role,approved_at,archived_at',
        ]);

        $this->authorize('viewProposal', $proposal);

        $user = $request->user();

        $history = AuditLog::query()
            ->with('user:id,name')
            ->where('document_id', $proposal->source_document_id)
            ->whereIn('event', [
                'relation_proposal_created',
                'relation_approved',
                'relation_modified_and_approved',
                'relation_rejected',
                'relation_clarification_requested',
                'relation_clarification_responded',
                'relation_archived',
            ])
            ->orderBy('id')
            ->get()
            ->filter(fn (AuditLog $log) => (int) ($log->detail['proposal_id'] ?? 0) === (int) $proposal->id)
            ->map(fn (AuditLog $log) => [
                'id'            => $log->id,
                'event'         => $log->event,
                'actor_name'    => $log->user?->name ?? 'System',
                'action'        => $log->detail['action'] ?? $log->event,
                'previous'      => $log->detail['previous_status'] ?? null,
                'new'           => $log->detail['new_status'] ?? null,
                'initial_type'  => $log->detail['initial_relation_type'] ?? null,
                'final_type'    => $log->detail['final_relation_type'] ?? null,
                'note'          => $log->detail['review_note'] ?? ($log->detail['archive_reason'] ?? null),
                'extra_evidence'=> $log->detail['additional_evidence'] ?? null,
                'timestamp'     => $log->created_at?->format('d M Y H:i') ?? ($log->detail['timestamp'] ?? '-'),
            ])
            ->values();

        return response()->json([
            'id'                        => $proposal->id,
            'status'                    => $proposal->status,
            'origin'                    => $proposal->origin,
            'proposed_relation_type'    => $proposal->proposed_relation_type,
            'semantic_role'             => $proposal->semantic_role?->value,
            'semantic_role_label'       => $proposal->semantic_role?->label(),
            'semantic_role_description' => $proposal->semantic_role?->description(),
            'is_hierarchical'           => $proposal->semantic_role?->isHierarchical() ?? false,
            'evidence'               => $proposal->evidence,
            'rationale'              => $proposal->rationale,
            'confidence'             => $proposal->confidence !== null ? (float) $proposal->confidence : null,
            'review_note'            => $proposal->review_note,
            'proposed_by_name'       => $proposal->proposedBy?->name ?? 'System / Legacy Import',
            'reviewed_by_name'       => $proposal->reviewedBy?->name,
            'reviewed_at'            => $proposal->reviewed_at?->format('d M Y H:i'),
            'created_at'             => $proposal->created_at?->format('d M Y H:i'),
            'source' => [
                'id'         => $proposal->sourceDocument->id,
                'doc_code'   => $proposal->sourceDocument->doc_code,
                'title'      => $proposal->sourceDocument->title,
                'department' => $proposal->sourceDocument->department?->code ?? '-',
                'url'        => route('documents.show', $proposal->sourceDocument->id),
            ],
            'target' => [
                'id'         => $proposal->targetDocument->id,
                'doc_code'   => $proposal->targetDocument->doc_code,
                'title'      => $proposal->targetDocument->title,
                'department' => $proposal->targetDocument->department?->code ?? '-',
                'url'        => route('documents.show', $proposal->targetDocument->id),
            ],
            'official_relation' => $proposal->approvedRelation ? [
                'id'                  => $proposal->approvedRelation->id,
                'relation_type'       => $proposal->approvedRelation->relation_type,
                'semantic_role'       => $proposal->approvedRelation->semantic_role?->value,
                'semantic_role_label' => $proposal->approvedRelation->semantic_role?->label(),
                'archived_at'         => $proposal->approvedRelation->archived_at?->format('d M Y H:i'),
            ] : null,
            'provenance' => $proposal->origin === 'legacy_import' ? [
                'is_legacy_import' => true,
                'label'            => 'Metadata Asal-Usul (Bukan Individual AuditLog)',
                'source_field'     => 'documents.related_links',
                'source_doc'       => $proposal->sourceDocument->doc_code,
                'target_doc'       => $proposal->targetDocument->doc_code,
                'initial_type'     => $proposal->proposed_relation_type,
                'imported_status'  => 'pending_review (bukan approved)',
                'created_at'       => $proposal->created_at?->format('d M Y H:i'),
                'note'             => 'Proposal ini berasal dari migrasi legacy documents.related_links (hasil analisis Phase 3) dan diimpor dengan status awal pending_review. Tidak ada AuditLog individual pada saat import awal.',
            ] : null,
            'permissions' => [
                'can_approve' => $user->can('approve', DocumentRelationProposal::class),
                'can_reject'  => $user->can('reject', DocumentRelationProposal::class),
                'can_clarify' => $user->can('clarify', DocumentRelationProposal::class),
                'can_respond' => $user->can('respondClarification', $proposal),
                'can_archive' => $user->can('archive', DocumentRelation::class),
            ],
            'history' => $history,
        ]);
    }

    /**
     * Create a manual relationship proposal via WorkflowService.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_document_id'     => 'required|integer|exists:documents,id',
            'target_document_id'     => 'required|integer|exists:documents,id|different:source_document_id',
            'proposed_relation_type' => 'required|in:references,supersedes,related',
            'semantic_role'          => ['nullable', 'string', Rule::enum(DocumentSemanticRole::class)],
            'evidence'               => 'nullable|string|max:5000',
            'rationale'              => 'nullable|string|max:5000',
        ]);

        $source = Document::findOrFail($validated['source_document_id']);
        $target = Document::findOrFail($validated['target_document_id']);

        $this->authorize('createProposal', [DocumentRelationProposal::class, $source]);

        try {
            $proposal = $this->workflowService->createProposal(
                actor: $request->user(),
                sourceDocument: $source,
                targetDocument: $target,
                relationType: $validated['proposed_relation_type'],
                evidence: $validated['evidence'] ?? null,
                rationale: $validated['rationale'] ?? null,
                ip: $request->ip(),
                semanticRole: !empty($validated['semantic_role']) ? DocumentSemanticRole::from($validated['semantic_role']) : null
            );

            return back()->with('success', "Usulan relasi #{$proposal->id} berhasil dibuat dan menunggu review MR.");
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Approve (or modify type & approve) a proposal via WorkflowService.
     */
    public function approve(Request $request, DocumentRelationProposal $proposal): RedirectResponse
    {
        $this->authorize('approve', DocumentRelationProposal::class);

        $validated = $request->validate([
            'final_relation_type' => 'nullable|in:references,supersedes,related',
            'final_semantic_role' => ['nullable', 'string', Rule::enum(DocumentSemanticRole::class)],
            'review_note'         => 'nullable|string|max:5000',
        ]);

        try {
            $official = $this->workflowService->approveProposal(
                actor: $request->user(),
                proposal: $proposal,
                finalRelationType: $validated['final_relation_type'] ?? null,
                reviewNote: $validated['review_note'] ?? null,
                ip: $request->ip(),
                finalSemanticRole: !empty($validated['final_semantic_role']) ? DocumentSemanticRole::from($validated['final_semantic_role']) : null
            );

            return back()->with('success', "Proposal #{$proposal->id} disetujui (Official Relation #{$official->id}).");
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Reject a proposal via WorkflowService.
     */
    public function reject(Request $request, DocumentRelationProposal $proposal): RedirectResponse
    {
        $this->authorize('reject', DocumentRelationProposal::class);

        $validated = $request->validate([
            'review_note' => 'required|string|max:5000',
        ]);

        try {
            $this->workflowService->rejectProposal(
                actor: $request->user(),
                proposal: $proposal,
                reviewNote: $validated['review_note'],
                ip: $request->ip()
            );

            return back()->with('success', "Proposal #{$proposal->id} ditolak.");
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Request clarification from Kabag / proposer via WorkflowService.
     */
    public function clarify(Request $request, DocumentRelationProposal $proposal): RedirectResponse
    {
        $this->authorize('clarify', DocumentRelationProposal::class);

        $validated = $request->validate([
            'review_note' => 'required|string|max:5000',
        ]);

        try {
            $this->workflowService->requestClarification(
                actor: $request->user(),
                proposal: $proposal,
                reviewNote: $validated['review_note'],
                ip: $request->ip()
            );

            return back()->with('success', "Permintaan klarifikasi dikirim untuk Proposal #{$proposal->id}.");
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Respond to a clarification request via WorkflowService.
     */
    public function respond(Request $request, DocumentRelationProposal $proposal): RedirectResponse
    {
        $proposal->loadMissing('sourceDocument');
        $this->authorize('respondClarification', $proposal);

        $validated = $request->validate([
            'response_note'       => 'required|string|max:5000',
            'additional_evidence' => 'nullable|string|max:5000',
        ]);

        try {
            $this->workflowService->respondClarification(
                actor: $request->user(),
                proposal: $proposal,
                responseNote: $validated['response_note'],
                additionalEvidence: $validated['additional_evidence'] ?? null,
                ip: $request->ip()
            );

            return back()->with('success', "Klarifikasi Proposal #{$proposal->id} berhasil dikirim untuk review ulang.");
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Soft-archive an active official DocumentRelation via WorkflowService.
     */
    public function archiveOfficial(Request $request, DocumentRelation $relation): RedirectResponse
    {
        $this->authorize('archive', DocumentRelation::class);

        $validated = $request->validate([
            'archive_reason' => 'required|string|max:2000',
        ]);

        try {
            $this->workflowService->archiveOfficialRelation(
                actor: $request->user(),
                relation: $relation,
                archiveReason: $validated['archive_reason'],
                ip: $request->ip()
            );

            return back()->with('success', "Official Relation #{$relation->id} berhasil diarsipkan.");
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
