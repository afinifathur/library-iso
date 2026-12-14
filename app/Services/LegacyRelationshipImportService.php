<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentRelationProposal;
use Illuminate\Support\Facades\DB;
use Throwable;

class LegacyRelationshipImportService
{
    protected const HIERARCHY = [
        'MJM' => 1,
        'PJM' => 2,
        'IK'  => 3,
        'UT'  => 3,
        'FR'  => 4,
        'DP'  => 4,
        'DE'  => 4,
    ];

    /**
     * Import valid legacy related_links candidates into document_relation_proposals
     * as pending_review proposals (never auto-approved).
     */
    public function import(bool $dryRun = false, ?int $actorUserId = null, ?string $ip = null): array
    {
        $stats = [
            'dry_run'                 => $dryRun,
            'source_documents'        => 0,
            'total_urls_scanned'      => 0,
            'valid_candidates'        => 0,
            'created'                 => 0,
            'skipped_duplicate'       => 0,
            'skipped_invalid'         => 0,
            'failed'                  => 0,
            'invalid_details'         => [],
            'failed_details'          => [],
        ];

        $sourceDocs = Document::query()
            ->whereNotNull('related_links')
            ->whereRaw("TRIM(related_links) != ''")
            ->whereRaw("REPLACE(REPLACE(REPLACE(TRIM(related_links), ' ', ''), CHAR(9), ''), CHAR(10), '') != '[]'")
            ->with([
                'categoryRecord:id,code',
                'activeVersion:id,document_id,plain_text,pasted_text',
            ])
            ->orderBy('id')
            ->get();

        // Preload existing documents map for O(1) target existence & metadata lookup
        $allDocs = Document::query()
            ->with([
                'categoryRecord:id,code',
                'activeVersion:id,document_id,plain_text,pasted_text',
            ])
            ->get()
            ->keyBy('id');

        $runner = function () use ($sourceDocs, $allDocs, $dryRun, $actorUserId, $ip, &$stats) {
            foreach ($sourceDocs as $sourceDoc) {
                $links = is_array($sourceDoc->related_links) ? $sourceDoc->related_links : [];
                if (empty($links)) {
                    continue;
                }

                $stats['source_documents']++;

                foreach ($links as $url) {
                    $stats['total_urls_scanned']++;

                    if (!is_string($url) || !preg_match('#/documents/(\d+)$#', trim($url), $m)) {
                        $stats['skipped_invalid']++;
                        $stats['invalid_details'][] = [
                            'source_id' => $sourceDoc->id,
                            'source_code' => $sourceDoc->doc_code,
                            'url' => $url,
                            'reason' => 'Unparseable URL',
                        ];
                        continue;
                    }

                    $targetId = (int) $m[1];

                    if ($targetId === (int) $sourceDoc->id) {
                        $stats['skipped_invalid']++;
                        $stats['invalid_details'][] = [
                            'source_id' => $sourceDoc->id,
                            'source_code' => $sourceDoc->doc_code,
                            'target_id' => $targetId,
                            'reason' => 'Self-reference',
                        ];
                        continue;
                    }

                    $targetDoc = $allDocs->get($targetId);
                    if (!$targetDoc) {
                        $stats['skipped_invalid']++;
                        $stats['invalid_details'][] = [
                            'source_id' => $sourceDoc->id,
                            'source_code' => $sourceDoc->doc_code,
                            'target_id' => $targetId,
                            'reason' => 'Target document not found',
                        ];
                        continue;
                    }

                    $stats['valid_candidates']++;

                    $proposedType = $this->inferCandidateType($sourceDoc, $targetDoc);
                    $dedupKey = sprintf('%d:%d:%s', $sourceDoc->id, $targetId, $proposedType);

                    $existsActive = DocumentRelationProposal::query()
                        ->where('active_dedup_key', $dedupKey)
                        ->exists();

                    if ($existsActive) {
                        $stats['skipped_duplicate']++;
                        continue;
                    }

                    [$evidence, $rationale, $confidence] = $this->extractEvidenceAndRationale($sourceDoc, $targetDoc);

                    if ($dryRun) {
                        $stats['created']++;
                        continue;
                    }

                    try {
                        DocumentRelationProposal::create([
                            'source_document_id'     => $sourceDoc->id,
                            'target_document_id'     => $targetId,
                            'proposed_relation_type' => $proposedType,
                            'origin'                 => 'legacy_import',
                            'status'                 => 'pending_review',
                            'evidence'               => $evidence,
                            'rationale'              => $rationale,
                            'confidence'             => $confidence,
                            'proposed_by'            => $actorUserId,
                        ]);

                        $stats['created']++;
                    } catch (Throwable $e) {
                        $stats['failed']++;
                        $stats['failed_details'][] = [
                            'source_id' => $sourceDoc->id,
                            'target_id' => $targetId,
                            'type'      => $proposedType,
                            'error'     => $e->getMessage(),
                        ];
                    }
                }
            }

            if (!$dryRun) {
                AuditLog::create([
                    'event'               => 'legacy_relations_imported',
                    'user_id'             => $actorUserId,
                    'document_id'         => null,
                    'document_version_id' => null,
                    'detail'              => [
                        'source_documents'   => $stats['source_documents'],
                        'total_urls_scanned' => $stats['total_urls_scanned'],
                        'valid_candidates'   => $stats['valid_candidates'],
                        'created'            => $stats['created'],
                        'skipped_duplicate'  => $stats['skipped_duplicate'],
                        'skipped_invalid'    => $stats['skipped_invalid'],
                        'failed'             => $stats['failed'],
                        'invalid_details'    => $stats['invalid_details'],
                    ],
                    'ip'                  => $ip,
                ]);
            }
        };

        if ($dryRun) {
            $runner();
        } else {
            DB::transaction($runner);
        }

        return $stats;
    }

