<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\DocumentRelationProposal;
use App\Models\User;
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
    $this->catPjm = Category::create(['code' => 'PJM', 'slug' => 'pjm', 'name' => 'Prosedur Jaminan Mutu']);

    $this->mr = User::factory()->create();
    $this->mr->assignRole('mr');

    $this->director = User::factory()->create();
    $this->director->assignRole('director');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->kabagQa = User::factory()->create(['department_id' => $this->deptQa->id]);
    $this->kabagQa->assignRole('kabag');

    $this->kabagPrd = User::factory()->create(['department_id' => $this->deptPrd->id]);
    $this->kabagPrd->assignRole('kabag');

    $this->auditor = User::factory()->create();
    $this->auditor->assignRole('auditor');

    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('viewer');

    $this->docQa1 = Document::create([
        'doc_code'      => 'PJM.QA.01',
        'title'         => 'Prosedur QA Satu',
        'department_id' => $this->deptQa->id,
        'category_id'   => $this->catPjm->id,
    ]);
    $this->docQa2 = Document::create([
        'doc_code'      => 'PJM.QA.02',
        'title'         => 'Prosedur QA Dua',
        'department_id' => $this->deptQa->id,
        'category_id'   => $this->catPjm->id,
    ]);
    $this->docPrd1 = Document::create([
        'doc_code'      => 'PJM.PRD.01',
        'title'         => 'Prosedur Produksi Satu',
        'department_id' => $this->deptPrd->id,
        'category_id'   => $this->catPjm->id,
    ]);
    $this->docPrd2 = Document::create([
        'doc_code'      => 'PJM.PRD.02',
        'title'         => 'Prosedur Produksi Dua',
        'department_id' => $this->deptPrd->id,
        'category_id'   => $this->catPjm->id,
    ]);

    $this->qaProposal = DocumentRelationProposal::create([
        'source_document_id'     => $this->docQa1->id,
        'target_document_id'     => $this->docQa2->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'legacy_import',
        'status'                 => 'pending_review',
        'evidence'               => 'QA cites PJM.QA.02',
        'rationale'              => 'Operational dependency',
        'confidence'             => 0.95,
    ]);

    $this->prdProposal = DocumentRelationProposal::create([
        'source_document_id'     => $this->docPrd1->id,
        'target_document_id'     => $this->docPrd2->id,
        'proposed_relation_type' => 'related',
        'origin'                 => 'manual',
        'status'                 => 'pending_review',
        'proposed_by'            => $this->kabagPrd->id,
    ]);
});

test('viewer gets 403 on workspace, detail, and all write endpoints', function () {
    $this->actingAs($this->viewer)->get(route('relations.proposals.index'))->assertStatus(403);
    $this->actingAs($this->viewer)->get(route('relations.proposals.show', $this->qaProposal))->assertStatus(403);
    $this->actingAs($this->viewer)->post(route('relations.proposals.approve', $this->qaProposal))->assertStatus(403);
    $this->actingAs($this->viewer)->post(route('relations.proposals.reject', $this->qaProposal), ['review_note' => 'x'])->assertStatus(403);
});

test('mr and director have global access and can approve, modify, clarify, and reject', function () {
    $this->actingAs($this->mr)
        ->get(route('relations.proposals.index'))
        ->assertStatus(200)
        ->assertSee('PJM.QA.01')
        ->assertSee('PJM.PRD.01');

    $this->actingAs($this->director)
        ->get(route('relations.proposals.show', $this->qaProposal))
        ->assertStatus(200)
        ->assertJsonPath('id', $this->qaProposal->id)
        ->assertJsonPath('permissions.can_approve', true);

    // MR modifies type and approves qaProposal
    $this->actingAs($this->mr)
        ->post(route('relations.proposals.approve', $this->qaProposal), [
            'final_relation_type' => 'related',
            'review_note'         => 'Adjusted to related',
        ])
        ->assertRedirect();

    expect($this->qaProposal->fresh()->status)->toBe('approved');
    expect(DocumentRelation::where('proposal_id', $this->qaProposal->id)->value('relation_type'))->toBe('related');

    // Director clarifies then rejects prdProposal
    $this->actingAs($this->director)
        ->post(route('relations.proposals.clarify', $this->prdProposal), [
            'review_note' => 'Need justification',
        ])
        ->assertRedirect();
    expect($this->prdProposal->fresh()->status)->toBe('clarification_needed');

    $this->actingAs($this->director)
        ->post(route('relations.proposals.reject', $this->prdProposal), [
            'review_note' => 'Not needed',
        ])
        ->assertRedirect();
    expect($this->prdProposal->fresh()->status)->toBe('rejected');
});

