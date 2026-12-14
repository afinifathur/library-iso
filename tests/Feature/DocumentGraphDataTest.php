<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\DocumentRelationProposal;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Services\DocumentGraphService;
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
    $this->catIk = Category::create(['code' => 'IK', 'slug' => 'ik', 'name' => 'Instruksi Kerja']);

    $this->mr = User::factory()->create();
    $this->mr->assignRole('mr');

    $this->director = User::factory()->create();
    $this->director->assignRole('director');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->kabagQa = User::factory()->create(['department_id' => $this->deptQa->id]);
    $this->kabagQa->assignRole('kabag');

    $this->auditor = User::factory()->create();
    $this->auditor->assignRole('auditor');

    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('viewer');

    $makeDoc = function (string $code, string $title, Department $dept, Category $cat, bool $approved = true): Document {
        $doc = Document::create([
            'doc_code'      => $code,
            'title'         => $title,
            'department_id' => $dept->id,
            'category_id'   => $cat->id,
        ]);
        if ($approved) {
            $ver = DocumentVersion::create([
                'document_id'   => $doc->id,
                'version_label' => 'v1',
                'status'        => 'approved',
                'plain_text'    => 'SENSITIVE_LONGTEXT_SHOULD_NOT_LOAD',
                'pasted_text'   => 'SENSITIVE_PASTED_SHOULD_NOT_LOAD',
            ]);
            $doc->update(['current_version_id' => $ver->id]);
        }
        return $doc->fresh();
    };

    // Chain for depth 1 & 2: docA -> docB -> docC; plus isolated docIso; plus NO_VERSION docNoVer
    $this->docA = $makeDoc('PJM.QA.01', 'Prosedur QA', $this->deptQa, $this->catPjm);
    $this->docB = $makeDoc('IK.PRD.01', 'Instruksi Produksi', $this->deptPrd, $this->catIk);
    $this->docC = $makeDoc('IK.MTC.01', 'Instruksi Maintenance', $this->deptMtc, $this->catIk);
    $this->docIso = $makeDoc('PJM.MTC.02', 'Dokumen Terisolasi', $this->deptMtc, $this->catPjm);
    $this->docNoVer = $makeDoc('PJM.QA.99', 'Dokumen Tanpa Versi', $this->deptQa, $this->catPjm, false);

    // Active official: A -> B (references), B -> C (related)
    $this->relAB = DocumentRelation::create([
        'document_id'         => $this->docA->id,
        'related_document_id' => $this->docB->id,
        'relation_type'       => 'references',
        'origin'              => 'manual',
        'rationale'           => 'A references B',
        'approved_by'         => $this->mr->id,
        'approved_at'         => now(),
    ]);

    $this->relBC = DocumentRelation::create([
        'document_id'         => $this->docB->id,
        'related_document_id' => $this->docC->id,
        'relation_type'       => 'related',
        'origin'              => 'legacy_import',
        'approved_by'         => $this->mr->id,
        'approved_at'         => now(),
    ]);

    // Archived official: A -> C (must NOT appear as active edge)
    $this->relArchived = DocumentRelation::create([
        'document_id'         => $this->docA->id,
        'related_document_id' => $this->docC->id,
        'relation_type'       => 'supersedes',
        'origin'              => 'manual',
        'approved_by'         => $this->mr->id,
        'approved_at'         => now(),
        'archived_at'         => now(),
    ]);

    // Pending proposals:
    // 1) QA -> PRD (within Kabag QA scope)
    $this->propQaPrd = DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docB->id,
        'proposed_relation_type' => 'related',
        'origin'                 => 'legacy_import',
        'status'                 => 'pending_review',
        'evidence'               => 'QA->PRD evidence',
        'confidence'             => 0.85,
    ]);

    // 2) PRD -> MTC (OUTSIDE Kabag QA scope!)
    $this->propPrdMtc = DocumentRelationProposal::create([
        'source_document_id'     => $this->docB->id,
        'target_document_id'     => $this->docC->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'manual',
        'status'                 => 'clarification_needed',
        'evidence'               => 'PRD->MTC evidence',
        'proposed_by'            => $this->mr->id,
    ]);
});

