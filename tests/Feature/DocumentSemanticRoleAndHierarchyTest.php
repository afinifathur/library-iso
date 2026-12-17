<?php

use App\Enums\DocumentSemanticRole;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\DocumentRelationProposal;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Services\DocumentRelationWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['admin', 'mr', 'director', 'kabag', 'auditor', 'viewer'] as $role) {
        Role::firstOrCreate(['name' => $role]);
    }
});

function makeHierarchyUser(string $role, ?Department $dept = null): User
{
    $user = User::factory()->create(['department_id' => $dept?->id]);
    $user->assignRole($role);

    return $user;
}

function makeHierarchyDoc(Department $dept, User $creator, string $code): Document
{
    $doc = Document::create([
        'doc_code'      => $code,
        'title'         => "Document {$code}",
        'department_id' => $dept->id,
        'created_by'    => $creator->id,
    ]);

    $ver = DocumentVersion::create([
        'document_id'   => $doc->id,
        'version_label' => 'Rev 00',
        'status'        => 'approved',
        'created_by'    => $creator->id,
    ]);

    $doc->update(['current_version_id' => $ver->id]);

    return $doc->fresh();
}

test('semantic role enum helpers and compatibility mapping are accurate for all 9 roles', function () {
    expect(DocumentSemanticRole::cases())->toHaveCount(9);

    foreach (DocumentSemanticRole::cases() as $role) {
        expect($role->label())->not->toBeEmpty()
            ->and($role->description())->not->toBeEmpty();

        if (in_array($role, [DocumentSemanticRole::GOVERNS_DOCUMENT, DocumentSemanticRole::STRUCTURAL_PARENT_OF], true)) {
            expect($role->isHierarchical())->toBeTrue();
        } else {
            expect($role->isHierarchical())->toBeFalse();
        }

        if ($role === DocumentSemanticRole::RELATED_DOCUMENT) {
            expect($role->compatibleRelationType())->toBe('related');
        } else {
            expect($role->compatibleRelationType())->toBe('references');
        }
    }
});

test('null semantic_role remains backward compatible across workflow, graph, and detail endpoints', function () {
    $dept = Department::create(['code' => 'QA', 'name' => 'Quality Assurance']);
    $mr = makeHierarchyUser('mr', $dept);
    $docA = makeHierarchyDoc($dept, $mr, 'PJM.QA.01');
    $docB = makeHierarchyDoc($dept, $mr, 'IK.QA.01');

    $service = app(DocumentRelationWorkflowService::class);
    $proposal = $service->createProposal($mr, $docA, $docB, 'references', 'Legacy evidence', 'Legacy rationale');
    expect($proposal->semantic_role)->toBeNull();

    $official = $service->approveProposal($mr, $proposal);
    expect($official->semantic_role)->toBeNull();

    $this->actingAs($mr)
        ->getJson(route('documents.graph.data'))
        ->assertOk()
        ->assertJsonPath('edges.0.semantic_role', null)
        ->assertJsonPath('edges.0.is_hierarchical', false);

    $this->actingAs($mr)
        ->getJson(route('documents.graph.edge', ['kind' => 'official', 'id' => $official->id]))
        ->assertOk()
        ->assertJsonPath('semantic_role', null)
        ->assertJsonPath('semantic_role_label', null);
});

test('incompatible semantic_role and relation_type combinations are rejected', function () {
    $dept = Department::create(['code' => 'QA', 'name' => 'Quality Assurance']);
    $mr = makeHierarchyUser('mr', $dept);
    $docA = makeHierarchyDoc($dept, $mr, 'PJM.QA.01');
    $docB = makeHierarchyDoc($dept, $mr, 'IK.QA.01');

    $service = app(DocumentRelationWorkflowService::class);

    // related_document cannot be paired with references
    expect(fn () => $service->createProposal(
        $mr,
        $docA,
        $docB,
        'references',
        null,
        null,
        null,
        DocumentSemanticRole::RELATED_DOCUMENT
    ))->toThrow(InvalidArgumentException::class);

    // governs_document cannot be paired with related
    expect(fn () => $service->createProposal(
        $mr,
        $docA,
        $docB,
        'related',
        null,
        null,
        null,
        DocumentSemanticRole::GOVERNS_DOCUMENT
    ))->toThrow(InvalidArgumentException::class);

    // supersedes cannot be paired with any semantic role
    expect(fn () => $service->createProposal(
        $mr,
        $docA,
        $docB,
        'supersedes',
        null,
        null,
        null,
        DocumentSemanticRole::REFERENCES_DOCUMENT
    ))->toThrow(InvalidArgumentException::class);

    // supersedes with null semantic_role is valid
    $supersedes = $service->createProposal($mr, $docA, $docB, 'supersedes', 'Supersedes Rev 00', 'Lifecycle');
    expect($supersedes->proposed_relation_type)->toBe('supersedes')
        ->and($supersedes->semantic_role)->toBeNull();
});

