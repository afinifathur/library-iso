<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentRelationProposal;
use App\Models\DocumentVersion;
use App\Services\LegacyRelationshipImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    if (!Schema::hasColumn('documents', 'related_links')) {
        Schema::table('documents', function ($table) {
            $table->text('related_links')->nullable();
        });
    }

    $this->dept = Department::create(['code' => 'QA', 'name' => 'Quality Assurance']);
    $this->catPjm = Category::create(['code' => 'PJM', 'slug' => 'pjm', 'name' => 'Prosedur Jaminan Mutu']);
    $this->catIk = Category::create(['code' => 'IK', 'slug' => 'ik', 'name' => 'Instruksi Kerja']);

    $this->docTarget1 = Document::create([
        'doc_code'      => 'IK.QA.01',
        'title'         => 'Instruksi Kerja Satu',
        'department_id' => $this->dept->id,
        'category_id'   => $this->catIk->id,
    ]);

    $this->docTarget2 = Document::create([
        'doc_code'      => 'PJM.QA.02',
        'title'         => 'Prosedur Dua',
        'department_id' => $this->dept->id,
        'category_id'   => $this->catPjm->id,
    ]);

    $this->docSource = Document::create([
        'doc_code'      => 'PJM.QA.01',
        'title'         => 'Prosedur Utama',
        'department_id' => $this->dept->id,
        'category_id'   => $this->catPjm->id,
    ]);

    $ver = DocumentVersion::create([
        'document_id'   => $this->docSource->id,
        'version_label' => 'v1',
        'status'        => 'approved',
        'plain_text'    => 'Sesuai dengan IK.QA.01 untuk pemeriksaan.',
    ]);
    $this->docSource->update(['current_version_id' => $ver->id]);

    // Mix: 2 valid (target1, target2), 1 self-ref (docSource->id), 1 missing (999999)
    $this->docSource->update([
        'related_links' => [
            "http://10.88.8.46:6003/documents/{$this->docTarget1->id}",
            "http://10.88.8.46:6003/documents/{$this->docTarget2->id}",
            "http://10.88.8.46:6003/documents/{$this->docSource->id}",
            'http://10.88.8.46:6003/documents/999999',
        ],
    ]);
});

test('dry-run simulates import without writing proposals or audit logs', function () {
    $service = app(LegacyRelationshipImportService::class);
    $stats = $service->import(true);

    expect($stats['total_urls_scanned'])->toBe(4);
    expect($stats['valid_candidates'])->toBe(2);
    expect($stats['created'])->toBe(2);
    expect($stats['skipped_invalid'])->toBe(2);
    expect(DocumentRelationProposal::count())->toBe(0);
    expect(AuditLog::count())->toBe(0);
});

test('real import creates pending_review legacy_import proposals, skips invalid, and prevents duplicates', function () {
    $originalLinks = $this->docSource->fresh()->related_links;
    $service = app(LegacyRelationshipImportService::class);

    // First run
    $stats1 = $service->import(false);
    expect($stats1['valid_candidates'])->toBe(2);
    expect($stats1['created'])->toBe(2);
    expect($stats1['skipped_invalid'])->toBe(2);
    expect($stats1['skipped_duplicate'])->toBe(0);
    expect($stats1['failed'])->toBe(0);

    $proposals = DocumentRelationProposal::orderBy('id')->get();
    expect($proposals)->toHaveCount(2);

    foreach ($proposals as $p) {
        expect($p->origin)->toBe('legacy_import');
        expect($p->status)->toBe('pending_review');
        expect($p->active_dedup_key)->toBe("{$p->source_document_id}:{$p->target_document_id}:{$p->proposed_relation_type}");
        expect($p->source_document_id)->not->toBe($p->target_document_id);
    }

    // Verified citation extracted for IK.QA.01
    $ikProposal = $proposals->firstWhere('target_document_id', $this->docTarget1->id);
    expect($ikProposal->proposed_relation_type)->toBe('references');
    expect($ikProposal->evidence)->toContain('IK.QA.01');

    // Audit log created
    expect(AuditLog::where('event', 'legacy_relations_imported')->count())->toBe(1);

    // No official document_relations created & related_links untouched
    expect(DB::table('document_relations')->count())->toBe(0);
    expect($this->docSource->fresh()->related_links)->toBe($originalLinks);

    // Second run (idempotency / deduplication)
    $stats2 = $service->import(false);
    expect($stats2['created'])->toBe(0);
    expect($stats2['skipped_duplicate'])->toBe(2);
    expect(DocumentRelationProposal::count())->toBe(2);
});