test('graph page shell renders for authenticated users and blocks guests', function () {
    $this->get(route('documents.graph'))->assertRedirect(route('login'));

    $this->actingAs($this->viewer)
        ->get(route('documents.graph'))
        ->assertStatus(200)
        ->assertSee('Document Relationship Graph')
        ->assertSee('vendor/cytoscape/cytoscape.min.js')
        ->assertSee('Dokumen tanpa hubungan resmi yang tercatat.')
        ->assertSee('Graph View')
        ->assertDontSee('id="gvPending"', false);

    $this->actingAs($this->mr)
        ->get(route('documents.graph'))
        ->assertStatus(200)
        ->assertSee('id="gvPending"', false)
        ->assertSee('id="btnFullscreenGraph"', false)
        ->assertSee('id="btnExpandGraph"', false)
        ->assertSee('id="btnToggleInspector"', false)
        ->assertSee('id="btnToggleFilters"', false)
        ->assertSee('zoomGraph(1.2)', false)
        ->assertSee('zoomGraph(0.83)', false)
        ->assertSee('id="gvDirection"', false)
        ->assertSee('id="gvSpacing"', false)
        ->assertSee('id="gvLabels"', false);
});

test('nodes enforce NO_VERSION visibility and include isolated nodes', function () {
    // MR sees all 5 documents (including NO_VERSION and isolated)
    $resMr = $this->actingAs($this->mr)->getJson(route('documents.graph.data'));
    $resMr->assertStatus(200)
        ->assertJsonPath('meta.total_nodes', 5)
        ->assertJsonPath('meta.official_edges_count', 2)
        ->assertJsonPath('meta.pending_edges_count', 0);

    // Viewer sees 4 documents (NO_VERSION hidden), isolated docIso still visible
    $resViewer = $this->actingAs($this->viewer)->getJson(route('documents.graph.data'));
    $resViewer->assertStatus(200)
        ->assertJsonPath('meta.total_nodes', 4)
        ->assertJsonPath('meta.official_edges_count', 2);

    $viewerNodeIds = collect($resViewer->json('nodes'))->pluck('document_id')->all();
    expect($viewerNodeIds)->toContain($this->docIso->id);
    expect($viewerNodeIds)->not->toContain($this->docNoVer->id);
});

test('official edges exclude archived relations and preserve direction without reciprocal edges', function () {
    $res = $this->actingAs($this->mr)->getJson(route('documents.graph.data'));
    $edges = collect($res->json('edges'));

    expect($edges)->toHaveCount(2);
    expect($edges->pluck('record_id')->all())->not->toContain($this->relArchived->id);

    $edgeAB = $edges->firstWhere('record_id', $this->relAB->id);
    expect($edgeAB['source'])->toBe("doc_{$this->docA->id}");
    expect($edgeAB['target'])->toBe("doc_{$this->docB->id}");
    // No reverse edge B -> A generated
    expect($edges->where('source', "doc_{$this->docB->id}")->where('target', "doc_{$this->docA->id}"))->toHaveCount(0);
});

