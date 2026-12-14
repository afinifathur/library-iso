<?php

namespace App\Console\Commands;

use App\Services\LegacyRelationshipImportService;
use Illuminate\Console\Command;

class ImportLegacyRelationsCommand extends Command
{
    protected $signature = 'documents:import-legacy-relations
                            {--dry-run : Simulate import without writing to database}
                            {--user= : Optional user ID for proposed_by and audit log}';

    protected $description = 'Import valid legacy documents.related_links candidates into document_relation_proposals as pending_review';

    public function handle(LegacyRelationshipImportService $importer): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $userId = $this->option('user') !== null ? (int) $this->option('user') : null;

        $stats = $importer->import($dryRun, $userId, '127.0.0.1');

        $this->info($dryRun ? '=== DRY-RUN LEGACY RELATIONSHIP IMPORT ===' : '=== LEGACY RELATIONSHIP IMPORT COMPLETED ===');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Source Documents', $stats['source_documents']],
                ['Total URLs Scanned', $stats['total_urls_scanned']],
                ['Valid Candidates', $stats['valid_candidates']],
                ['Created Proposals', $stats['created']],
                ['Skipped (Duplicate Active)', $stats['skipped_duplicate']],
                ['Skipped (Invalid)', $stats['skipped_invalid']],
                ['Failed', $stats['failed']],
            ]
        );

        if (!empty($stats['invalid_details'])) {
            $this->warn('Skipped Invalid Links:');
            foreach ($stats['invalid_details'] as $item) {
                $this->line(sprintf(' - %s (ID %d) -> %s [%s]', $item['source_code'], $item['source_id'], $item['target_id'] ?? ($item['url'] ?? '?'), $item['reason']));
            }
        }

        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