    protected function inferCandidateType(Document $sourceDoc, Document $targetDoc): string
    {
        $srcCat = $sourceDoc->categoryRecord?->code ?? '';
        $tgtCat = $targetDoc->categoryRecord?->code ?? '';
        $hs = self::HIERARCHY[$srcCat] ?? 9;
        $ht = self::HIERARCHY[$tgtCat] ?? 9;

        return $hs < $ht ? 'references' : 'related';
    }

    protected function extractEvidenceAndRationale(Document $sourceDoc, Document $targetDoc): array
    {
        $srcText = trim((string) ($sourceDoc->activeVersion?->plain_text ?: $sourceDoc->activeVersion?->pasted_text ?: ''));
        $tgtText = trim((string) ($targetDoc->activeVersion?->plain_text ?: $targetDoc->activeVersion?->pasted_text ?: ''));

        $srcNormalized = preg_replace('/\s+/', ' ', $srcText) ?? '';
        $tgtNormalized = preg_replace('/\s+/', ' ', $tgtText) ?? '';

        if ($srcNormalized !== '' && stripos($srcNormalized, $targetDoc->doc_code) !== false) {
            $pos = stripos($srcNormalized, $targetDoc->doc_code);
            $start = max(0, $pos - 60);
            $snippet = substr($srcNormalized, $start, 180);
            return [
                $snippet,
                "Legacy import (Verified): Kode target {$targetDoc->doc_code} dikutip eksplisit di teks dokumen sumber.",
                0.95,
            ];
        }

        if ($tgtNormalized !== '' && stripos($tgtNormalized, $sourceDoc->doc_code) !== false) {
            $pos = stripos($tgtNormalized, $sourceDoc->doc_code);
            $start = max(0, $pos - 60);
            $snippet = substr($tgtNormalized, $start, 180);
            return [
                $snippet,
                "Legacy import (Inferred): Teks target mengutip balik sumber {$sourceDoc->doc_code}; perlu konfirmasi MR.",
                0.70,
            ];
        }

        return [
            null,
            'Legacy import (Needs Review): Berasal dari documents.related_links; perlu verifikasi substantif MR.',
            0.50,
        ];
    }
}