test('pending edges and pending_degree respect viewer block and kabag department scope', function () {
    // Viewer requesting show_pending=1 receives 0 pending edges and 0 pending_degree everywhere
    $resViewer = $this->actingAs($this->viewer)->getJson(route('documents.graph.data', ['show_pending' => 1]));
    $resViewer->assertStatus(200)
        ->assertJsonPath('meta.can_view_proposals', false)
        ->assertJsonPath('meta.pending_edges_count', 0);
    foreach ($resViewer->json('nodes') as $n) {
        expect($n['pending_degree'])->toBe(0);
    }

    // Kabag QA requesting show_pending=1 sees ONLY propQaPrd, NOT propPrdMtc, and docC has pending_degree=0
    $resKabag = $this->actingAs($this->kabagQa)->getJson(route('documents.graph.data', ['show_pending' => 1]));
    $resKabag->assertStatus(200)
        ->assertJsonPath('meta.can_view_proposals', true)
        ->assertJsonPath('meta.pending_edges_count', 1);

    $kabagEdges = collect($resKabag->json('edges'))->where('edge_kind', 'proposal');
    expect($kabagEdges)->toHaveCount(1);
    expect($kabagEdges->first()['record_id'])->toBe($this->propQaPrd->id);

    $docCNode = collect($resKabag->json('nodes'))->firstWhere('document_id', $this->docC->id);
    expect($docCNode['pending_degree'])->toBe(0);

    // MR sees both active pending proposals
    $resMr = $this->actingAs($this->mr)->getJson(route('documents.graph.data', ['show_pending' => 1]));
    $resMr->assertJsonPath('meta.pending_edges_count', 2);

    // Pending proposals do NOT change is_isolated (docNoVer & docIso have 0 official edges)
    $mrNodes = collect($resMr->json('nodes'))->keyBy('document_id');
    expect($mrNodes[$this->docIso->id]['is_isolated'])->toBeTrue();
    expect($mrNodes[$this->docA->id]['is_isolated'])->toBeFalse();
});

test('pending edges alone do not mark an official-isolated node as connected', function () {
    $docX = Document::create([
        'doc_code'      => 'PJM.QA.ISO1',
        'title'         => 'Isolated With Pending 1',
        'department_id' => $this->deptQa->id,
        'category_id'   => $this->catPjm->id,
    ]);
    $vx = DocumentVersion::create(['document_id' => $docX->id, 'version_label' => 'v1', 'status' => 'approved']);
    $docX->update(['current_version_id' => $vx->id]);

    $docY = Document::create([
        'doc_code'      => 'PJM.QA.ISO2',
        'title'         => 'Isolated With Pending 2',
        'department_id' => $this->deptQa->id,
        'category_id'   => $this->catPjm->id,
    ]);
    $vy = DocumentVersion::create(['document_id' => $docY->id, 'version_label' => 'v1', 'status' => 'approved']);
    $docY->update(['current_version_id' => $vy->id]);

    DocumentRelationProposal::create([
        'source_document_id'     => $docX->id,
        'target_document_id'     => $docY->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'legacy_import',
        'status'                 => 'pending_review',
    ]);

    $res = $this->actingAs($this->mr)->getJson(route('documents.graph.data', ['show_pending' => 1]));
    $nodes = collect($res->json('nodes'))->keyBy('document_id');

    expect($nodes[$docX->id]['is_isolated'])->toBeTrue();
    expect($nodes[$docY->id]['is_isolated'])->toBeTrue();
    expect($nodes[$docX->id]['pending_degree'])->toBe(1);
});