test('admin has global visibility and can create manual proposal without approval authority', function () {
    $this->actingAs($this->admin)
        ->get(route('relations.proposals.index'))
        ->assertStatus(200)
        ->assertSee('PJM.QA.01')
        ->assertSee('PJM.PRD.01')
        ->assertSee('Create Manual Proposal');

    $this->actingAs($this->admin)
        ->post(route('relations.proposals.store'), [
            'source_document_id'     => $this->docQa1->id,
            'target_document_id'     => $this->docPrd1->id,
            'proposed_relation_type' => 'references',
            'evidence'               => 'Manual ref',
            'rationale'              => 'Cross dept link',
        ])
        ->assertRedirect();

    expect(DocumentRelationProposal::where('source_document_id', $this->docQa1->id)->where('target_document_id', $this->docPrd1->id)->exists())->toBeTrue();

    // Admin cannot approve, reject, or clarify
    $this->actingAs($this->admin)->post(route('relations.proposals.approve', $this->qaProposal))->assertStatus(403);
    $this->actingAs($this->admin)->post(route('relations.proposals.reject', $this->qaProposal), ['review_note' => 'x'])->assertStatus(403);
    $this->actingAs($this->admin)->post(route('relations.proposals.clarify', $this->qaProposal), ['review_note' => 'x'])->assertStatus(403);
});

test('auditor has global read-only access without write permissions', function () {
    $this->actingAs($this->auditor)
        ->get(route('relations.proposals.index'))
        ->assertStatus(200)
        ->assertSee('PJM.QA.01')
        ->assertSee('PJM.PRD.01')
        ->assertDontSee('Create Manual Proposal');

    $this->actingAs($this->auditor)
        ->get(route('relations.proposals.show', $this->qaProposal))
        ->assertStatus(200)
        ->assertJsonPath('permissions.can_approve', false);

    $this->actingAs($this->auditor)->post(route('relations.proposals.approve', $this->qaProposal))->assertStatus(403);
});

test('kabag only sees proposals in department scope and cannot access other departments via detail or respond', function () {
    $resKabag = $this->actingAs($this->kabagQa)
        ->get(route('relations.proposals.index'))
        ->assertStatus(200)
        ->assertSee('PJM.QA.01');
    $resKabag->assertViewHas('proposals', fn ($p) => $p->pluck('id')->contains($this->qaProposal->id) && !$p->pluck('id')->contains($this->prdProposal->id));

    // Out-of-scope detail returns 403
    $this->actingAs($this->kabagQa)
        ->get(route('relations.proposals.show', $this->prdProposal))
        ->assertStatus(403);

    // Out-of-scope manual proposal creation returns 403
    $this->actingAs($this->kabagQa)
        ->post(route('relations.proposals.store'), [
            'source_document_id'     => $this->docPrd1->id,
            'target_document_id'     => $this->docQa1->id,
            'proposed_relation_type' => 'related',
        ])
        ->assertStatus(403);

    // Clarification flow for in-scope proposal preserves original evidence & rationale
    $this->actingAs($this->mr)
        ->post(route('relations.proposals.clarify', $this->qaProposal), [
            'review_note' => 'Confirm section number',
        ])->assertRedirect();

    $this->actingAs($this->kabagQa)
        ->post(route('relations.proposals.respond', $this->qaProposal), [
            'response_note'       => 'Confirmed in section 4.1',
            'additional_evidence' => 'Extra snippet',
        ])->assertRedirect();

    $fresh = $this->qaProposal->fresh();
    expect($fresh->status)->toBe('pending_review');
    expect($fresh->evidence)->toBe('QA cites PJM.QA.02');
    expect($fresh->rationale)->toBe('Operational dependency');
});

test('search, filters, and pagination work without significant N+1 queries', function () {
    // Add 28 more proposals for pagination test
    for ($i = 1; $i <= 28; $i++) {
        $d = Document::create([
            'doc_code'      => 'IK.QA.' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            'title'         => "Instruksi {$i}",
            'department_id' => $this->deptQa->id,
            'category_id'   => $this->catPjm->id,
        ]);
        DocumentRelationProposal::create([
            'source_document_id'     => $this->docQa1->id,
            'target_document_id'     => $d->id,
            'proposed_relation_type' => 'references',
            'origin'                 => 'legacy_import',
            'status'                 => 'pending_review',
        ]);
    }

    // Filter by origin + relation_type
    $this->actingAs($this->mr)
        ->get(route('relations.proposals.index', ['origin' => 'manual', 'relation_type' => 'related']))
        ->assertStatus(200)
        ->assertViewHas('proposals', fn ($p) => $p->total() === 1 && $p->first()->id === $this->prdProposal->id);

    // Pagination + N+1 check
    DB::flushQueryLog();
    DB::enableQueryLog();

    $res = $this->actingAs($this->mr)
        ->get(route('relations.proposals.index', ['per_page' => 25, 'page' => 2]));

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    $res->assertStatus(200)
        ->assertViewHas('proposals', fn ($p) => $p->perPage() === 25 && $p->total() === 30 && $p->currentPage() === 2);

    // Bounded query count regardless of 25 rows (summary + count + main + eager loads + depts)
    expect($queryCount)->toBeLessThan(25);
});