test('structural cycle prevention rejects 2-node and 3-node cycles but allows multi-parent DAG and non-hierarchical reverse edges', function () {
    $dept = Department::create(['code' => 'QA', 'name' => 'Quality Assurance']);
    $mr = makeHierarchyUser('mr', $dept);
    $docA = makeHierarchyDoc($dept, $mr, 'MJM.01');
    $docB = makeHierarchyDoc($dept, $mr, 'PJM.QA.01');
    $docC = makeHierarchyDoc($dept, $mr, 'IK.QA.01');
    $docD = makeHierarchyDoc($dept, $mr, 'PJM.PRD.01');

    $service = app(DocumentRelationWorkflowService::class);

    // A -> B (governs_document)
    $pAB = $service->createProposal($mr, $docA, $docB, 'references', null, null, null, DocumentSemanticRole::GOVERNS_DOCUMENT);
    $service->approveProposal($mr, $pAB);

    // B -> C (structural_parent_of)
    $pBC = $service->createProposal($mr, $docB, $docC, 'references', null, null, null, DocumentSemanticRole::STRUCTURAL_PARENT_OF);
    $service->approveProposal($mr, $pBC);

    // 2-node cycle attempt: B -> A (structural_parent_of) must fail
    $pBA = $service->createProposal($mr, $docB, $docA, 'references', null, null, null, DocumentSemanticRole::STRUCTURAL_PARENT_OF);
    expect(fn () => $service->approveProposal($mr, $pBA))->toThrow(DomainException::class);
    expect($pBA->fresh()->status)->toBe('pending_review');

    // 3-node cycle attempt: C -> A (governs_document) must fail
    $pCA = $service->createProposal($mr, $docC, $docA, 'references', null, null, null, DocumentSemanticRole::GOVERNS_DOCUMENT);
    expect(fn () => $service->approveProposal($mr, $pCA))->toThrow(DomainException::class);
    expect($pCA->fresh()->status)->toBe('pending_review');

    // Multi-parent DAG: D -> C (structural_parent_of) MUST succeed
    $pDC = $service->createProposal($mr, $docD, $docC, 'references', null, null, null, DocumentSemanticRole::STRUCTURAL_PARENT_OF);
    $relDC = $service->approveProposal($mr, $pDC);
    expect($relDC->semantic_role)->toBe(DocumentSemanticRole::STRUCTURAL_PARENT_OF);

    // Non-hierarchical reverse edge: reject C -> A structural proposal, then propose C -> A (references_document) -> MUST succeed
    $service->rejectProposal($mr, $pCA, 'Cycle rejected before non-hierarchical proposal');
    $pCA_nonHier = $service->createProposal($mr, $docC, $docA, 'references', null, null, null, DocumentSemanticRole::REFERENCES_DOCUMENT);
    $relCA = $service->approveProposal($mr, $pCA_nonHier);
    expect($relCA->semantic_role)->toBe(DocumentSemanticRole::REFERENCES_DOCUMENT);
});

test('graph API exposes semantic_role metadata, hierarchy_only filter, and preserves pending toggle authorization', function () {
    $dept = Department::create(['code' => 'QA', 'name' => 'Quality Assurance']);
    $mr = makeHierarchyUser('mr', $dept);
    $viewer = makeHierarchyUser('viewer', $dept);

    $docA = makeHierarchyDoc($dept, $mr, 'PJM.QA.01');
    $docB = makeHierarchyDoc($dept, $mr, 'IK.QA.01');
    $docC = makeHierarchyDoc($dept, $mr, 'FR.QA.01');

    $service = app(DocumentRelationWorkflowService::class);

    // Structural official edge
    $p1 = $service->createProposal($mr, $docA, $docB, 'references', null, 'Parent', null, DocumentSemanticRole::STRUCTURAL_PARENT_OF);
    $rel1 = $service->approveProposal($mr, $p1);

    // Usage official edge
    $p2 = $service->createProposal($mr, $docB, $docC, 'references', null, 'Form', null, DocumentSemanticRole::USES_FORM);
    $rel2 = $service->approveProposal($mr, $p2);

    // Pending proposal edge
    $p3 = $service->createProposal($mr, $docA, $docC, 'related', null, 'Peer', null, DocumentSemanticRole::RELATED_DOCUMENT);

    // Full official graph
    $res = $this->actingAs($mr)->getJson(route('documents.graph.data'));
    $res->assertOk()
        ->assertJsonPath('meta.official_edges_count', 2)
        ->assertJsonPath('meta.pending_edges_count', 0);

    // Hierarchy Only filter returns ONLY structural_parent_of
    $resHier = $this->actingAs($mr)->getJson(route('documents.graph.data', ['hierarchy_only' => '1']));
    $resHier->assertOk()
        ->assertJsonPath('meta.official_edges_count', 1)
        ->assertJsonPath('edges.0.semantic_role', 'structural_parent_of')
        ->assertJsonPath('edges.0.is_hierarchical', true);

    // Semantic Role filter returns ONLY uses_form
    $resForm = $this->actingAs($mr)->getJson(route('documents.graph.data', ['semantic_role' => 'uses_form']));
    $resForm->assertOk()
        ->assertJsonPath('meta.official_edges_count', 1)
        ->assertJsonPath('edges.0.semantic_role', 'uses_form')
        ->assertJsonPath('edges.0.is_hierarchical', false);

    // Pending toggle ON for MR shows pending proposal with semantic_role
    $resPending = $this->actingAs($mr)->getJson(route('documents.graph.data', ['show_pending' => '1']));
    $resPending->assertOk()
        ->assertJsonPath('meta.pending_edges_count', 1);

    // Viewer cannot see pending edges even with show_pending=1
    $resViewer = $this->actingAs($viewer)->getJson(route('documents.graph.data', ['show_pending' => '1']));
    $resViewer->assertOk()
        ->assertJsonPath('meta.can_view_proposals', false)
        ->assertJsonPath('meta.pending_edges_count', 0);

    // Edge detail includes semantic_role label and description
    $this->actingAs($mr)
        ->getJson(route('documents.graph.edge', ['kind' => 'official', 'id' => $rel1->id]))
        ->assertOk()
        ->assertJsonPath('semantic_role', 'structural_parent_of')
        ->assertJsonPath('semantic_role_label', 'Structural Parent Of')
        ->assertJsonPath('is_hierarchical', true);
});