test('focus_id supports incoming only, outgoing only, and both directions without flipping edge direction', function () {
    // docB has incoming relAB (docA -> docB) and outgoing relBC (docB -> docC)
    $resBoth = $this->actingAs($this->mr)->getJson(route('documents.graph.data', ['focus_id' => $this->docB->id, 'depth' => 1, 'direction' => 'both']));
    expect(collect($resBoth->json('nodes'))->pluck('document_id')->all())
        ->toEqualCanonicalizing([$this->docA->id, $this->docB->id, $this->docC->id]);
    expect($resBoth->json('edges'))->toHaveCount(2);

    // Incoming only -> {docA, docB} and edge relAB only
    $resIn = $this->actingAs($this->mr)->getJson(route('documents.graph.data', ['focus_id' => $this->docB->id, 'depth' => 1, 'direction' => 'incoming']));
    expect(collect($resIn->json('nodes'))->pluck('document_id')->all())
        ->toEqualCanonicalizing([$this->docA->id, $this->docB->id]);
    expect($resIn->json('edges'))->toHaveCount(1);
    expect($resIn->json('edges.0.record_id'))->toBe($this->relAB->id);

    // Outgoing only -> {docB, docC} and edge relBC only
    $resOut = $this->actingAs($this->mr)->getJson(route('documents.graph.data', ['focus_id' => $this->docB->id, 'depth' => 1, 'direction' => 'outgoing']));
    expect(collect($resOut->json('nodes'))->pluck('document_id')->all())
        ->toEqualCanonicalizing([$this->docB->id, $this->docC->id]);
    expect($resOut->json('edges'))->toHaveCount(1);
    expect($resOut->json('edges.0.record_id'))->toBe($this->relBC->id);

    // Node detail returns scoped incoming/outgoing pending counts (0 for viewer, scoped for kabag)
    $this->actingAs($this->viewer)->getJson(route('documents.graph.node', $this->docB))
        ->assertJsonPath('outgoing_pending_count', 0)
        ->assertJsonPath('incoming_pending_count', 0);

    // Kabag QA sees incoming pending propQaPrd (docA->docB), NOT outgoing propPrdMtc (docB->docC)
    $this->actingAs($this->kabagQa)->getJson(route('documents.graph.node', $this->docB))
        ->assertJsonPath('incoming_pending_count', 1)
        ->assertJsonPath('outgoing_pending_count', 0);
});

test('focus_id depth 1 and depth 2 traverse neighborhood and unauthorized focus_id leaks nothing', function () {
    // Depth 1 from docA -> {docA, docB} and edge A->B only
    $d1 = $this->actingAs($this->mr)->getJson(route('documents.graph.data', ['focus_id' => $this->docA->id, 'depth' => 1]));
    $d1Ids = collect($d1->json('nodes'))->pluck('document_id')->all();
    expect($d1Ids)->toEqualCanonicalizing([$this->docA->id, $this->docB->id]);
    expect($d1->json('edges'))->toHaveCount(1);

    // Depth 2 from docA -> {docA, docB, docC} and edges A->B, B->C
    $d2 = $this->actingAs($this->mr)->getJson(route('documents.graph.data', ['focus_id' => $this->docA->id, 'depth' => 2]));
    $d2Ids = collect($d2->json('nodes'))->pluck('document_id')->all();
    expect($d2Ids)->toEqualCanonicalizing([$this->docA->id, $this->docB->id, $this->docC->id]);
    expect($d2->json('edges'))->toHaveCount(2);

    // Unauthorized focus_id (NO_VERSION for viewer, or non-existent) returns empty safe response
    $unauth = $this->actingAs($this->viewer)->getJson(route('documents.graph.data', ['focus_id' => $this->docNoVer->id]));
    $unauth->assertStatus(200)
        ->assertJsonPath('meta.total_nodes', 0)
        ->assertJsonPath('meta.focus_accessible', false)
        ->assertJsonCount(0, 'nodes')
        ->assertJsonCount(0, 'edges');
});

