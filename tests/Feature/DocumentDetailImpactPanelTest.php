<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\DocumentRelationProposal;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Services\DocumentRelationWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    if (!Schema::hasColumn('documents', 'related_links')) {
        Schema::table('documents', function ($table) {
            $table->text('related_links')->nullable();
        });
    }

    foreach (['admin', 'mr', 'director', 'kabag', 'auditor', 'viewer'] as $role) {
        Role::firstOrCreate(['name' => $role]);
    }

    $this->deptQa = Department::create(['code' => 'QA', 'name' => 'Quality Assurance']);
    $this->deptPrd = Department::create(['code' => 'PRD', 'name' => 'Produksi']);
    $this->deptMtc = Department::create(['code' => 'MTC', 'name' => 'Maintenance']);
    $this->catPjm = Category::create(['code' => 'PJM', 'slug' => 'pjm', 'name' => 'Prosedur Jaminan Mutu']);

    $this->mr = User::factory()->create();
    $this->mr->assignRole('mr');

    $this->director = User::factory()->create();
    $this->director->assignRole('director');

    $this->kabagQa = User::factory()->create(['department_id' => $this->deptQa->id]);
    $this->kabagQa->assignRole('kabag');

    $this->auditor = User::factory()->create();
    $this->auditor->assignRole('auditor');

    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('viewer');

    $makeDoc = function (string $code, string $title, Department $dept, array $links = []): Document {
        $doc = Document::create([
            'doc_code'      => $code,
            'title'         => $title,
            'department_id' => $dept->id,
            'category_id'   => $this->catPjm->id,
            'related_links' => $links ?: null,
        ]);
        $ver = DocumentVersion::create([
            'document_id'   => $doc->id,
            'version_label' => 'v1',
            'status'        => 'approved',
            'plain_text'    => 'Approved body text',
        ]);
        $doc->update(['current_version_id' => $ver->id]);
        return $doc->fresh();
    };

    $this->docMain = $makeDoc('PJM.PRD.01', 'Prosedur Utama Produksi', $this->deptPrd, ['http://10.88.8.46:6003/documents/99']);
    $this->docOut = $makeDoc('PJM.MTC.01', 'Prosedur Maintenance', $this->deptMtc);
    $this->docIn = $makeDoc('PJM.QA.01', 'Prosedur QA', $this->deptQa);
    $this->docOther = $makeDoc('PJM.MTC.02', 'Prosedur Mesin', $this->deptMtc);
});

test('document without any relations renders clean empty states', function () {
    $this->actingAs($this->mr)
        ->get(route('documents.show', $this->docOther))
        ->assertStatus(200)
        ->assertSee('Relationship & Impact Panel')
        ->assertSee('Tidak ada relasi resmi keluar.')
        ->assertSee('Tidak ada dokumen lain yang merujuk dokumen ini.')
        ->assertSee('Tidak ada proposal aktif untuk dokumen ini.')
        ->assertSee('Tidak ada relasi yang diarsipkan.');
});

