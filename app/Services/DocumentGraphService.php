<?php

namespace App\Services;

use App\Enums\DocumentSemanticRole;
use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\DocumentRelationProposal;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

class DocumentGraphService
{
    public function canViewNoVersion(?User $user): bool
    {
        return $user !== null
            && method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['admin', 'mr', 'director']);
    }

    public function canViewProposals(?User $user): bool
    {
        return $user !== null
            && $user->can('viewAnyProposal', DocumentRelationProposal::class);
    }

    /**
     * Build graph payload { meta, nodes, edges } strictly adhering to authorization and anti-dangling rules.
     */
    public function getGraphData(User $user, array $filters): array
    {
        $canViewNoVersion = $this->canViewNoVersion($user);
        $canViewProposals = $this->canViewProposals($user);

        $showOfficial = !isset($filters['show_official']) || filter_var($filters['show_official'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== false;
        $showPending = $canViewProposals && filter_var($filters['show_pending'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $includeIsolated = !isset($filters['include_isolated']) || filter_var($filters['include_isolated'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== false;

        $relationTypeFilter = !empty($filters['relation_type']) && in_array($filters['relation_type'], DocumentRelation::RELATION_TYPES, true)
            ? (string) $filters['relation_type']
            : null;

        $semanticRoleFilter = !empty($filters['semantic_role'])
            ? DocumentSemanticRole::tryFrom((string) $filters['semantic_role'])
            : null;

        $hierarchyOnly = filter_var($filters['hierarchy_only'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $depth = (int) ($filters['depth'] ?? 1);
        $depth = $depth === 2 ? 2 : 1;

        $requestedDir = (string) ($filters['direction'] ?? 'both');
        $direction = in_array($requestedDir, ['both', 'incoming', 'outgoing'], true)
            ? $requestedDir
            : 'both';

        // 1. Load minimal visible documents (NO plain_text / pasted_text)
        $visibleDocs = Document::query()
            ->select(['id', 'doc_code', 'title', 'department_id', 'category_id', 'current_version_id'])
            ->with([
                'department:id,code,name',
                'categoryRecord:id,code,name',
            ])
            ->when(!$canViewNoVersion, fn ($q) => $q->whereNotNull('current_version_id'))
            ->orderBy('doc_code')
            ->get()
            ->keyBy('id');

        // 2. Load active official relations (if enabled)
        $officialEdges = collect();
        $officialDegree = [];
        if ($showOfficial) {
            $officialRows = DocumentRelation::query()
                ->active()
                ->when($relationTypeFilter, fn ($q) => $q->where('relation_type', $relationTypeFilter))
                ->when($semanticRoleFilter, fn ($q) => $q->where('semantic_role', $semanticRoleFilter->value))
                ->when($hierarchyOnly, fn ($q) => $q->whereIn('semantic_role', DocumentSemanticRole::structuralValues()))
                ->get(['id', 'document_id', 'related_document_id', 'relation_type', 'semantic_role', 'origin']);

            foreach ($officialRows as $rel) {
                $src = (int) $rel->document_id;
                $tgt = (int) $rel->related_document_id;
                if ($src === $tgt || !$visibleDocs->has($src) || !$visibleDocs->has($tgt)) {
                    continue;
                }

                $officialDegree[$src] = ($officialDegree[$src] ?? 0) + 1;
                $officialDegree[$tgt] = ($officialDegree[$tgt] ?? 0) + 1;

                $officialEdges->push([
                    'id'                  => "official_{$rel->id}",
                    'edge_kind'           => 'official',
                    'record_id'           => (int) $rel->id,
                    'source'              => "doc_{$src}",
                    'target'              => "doc_{$tgt}",
                    'source_doc_id'       => $src,
                    'target_doc_id'       => $tgt,
                    'relation_type'       => $rel->relation_type,
                    'semantic_role'       => $rel->semantic_role?->value,
                    'semantic_role_label' => $rel->semantic_role?->label(),
                    'is_hierarchical'     => $rel->semantic_role?->isHierarchical() ?? false,
                    'status'              => 'approved',
                    'origin'              => $rel->origin ?? 'manual',
                ]);
            }
        }

        // 3. Load authorized active pending proposals ONLY if user has viewAnyProposal AND show_pending=1
        $pendingEdges = collect();
        $pendingDegree = [];
        if ($showPending) {
            $proposalRows = DocumentRelationProposal::query()
                ->visibleTo($user)
                ->active()
                ->when($relationTypeFilter, fn ($q) => $q->where('proposed_relation_type', $relationTypeFilter))
                ->when($semanticRoleFilter, fn ($q) => $q->where('semantic_role', $semanticRoleFilter->value))
                ->when($hierarchyOnly, fn ($q) => $q->whereIn('semantic_role', DocumentSemanticRole::structuralValues()))
                ->get(['id', 'source_document_id', 'target_document_id', 'proposed_relation_type', 'semantic_role', 'status', 'origin', 'confidence']);

            foreach ($proposalRows as $prop) {
                $src = (int) $prop->source_document_id;
                $tgt = (int) $prop->target_document_id;
                if ($src === $tgt || !$visibleDocs->has($src) || !$visibleDocs->has($tgt)) {
                    continue;
                }

                $pendingDegree[$src] = ($pendingDegree[$src] ?? 0) + 1;
                $pendingDegree[$tgt] = ($pendingDegree[$tgt] ?? 0) + 1;

                $pendingEdges->push([
                    'id'                  => "proposal_{$prop->id}",
                    'edge_kind'           => 'proposal',
                    'record_id'           => (int) $prop->id,
                    'source'              => "doc_{$src}",
                    'target'              => "doc_{$tgt}",
                    'source_doc_id'       => $src,
                    'target_doc_id'       => $tgt,
                    'relation_type'       => $prop->proposed_relation_type,
                    'semantic_role'       => $prop->semantic_role?->value,
                    'semantic_role_label' => $prop->semantic_role?->label(),
                    'is_hierarchical'     => $prop->semantic_role?->isHierarchical() ?? false,
                    'status'              => $prop->status,
                    'origin'              => $prop->origin,
                    'confidence'          => $prop->confidence !== null ? (float) $prop->confidence : null,
                ]);
            }
        }

        $allEnabledEdges = $officialEdges->concat($pendingEdges);

        // 4. Determine selected node IDs (either neighborhood focus OR metadata filters)
        $focusId = !empty($filters['focus_id']) && ctype_digit((string) $filters['focus_id'])
            ? (int) $filters['focus_id']
            : null;

        if ($focusId !== null) {
            if (!$visibleDocs->has($focusId)) {
                // Safe empty response without leaking document existence
                return [
                    'meta' => [
                        'total_nodes'          => 0,
                        'total_edges'          => 0,
                        'official_edges_count' => 0,
                        'pending_edges_count'  => 0,
                        'isolated_nodes_count' => 0,
                        'can_view_proposals'   => $canViewProposals,
                        'focus_id'             => $focusId,
                        'focus_accessible'     => false,
                        'depth'                => $depth,
                        'direction'            => $direction,
                    ],
                    'nodes' => [],
                    'edges' => [],
                ];
            }

            $selectedDocIds = $this->expandNeighborhood($focusId, $allEnabledEdges, $depth, $direction);
        } else {
            $selectedDocIds = $this->filterNodeIds($visibleDocs, $filters, $allEnabledEdges, $includeIsolated);
        }

        // 5. Anti-dangling filter: keep edges ONLY if BOTH endpoints exist in $selectedDocIds
        $selectedSet = array_flip($selectedDocIds);
        $finalEdges = $allEnabledEdges->filter(
            fn (array $e) => isset($selectedSet[$e['source_doc_id']], $selectedSet[$e['target_doc_id']])
        )->map(function (array $e) {
            unset($e['source_doc_id'], $e['target_doc_id']);
            return $e;
        })->values();

        $finalNodes = [];
        $isolatedCount = 0;
        foreach ($selectedDocIds as $docId) {
            /** @var Document $doc */
            $doc = $visibleDocs->get($docId);
            if (!$doc) {
                continue;
            }
            $nodeId = "doc_{$doc->id}";
            $offDeg = $officialDegree[$doc->id] ?? 0;
            $pendDeg = $canViewProposals ? ($pendingDegree[$doc->id] ?? 0) : 0;
            // Isolated status is strictly defined by active official relationships only
            $isIsolated = ($offDeg === 0);
            if ($isIsolated) {
                $isolatedCount++;
            }

            $finalNodes[] = [
                'id'              => $nodeId,
                'document_id'     => (int) $doc->id,
                'doc_code'        => $doc->doc_code,
                'title'           => $doc->title,
                'department_id'   => $doc->department_id ? (int) $doc->department_id : null,
                'department_code' => $doc->department?->code,
                'category_code'   => $doc->categoryRecord?->code,
                'is_isolated'     => $isIsolated,
                'official_degree' => $offDeg,
                'pending_degree'  => $pendDeg,
            ];
        }

        return [
            'meta' => [
                'total_nodes'          => count($finalNodes),
                'total_edges'          => $finalEdges->count(),
                'official_edges_count' => $finalEdges->where('edge_kind', 'official')->count(),
                'pending_edges_count'  => $canViewProposals ? $finalEdges->where('edge_kind', 'proposal')->count() : 0,
                'isolated_nodes_count' => $isolatedCount,
                'can_view_proposals'   => $canViewProposals,
                'focus_id'             => $focusId,
                'depth'                => $depth,
                'direction'            => $direction,
            ],
            'nodes' => $finalNodes,
            'edges' => $finalEdges->all(),
        ];
    }

    /**
     * Return concise node detail without loading plain_text or pasted_text.
     *
     * @throws AuthorizationException
     */
    public function getNodeDetail(Document $document, User $user): array
    {
        if (!$this->canViewNoVersion($user) && $document->current_version_id === null) {
            throw new AuthorizationException('You are not authorized to view this document.');
        }

        $document->loadMissing([
            'department:id,code,name',
            'categoryRecord:id,code,name',
            'activeVersion:id,version_label,status',
        ]);

        $canViewNoVersion = $this->canViewNoVersion($user);

        $outgoingCount = DocumentRelation::query()
            ->active()
            ->where('document_id', $document->id)
            ->when(!$canViewNoVersion, fn ($q) => $q->whereHas('targetDocument', fn ($qt) => $qt->whereNotNull('current_version_id')))
            ->count();

        $incomingCount = DocumentRelation::query()
            ->active()
            ->where('related_document_id', $document->id)
            ->when(!$canViewNoVersion, fn ($q) => $q->whereHas('sourceDocument', fn ($qs) => $qs->whereNotNull('current_version_id')))
            ->count();

        $pendingCount = 0;
        $outgoingPendingCount = 0;
        $incomingPendingCount = 0;
        $canViewProposals = $this->canViewProposals($user);
        if ($canViewProposals) {
            $basePending = DocumentRelationProposal::query()
                ->visibleTo($user)
                ->active()
                ->when(!$canViewNoVersion, function ($q) {
                    $q->whereHas('sourceDocument', fn ($qs) => $qs->whereNotNull('current_version_id'))
                      ->whereHas('targetDocument', fn ($qt) => $qt->whereNotNull('current_version_id'));
                });

            $outgoingPendingCount = (clone $basePending)->where('source_document_id', $document->id)->count();
            $incomingPendingCount = (clone $basePending)->where('target_document_id', $document->id)->count();
            $pendingCount = $outgoingPendingCount + $incomingPendingCount;
        }

        return [
            'id'              => "doc_{$document->id}",
            'document_id'     => (int) $document->id,
            'doc_code'        => $document->doc_code,
            'title'           => $document->title,
            'department_code' => $document->department?->code ?? '-',
            'department_name' => $document->department?->name ?? '-',
            'category_code'   => $document->categoryRecord?->code ?? 'NONE',
            'category_name'   => $document->categoryRecord?->name ?? 'Tanpa Kategori',
            'active_version'  => $document->activeVersion ? [
                'version_label' => $document->activeVersion->version_label,
                'status'        => $document->activeVersion->status,
            ] : null,
            'outgoing_official_count' => $outgoingCount,
            'incoming_official_count' => $incomingCount,
            'pending_proposals_count' => $pendingCount,
            'outgoing_pending_count'  => $outgoingPendingCount,
            'incoming_pending_count'  => $incomingPendingCount,
            'detail_url'              => route('documents.show', $document->id),
        ];
    }

    /**
     * Return detail for an official or proposal edge, enforcing policy & document visibility.
     *
     * @throws AuthorizationException
     */
    public function getEdgeDetail(string $kind, int $id, User $user): array
    {
        $canViewNoVersion = $this->canViewNoVersion($user);

        if ($kind === 'official') {
            $rel = DocumentRelation::query()
                ->with([
                    'sourceDocument:id,doc_code,title,department_id,current_version_id',
                    'sourceDocument.department:id,code',
                    'targetDocument:id,doc_code,title,department_id,current_version_id',
                    'targetDocument.department:id,code',
                    'approvedBy:id,name',
                ])
                ->findOrFail($id);

            if (!$canViewNoVersion && ($rel->sourceDocument?->current_version_id === null || $rel->targetDocument?->current_version_id === null)) {
                throw new AuthorizationException('You are not authorized to view this relationship.');
            }

            if ($rel->archived_at !== null && !$this->canViewProposals($user)) {
                throw new AuthorizationException('You are not authorized to view archived relationships.');
            }

            return [
                'edge_kind'                 => 'official',
                'record_id'                 => (int) $rel->id,
                'relation_type'             => $rel->relation_type,
                'semantic_role'             => $rel->semantic_role?->value,
                'semantic_role_label'       => $rel->semantic_role?->label(),
                'semantic_role_description' => $rel->semantic_role?->description(),
                'is_hierarchical'           => $rel->semantic_role?->isHierarchical() ?? false,
                'origin'                    => $rel->origin ?? 'manual',
                'status'        => $rel->archived_at ? 'archived' : 'active',
                'rationale'     => $rel->rationale ?: $rel->comment,
                'approved_by'   => $rel->approvedBy?->name,
                'approved_at'   => $rel->approved_at?->format('d M Y H:i'),
                'archived_at'   => $rel->archived_at?->format('d M Y H:i'),
                'source' => [
                    'document_id' => $rel->sourceDocument->id,
                    'doc_code'    => $rel->sourceDocument->doc_code,
                    'title'       => $rel->sourceDocument->title,
                    'department'  => $rel->sourceDocument->department?->code ?? '-',
                    'detail_url'  => route('documents.show', $rel->sourceDocument->id),
                ],
                'target' => [
                    'document_id' => $rel->targetDocument->id,
                    'doc_code'    => $rel->targetDocument->doc_code,
                    'title'       => $rel->targetDocument->title,
                    'department'  => $rel->targetDocument->department?->code ?? '-',
                    'detail_url'  => route('documents.show', $rel->targetDocument->id),
                ],
            ];
        }

        // Proposal edge
        $proposal = DocumentRelationProposal::query()
            ->with([
                'sourceDocument:id,doc_code,title,department_id,current_version_id',
                'sourceDocument.department:id,code',
                'targetDocument:id,doc_code,title,department_id,current_version_id',
                'targetDocument.department:id,code',
            ])
            ->findOrFail($id);

        if (!$user->can('viewProposal', $proposal)) {
            throw new AuthorizationException('You are not authorized to view this proposal.');
        }

        if (!$canViewNoVersion && ($proposal->sourceDocument?->current_version_id === null || $proposal->targetDocument?->current_version_id === null)) {
            throw new AuthorizationException('You are not authorized to view this proposal.');
        }

        return [
            'edge_kind'                 => 'proposal',
            'record_id'                 => (int) $proposal->id,
            'proposed_relation_type'    => $proposal->proposed_relation_type,
            'semantic_role'             => $proposal->semantic_role?->value,
            'semantic_role_label'       => $proposal->semantic_role?->label(),
            'semantic_role_description' => $proposal->semantic_role?->description(),
            'is_hierarchical'           => $proposal->semantic_role?->isHierarchical() ?? false,
            'origin'                    => $proposal->origin,
            'status'                 => $proposal->status,
            'evidence'               => $proposal->evidence,
            'rationale'              => $proposal->rationale,
            'confidence'             => $proposal->confidence !== null ? (float) $proposal->confidence : null,
            'review_url'             => route('relations.proposals.index', ['search' => $proposal->sourceDocument->doc_code]),
            'source' => [
                'document_id' => $proposal->sourceDocument->id,
                'doc_code'    => $proposal->sourceDocument->doc_code,
                'title'       => $proposal->sourceDocument->title,
                'department'  => $proposal->sourceDocument->department?->code ?? '-',
                'detail_url'  => route('documents.show', $proposal->sourceDocument->id),
            ],
            'target' => [
                'document_id' => $proposal->targetDocument->id,
                'doc_code'    => $proposal->targetDocument->doc_code,
                'title'       => $proposal->targetDocument->title,
                'department'  => $proposal->targetDocument->department?->code ?? '-',
                'detail_url'  => route('documents.show', $proposal->targetDocument->id),
            ],
        ];
    }

    protected function expandNeighborhood(int $focusId, Collection $edges, int $depth, string $direction = 'both'): array
    {
        $adj = [];
        foreach ($edges as $e) {
            $s = $e['source_doc_id'];
            $t = $e['target_doc_id'];
            if ($direction === 'both' || $direction === 'outgoing') {
                $adj[$s][] = $t;
            }
            if ($direction === 'both' || $direction === 'incoming') {
                $adj[$t][] = $s;
            }
        }

        $visited = [$focusId => true];
        $frontier = [$focusId];

        for ($hop = 0; $hop < $depth; $hop++) {
            $nextFrontier = [];
            foreach ($frontier as $nodeId) {
                foreach ($adj[$nodeId] ?? [] as $neighborId) {
                    if (!isset($visited[$neighborId])) {
                        $visited[$neighborId] = true;
                        $nextFrontier[] = $neighborId;
                    }
                }
            }
            $frontier = $nextFrontier;
            if (empty($frontier)) {
                break;
            }
        }

        return array_keys($visited);
    }

    protected function filterNodeIds(Collection $visibleDocs, array $filters, Collection $enabledEdges, bool $includeIsolated): array
    {
        $search = !empty($filters['search']) ? mb_strtolower(trim((string) $filters['search'])) : null;
        $department = !empty($filters['department']) ? (string) $filters['department'] : null;
        $category = !empty($filters['category']) ? (string) $filters['category'] : null;

        $connectedSet = [];
        if (!$includeIsolated) {
            foreach ($enabledEdges as $e) {
                $connectedSet[$e['source_doc_id']] = true;
                $connectedSet[$e['target_doc_id']] = true;
            }
        }

        $ids = [];
        foreach ($visibleDocs as $doc) {
            if (!$includeIsolated && !isset($connectedSet[$doc->id])) {
                continue;
            }

            if ($department !== null) {
                if (ctype_digit($department)) {
                    if ((int) $doc->department_id !== (int) $department) {
                        continue;
                    }
                } elseif (($doc->department?->code ?? '') !== $department) {
                    continue;
                }
            }

            if ($category !== null) {
                if ($category === 'none') {
                    if ($doc->category_id !== null) {
                        continue;
                    }
                } elseif (ctype_digit($category)) {
                    if ((int) $doc->category_id !== (int) $category) {
                        continue;
                    }
                } elseif (($doc->categoryRecord?->code ?? '') !== $category) {
                    continue;
                }
            }

            if ($search !== null) {
                $haystackCode = mb_strtolower((string) $doc->doc_code);
                $haystackTitle = mb_strtolower((string) $doc->title);
                if (!str_contains($haystackCode, $search) && !str_contains($haystackTitle, $search)) {
                    continue;
                }
            }

            $ids[] = (int) $doc->id;
        }

        return $ids;
    }
}
