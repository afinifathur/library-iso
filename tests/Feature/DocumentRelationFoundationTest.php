<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\DocumentRelationProposal;
use App\Models\User;
use App\Policies\DocumentRelationPolicy;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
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

    $this->docA = Document::create([
        'doc_code'      => 'PJM.QA.01',
        'title'         => 'Prosedur A',
        'department_id' => $this->deptQa->id,
        'category_id'   => $this->catPjm->id,
        'related_links' => ['http://10.88.8.46:6003/documents/2'],
    ]);

    $this->docB = Document::create([
        'doc_code'      => 'PJM.PRD.01',
        'title'         => 'Prosedur B',
        'department_id' => $this->deptPrd->id,
        'category_id'   => $this->catPjm->id,
    ]);

    $this->docC = Document::create([
        'doc_code'      => 'PJM.QA.02',
        'title'         => 'Prosedur C',
        'department_id' => $this->deptQa->id,
        'category_id'   => $this->catPjm->id,
    ]);
});

test('1. proposal can be created with valid relation types', function () {
    foreach (['references', 'supersedes', 'related'] as $idx => $type) {
        $target = $idx === 2 ? $this->docC : $this->docB;
        $p = DocumentRelationProposal::create([
            'source_document_id'     => $this->docA->id,
            'target_document_id'     => $target->id,
            'proposed_relation_type' => $type,
            'origin'                 => 'ai_suggested',
            'status'                 => 'pending_review',
            'evidence'               => 'Explicit citation in section 5',
            'rationale'              => 'Operational dependency',
            'confidence'             => 0.92,
        ]);

        expect($p->exists)->toBeTrue();
        expect($p->proposed_relation_type)->toBe($type);
        expect($p->proposed_by)->toBeNull();
    }
});

test('2. proposal rejects invalid relation type', function () {
    expect(fn () => DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docB->id,
        'proposed_relation_type' => 'parent_of',
        'origin'                 => 'manual',
    ]))->toThrow(InvalidArgumentException::class);
});

test('3. self-reference is rejected on both proposal and official relation', function () {
    expect(fn () => DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docA->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'manual',
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => DocumentRelation::create([
        'document_id'         => $this->docA->id,
        'related_document_id' => $this->docA->id,
        'relation_type'       => 'references',
    ]))->toThrow(InvalidArgumentException::class);
});

test('4. non-existent source or target document is rejected', function () {
    expect(fn () => DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => 999999,
        'proposed_relation_type' => 'references',
        'origin'                 => 'manual',
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => DocumentRelationProposal::create([
        'source_document_id'     => 999999,
        'target_document_id'     => $this->docB->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'manual',
    ]))->toThrow(InvalidArgumentException::class);
});

test('5. origin and status only accept valid values', function () {
    expect(fn () => DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docB->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'unknown_origin',
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docB->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'legacy_import',
        'status'                 => 'auto_approved',
    ]))->toThrow(InvalidArgumentException::class);
});

test('6 & 7. official relationship links to proposal and stores approved_by and approved_at', function () {
    $kabag = User::factory()->create(['department_id' => $this->deptQa->id]);
    $kabag->assignRole('kabag');

    $mr = User::factory()->create();
    $mr->assignRole('mr');

    $proposal = DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docB->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'manual',
        'status'                 => 'pending_review',
        'proposed_by'            => $kabag->id,
    ]);

    $now = now();
    $proposal->update([
        'status'      => 'approved',
        'reviewed_by' => $mr->id,
        'reviewed_at' => $now,
        'review_note' => 'Confirmed operational reference',
    ]);

    $official = DocumentRelation::create([
        'proposal_id'         => $proposal->id,
        'document_id'         => $proposal->source_document_id,
        'related_document_id' => $proposal->target_document_id,
        'relation_type'       => $proposal->proposed_relation_type,
        'origin'              => $proposal->origin,
        'rationale'           => 'Confirmed operational reference',
        'approved_by'         => $mr->id,
        'approved_at'         => $now,
    ]);

    expect($official->proposal->id)->toBe($proposal->id);
    expect($official->approvedBy->id)->toBe($mr->id);
    expect($official->approved_at)->not->toBeNull();
    expect($proposal->fresh()->approvedRelation->id)->toBe($official->id);
    expect($proposal->fresh()->active_dedup_key)->toBeNull();
});

test('8. duplicate active proposal is prevented while re-proposing after rejection is allowed', function () {
    $first = DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docB->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'ai_suggested',
        'status'                 => 'pending_review',
    ]);

    expect(fn () => DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docB->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'manual',
        'status'                 => 'pending_review',
    ]))->toThrow(QueryException::class);

    // Reject the first proposal -> clears active_dedup_key
    $first->update(['status' => 'rejected']);

    // Re-proposing same (source, target, type) is now allowed
    $second = DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docB->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'manual',
        'status'                 => 'pending_review',
    ]);

    expect($second->id)->not->toBe($first->id);
});