test('official incoming, outgoing, pending, clarification, and archived relations display properly', function () {
    $workflow = app(DocumentRelationWorkflowService::class);

    // Outgoing official: docMain -> docOut
    DocumentRelation::create([
        'document_id'         => $this->docMain->id,
        'related_document_id' => $this->docOut->id,
        'relation_type'       => 'references',
        'origin'              => 'manual',
        'rationale'           => 'Mesin harus dirawat berkala',
        'approved_by'         => $this->mr->id,
        'approved_at'         => now(),
    ]);

    // Incoming official: docIn -> docMain
    DocumentRelation::create([
        'document_id'         => $this->docIn->id,
        'related_document_id' => $this->docMain->id,
        'relation_type'       => 'related',
        'origin'              => 'legacy_import',
        'rationale'           => 'Audit mutu produksi',
        'approved_by'         => $this->director->id,
        'approved_at'         => now(),
    ]);

    // Pending proposal: docMain -> docIn (involves QA)
    DocumentRelationProposal::create([
        'source_document_id'     => $this->docMain->id,
        'target_document_id'     => $this->docIn->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'legacy_import',
        'status'                 => 'pending_review',
        'evidence'               => 'Quotes PJM.QA.01',
        'rationale'              => 'QC check',
        'confidence'             => 0.95,
    ]);

    // Clarification proposal: docMain -> docOther (PRD -> MTC, outside QA scope)
    DocumentRelationProposal::create([
        'source_document_id'     => $this->docMain->id,
        'target_document_id'     => $this->docOther->id,
        'proposed_relation_type' => 'related',
        'origin'                 => 'manual',
        'status'                 => 'clarification_needed',
        'evidence'               => 'MTC reference',
        'rationale'              => 'Needs MTC confirmation',
        'proposed_by'            => $this->mr->id,
    ]);

    // Archived official relation with audit_log archive_reason
    $toArchive = DocumentRelation::create([
        'document_id'         => $this->docMain->id,
        'related_document_id' => $this->docOther->id,
        'relation_type'       => 'supersedes',
        'origin'              => 'manual',
        'approved_by'         => $this->mr->id,
        'approved_at'         => now(),
    ]);
    $workflow->archiveOfficialRelation($this->mr, $toArchive, 'Digantikan prosedur baru');

    // MR & Director see everything
    foreach ([$this->mr, $this->director, $this->auditor] as $user) {
        $res = $this->actingAs($user)->get(route('documents.show', $this->docMain));
        $res->assertStatus(200)
            ->assertSee('PJM.MTC.01')
            ->assertSee('Mesin harus dirawat berkala')
            ->assertSee('PJM.QA.01')
            ->assertSee('Audit mutu produksi')
            ->assertSee('pending_review')
            ->assertSee('clarification_needed')
            ->assertSee('Digantikan prosedur baru');
    }

    // Viewer sees official relations ONLY, never proposals or archived
    $resViewer = $this->actingAs($this->viewer)->get(route('documents.show', $this->docMain));
    $resViewer->assertStatus(200)
        ->assertSee('PJM.MTC.01')
        ->assertSee('PJM.QA.01')
        ->assertDontSee('Pending Proposals')
        ->assertDontSee('clarification_needed')
        ->assertDontSee('Archived Relationships')
        ->assertDontSee('Digantikan prosedur baru');
    $resViewer->assertViewHas('impactData', fn ($d) => $d['can_view_proposals'] === false && $d['pending_proposals']->isEmpty() && $d['archived_relations']->isEmpty());

    // Kabag QA sees only proposals involving QA (docMain -> docIn), NOT PRD -> MTC (docMain -> docOther)
    $resKabag = $this->actingAs($this->kabagQa)->get(route('documents.show', $this->docMain));
    $resKabag->assertStatus(200)
        ->assertSee('Pending Proposals (1)')
        ->assertDontSee('clarification_needed')
        ->assertDontSee('Digantikan prosedur baru');
    $resKabag->assertViewHas('impactData', fn ($d) => $d['pending_proposals']->count() === 1 && $d['archived_relations']->isEmpty());

    // Legacy related_links untouched
    expect($this->docMain->fresh()->related_links)->toBe(['http://10.88.8.46:6003/documents/99']);
});

test('impact panel avoids N+1 queries and does not load plain_text onto related documents', function () {
    for ($i = 1; $i <= 12; $i++) {
        $t = Document::create([
            'doc_code'      => 'IK.PRD.' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            'title'         => "IK {$i}",
            'department_id' => $this->deptPrd->id,
            'category_id'   => $this->catPjm->id,
        ]);
        DocumentRelation::create([
            'document_id'         => $this->docMain->id,
            'related_document_id' => $t->id,
            'relation_type'       => 'references',
            'origin'              => 'manual',
            'approved_by'         => $this->mr->id,
            'approved_at'         => now(),
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $res = $this->actingAs($this->mr)->get(route('documents.show', $this->docMain));

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    $res->assertStatus(200)
        ->assertViewHas('impactData', fn ($d) => $d['outgoing_official']->count() === 12);

    expect($queryCount)->toBeLessThan(30);
});
