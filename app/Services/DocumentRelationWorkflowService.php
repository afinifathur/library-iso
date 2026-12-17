<?php

namespace App\Services;

use App\Enums\DocumentSemanticRole;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\DocumentRelationProposal;
use App\Models\User;
use App\Policies\DocumentRelationPolicy;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DocumentRelationWorkflowService
{
    public function __construct(
        protected DocumentRelationPolicy $policy
    ) {}

    /**
     * Create a manual relationship proposal inside a transaction.
     *
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     * @throws DomainException
     */
    public function createProposal(
        User $actor,
        Document $sourceDocument,
        Document $targetDocument,
        string $relationType,
        ?string $evidence = null,
        ?string $rationale = null,
        ?string $ip = null,
        ?DocumentSemanticRole $semanticRole = null
    ): DocumentRelationProposal {
        if (!$this->policy->createProposal($actor, $sourceDocument)) {
            throw new AuthorizationException('User is not authorized to propose a relation for this document.');
        }

        if ((int) $sourceDocument->id === (int) $targetDocument->id) {
            throw new InvalidArgumentException('Self-reference document relation proposal is not allowed.');
        }

        if (!in_array($relationType, DocumentRelationProposal::RELATION_TYPES, true)) {
            throw new InvalidArgumentException("Invalid relation type: {$relationType}");
        }

        $this->validateSemanticRoleCompatibility($relationType, $semanticRole);

        return DB::transaction(function () use ($actor, $sourceDocument, $targetDocument, $relationType, $evidence, $rationale, $ip, $semanticRole) {
            $dedupKey = sprintf('%d:%d:%s', $sourceDocument->id, $targetDocument->id, $relationType);
            $existsActive = DocumentRelationProposal::query()
                ->where('active_dedup_key', $dedupKey)
                ->lockForUpdate()
                ->exists();

            if ($existsActive) {
                throw new DomainException('An active proposal with the same source, target, and relation type already exists.');
            }

            $proposal = DocumentRelationProposal::create([
                'source_document_id'     => $sourceDocument->id,
                'target_document_id'     => $targetDocument->id,
                'proposed_relation_type' => $relationType,
                'semantic_role'          => $semanticRole?->value,
                'origin'                 => 'manual',
                'status'                 => 'pending_review',
                'evidence'               => $evidence,
                'rationale'              => $rationale,
                'proposed_by'            => $actor->id,
            ]);

            $this->recordAuditLog(
                event: 'relation_proposal_created',
                actor: $actor,
                documentId: $sourceDocument->id,
                detail: [
                    'proposal_id'           => $proposal->id,
                    'relation_id'           => null,
                    'actor_id'              => $actor->id,
                    'action'                => 'create_proposal',
                    'previous_status'       => null,
                    'new_status'            => 'pending_review',
                    'initial_relation_type' => $relationType,
                    'final_relation_type'   => null,
                    'semantic_role'         => $semanticRole?->value,
                    'review_note'           => $rationale,
                    'target_document_id'    => $targetDocument->id,
                    'timestamp'             => now()->toIso8601String(),
                ],
                ip: $ip
            );

            return $proposal->fresh();
        });
    }

    /**
     * Approve a proposal (optionally modifying the relationship type), creating or
     * reactivating an official DocumentRelation atomically.
     *
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     * @throws DomainException
     */
    public function approveProposal(
        User $actor,
        DocumentRelationProposal $proposal,
        ?string $finalRelationType = null,
        ?string $reviewNote = null,
        ?string $ip = null,
        ?DocumentSemanticRole $finalSemanticRole = null
    ): DocumentRelation {
        if (!$this->policy->approve($actor)) {
            throw new AuthorizationException('Only MR or Director can approve document relations.');
        }

        return DB::transaction(function () use ($actor, $proposal, $finalRelationType, $reviewNote, $ip, $finalSemanticRole) {
            /** @var DocumentRelationProposal $locked */
            $locked = DocumentRelationProposal::query()
                ->whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($locked->status, DocumentRelationProposal::ACTIVE_STATUSES, true)) {
                throw new DomainException("Proposal #{$locked->id} is already {$locked->status} and cannot be approved.");
            }

            $previousStatus = $locked->status;
            $initialType = $locked->proposed_relation_type;
            $finalType = $finalRelationType !== null && $finalRelationType !== '' ? $finalRelationType : $initialType;

            if (!in_array($finalType, DocumentRelation::RELATION_TYPES, true)) {
                throw new InvalidArgumentException("Invalid relation type: {$finalType}");
            }

            $initialSemanticRole = $locked->semantic_role;
            $effectiveSemanticRole = $finalSemanticRole ?? ($finalType === 'supersedes' && $finalType !== $initialType ? null : $initialSemanticRole);

            $this->validateSemanticRoleCompatibility($finalType, $effectiveSemanticRole);

            $isTypeModified = $finalType !== $initialType;
            $isRoleModified = $effectiveSemanticRole?->value !== $initialSemanticRole?->value;
            $isModified = $isTypeModified || $isRoleModified;

            if ($isModified && !$this->policy->modify($actor)) {
                throw new AuthorizationException('User is not authorized to modify relation type.');
            }

            if ($isTypeModified && trim((string) $reviewNote) === '') {
                throw new InvalidArgumentException('Review note is required when modifying relationship type.');
            }

            if ($effectiveSemanticRole !== null && $effectiveSemanticRole->isHierarchical()) {
                $this->assertNoStructuralCycle(
                    (int) $locked->source_document_id,
                    (int) $locked->target_document_id,
                    $effectiveSemanticRole
                );
            }

            // Check existing official relation (including archived) with lock
            $existingOfficial = DocumentRelation::query()
                ->where('document_id', $locked->source_document_id)
                ->where('related_document_id', $locked->target_document_id)
                ->where('relation_type', $finalType)
                ->lockForUpdate()
                ->first();

            $now = now();
            $reactivated = false;

            if ($existingOfficial) {
                if ($existingOfficial->archived_at === null) {
                    throw new DomainException('An active official relation with this source, target, and type already exists.');
                }

                $existingOfficial->update([
                    'proposal_id'   => $locked->id,
                    'semantic_role' => $effectiveSemanticRole?->value,
                    'origin'        => $locked->origin,
                    'rationale'     => $reviewNote ?: $locked->rationale,
                    'approved_by'   => $actor->id,
                    'approved_at'   => $now,
                    'archived_at'   => null,
                ]);
                $official = $existingOfficial->fresh();
                $reactivated = true;
            } else {
                $official = DocumentRelation::create([
                    'proposal_id'         => $locked->id,
                    'document_id'         => $locked->source_document_id,
                    'related_document_id' => $locked->target_document_id,
                    'relation_type'       => $finalType,
                    'semantic_role'       => $effectiveSemanticRole?->value,
                    'origin'              => $locked->origin,
                    'rationale'           => $reviewNote ?: $locked->rationale,
                    'approved_by'         => $actor->id,
                    'approved_at'         => $now,
                ]);
            }

            // Update proposal via Eloquent saving() so active_dedup_key becomes NULL
            // Preserve proposed_relation_type as initial type for traceability.
            $locked->status = 'approved';
            $locked->reviewed_by = $actor->id;
            $locked->reviewed_at = $now;
            $locked->review_note = $reviewNote;
            $locked->save();

            $action = $reactivated
                ? 'approve_and_reactivate'
                : ($isModified ? 'modify_and_approve' : 'approve');

            $this->recordAuditLog(
                event: $isModified ? 'relation_modified_and_approved' : 'relation_approved',
                actor: $actor,
                documentId: $locked->source_document_id,
                detail: [
                    'proposal_id'           => $locked->id,
                    'relation_id'           => $official->id,
                    'actor_id'              => $actor->id,
                    'action'                => $action,
                    'previous_status'       => $previousStatus,
                    'new_status'            => 'approved',
                    'initial_relation_type' => $initialType,
                    'final_relation_type'   => $finalType,
                    'initial_semantic_role' => $initialSemanticRole?->value,
                    'final_semantic_role'   => $effectiveSemanticRole?->value,
                    'review_note'           => $reviewNote,
                    'reactivated'           => $reactivated,
                    'target_document_id'    => $locked->target_document_id,
                    'timestamp'             => $now->toIso8601String(),
                ],
                ip: $ip
            );

            return $official;
        });
    }

    public function validateSemanticRoleCompatibility(string $relationType, ?DocumentSemanticRole $semanticRole): void
    {
        if ($semanticRole === null) {
            return;
        }

        if ($relationType === 'supersedes' || $semanticRole->compatibleRelationType() !== $relationType) {
            throw new InvalidArgumentException(
                "Semantic role {$semanticRole->value} is not compatible with relation type {$relationType}."
            );
        }
    }

    protected function assertNoStructuralCycle(
        int $sourceDocumentId,
        int $targetDocumentId,
        DocumentSemanticRole $semanticRole
    ): void {
        if (! $semanticRole->isHierarchical()) {
            return;
        }

        if ($sourceDocumentId === $targetDocumentId) {
            throw new InvalidArgumentException('Self-reference structural relationship is not allowed.');
        }

        $structuralEdges = DocumentRelation::query()
            ->whereNull('archived_at')
            ->whereIn('semantic_role', DocumentSemanticRole::structuralValues())
            ->lockForUpdate()
            ->get(['document_id', 'related_document_id']);

        $adjacency = [];
        foreach ($structuralEdges as $edge) {
            $adjacency[(int) $edge->document_id][] = (int) $edge->related_document_id;
        }

        $visited = [];
        $queue = [$targetDocumentId];

        while (! empty($queue)) {
            $current = array_shift($queue);
            if ($current === $sourceDocumentId) {
                throw new DomainException(
                    'Approving this structural relationship would create a cycle in the document hierarchy.'
                );
            }
            if (isset($visited[$current])) {
                continue;
            }
            $visited[$current] = true;

            foreach ($adjacency[$current] ?? [] as $next) {
                if (! isset($visited[$next])) {
                    $queue[] = $next;
                }
            }
        }
    }

    /**
     * Reject a proposal without creating any official relation.
     *
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     * @throws DomainException
     */
    public function rejectProposal(
        User $actor,
        DocumentRelationProposal $proposal,
        string $reviewNote,
        ?string $ip = null
    ): DocumentRelationProposal {
        if (!$this->policy->reject($actor)) {
            throw new AuthorizationException('Only MR or Director can reject document relation proposals.');
        }

        if (trim($reviewNote) === '') {
            throw new InvalidArgumentException('Review note is required when rejecting a proposal.');
        }

        return DB::transaction(function () use ($actor, $proposal, $reviewNote, $ip) {
            /** @var DocumentRelationProposal $locked */
            $locked = DocumentRelationProposal::query()
                ->whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($locked->status, DocumentRelationProposal::ACTIVE_STATUSES, true)) {
                throw new DomainException("Proposal #{$locked->id} is already {$locked->status} and cannot be rejected.");
            }

            $previousStatus = $locked->status;
            $now = now();

            $locked->status = 'rejected';
            $locked->reviewed_by = $actor->id;
            $locked->reviewed_at = $now;
            $locked->review_note = $reviewNote;
            $locked->save();

            $this->recordAuditLog(
                event: 'relation_rejected',
                actor: $actor,
                documentId: $locked->source_document_id,
                detail: [
                    'proposal_id'           => $locked->id,
                    'relation_id'           => null,
                    'actor_id'              => $actor->id,
                    'action'                => 'reject',
                    'previous_status'       => $previousStatus,
                    'new_status'            => 'rejected',
                    'initial_relation_type' => $locked->proposed_relation_type,
                    'final_relation_type'   => null,
                    'review_note'           => $reviewNote,
                    'target_document_id'    => $locked->target_document_id,
                    'timestamp'             => $now->toIso8601String(),
                ],
                ip: $ip
            );

            return $locked->fresh();
        });
    }

    /**
     * Request clarification from Kabag / proposer.
     *
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     * @throws DomainException
     */
    public function requestClarification(
        User $actor,
        DocumentRelationProposal $proposal,
        string $reviewNote,
        ?string $ip = null
    ): DocumentRelationProposal {
        if (!$this->policy->clarify($actor)) {
            throw new AuthorizationException('Only MR or Director can request clarification.');
        }

        if (trim($reviewNote) === '') {
            throw new InvalidArgumentException('Clarification question/note is required.');
        }

        return DB::transaction(function () use ($actor, $proposal, $reviewNote, $ip) {
            /** @var DocumentRelationProposal $locked */
            $locked = DocumentRelationProposal::query()
                ->whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending_review') {
                throw new DomainException("Clarification can only be requested from pending_review status (current: {$locked->status}).");
            }

            $now = now();
            $locked->status = 'clarification_needed';
            $locked->reviewed_by = $actor->id;
            $locked->reviewed_at = $now;
            $locked->review_note = $reviewNote;
            $locked->save();

            $this->recordAuditLog(
                event: 'relation_clarification_requested',
                actor: $actor,
                documentId: $locked->source_document_id,
                detail: [
                    'proposal_id'           => $locked->id,
                    'relation_id'           => null,
                    'actor_id'              => $actor->id,
                    'action'                => 'request_clarification',
                    'previous_status'       => 'pending_review',
                    'new_status'            => 'clarification_needed',
                    'initial_relation_type' => $locked->proposed_relation_type,
                    'final_relation_type'   => null,
                    'review_note'           => $reviewNote,
                    'target_document_id'    => $locked->target_document_id,
                    'timestamp'             => $now->toIso8601String(),
                ],
                ip: $ip
            );

            return $locked->fresh();
        });
    }

    /**
     * Respond to clarification without overwriting original proposal evidence or rationale.
     *
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     * @throws DomainException
     */
    public function respondClarification(
        User $actor,
        DocumentRelationProposal $proposal,
        string $responseNote,
        ?string $additionalEvidence = null,
        ?string $ip = null
    ): DocumentRelationProposal {
        $proposal->loadMissing('sourceDocument');

        if (!$this->policy->respondClarification($actor, $proposal)) {
            throw new AuthorizationException('User is not authorized to respond to clarification for this proposal.');
        }

        if (trim($responseNote) === '') {
            throw new InvalidArgumentException('Clarification response note is required.');
        }

        return DB::transaction(function () use ($actor, $proposal, $responseNote, $additionalEvidence, $ip) {
            /** @var DocumentRelationProposal $locked */
            $locked = DocumentRelationProposal::query()
                ->whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'clarification_needed') {
                throw new DomainException("Clarification response is only allowed when status is clarification_needed (current: {$locked->status}).");
            }

            $now = now();
            // Do NOT overwrite original evidence or rationale
            $locked->status = 'pending_review';
            $locked->save();

            $this->recordAuditLog(
                event: 'relation_clarification_responded',
                actor: $actor,
                documentId: $locked->source_document_id,
                detail: [
                    'proposal_id'            => $locked->id,
                    'relation_id'            => null,
                    'actor_id'               => $actor->id,
                    'action'                 => 'respond_clarification',
                    'previous_status'        => 'clarification_needed',
                    'new_status'             => 'pending_review',
                    'initial_relation_type'  => $locked->proposed_relation_type,
                    'final_relation_type'    => null,
                    'review_note'            => $responseNote,
                    'clarification_response' => $responseNote,
                    'additional_evidence'    => $additionalEvidence,
                    'target_document_id'     => $locked->target_document_id,
                    'timestamp'              => $now->toIso8601String(),
                ],
                ip: $ip
            );

            return $locked->fresh();
        });
    }

    /**
     * Soft-archive an official DocumentRelation with a mandatory archive_reason.
     *
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     * @throws DomainException
     */
    public function archiveOfficialRelation(
        User $actor,
        DocumentRelation $relation,
        string $archiveReason,
        ?string $ip = null
    ): DocumentRelation {
        if (!$this->policy->archive($actor)) {
            throw new AuthorizationException('Only MR or Director can archive official document relations.');
        }

        if (trim($archiveReason) === '') {
            throw new InvalidArgumentException('Archive reason is required.');
        }

        return DB::transaction(function () use ($actor, $relation, $archiveReason, $ip) {
            /** @var DocumentRelation $locked */
            $locked = DocumentRelation::query()
                ->whereKey($relation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->archived_at !== null) {
                throw new DomainException("Official relation #{$locked->id} is already archived.");
            }

            $now = now();
            $locked->archived_at = $now;
            $locked->save();

            $this->recordAuditLog(
                event: 'relation_archived',
                actor: $actor,
                documentId: $locked->document_id,
                detail: [
                    'proposal_id'           => $locked->proposal_id,
                    'relation_id'           => $locked->id,
                    'actor_id'              => $actor->id,
                    'action'                => 'archive',
                    'previous_status'       => 'active',
                    'new_status'            => 'archived',
                    'initial_relation_type' => $locked->relation_type,
                    'final_relation_type'   => $locked->relation_type,
                    'archive_reason'        => $archiveReason,
                    'target_document_id'    => $locked->related_document_id,
                    'timestamp'             => $now->toIso8601String(),
                ],
                ip: $ip
            );

            return $locked->fresh();
        });
    }

    protected function recordAuditLog(string $event, User $actor, ?int $documentId, array $detail, ?string $ip): void
    {
        AuditLog::create([
            'event'               => $event,
            'user_id'             => $actor->id,
            'document_id'         => $documentId,
            'document_version_id' => null,
            'detail'              => $detail,
            'ip'                  => $ip,
        ]);
    }
}