test('search, department, category, relation_type, and include_isolated filters prevent dangling edges', function () {
    // Filter department=QA -> only docA & docNoVer (for MR), so edge A->B MUST NOT dangle
    $resDept = $this->actingAs($this->mr)->getJson(route('documents.graph.data', ['department' => 'QA']));
    expect(collect($resDept->json('nodes'))->pluck('document_id')->all())->toEqualCanonicalizing([$this->docA->id, $this->docNoVer->id]);
    expect($resDept->json('edges'))->toHaveCount(0);

    // Filter category=IK -> docB and docC, edge B->C remains
    $resCat = $this->actingAs($this->viewer)->getJson(route('documents.graph.data', ['category' => 'IK']));
    expect(collect($resCat->json('nodes'))->pluck('document_id')->all())->toEqualCanonicalizing([$this->docB->id, $this->docC->id]);
    expect($resCat->json('edges'))->toHaveCount(1);

    // Filter relation_type=references -> edge A->B only
    $resType = $this->actingAs($this->viewer)->getJson(route('documents.graph.data', ['relation_type' => 'references']));
    expect($resType->json('edges'))->toHaveCount(1);
    expect($resType->json('edges.0.record_id'))->toBe($this->relAB->id);

    // include_isolated=0 hides docIso
    $resNoIso = $this->actingAs($this->viewer)->getJson(route('documents.graph.data', ['include_isolated' => 0]));
    expect(collect($resNoIso->json('nodes'))->pluck('document_id')->all())->not->toContain($this->docIso->id);

    // search=Terisolasi -> returns docIso only
    $resSearch = $this->actingAs($this->viewer)->getJson(route('documents.graph.data', ['search' => 'Terisolasi']));
    expect(collect($resSearch->json('nodes'))->pluck('document_id')->all())->toBe([$this->docIso->id]);
});

test('node and edge detail endpoints enforce authorization and never expose longtext', function () {
    // Node detail does not contain plain_text or pasted_text
    $nodeRes = $this->actingAs($this->viewer)->getJson(route('documents.graph.node', $this->docA));
    $nodeRes->assertStatus(200)
        ->assertJsonPath('doc_code', 'PJM.QA.01')
        ->assertJsonPath('pending_proposals_count', 0);
    expect($nodeRes->getContent())->not->toContain('SENSITIVE_LONGTEXT');
    expect($nodeRes->getContent())->not->toContain('SENSITIVE_PASTED');

    // NO_VERSION node detail blocked for viewer (403)
    $this->actingAs($this->viewer)->getJson(route('documents.graph.node', $this->docNoVer))->assertStatus(403);

    // Official edge detail
    $this->actingAs($this->viewer)->getJson(route('documents.graph.edge', ['kind' => 'official', 'id' => $this->relAB->id]))
        ->assertStatus(200)
        ->assertJsonPath('relation_type', 'references');

    // Archived official edge detail blocked for viewer (403)
    $this->actingAs($this->viewer)->getJson(route('documents.graph.edge', ['kind' => 'official', 'id' => $this->relArchived->id]))
        ->assertStatus(403);

    // Proposal edge detail: viewer 403, kabag QA 403 on PRD->MTC, MR 200
    $this->actingAs($this->viewer)->getJson(route('documents.graph.edge', ['kind' => 'proposal', 'id' => $this->propQaPrd->id]))
        ->assertStatus(403);
    $this->actingAs($this->kabagQa)->getJson(route('documents.graph.edge', ['kind' => 'proposal', 'id' => $this->propPrdMtc->id]))
        ->assertStatus(403);
    $this->actingAs($this->mr)->getJson(route('documents.graph.edge', ['kind' => 'proposal', 'id' => $this->propPrdMtc->id]))
        ->assertStatus(200)
        ->assertJsonPath('evidence', 'PRD->MTC evidence');
});

test('graph data query count stays bounded without N+1 across 386 documents', function () {
    // Seed up to 386 documents to benchmark query count at production scale
    for ($i = 1; $i <= 381; $i++) {
        $d = Document::create([
            'doc_code'      => 'FR.QA.' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            'title'         => "Form {$i}",
            'department_id' => $this->deptQa->id,
            'category_id'   => $this->catPjm->id,
        ]);
        $v = DocumentVersion::create([
            'document_id'   => $d->id,
            'version_label' => 'v1',
            'status'        => 'approved',
        ]);
        $d->update(['current_version_id' => $v->id]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $res = $this->actingAs($this->mr)->getJson(route('documents.graph.data', ['show_pending' => 1]));

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    $res->assertStatus(200)->assertJsonPath('meta.total_nodes', 386);
    expect($queryCount)->toBeLessThanOrEqual(12);
});
