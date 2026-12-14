<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\DocumentRelationProposal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DocumentRelationImpactService
{
    /**
     * Build the Document Relationship Impact Panel dataset for DocumentController@show.
     * Strictly read-only, eager-loaded (no N+1, no longtext), and role-scoped.
     */
    public function getImpactSummary(Document $document, ?User $user): array
    {
        $outgoingOfficial = DocumentRelation::query()
            ->active()
            ->where('document_id', $document->id)
            ->with([
                'targetDocument:id,doc_code,title,department_id',
                'targetDocument.department:id,code,name',
            ])
            ->orderBy('id')
            ->get();

        $incomingOfficial = DocumentRelation::query()
            ->active()
            ->where('related_document_id', $document->id)
            ->with([
                'sourceDocument:id,doc_code,title,department_id',
                'sourceDocument.department:id,code,name',
            ])
            ->orderBy('id')
            ->get();

        $canViewProposals = $user !== null
            && $user->can('viewAnyProposal', DocumentRelationProposal::class);

        $pendingProposals = collect();
        if ($canViewProposals) {
            $pendingProposals = DocumentRelationProposal::query()
                ->visibleTo($user)
                ->active()
                ->where(function (Builder $q) use ($document) {
                    $q->where('source_document_id', $document->id)
                      ->orWhere('target_document_id', $document->id);
                })
                ->with([
                    'sourceDocument:id,doc_code,title,department_id',
                    'sourceDocument.department:id,code,name',
                    'targetDocument:id,doc_code,title,department_id',
                    'targetDocument.department:id,code,name',
                ])
                ->orderByDesc('id')
                ->get();
        }

        // Archived relationships visible to global governance roles and dept-scoped Kabag (hidden from Viewer)
        $canViewArchived = $canViewProposals;
        $archivedRelations = collect();

        if ($canViewArchived) {
            $archivedQuery = DocumentRelation::query()
                ->whereNotNull('archived_at')
                ->where(function (Builder $q) use ($document) {
                    $q->where('document_id', $document->id)
                      ->orWhere('related_document_id', $document->id);
                })
                ->with([
                    'sourceDocument:id,doc_code,title,department_id',
                    'sourceDocument.department:id,code,name',
                    'targetDocument:id,doc_code,title,department_id',
                    'targetDocument.department:id,code,name',
                ]);

            if ($user->hasRole('kabag') && !$user->hasAnyRole(['mr', 'director', 'admin', 'auditor'])) {
                $deptIds = $user->accessibleDepartmentIds();
                if (empty($deptIds)) {
                    $archivedQuery->whereRaw('1 = 0');
                } else {
                    $archivedQuery->where(function (Builder $q) use ($deptIds) {
                        $q->whereHas('sourceDocument', fn (Builder $qs) => $qs->whereIn('department_id', $deptIds))
                          ->orWhereHas('targetDocument', fn (Builder $qt) => $qt->whereIn('department_id', $deptIds));
                    });
                }
            }

            $archivedRelations = $archivedQuery->orderByDesc('archived_at')->get();
            $this->attachArchiveReasons($archivedRelations);
        }

        return [
            'outgoing_official'  => $outgoingOfficial,
            'incoming_official'  => $incomingOfficial,
            'can_view_proposals' => $canViewProposals,
            'pending_proposals'  => $pendingProposals,
            'can_view_archived'  => $canViewArchived,
            'archived_relations' => $archivedRelations,
        ];
    }

    /**
     * Batch-load archive reasons from audit_logs in a single query without inventing reasons.
     */
    protected function attachArchiveReasons(Collection $archivedRelations): void
    {
        if ($archivedRelations->isEmpty()) {
            return;
        }

        $sourceDocIds = $archivedRelations->pluck('document_id')->unique()->values()->all();
        $relationIds = $archivedRelations->pluck('id')->map(fn ($id) => (int) $id)->all();

        $logs = AuditLog::query()
            ->where('event', 'relation_archived')
            ->whereIn('document_id', $sourceDocIds)
            ->orderByDesc('id')
            ->get(['id', 'document_id', 'detail']);

        $reasonMap = [];
        foreach ($logs as $log) {
            $relId = (int) ($log->detail['relation_id'] ?? 0);
            if ($relId > 0 && in_array($relId, $relationIds, true) && !isset($reasonMap[$relId])) {
                $reason = $log->detail['archive_reason'] ?? null;
                if (is_string($reason) && trim($reason) !== '') {
                    $reasonMap[$relId] = trim($reason);
                }
            }
        }

        foreach ($archivedRelations as $rel) {
            $rel->setAttribute('archive_reason', $reasonMap[(int) $rel->id] ?? null);
        }
    }
}