test('9. existing unique constraint on document_relations remains enforced', function () {
    DocumentRelation::create([
        'document_id'         => $this->docA->id,
        'related_document_id' => $this->docB->id,
        'relation_type'       => 'references',
    ]);

    expect(fn () => DocumentRelation::create([
        'document_id'         => $this->docA->id,
        'related_document_id' => $this->docB->id,
        'relation_type'       => 'references',
    ]))->toThrow(QueryException::class);
});

test('10. Document and User relationships work properly', function () {
    $proposer = User::factory()->create(['department_id' => $this->deptQa->id]);
    $reviewer = User::factory()->create();

    $proposal = DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docB->id,
        'proposed_relation_type' => 'related',
        'origin'                 => 'manual',
        'status'                 => 'approved',
        'proposed_by'            => $proposer->id,
        'reviewed_by'            => $reviewer->id,
        'reviewed_at'            => now(),
    ]);

    $relation = DocumentRelation::create([
        'proposal_id'         => $proposal->id,
        'document_id'         => $this->docA->id,
        'related_document_id' => $this->docB->id,
        'relation_type'       => 'related',
        'approved_by'         => $reviewer->id,
        'approved_at'         => now(),
    ]);

    expect($this->docA->outgoingRelations)->toHaveCount(1);
    expect($this->docB->incomingRelations)->toHaveCount(1);
    expect($this->docA->outgoingRelationProposals)->toHaveCount(1);
    expect($this->docB->incomingRelationProposals)->toHaveCount(1);

    expect($proposer->proposedRelations)->toHaveCount(1);
    expect($reviewer->reviewedRelations)->toHaveCount(1);
    expect($reviewer->approvedRelations)->toHaveCount(1);
    expect($relation->sourceDocument->id)->toBe($this->docA->id);
    expect($relation->targetDocument->id)->toBe($this->docB->id);
});

test('11 & 12. documents.related_links and document_relations remain untouched when creating proposals', function () {
    $originalLinks = $this->docA->related_links;

    DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docB->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'legacy_import',
        'status'                 => 'pending_review',
    ]);

    expect($this->docA->fresh()->related_links)->toBe($originalLinks);
    expect(DB::table('document_relations')->count())->toBe(0);
});

test('authorization policy and department visibility scope enforce MR decisions', function () {
    $policy = new DocumentRelationPolicy();

    $mr = User::factory()->create();
    $mr->assignRole('mr');
    $director = User::factory()->create();
    $director->assignRole('director');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $kabagQa = User::factory()->create(['department_id' => $this->deptQa->id]);
    $kabagQa->assignRole('kabag');
    $kabagPrd = User::factory()->create(['department_id' => $this->deptPrd->id]);
    $kabagPrd->assignRole('kabag');
    $auditor = User::factory()->create();
    $auditor->assignRole('auditor');
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    // Approval authority: MR & Director only
    expect($policy->approve($mr))->toBeTrue();
    expect($policy->approve($director))->toBeTrue();
    expect($policy->approve($admin))->toBeFalse();
    expect($policy->approve($kabagQa))->toBeFalse();
    expect($policy->approve($auditor))->toBeFalse();
    expect($policy->approve($viewer))->toBeFalse();

    // Proposal creation: MR, Admin, Kabag (within dept scope)
    expect($policy->createProposal($mr, $this->docA))->toBeTrue();
    expect($policy->createProposal($admin, $this->docA))->toBeTrue();
    expect($policy->createProposal($kabagQa, $this->docA))->toBeTrue();
    expect($policy->createProposal($kabagPrd, $this->docA))->toBeFalse();
    expect($policy->createProposal($auditor, $this->docA))->toBeFalse();
    expect($policy->createProposal($viewer, $this->docA))->toBeFalse();

    // Visibility scope for proposals
    $qaOnlyProposal = DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docC->id,
        'proposed_relation_type' => 'related',
        'origin'                 => 'manual',
    ]);

    expect(DocumentRelationProposal::visibleTo($mr)->count())->toBe(1);
    expect(DocumentRelationProposal::visibleTo($director)->count())->toBe(1);
    expect(DocumentRelationProposal::visibleTo($admin)->count())->toBe(1);
    expect(DocumentRelationProposal::visibleTo($auditor)->count())->toBe(1);
    expect(DocumentRelationProposal::visibleTo($kabagQa)->count())->toBe(1);
    expect(DocumentRelationProposal::visibleTo($kabagPrd)->count())->toBe(0);
    expect(DocumentRelationProposal::visibleTo($viewer)->count())->toBe(0);
    expect($policy->viewProposal($kabagPrd, $qaOnlyProposal))->toBeFalse();
    expect($policy->viewProposal($viewer, $qaOnlyProposal))->toBeFalse();
});
